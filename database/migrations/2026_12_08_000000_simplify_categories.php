<?php

use App\Support\CategoryTree;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Replaces the detailed category tree (7 parents, 61 children) with the
 * simplified one in CategoryTree (7 parents, 24 children).
 *
 * Every ad (trashed ones included) is moved from its old category to the
 * new one before any old category is removed, and an old category is only
 * deleted once it holds no ads and no subcategories. Categories an admin
 * created by hand are left alone, except that subcategories of a replaced
 * parent are moved under its successor, and a hand-made category whose slug
 * equals a new slug is reused as that category (logged as a warning).
 *
 * Uses the query builder rather than the Category model so the model's
 * slug hooks cannot rename anything.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $now = now();
            $ids = []; // new slug => id

            $upsert = function (string $slug, string $name, ?int $parentId) use (&$ids, $now) {
                $existing = DB::table('categories')->where('slug', $slug)->first();

                if ($existing) {
                    $known = array_key_exists($slug, CategoryTree::LEGACY_PARENTS)
                        || array_key_exists($slug, CategoryTree::LEGACY_CHILDREN);
                    if (! $known && ($existing->name !== $name || $existing->parent_id != $parentId)) {
                        Log::warning('simplify_categories: reusing existing category for new slug', [
                            'id' => $existing->id, 'slug' => $slug,
                            'old_name' => $existing->name, 'old_parent_id' => $existing->parent_id,
                        ]);
                    }

                    DB::table('categories')->where('id', $existing->id)->update([
                        'name'       => $name,
                        'parent_id'  => $parentId,
                        'updated_at' => $now,
                    ]);
                    $ids[$slug] = $existing->id;
                } else {
                    $ids[$slug] = DB::table('categories')->insertGetId([
                        'name'       => $name,
                        'slug'       => $slug,
                        'parent_id'  => $parentId,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            };

            // 1. Create (or reuse) the new parents and children.
            foreach (CategoryTree::TREE as $parentSlug => [$parentName, $children]) {
                $upsert($parentSlug, $parentName, null);
                foreach ($children as $childSlug => $childName) {
                    $upsert($childSlug, $childName, $ids[$parentSlug]);
                }
            }

            // 2. Move ads out of the old children, then drop the empty ones.
            foreach (CategoryTree::LEGACY_CHILDREN as $oldSlug => $newSlug) {
                if (isset($ids[$oldSlug])) {
                    continue; // slug reused by the new tree (e.g. "kiperi")
                }
                $old = DB::table('categories')->where('slug', $oldSlug)->first();
                if (! $old) {
                    continue;
                }

                DB::table('advertisements')->where('category_id', $old->id)
                    ->update(['category_id' => $ids[$newSlug]]);
                // A hand-made sub-subcategory would block deletion; move it up.
                DB::table('categories')->where('parent_id', $old->id)
                    ->update(['parent_id' => $ids[CategoryTree::parentOf($newSlug)]]);

                DB::table('categories')->where('id', $old->id)->delete();
            }

            // 3. Same for the old parents (ads could sit directly on a parent).
            foreach (CategoryTree::LEGACY_PARENTS as $oldSlug => $newSlug) {
                if (isset($ids[$oldSlug])) {
                    continue; // e.g. "autobusi" stays
                }
                $old = DB::table('categories')->where('slug', $oldSlug)->first();
                if (! $old) {
                    continue;
                }

                DB::table('advertisements')->where('category_id', $old->id)
                    ->update(['category_id' => $ids[$newSlug]]);
                DB::table('categories')->where('parent_id', $old->id)
                    ->update(['parent_id' => $ids[$newSlug]]);

                DB::table('categories')->where('id', $old->id)->delete();
            }
        });

        Cache::forget('nav_categories');
    }

    public function down(): void
    {
        // Irreversible: several old categories were merged into one, so the
        // original category of each ad can no longer be told apart.
    }
};
