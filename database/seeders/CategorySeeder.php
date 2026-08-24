<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Modules\Catalog\Models\Category;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Fiksi',
                'slug' => 'fiksi',
                'color' => '#6366f1',
            ],
            [
                'name' => 'Non-Fiksi',
                'slug' => 'non-fiksi',
                'color' => '#f59e0b',
            ],
            [
                'name' => 'Sains & Teknologi',
                'slug' => 'sains-teknologi',
                'color' => '#10b981',
            ],
            [
                'name' => 'Sejarah',
                'slug' => 'sejarah',
                'color' => '#ef4444',
            ],
            [
                'name' => 'Biografi',
                'slug' => 'biografi',
                'color' => '#8b5cf6',
            ],
            [
                'name' => 'Pendidikan',
                'slug' => 'pendidikan',
                'color' => '#06b6d4',
            ],
            [
                'name' => 'Filsafat',
                'slug' => 'filsafat',
                'color' => '#f97316',
            ],
            [
                'name' => 'Kesehatan',
                'slug' => 'kesehatan',
                'color' => '#84cc16',
            ],
        ];

        foreach ($categories as $category) {
            Category::firstOrCreate(['slug' => $category['slug']], $category);
        }
    }
}
