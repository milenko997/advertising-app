<?php

namespace Tests\Feature;

use App\Models\Advertisement;
use App\Models\Category;
use App\Models\User;
use App\Support\CategoryTree;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SimplifyCategoriesTest extends TestCase
{
    use RefreshDatabase;

    private function runMigration(): void
    {
        $migration = require database_path('migrations/2026_12_08_000000_simplify_categories.php');
        $migration->up();
    }

    private function clearCategories(): void
    {
        Category::whereNotNull('parent_id')->delete();
        Category::query()->delete();
    }

    /** Recreates a slice of the old tree, the way it exists in production. */
    private function oldCategory(string $slug, ?int $parentId = null): int
    {
        return DB::table('categories')->insertGetId([
            'name' => $slug, 'slug' => $slug, 'parent_id' => $parentId,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function adIn(int $categoryId): Advertisement
    {
        return Advertisement::factory()->create([
            'user_id'     => User::factory()->create()->id,
            'category_id' => $categoryId,
        ]);
    }

    public function test_fresh_database_has_the_simplified_tree(): void
    {
        // RefreshDatabase already ran the migration on an empty table.
        $this->assertSame(count(CategoryTree::TREE), Category::whereNull('parent_id')->count());
        $this->assertSame(24, Category::whereNotNull('parent_id')->count());
        $this->assertSame('kamioni', Category::where('slug', 'hladnjace')->first()->parent->slug);
    }

    public function test_ads_are_moved_to_the_new_categories_and_old_ones_removed(): void
    {
        $this->clearCategories();

        $teretna  = $this->oldCategory('teretna-vozila');
        $kombi    = $this->oldCategory('kombi-panel-van', $teretna);
        $hladMali = $this->oldCategory('hladnjace-mali-kombi', $teretna);
        $spec     = $this->oldCategory('specijalizovana-teretna-vozila');
        $kiperi   = $this->oldCategory('kiperi', $spec);
        $autobusi = $this->oldCategory('autobusi');
        $gradski  = $this->oldCategory('gradski-autobus', $autobusi);

        $adKombi   = $this->adIn($kombi);
        $adHlad    = $this->adIn($hladMali);
        $adKiper   = $this->adIn($kiperi);
        $adBus     = $this->adIn($gradski);
        $adParent  = $this->adIn($teretna);
        $trashed   = $this->adIn($kombi);
        $trashed->delete();

        $this->runMigration();

        $slugOf = fn (Advertisement $ad) => Category::find(
            DB::table('advertisements')->where('id', $ad->id)->value('category_id')
        )->slug;

        $this->assertSame('kombi-i-dostavna-vozila', $slugOf($adKombi));
        $this->assertSame('hladnjace', $slugOf($adHlad));
        $this->assertSame('kiperi', $slugOf($adKiper));
        $this->assertSame('gradski-i-prigradski-autobusi', $slugOf($adBus));
        $this->assertSame('kamioni', $slugOf($adParent));
        $this->assertSame('kombi-i-dostavna-vozila', $slugOf($trashed));

        // Reused rows keep their id; old-only rows are gone.
        $this->assertSame($kiperi, Category::where('slug', 'kiperi')->value('id'));
        $this->assertSame('kamioni', Category::find($kiperi)->parent->slug);
        $this->assertSame($autobusi, Category::where('slug', 'autobusi')->value('id'));
        foreach (['teretna-vozila', 'kombi-panel-van', 'hladnjace-mali-kombi', 'specijalizovana-teretna-vozila', 'gradski-autobus'] as $gone) {
            $this->assertDatabaseMissing('categories', ['slug' => $gone]);
        }

        $this->assertSame(24, Category::whereNotNull('parent_id')->count());
    }

    public function test_admin_made_category_survives_and_moves_to_new_parent(): void
    {
        $this->clearCategories();

        $teretna = $this->oldCategory('teretna-vozila');
        $custom  = $this->oldCategory('moja-posebna-kategorija', $teretna);
        $ad      = $this->adIn($custom);

        $this->runMigration();

        $this->assertSame('kamioni', Category::find($custom)->parent->slug);
        $this->assertSame($custom, $ad->fresh()->category_id);
    }

    public function test_migration_can_run_twice(): void
    {
        $this->runMigration();

        $this->assertSame(24, Category::whereNotNull('parent_id')->count());
        $this->assertSame(7, Category::whereNull('parent_id')->count());
    }

    public function test_renaming_a_tree_category_keeps_its_slug(): void
    {
        $kamioni = Category::where('slug', 'kamioni')->first();
        $kamioni->update(['name' => 'Kamioni i tegljači']);
        $this->assertSame('kamioni', $kamioni->fresh()->slug);

        // Hand-made categories still follow their name.
        $custom = Category::create(['name' => 'Moja kategorija']);
        $custom->update(['name' => 'Druga kategorija']);
        $this->assertSame('druga-kategorija', $custom->fresh()->slug);
    }

    // ── Legacy URL redirects ────────────────────────────────────────────

    public function test_old_parent_url_redirects(): void
    {
        $this->get('/kategorija/teretna-vozila')
            ->assertRedirect('/kategorija/kamioni')->assertStatus(301);
    }

    public function test_old_child_url_redirects_to_new_parent_and_child(): void
    {
        $this->get('/kategorija/teretna-vozila/kombi-panel-van')
            ->assertStatus(301)
            ->assertRedirect('/kategorija/kombi-i-laka-vozila/kombi-i-dostavna-vozila');
    }

    public function test_old_child_under_unchanged_parent_redirects(): void
    {
        $this->get('/kategorija/autobusi/gradski-autobus')
            ->assertRedirect('/kategorija/autobusi/gradski-i-prigradski-autobusi');
    }

    public function test_reused_slug_under_old_parent_redirects(): void
    {
        $this->get('/kategorija/specijalizovana-teretna-vozila/kiperi')
            ->assertRedirect('/kategorija/kamioni/kiperi');
    }

    public function test_old_parent_with_city_redirects_and_keeps_query(): void
    {
        $this->get('/kategorija/teretna-vozila/novi-sad?page=2')
            ->assertRedirect('/kategorija/kamioni/novi-sad?page=2');
    }

    public function test_old_child_with_city_redirects(): void
    {
        $this->get('/kategorija/teretna-vozila/hladnjace-veliki-kamioni/novi-sad')
            ->assertRedirect('/kategorija/kamioni/hladnjace/novi-sad');
    }

    public function test_new_urls_are_not_redirected(): void
    {
        $this->get('/kategorija/kamioni')->assertOk();
        $this->get('/kategorija/kamioni/kiperi')->assertOk();
        $this->get('/kategorija/autobusi')->assertOk();
        $this->get('/kategorija/kamioni/novi-sad')->assertOk();
    }

    public function test_unknown_category_is_still_404(): void
    {
        $this->get('/kategorija/ne-postoji')->assertNotFound();
    }
}
