<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use App\Modules\Catalog\Models\Book;
use App\Modules\Catalog\Models\Author;
use App\Modules\Catalog\Models\Publisher;
use App\Modules\Catalog\Models\Category;

class BookSeeder extends Seeder
{
    public function run(): void
    {
        $authorIds = Author::pluck('id', 'name')->toArray();
        $publisherIds = Publisher::pluck('id', 'name')->toArray();
        $categoryIds = Category::pluck('id', 'name')->toArray();

        $books = [
            [
                'isbn' => '9782384485239',
                'title' => 'Laskar Pelangi',
                'slug' => 'laskar-pelangi',
                'author_name' => 'Andrea Hirata',
                'publisher_name' => 'Unknown Publisher',
                'category_name' => 'Fiksi',
                'publish_year' => 2000,
                'total_pages' => 200,
                'cover' => 'https://m.media-amazon.com/images/S/compressed.photo.goodreads.com/books/1489732961i/1362193.jpg',
                'stock' => 1,
                'available_stock' => 1,
                'synopsis' => 'Novel karya Andrea Hirata berjudul Laskar Pelangi.',
            ],
            [
                'isbn' => '9784787773951',
                'title' => 'Perahu Kertas',
                'slug' => 'perahu-kertas',
                'author_name' => 'Dee Lestari',
                'publisher_name' => 'Unknown Publisher',
                'category_name' => 'Fiksi',
                'publish_year' => 2000,
                'total_pages' => 200,
                'cover' => 'https://m.media-amazon.com/images/S/compressed.photo.goodreads.com/books/1356225544i/6765740.jpg',
                'stock' => 1,
                'available_stock' => 1,
                'synopsis' => 'Novel karya Dee Lestari berjudul Perahu Kertas.',
            ],
            [
                'isbn' => '9785631406599',
                'title' => 'Ronggeng Dukuh Paruk',
                'slug' => 'ronggeng-dukuh-paruk',
                'author_name' => 'Ahmad Tohari',
                'publisher_name' => 'Unknown Publisher',
                'category_name' => 'Fiksi',
                'publish_year' => 2000,
                'total_pages' => 200,
                'cover' => 'https://m.media-amazon.com/images/S/compressed.photo.goodreads.com/books/1464425991i/1334844.jpg',
                'stock' => 1,
                'available_stock' => 1,
                'synopsis' => 'Novel karya Ahmad Tohari berjudul Ronggeng Dukuh Paruk.',
            ],
            [
                'isbn' => '9783679118603',
                'title' => 'Catatan Seorang Demonstran',
                'slug' => 'catatan-seorang-demonstran',
                'author_name' => 'Soe Hok Gie',
                'publisher_name' => 'Unknown Publisher',
                'category_name' => 'Fiksi',
                'publish_year' => 2000,
                'total_pages' => 200,
                'cover' => 'https://m.media-amazon.com/images/S/compressed.photo.goodreads.com/books/1416554142i/1488085.jpg',
                'stock' => 1,
                'available_stock' => 1,
                'synopsis' => 'Novel karya Soe Hok Gie berjudul Catatan Seorang Demonstran.',
            ],
            [
                'isbn' => '9782756052304',
                'title' => 'Ayat-ayat Cinta (Ayat-ayat Cinta, #1)',
                'slug' => 'ayat-ayat-cinta-ayat-ayat-cinta-1',
                'author_name' => 'Habiburrahman El-Shirazy',
                'publisher_name' => 'Unknown Publisher',
                'category_name' => 'Fiksi',
                'publish_year' => 2000,
                'total_pages' => 200,
                'cover' => 'https://m.media-amazon.com/images/S/compressed.photo.goodreads.com/books/1356591084i/1378894.jpg',
                'stock' => 1,
                'available_stock' => 1,
                'synopsis' => 'Novel karya Habiburrahman El-Shirazy berjudul Ayat-ayat Cinta (Ayat-ayat Cinta, #1).',
            ],
            [
                'isbn' => '9782972540753',
                'title' => 'Sang Pemimpi',
                'slug' => 'sang-pemimpi',
                'author_name' => 'Andrea Hirata',
                'publisher_name' => 'Unknown Publisher',
                'category_name' => 'Fiksi',
                'publish_year' => 2000,
                'total_pages' => 200,
                'cover' => 'https://m.media-amazon.com/images/S/compressed.photo.goodreads.com/books/1489733383i/1407874.jpg',
                'stock' => 1,
                'available_stock' => 1,
                'synopsis' => 'Novel karya Andrea Hirata berjudul Sang Pemimpi.',
            ],
            [
                'isbn' => '9785518219281',
                'title' => 'Negeri 5 Menara',
                'slug' => 'negeri-5-menara',
                'author_name' => 'Ahmad Fuadi',
                'publisher_name' => 'Unknown Publisher',
                'category_name' => 'Fiksi',
                'publish_year' => 2000,
                'total_pages' => 200,
                'cover' => 'https://m.media-amazon.com/images/S/compressed.photo.goodreads.com/books/1249749162i/6688121.jpg',
                'stock' => 1,
                'available_stock' => 1,
                'synopsis' => 'Novel karya Ahmad Fuadi berjudul Negeri 5 Menara.',
            ],
            [
                'isbn' => '9787876778059',
                'title' => 'Habibie & Ainun',
                'slug' => 'habibie-ainun',
                'author_name' => 'Bacharuddin Jusuf Habibie',
                'publisher_name' => 'Unknown Publisher',
                'category_name' => 'Fiksi',
                'publish_year' => 2000,
                'total_pages' => 200,
                'cover' => 'https://m.media-amazon.com/images/S/compressed.photo.goodreads.com/books/1304350646i/9823976.jpg',
                'stock' => 1,
                'available_stock' => 1,
                'synopsis' => 'Novel karya Bacharuddin Jusuf Habibie berjudul Habibie & Ainun.',
            ],
            [
                'isbn' => '9789036608565',
                'title' => 'Ca-bau-kan: Hanya sebuah dosa',
                'slug' => 'ca-bau-kan-hanya-sebuah-dosa',
                'author_name' => 'Remy Sylado',
                'publisher_name' => 'Unknown Publisher',
                'category_name' => 'Fiksi',
                'publish_year' => 2000,
                'total_pages' => 200,
                'cover' => 'https://m.media-amazon.com/images/S/compressed.photo.goodreads.com/books/1581518812i/1096114.jpg',
                'stock' => 1,
                'available_stock' => 1,
                'synopsis' => 'Novel karya Remy Sylado berjudul Ca-bau-kan: Hanya sebuah dosa.',
            ],
            [
                'isbn' => '9786549550039',
                'title' => 'The Raid',
                'slug' => 'the-raid',
                'author_name' => 'John G. Reinhart',
                'publisher_name' => 'Unknown Publisher',
                'category_name' => 'Fiksi',
                'publish_year' => 2000,
                'total_pages' => 200,
                'cover' => 'https://m.media-amazon.com/images/S/compressed.photo.goodreads.com/books/1334296692i/13599927.jpg',
                'stock' => 1,
                'available_stock' => 1,
                'synopsis' => 'Novel karya John G. Reinhart berjudul The Raid.',
            ],
        ];

        foreach ($books as $book) {
            $authorId = $authorIds[$book['author_name']] ?? null;
            $publisherId = $publisherIds[$book['publisher_name']] ?? null;
            $categoryId = $categoryIds[$book['category_name']] ?? null;

            if (! $authorId || ! $publisherId || ! $categoryId) {
                continue;
            }

            Book::updateOrCreate(
                [
                    'title' => $book['title'],
                    'author_id' => $authorId,
                ],
                [
                    'isbn' => $book['isbn'],
                    'slug' => Str::slug($book['slug']),
                    'publisher_id' => $publisherId,
                    'category_id' => $categoryId,
                    'publish_year' => $book['publish_year'],
                    'total_pages' => $book['total_pages'],
                    'cover' => $book['cover'],
                    'stock' => $book['stock'],
                    'available_stock' => $book['available_stock'],
                    'synopsis' => $book['synopsis'],
                ]
            );
        }
    }
}
