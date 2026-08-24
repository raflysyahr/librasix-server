<?php

namespace Database\Factories;

use App\Modules\Catalog\Models\Book;
use App\Modules\User\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class WishlistFactory extends Factory
{
    protected $model = \App\Modules\Loan\Models\Wishlist::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'book_id' => Book::factory(),
        ];
    }
}
