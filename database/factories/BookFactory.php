<?php

namespace Database\Factories;

use App\Modules\Catalog\Models\Author;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Publisher;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class BookFactory extends Factory
{
    protected $model = \App\Modules\Catalog\Models\Book::class;

    public function definition(): array
    {
        $title = $this->faker->sentence(3);
        $stock = $this->faker->numberBetween(1, 10);

        return [
            'isbn'              => $this->faker->isbn13(),
            'title'             => $title,
            'slug'              => Str::slug($title) . '-' . time() . rand(1, 9999),
            'author_id'         => Author::factory(),
            'publisher_id'      => Publisher::factory(),
            'category_id'       => Category::factory(),
            'publish_year'      => $this->faker->year(),
            'total_pages'       => $this->faker->numberBetween(100, 600),
            'language'          => 'Indonesia',
            'cover'             => 'images/default-cover.png',
            'ebook_file'        => null,
            'ebook_pages'       => null,
            'synopsis'          => $this->faker->paragraph(),
            'stock'             => $stock,
            'available_stock'   => $stock,
            'late_fee_per_day'  => 1000,
            'is_active'         => true,
            'is_featured'       => false,
            'edition'           => '1',
            'weight'            => $this->faker->randomFloat(2, 0.1, 2.0),
            'width'             => $this->faker->randomFloat(1, 10, 25),
            'length'            => $this->faker->randomFloat(1, 15, 30),
            'shelf_location'    => strtoupper($this->faker->bothify('??-###')),
            'risk_level'        => 'low',
            'replacement_price' => 50000,
        ];
    }

    public function highRisk(): static
    {
        return $this->state(['risk_level' => 'high']);
    }

    public function mediumRisk(): static
    {
        return $this->state(['risk_level' => 'medium']);
    }

    public function outOfStock(): static
    {
        return $this->state(['available_stock' => 0]);
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }

    public function withEbook(): static
    {
        return $this->state(['ebook_file' => 'ebooks/sample.pdf', 'ebook_pages' => 200]);
    }
}
