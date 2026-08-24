<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Modules\Catalog\Models\Author;

class AuthorSeeder extends Seeder
{
    public function run(): void
    {
        $authors = [
            [
                'name' => 'Andrea Hirata',
                'bio' => null,
            ],
            [
                'name' => 'Dee Lestari',
                'bio' => null,
            ],
            [
                'name' => 'Ahmad Tohari',
                'bio' => null,
            ],
            [
                'name' => 'Soe Hok Gie',
                'bio' => null,
            ],
            [
                'name' => 'Habiburrahman El-Shirazy',
                'bio' => null,
            ],
            [
                'name' => 'Ahmad Fuadi',
                'bio' => null,
            ],
            [
                'name' => 'Bacharuddin Jusuf Habibie',
                'bio' => null,
            ],
            [
                'name' => 'Remy Sylado',
                'bio' => null,
            ],
            [
                'name' => 'John G. Reinhart',
                'bio' => null,
            ],
        ];

        foreach ($authors as $author) {
            Author::updateOrCreate(['name' => $author['name']], $author);
        }
    }
}
