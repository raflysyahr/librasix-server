<?php

namespace Tests\Unit;

use App\Modules\Catalog\Models\Author;
use App\Modules\Catalog\Models\Book;
use App\Modules\Loan\Models\BookLoan;
use App\Modules\Loan\Models\Booking;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Publisher;
use App\Modules\User\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModelTest extends TestCase
{
    use RefreshDatabase;

    private function makeBook(array $attrs = []): Book
    {
        return Book::factory()->create(array_merge([
            'author_id'    => Author::factory()->create()->id,
            'publisher_id' => Publisher::factory()->create()->id,
            'category_id'  => Category::factory()->create()->id,
        ], $attrs));
    }

    // ─── BOOK MODEL ──────────────────────────────────────────

    public function test_book_risk_label_returns_correct_label()
    {
        $book = $this->makeBook(['risk_level' => 'high']);
        $this->assertEquals('Langka', $book->risk_label);

        $book2 = $this->makeBook(['risk_level' => 'medium']);
        $this->assertEquals('Terbatas', $book2->risk_label);

        $book3 = $this->makeBook(['risk_level' => 'low']);
        $this->assertEquals('Umum', $book3->risk_label);
    }

    public function test_book_risk_color_returns_correct_color()
    {
        $this->assertEquals('red',    $this->makeBook(['risk_level' => 'high'])->risk_color);
        $this->assertEquals('orange', $this->makeBook(['risk_level' => 'medium'])->risk_color);
        $this->assertEquals('green',  $this->makeBook(['risk_level' => 'low'])->risk_color);
    }

    public function test_book_max_loan_returns_correct_value()
    {
        $this->assertEquals(1, $this->makeBook(['risk_level' => 'high'])->max_loan);
        $this->assertEquals(2, $this->makeBook(['risk_level' => 'medium'])->max_loan);
        $this->assertEquals(5, $this->makeBook(['risk_level' => 'low'])->max_loan);
    }

    public function test_book_fine_multiplier_returns_correct_value()
    {
        $this->assertEquals(3, $this->makeBook(['risk_level' => 'high'])->fine_multiplier);
        $this->assertEquals(2, $this->makeBook(['risk_level' => 'medium'])->fine_multiplier);
        $this->assertEquals(1, $this->makeBook(['risk_level' => 'low'])->fine_multiplier);
    }

    public function test_book_is_available_returns_true_when_stock_positive()
    {
        $book = $this->makeBook(['available_stock' => 3]);
        $this->assertTrue($book->isAvailable());
    }

    public function test_book_is_available_returns_false_when_stock_zero()
    {
        $book = $this->makeBook(['available_stock' => 0]);
        $this->assertFalse($book->isAvailable());
    }

    public function test_book_requires_deposit_only_for_high_risk()
    {
        $this->assertTrue($this->makeBook(['risk_level' => 'high'])->requiresDeposit());
        $this->assertFalse($this->makeBook(['risk_level' => 'medium'])->requiresDeposit());
        $this->assertFalse($this->makeBook(['risk_level' => 'low'])->requiresDeposit());
    }

    public function test_book_has_ebook_returns_true_when_file_set()
    {
        $book = $this->makeBook(['ebook_file' => 'ebooks/test.pdf']);
        $this->assertTrue($book->hasEbook());
    }

    public function test_book_has_ebook_returns_false_when_no_file()
    {
        $book = $this->makeBook(['ebook_file' => null]);
        $this->assertFalse($book->hasEbook());
    }

    // ─── BOOK LOAN MODEL ─────────────────────────────────────

    public function test_book_loan_days_overdue_zero_when_not_late()
    {
        $book = $this->makeBook();
        $user = User::factory()->create();

        $loan = BookLoan::factory()->create([
            'book_id'  => $book->id,
            'user_id'  => $user->id,
            'due_date' => Carbon::tomorrow(),
            'status'   => 'active',
        ]);

        $this->assertEquals(0, $loan->days_overdue);
    }

    public function test_book_loan_days_remaining_correct()
    {
        $book = $this->makeBook();
        $user = User::factory()->create();

        $loan = BookLoan::factory()->create([
            'book_id'  => $book->id,
            'user_id'  => $user->id,
            'due_date' => Carbon::now()->addDays(5),
            'status'   => 'active',
        ]);

        $this->assertGreaterThanOrEqual(4, $loan->days_remaining);
        $this->assertLessThanOrEqual(5, $loan->days_remaining);
    }

    public function test_book_loan_progress_percent()
    {
        $book = $this->makeBook();
        $user = User::factory()->create();

        $loan = BookLoan::factory()->create([
            'book_id'      => $book->id,
            'user_id'      => $user->id,
            'total_pages'  => 100,
            'current_page' => 25,
        ]);

        $this->assertEquals(25, $loan->progress_percent);
    }

    public function test_book_loan_progress_percent_zero_when_no_pages()
    {
        $book = $this->makeBook();
        $user = User::factory()->create();

        $loan = BookLoan::factory()->create([
            'book_id'     => $book->id,
            'user_id'     => $user->id,
            'total_pages' => 0,
        ]);

        $this->assertEquals(0, $loan->progress_percent);
    }

    public function test_book_loan_can_extend_returns_false_for_returned_loan()
    {
        $book = $this->makeBook();
        $user = User::factory()->create();

        $loan = BookLoan::factory()->create([
            'book_id'  => $book->id,
            'user_id'  => $user->id,
            'status'   => 'returned',
            'due_date' => Carbon::tomorrow(),
        ]);

        $this->assertFalse($loan->canExtend());
    }

    public function test_book_loan_generate_code_format()
    {
        $code = BookLoan::generateCode();
        $this->assertStringStartsWith('LN-', $code);
    }

    public function test_book_loan_has_deposit_false_when_none()
    {
        $book = $this->makeBook();
        $user = User::factory()->create();

        $loan = BookLoan::factory()->create([
            'book_id'        => $book->id,
            'user_id'        => $user->id,
            'deposit_status' => 'none',
        ]);

        $this->assertFalse($loan->hasDeposit());
    }

    public function test_book_loan_refund_deposit_fails_when_not_paid()
    {
        $book = $this->makeBook();
        $user = User::factory()->create();

        $loan = BookLoan::factory()->create([
            'book_id'        => $book->id,
            'user_id'        => $user->id,
            'deposit_status' => 'pending',
        ]);

        $this->assertFalse($loan->refundDeposit());
    }

    // ─── USER MODEL ──────────────────────────────────────────

    public function test_user_is_admin_returns_correct_value()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user  = User::factory()->create(['role' => 'user']);

        $this->assertTrue($admin->isAdmin());
        $this->assertFalse($user->isAdmin());
    }

    public function test_user_is_phone_verified()
    {
        $verified   = User::factory()->create(['phone_verified' => true]);
        $unverified = User::factory()->create(['phone_verified' => false]);

        $this->assertTrue($verified->isPhoneVerified());
        $this->assertFalse($unverified->isPhoneVerified());
    }

    public function test_user_cannot_verify_phone_if_already_verified()
    {
        $user = User::factory()->create([
            'phone_verified'         => true,
            'phone_verify_code'      => '123456',
            'phone_verify_expires_at' => Carbon::now()->addMinutes(5),
        ]);

        $this->assertFalse($user->canVerifyPhone());
    }

    public function test_user_cannot_verify_phone_if_code_expired()
    {
        $user = User::factory()->create([
            'phone_verified'          => false,
            'phone_verify_code'       => '123456',
            'phone_verify_expires_at' => Carbon::now()->subMinutes(5),
        ]);

        $this->assertFalse($user->canVerifyPhone());
    }

    public function test_user_verify_phone_with_correct_code()
    {
        $user = User::factory()->create([
            'phone_verified'          => false,
            'phone_verify_code'       => 'ABC123',
            'phone_verify_expires_at' => Carbon::now()->addMinutes(5),
        ]);

        $result = $user->verifyPhone('abc123'); // case insensitive
        $this->assertTrue($result);
        $this->assertTrue($user->fresh()->phone_verified);
    }

    public function test_user_verify_phone_with_wrong_code_returns_false()
    {
        $user = User::factory()->create([
            'phone_verified'          => false,
            'phone_verify_code'       => 'ABC123',
            'phone_verify_expires_at' => Carbon::now()->addMinutes(5),
        ]);

        $result = $user->verifyPhone('WRONG1');
        $this->assertFalse($result);
    }

    public function test_is_temporary_phone_detects_known_prefix()
    {
        // Axis prefix 62811
        $this->assertTrue(User::isTemporaryPhone('628119999999'));
    }

    // ─── BOOKING MODEL ───────────────────────────────────────

    public function test_booking_is_expired_when_active_and_past_expires()
    {
        $user = User::factory()->create();
        $book = $this->makeBook();

        $booking = Booking::factory()->create([
            'user_id'    => $user->id,
            'book_id'    => $book->id,
            'status'     => 'active',
            'expires_at' => Carbon::now()->subHour(),
        ]);

        $this->assertTrue($booking->isExpired());
    }

    public function test_booking_is_active_when_not_expired()
    {
        $user = User::factory()->create();
        $book = $this->makeBook();

        $booking = Booking::factory()->create([
            'user_id'    => $user->id,
            'book_id'    => $book->id,
            'status'     => 'active',
            'expires_at' => Carbon::now()->addHour(),
        ]);

        $this->assertTrue($booking->isActive());
        $this->assertFalse($booking->isExpired());
    }

    public function test_booking_is_waiting()
    {
        $user = User::factory()->create();
        $book = $this->makeBook();

        $booking = Booking::factory()->create([
            'user_id' => $user->id,
            'book_id' => $book->id,
            'status'  => 'waiting',
        ]);

        $this->assertTrue($booking->isWaiting());
    }

    public function test_booking_can_user_borrow_when_stock_available_and_no_queue()
    {
        $user = User::factory()->create();
        $book = $this->makeBook(['available_stock' => 3]);

        $result = Booking::canUserBorrow($user->id, $book->id, $book);
        $this->assertTrue($result);
    }

    public function test_booking_cannot_borrow_when_stock_zero()
    {
        $user = User::factory()->create();
        $book = $this->makeBook(['available_stock' => 0]);

        $result = Booking::canUserBorrow($user->id, $book->id, $book);
        $this->assertFalse($result);
    }
}
