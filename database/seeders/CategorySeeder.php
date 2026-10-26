<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class CategorySeeder extends Seeder
{
    /**
     * Seed the category tree from the bundled demo catalog.
     */
    public function run(): void
    {
        $catalog = json_decode(File::get(database_path('seeders/data/catalog.json')), true);

        foreach ($catalog['categories'] as $root) {
            $parent = Category::updateOrCreate(['slug' => $root['slug']], [
                'name' => $root['name'],
                'image' => $root['image'] ? preg_replace('/\.\w+$/', '.jpg', $root['image']) : null,
                'sort_order' => $root['sort'],
                'parent_id' => null,
            ]);

            foreach ($root['children'] as $position => $child) {
                Category::updateOrCreate(['slug' => $child['slug']], [
                    'name' => $child['name'],
                    'sort_order' => $position,
                    'parent_id' => $parent->id,
                ]);
            }
        }
    }
}
