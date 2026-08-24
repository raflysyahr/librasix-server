<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Modules\Catalog\Models\Publisher;

class PublisherSeeder extends Seeder
{
    public function run(): void
    {
        $publishers = [
            [
                'name' => 'Unknown Publisher',
                'city' => null,
            ],
        ];

        foreach ($publishers as $publisher) {
            Publisher::updateOrCreate(['name' => $publisher['name']], $publisher);
        }
    }
}
