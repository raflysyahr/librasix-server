<?php

namespace Tests\Feature;

use App\Modules\Catalog\Models\Author;
use App\Modules\Catalog\Models\Book;
use App\Modules\Loan\Models\BookLoan;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Publisher;
use App\Modules\User\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $user;
    private Author $author;
    private Publisher $publisher;
    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin     = User::factory()->create(['role' => 'admin']);
        $this->user      = User::factory()->create(['role' => 'user']);
        $this->author    = Author::factory()->create();
        $this->publisher = Publisher::factory()->create();
        $this->category  = Category::factory()->create();
    }

    // ─── PUBLIC BOOK INDEX ───────────────────────────────────

    public function test_books_index_page_accessible_by_guest()
    {
        Book::factory()->count(3)->create([
            'author_id'    => $this->author->id,
            'publisher_id' => $this->publisher->id,
            'category_id'  => $this->category->id,
            'is_active'    => true,
        ]);

        $response = $this->get(route('books.index'));
        $response->assertStatus(200);
        $response->assertViewIs('books.index');
        $response->assertViewHas('books');
    }

    public function test_books_index_search_filters_results()
    {
        Book::factory()->create([
            'title'        => 'Belajar Laravel',
            'author_id'    => $this->author->id,
            'publisher_id' => $this->publisher->id,
            'category_id'  => $this->category->id,
            'is_active'    => true,
        ]);
        Book::factory()->create([
            'title'        => 'Vue.js Pemula',
            'author_id'    => $this->author->id,
            'publisher_id' => $this->publisher->id,
            'category_id'  => $this->category->id,
            'is_active'    => true,
        ]);

        $response = $this->get(route('books.index', ['search' => 'Laravel']));
        $response->assertStatus(200);
        $response->assertSee('Belajar Laravel');
        $response->assertDontSee('Vue.js Pemula');
    }

    public function test_books_only_shows_active_books_to_public()
    {
        Book::factory()->create([
            'title'        => 'Active Book',
            'author_id'    => $this->author->id,
            'publisher_id' => $this->publisher->id,
            'category_id'  => $this->category->id,
            'is_active'    => true,
        ]);
        Book::factory()->create([
            'title'        => 'Inactive Book',
            'author_id'    => $this->author->id,
            'publisher_id' => $this->publisher->id,
            'category_id'  => $this->category->id,
            'is_active'    => false,
        ]);

        $response = $this->get(route('books.index'));
        $response->assertSee('Active Book');
        $response->assertDontSee('Inactive Book');
    }

    public function test_books_fetch_returns_json_pagination()
    {
        Book::factory()->count(15)->create([
            'author_id'    => $this->author->id,
            'publisher_id' => $this->publisher->id,
            'category_id'  => $this->category->id,
            'is_active'    => true,
        ]);

        $response = $this->getJson(route('books.fetch', ['per_page' => 15]));

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [['id', 'title', 'slug', 'cover_url', 'available_stock', 'risk_level', 'risk_label', 'author', 'category']],
            'pagination' => ['current_page', 'last_page', 'per_page', 'total', 'from', 'to'],
        ]);
        $this->assertCount(15, $response->json('data'));
        $this->assertEquals(15, $response->json('pagination.total'));
    }

    public function test_books_fetch_respects_filters()
    {
        Book::factory()->create([
            'title'        => 'Python Programming',
            'author_id'    => $this->author->id,
            'publisher_id' => $this->publisher->id,
            'category_id'  => $this->category->id,
            'is_active'    => true,
        ]);
        Book::factory()->create([
            'title'        => 'Java Programming',
            'author_id'    => $this->author->id,
            'publisher_id' => $this->publisher->id,
            'category_id'  => $this->category->id,
            'is_active'    => true,
        ]);

        $response = $this->getJson(route('books.fetch', ['search' => 'Python']));

        $response->assertStatus(200);
        $this->assertCount(1, $response->json('data'));
        $this->assertEquals('Python Programming', $response->json('data.0.title'));
    }

    public function test_books_fetch_only_shows_active_books()
    {
        Book::factory()->create([
            'title'        => 'Visible Book',
            'author_id'    => $this->author->id,
            'publisher_id' => $this->publisher->id,
            'category_id'  => $this->category->id,
            'is_active'    => true,
        ]);
        Book::factory()->create([
            'title'        => 'Hidden Book',
            'author_id'    => $this->author->id,
            'publisher_id' => $this->publisher->id,
            'category_id'  => $this->category->id,
            'is_active'    => false,
        ]);

        $response = $this->getJson(route('books.fetch'));
        $titles = collect($response->json('data'))->pluck('title');
        $this->assertContains('Visible Book', $titles);
        $this->assertNotContains('Hidden Book', $titles);
    }

    public function test_book_detail_page_accessible()
    {
        $book = Book::factory()->create([
            'author_id'    => $this->author->id,
            'publisher_id' => $this->publisher->id,
            'category_id'  => $this->category->id,
        ]);

        $response = $this->get(route('books.show', $book));
        $response->assertStatus(200);
        $response->assertViewIs('books.show');
        $response->assertViewHas('book');
    }

    // ─── ADMIN BOOK MANAGEMENT ───────────────────────────────

    public function test_admin_can_access_book_create_form()
    {
        $response = $this->actingAs($this->admin)
            ->get(route('admin.books.create'));

        $response->assertStatus(200);
        $response->assertViewIs('admin.books.create');
    }

    public function test_admin_can_create_book()
    {
        $response = $this->actingAs($this->admin)
            ->post(route('admin.books.store'), [
                'title'        => 'Buku Baru',
                'author_id'    => $this->author->id,
                'publisher_id' => $this->publisher->id,
                'category_id'  => $this->category->id,
                'publish_year' => 2023,
                'stock'        => 5,
                'is_active'    => true,
                'is_featured'  => false,
            ]);

        $response->assertRedirect(route('admin.books.index'));
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('books', ['title' => 'Buku Baru']);
    }

    public function test_admin_cannot_create_book_with_missing_required_fields()
    {
        $response = $this->actingAs($this->admin)
            ->post(route('admin.books.store'), [
                // title tidak ada
                'author_id'    => $this->author->id,
                'publisher_id' => $this->publisher->id,
                'category_id'  => $this->category->id,
                'publish_year' => 2023,
                'stock'        => 5,
            ]);

        $response->assertSessionHasErrors('title');
    }

    public function test_admin_can_edit_book()
    {
        $book = Book::factory()->create([
            'author_id'    => $this->author->id,
            'publisher_id' => $this->publisher->id,
            'category_id'  => $this->category->id,
        ]);

        $response = $this->actingAs($this->admin)
            ->get(route('admin.books.edit', $book));

        $response->assertStatus(200);
        $response->assertViewIs('admin.books.edit');
    }

    public function test_admin_can_update_book()
    {
        $book = Book::factory()->create([
            'author_id'    => $this->author->id,
            'publisher_id' => $this->publisher->id,
            'category_id'  => $this->category->id,
            'stock'        => 3,
        ]);

        $response = $this->actingAs($this->admin)
            ->put(route('admin.books.update', $book), [
                'title'        => 'Judul Diperbarui',
                'author_id'    => $this->author->id,
                'publisher_id' => $this->publisher->id,
                'category_id'  => $this->category->id,
                'publish_year' => 2024,
                'stock'        => 10,
            ]);

        $response->assertRedirect(route('admin.books.index'));
        $this->assertDatabaseHas('books', ['title' => 'Judul Diperbarui']);
    }

    public function test_admin_can_delete_book_with_no_active_loans()
    {
        $book = Book::factory()->create([
            'author_id'    => $this->author->id,
            'publisher_id' => $this->publisher->id,
            'category_id'  => $this->category->id,
        ]);

        $response = $this->actingAs($this->admin)
            ->delete(route('admin.books.destroy', $book));

        $response->assertRedirect(route('admin.books.index'));
        $this->assertDatabaseMissing('books', ['id' => $book->id]);
    }

    public function test_admin_cannot_delete_book_with_active_loan()
    {
        $book = Book::factory()->create([
            'author_id'    => $this->author->id,
            'publisher_id' => $this->publisher->id,
            'category_id'  => $this->category->id,
        ]);

        BookLoan::factory()->create([
            'book_id' => $book->id,
            'user_id' => $this->user->id,
            'status'  => 'active',
        ]);

        $response = $this->actingAs($this->admin)
            ->delete(route('admin.books.destroy', $book));

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('books', ['id' => $book->id]);
    }

    public function test_non_admin_cannot_access_admin_book_create()
    {
        $response = $this->actingAs($this->user)
            ->get(route('admin.books.create'));

        $response->assertStatus(403);
    }

    public function test_admin_search_returns_json()
    {
        Book::factory()->create([
            'title'        => 'Cari Buku Ini',
            'author_id'    => $this->author->id,
            'publisher_id' => $this->publisher->id,
            'category_id'  => $this->category->id,
        ]);

        $response = $this->actingAs($this->admin)
            ->getJson(route('admin.books.search', ['search' => 'Cari']));

        $response->assertStatus(200);
        $response->assertJsonStructure(['books' => [['id', 'title', 'author_name']]]);
    }
}
