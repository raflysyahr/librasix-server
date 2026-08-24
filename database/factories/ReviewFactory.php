<?php

namespace Database\Factories;

use App\Modules\Catalog\Models\Book;
use App\Modules\User\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ReviewFactory extends Factory
{
    protected $model = \App\Modules\Review\Models\Review::class;

    public function definition(): array
    {
        return [
            'user_id'    => User::factory(),
            'book_id'    => Book::factory(),
            'rating'     => $this->faker->numberBetween(1, 5),
            'review'     => $this->faker->paragraph(),
            'is_flagged' => false,
        ];
    }

    public function flagged(): static
    {
        return $this->state(['is_flagged' => true]);
    }
}
