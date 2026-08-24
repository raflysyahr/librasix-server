<?php

namespace Tests\Feature;

use App\Modules\Catalog\Models\Author;
use App\Modules\Catalog\Models\Book;
use App\Modules\Loan\Models\BookLoan;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Publisher;
use App\Modules\Review\Models\Review;
use App\Modules\User\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $user;
    private Book $book;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->user  = User::factory()->create(['role' => 'user']);

        $this->book = Book::factory()->create([
            'author_id'    => Author::factory()->create()->id,
            'publisher_id' => Publisher::factory()->create()->id,
            'category_id'  => Category::factory()->create()->id,
        ]);
    }

    // ─── STORE REVIEW ────────────────────────────────────────

    public function test_user_can_submit_review_after_returning_book()
    {
        BookLoan::factory()->create([
            'user_id' => $this->user->id,
            'book_id' => $this->book->id,
            'status'  => 'returned',
        ]);

        $response = $this->actingAs($this->user)
            ->post(route('user.reviews.store', $this->book), [
                'rating' => 4,
                'review' => 'Buku yang sangat bagus!',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('reviews', [
            'user_id' => $this->user->id,
            'book_id' => $this->book->id,
            'rating'  => 4,
        ]);
    }

    public function test_user_cannot_review_book_they_havent_returned()
    {
        // Tidak ada BookLoan dengan status returned
        $response = $this->actingAs($this->user)
            ->post(route('user.reviews.store', $this->book), [
                'rating' => 5,
                'review' => 'Bagus sekali',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $this->assertDatabaseMissing('reviews', [
            'user_id' => $this->user->id,
            'book_id' => $this->book->id,
        ]);
    }

    public function test_user_cannot_submit_duplicate_review()
    {
        BookLoan::factory()->create([
            'user_id' => $this->user->id,
            'book_id' => $this->book->id,
            'status'  => 'returned',
        ]);

        // Review pertama
        Review::factory()->create([
            'user_id' => $this->user->id,
            'book_id' => $this->book->id,
        ]);

        // Coba review kedua
        $response = $this->actingAs($this->user)
            ->post(route('user.reviews.store', $this->book), [
                'rating' => 3,
                'review' => 'Review duplikat',
            ]);

        $response->assertSessionHas('error');
        $this->assertCount(1, Review::where('user_id', $this->user->id)
            ->where('book_id', $this->book->id)->get());
    }

    public function test_review_requires_valid_rating()
    {
        BookLoan::factory()->create([
            'user_id' => $this->user->id,
            'book_id' => $this->book->id,
            'status'  => 'returned',
        ]);

        $response = $this->actingAs($this->user)
            ->post(route('user.reviews.store', $this->book), [
                'rating' => 6, // invalid: max 5
                'review' => 'Test',
            ]);

        $response->assertSessionHasErrors('rating');
    }

    public function test_guest_cannot_submit_review()
    {
        $response = $this->post(route('user.reviews.store', $this->book), [
            'rating' => 4,
        ]);

        $response->assertRedirect(route('login'));
    }

    // ─── UPDATE REVIEW ───────────────────────────────────────

    public function test_user_can_update_own_review()
    {
        $review = Review::factory()->create([
            'user_id' => $this->user->id,
            'book_id' => $this->book->id,
            'rating'  => 3,
        ]);

        $response = $this->actingAs($this->user)
            ->put(route('user.reviews.update', $review), [
                'rating' => 5,
                'review' => 'Setelah baca ulang, ternyata sangat bagus!',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('reviews', [
            'id'     => $review->id,
            'rating' => 5,
        ]);
    }

    public function test_user_cannot_update_another_users_review()
    {
        $otherUser = User::factory()->create(['role' => 'user']);
        $review = Review::factory()->create([
            'user_id' => $otherUser->id,
            'book_id' => $this->book->id,
        ]);

        $response = $this->actingAs($this->user)
            ->put(route('user.reviews.update', $review), [
                'rating' => 1,
                'review' => 'Hacked!',
            ]);

        $response->assertSessionHas('error');
    }

    // ─── DELETE REVIEW ───────────────────────────────────────

    public function test_admin_can_delete_any_review()
    {
        $review = Review::factory()->create([
            'user_id' => $this->user->id,
            'book_id' => $this->book->id,
        ]);

        $response = $this->actingAs($this->admin)
            ->delete(route('admin.reviews.destroy', $review));

        $response->assertRedirect();
        $this->assertDatabaseMissing('reviews', ['id' => $review->id]);
    }

    public function test_regular_user_cannot_access_admin_delete_review()
    {
        $review = Review::factory()->create([
            'user_id' => $this->user->id,
            'book_id' => $this->book->id,
        ]);

        // Route admin.reviews.destroy dilindungi middleware admin → redirect/403
        $response = $this->actingAs($this->user)
            ->delete(route('admin.reviews.destroy', $review));

        // Middleware 'admin' menolak akses user biasa
        $response->assertStatus(403);
        $this->assertDatabaseHas('reviews', ['id' => $review->id]);
    }
}
