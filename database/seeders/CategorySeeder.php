<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Support\CategoryTree;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class CategorySeeder extends Seeder
{
    public function run()
    {
        Schema::disableForeignKeyConstraints();
        Category::query()->forceDelete();
        Schema::enableForeignKeyConstraints();

        // Slugs come from CategoryTree (not from the names) so they match the
        // production categories and the legacy URL redirects.
        Category::withoutEvents(function () {
            foreach (CategoryTree::TREE as $parentSlug => [$parentName, $children]) {
                $parent = Category::create(['name' => $parentName, 'slug' => $parentSlug]);

                foreach ($children as $childSlug => $childName) {
                    Category::create(['name' => $childName, 'slug' => $childSlug, 'parent_id' => $parent->id]);
                }
            }
        });
    }
}
