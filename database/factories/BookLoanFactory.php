<?php

namespace Database\Factories;

use App\Modules\Catalog\Models\Book;
use App\Modules\Loan\Models\BookLoan;
use App\Modules\User\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;

class BookLoanFactory extends Factory
{
    protected $model = \App\Modules\Loan\Models\BookLoan::class;

    public function definition(): array
    {
        $loanDate = Carbon::now()->subDays(rand(1, 10));
        $dueDate  = $loanDate->copy()->addDays(7);

        return [
            'loan_code'         => BookLoan::generateCode(),
            'user_id'           => User::factory(),
            'book_id'           => Book::factory(),
            'loan_date'         => $loanDate->toDateString(),
            'due_date'          => $dueDate->toDateString(),
            'return_date'       => null,
            'status'            => 'active',
            'fine_amount'       => 0,
            'fine_paid'         => false,
            'notes'             => null,
            'loan_duration_days'=> 7,
            'current_page'      => 0,
            'total_pages'       =>  $this->faker->numberBetween(100, 500),
            'bookmark_notes'    => null,
            'last_read_at'      => null,
            'is_extended'       => false,
            'extended_at'       => null,
            'deposit_amount'    => 0,
            'deposit_status'    => 'none',
            'deposit_paid_at'   => null,
            'deposit_refunded_at' => null,
        ];
    }

    public function returned(): static
    {
        return $this->state([
            'status'      => 'returned',
            'return_date' => Carbon::now()->toDateString(),
        ]);
    }

    public function overdue(): static
    {
        return $this->state([
            'status'   => 'overdue',
            'due_date' => Carbon::now()->subDays(3)->toDateString(),
        ]);
    }

    public function withFine(int $amount = 5000): static
    {
        return $this->state([
            'fine_amount' => $amount,
            'fine_paid'   => false,
        ]);
    }

    public function withDeposit(int $amount = 50000): static
    {
        return $this->state([
            'deposit_amount' => $amount,
            'deposit_status' => 'pending',
        ]);
    }
}
