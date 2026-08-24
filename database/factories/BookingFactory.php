<?php

namespace Database\Factories;

use App\Modules\Catalog\Models\Book;
use App\Modules\User\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;

class BookingFactory extends Factory
{
    protected $model = \App\Modules\Loan\Models\Booking::class;

    public function definition(): array
    {
        return [
            'user_id'      => User::factory(),
            'book_id'      => Book::factory(),
            'status'       => 'waiting',
            'expires_at'   => null,
            'activated_at' => null,
        ];
    }

    public function active(): static
    {
        return $this->state([
            'status'       => 'active',
            'activated_at' => now(),
            'expires_at'   => Carbon::now()->addHour(),
        ]);
    }

    public function expired(): static
    {
        return $this->state([
            'status'       => 'expired',
            'activated_at' => Carbon::now()->subHours(2),
            'expires_at'   => Carbon::now()->subHour(),
        ]);
    }

    public function completed(): static
    {
        return $this->state(['status' => 'completed']);
    }
}
