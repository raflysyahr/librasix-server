<?php

namespace Tests\Feature;

use App\Modules\Catalog\Models\Author;
use App\Modules\Catalog\Models\Book;
use App\Modules\Loan\Models\BookLoan;
use App\Modules\Loan\Models\Booking;
use App\Modules\Catalog\Models\Category;
use App\Modules\Loan\Models\LoanRequest;
use App\Modules\Catalog\Models\Publisher;
use App\Modules\User\Models\User;
use App\Modules\Loan\Models\Wishlist;
use App\Modules\Payment\Models\Wallet;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoanTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $user;
    private Book $book;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->user  = User::factory()->create(['role' => 'user', 'phone_verified' => false]);

        $author    = Author::factory()->create();
        $publisher = Publisher::factory()->create();
        $category  = Category::factory()->create();

        $this->book = Book::factory()->create([
            'author_id'       => $author->id,
            'publisher_id'    => $publisher->id,
            'category_id'     => $category->id,
            'stock'           => 5,
            'available_stock' => 5,
            'risk_level'      => 'low',
            'is_active'       => true,
        ]);
    }

    // ─── USER DASHBOARD ─────────────────────────────────────

    public function test_user_dashboard_accessible_by_authenticated_user()
    {
        $response = $this->actingAs($this->user)
            ->get(route('user.dashboard'));

        $response->assertStatus(200);
        $response->assertViewIs('user.dashboard');
        $response->assertViewHasAll(['activeLoans', 'bookings', 'stats']);
    }

    public function test_guest_cannot_access_user_dashboard()
    {
        $response = $this->get(route('user.dashboard'));
        $response->assertRedirect(route('login'));
    }

    // ─── MY LOANS ───────────────────────────────────────────

    public function test_user_can_view_my_loans_page()
    {
        $response = $this->actingAs($this->user)
            ->get(route('user.loans'));

        $response->assertStatus(200);
        $response->assertViewIs('user.loans');
    }

    // ─── REQUEST LOAN ────────────────────────────────────────

    public function test_user_can_request_loan_for_available_book()
    {
        $response = $this->actingAs($this->user)
            ->post(route('user.request-loan', $this->book));

        $response->assertRedirect();
        $this->assertDatabaseHas('loan_requests', [
            'user_id' => $this->user->id,
            'book_id' => $this->book->id,
            'status'  => 'pending',
        ]);
    }

    public function test_user_cannot_request_loan_for_high_risk_book_without_phone_verification()
    {
        $highRiskBook = Book::factory()->create([
            'author_id'       => $this->book->author_id,
            'publisher_id'    => $this->book->publisher_id,
            'category_id'     => $this->book->category_id,
            'risk_level'      => 'high',
            'available_stock' => 3,
        ]);

        $response = $this->actingAs($this->user) // phone_verified = false
            ->post(route('user.request-loan', $highRiskBook));

        $response->assertRedirect(route('user.phone-verify'));
        $response->assertSessionHas('error');
    }

    public function test_user_with_phone_verified_can_request_high_risk_book()
    {
        $verifiedUser = User::factory()->create([
            'role'           => 'user',
            'phone_verified' => true,
        ]);

        $highRiskBook = Book::factory()->create([
            'author_id'       => $this->book->author_id,
            'publisher_id'    => $this->book->publisher_id,
            'category_id'     => $this->book->category_id,
            'risk_level'      => 'high',
            'available_stock' => 2,
        ]);

        $response = $this->actingAs($verifiedUser)
            ->post(route('user.request-loan', $highRiskBook));

        $response->assertRedirect();
        $this->assertFalse($response->isRedirect(route('user.phone-verify')));
    }

    public function test_guest_cannot_request_loan()
    {
        $response = $this->post(route('user.request-loan', $this->book));
        $response->assertRedirect(route('login'));
    }

    // ─── EXTEND LOAN ─────────────────────────────────────────

    public function test_user_can_extend_loan_when_eligible()
    {
        $loan = BookLoan::factory()->create([
            'user_id'     => $this->user->id,
            'book_id'     => $this->book->id,
            'status'      => 'active',
            'due_date'    => Carbon::tomorrow(),
            'is_extended' => false,
        ]);

        $response = $this->actingAs($this->user)
            ->put(route('user.loan.extend', $loan));

        $response->assertRedirect();
        $this->assertDatabaseHas('book_loans', [
            'id'          => $loan->id,
            'is_extended' => true,
        ]);
    }

    public function test_user_cannot_extend_loan_that_is_returned()
    {
        $loan = BookLoan::factory()->create([
            'user_id' => $this->user->id,
            'book_id' => $this->book->id,
            'status'  => 'returned',
        ]);

        $response = $this->actingAs($this->user)
            ->put(route('user.loan.extend', $loan));

        $response->assertSessionHas('error');
    }

    public function test_user_cannot_extend_another_users_loan()
    {
        $otherUser = User::factory()->create(['role' => 'user']);
        $loan = BookLoan::factory()->create([
            'user_id' => $otherUser->id,
            'book_id' => $this->book->id,
            'status'  => 'active',
        ]);

        $response = $this->actingAs($this->user)
            ->put(route('user.loan.extend', $loan));

        $response->assertSessionHas('error');
    }

    // ─── APPROVE LOAN (Admin) ────────────────────────────────

    public function test_admin_can_approve_loan_request()
    {
        $loanRequest = LoanRequest::factory()->create([
            'user_id' => $this->user->id,
            'book_id' => $this->book->id,
            'status'  => 'pending',
        ]);

        $response = $this->actingAs($this->admin)
            ->post(route('admin.loan-requests.approve', $loanRequest), [
                'loan_duration_days' => 7,
            ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('loan_requests', [
            'id'     => $loanRequest->id,
            'status' => 'approved',
        ]);
        $this->assertDatabaseHas('book_loans', [
            'user_id' => $this->user->id,
            'book_id' => $this->book->id,
        ]);
    }

    public function test_admin_can_reject_loan_request()
    {
        $loanRequest = LoanRequest::factory()->create([
            'user_id' => $this->user->id,
            'book_id' => $this->book->id,
            'status'  => 'pending',
        ]);

        $response = $this->actingAs($this->admin)
            ->post(route('admin.loan-requests.reject', $loanRequest));

        $response->assertRedirect();
        $this->assertDatabaseHas('loan_requests', [
            'id'     => $loanRequest->id,
            'status' => 'rejected',
        ]);
    }

    public function test_non_admin_cannot_approve_loan()
    {
        $loanRequest = LoanRequest::factory()->create([
            'user_id' => $this->user->id,
            'book_id' => $this->book->id,
            'status'  => 'pending',
        ]);

        $response = $this->actingAs($this->user)
            ->post(route('admin.loan-requests.approve', $loanRequest));

        $response->assertStatus(403);
    }

    // ─── RETURN BOOK (Admin) ─────────────────────────────────

    public function test_admin_can_return_book()
    {
        $loan = BookLoan::factory()->create([
            'user_id'   => $this->user->id,
            'book_id'   => $this->book->id,
            'status'    => 'active',
            'due_date'  => Carbon::today(),
            'fine_paid' => false,
        ]);

        $response = $this->actingAs($this->admin)
            ->post(route('admin.loans.return', $loan));

        $response->assertRedirect();
        $this->assertDatabaseHas('book_loans', [
            'id'     => $loan->id,
            'status' => 'returned',
        ]);
    }

    // ─── PAY FINE (Admin) ────────────────────────────────────

    public function test_admin_can_mark_fine_as_paid()
    {
        $loan = BookLoan::factory()->create([
            'user_id'     => $this->user->id,
            'book_id'     => $this->book->id,
            'status'      => 'returned',
            'fine_amount' => 5000,
            'fine_paid'   => false,
        ]);

        // FIX: denda dibayar dari saldo OWNER loan ($this->user), bukan admin.
        // User::created event otomatis buat wallet (balance 0) utk user.
        Wallet::where('user_id', $this->user->id)->first()->update(['balance' => 10000]);

        $response = $this->actingAs($this->admin)
            ->post(route('admin.loans.pay-fine', $loan));

        $response->assertRedirect();
        $this->assertDatabaseHas('book_loans', [
            'id'        => $loan->id,
            'fine_paid' => true,
        ]);
    }

    // ─── BOOKMARK ────────────────────────────────────────────

    public function test_user_can_update_bookmark()
    {
        $loan = BookLoan::factory()->create([
            'user_id'     => $this->user->id,
            'book_id'     => $this->book->id,
            'status'      => 'active',
            'total_pages' => 300,
        ]);

        $response = $this->actingAs($this->user)
            ->putJson(route('user.loan.bookmark', $loan), [
                'current_page' => 50,
                'notes'        => 'Sampai sini dulu',
            ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);
        $this->assertDatabaseHas('book_loans', [
            'id'           => $loan->id,
            'current_page' => 50,
        ]);
    }

    public function test_user_cannot_update_bookmark_of_returned_loan()
    {
        $loan = BookLoan::factory()->create([
            'user_id'     => $this->user->id,
            'book_id'     => $this->book->id,
            'status'      => 'returned',
            'total_pages' => 300,
        ]);

        $response = $this->actingAs($this->user)
            ->putJson(route('user.loan.bookmark', $loan), ['current_page' => 50]);

        $response->assertStatus(400);
    }

    // ─── WISHLIST ────────────────────────────────────────────

    public function test_user_can_add_book_to_wishlist()
    {
        $response = $this->actingAs($this->user)
            ->post(route('user.wishlist.add', $this->book));

        $response->assertRedirect();
        $this->assertDatabaseHas('wishlists', [
            'user_id' => $this->user->id,
            'book_id' => $this->book->id,
        ]);
    }

    public function test_user_cannot_add_same_book_to_wishlist_twice()
    {
        Wishlist::factory()->create([
            'user_id' => $this->user->id,
            'book_id' => $this->book->id,
        ]);

        $response = $this->actingAs($this->user)
            ->post(route('user.wishlist.add', $this->book));

        $response->assertSessionHas('error');
    }

    public function test_user_can_remove_book_from_wishlist()
    {
        $wishlist = Wishlist::factory()->create([
            'user_id' => $this->user->id,
            'book_id' => $this->book->id,
        ]);

        $response = $this->actingAs($this->user)
            ->delete(route('user.wishlist.remove', $wishlist));

        $response->assertRedirect();
        $this->assertDatabaseMissing('wishlists', ['id' => $wishlist->id]);
    }

    public function test_user_cannot_remove_another_users_wishlist()
    {
        $otherUser = User::factory()->create(['role' => 'user']);
        $wishlist = Wishlist::factory()->create([
            'user_id' => $otherUser->id,
            'book_id' => $this->book->id,
        ]);

        $response = $this->actingAs($this->user)
            ->delete(route('user.wishlist.remove', $wishlist));

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('wishlists', ['id' => $wishlist->id]);
    }

    // ─── MY BOOKINGS ─────────────────────────────────────────

    public function test_user_can_view_my_bookings_page()
    {
        $response = $this->actingAs($this->user)
            ->get(route('user.bookings'));

        $response->assertStatus(200);
        $response->assertViewIs('user.bookings');
    }
}
