<?php

namespace Tests\Feature;

use App\Modules\Catalog\Models\Author;
use App\Modules\User\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthorTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->user  = User::factory()->create(['role' => 'user']);
    }

    // ─── PUBLIC AUTHORS INDEX ────────────────────────────────

    public function test_authors_index_page_accessible_by_guest()
    {
        Author::factory()->count(3)->create();

        $response = $this->get(route('authors.index'));

        $response->assertStatus(200);
        $response->assertViewIs('authors.index');
        $response->assertViewHas('authors');
    }

    public function test_authors_index_displays_author_names()
    {
        Author::factory()->create(['name' => 'J.K. Rowling']);
        Author::factory()->create(['name' => 'George R.R. Martin']);

        $response = $this->get(route('authors.index'));

        $response->assertSee('J.K. Rowling');
        $response->assertSee('George R.R. Martin');
    }

    // ─── PUBLIC AUTHORS FETCH (JSON) ─────────────────────────

    public function test_authors_fetch_returns_json_pagination()
    {
        Author::factory()->count(15)->create();

        $response = $this->getJson(route('authors.fetch', ['per_page' => 10]));

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [['id', 'name', 'bio', 'photo', 'photo_url', 'books_count']],
            'pagination' => ['current_page', 'last_page', 'per_page', 'total', 'from', 'to'],
        ]);
        $this->assertCount(10, $response->json('data'));
        $this->assertEquals(15, $response->json('pagination.total'));
        $this->assertEquals(10, $response->json('pagination.per_page'));
    }

    public function test_authors_fetch_respects_per_page_parameter()
    {
        Author::factory()->count(30)->create();

        $response = $this->getJson(route('authors.fetch', ['per_page' => 5]));

        $response->assertStatus(200);
        $this->assertCount(5, $response->json('data'));
        $this->assertEquals(5, $response->json('pagination.per_page'));
        $this->assertEquals(30, $response->json('pagination.total'));
    }

    public function test_authors_fetch_second_page()
    {
        Author::factory()->count(25)->create();

        $response = $this->getJson(route('authors.fetch', ['page' => 2, 'per_page' => 10]));

        $response->assertStatus(200);
        $this->assertEquals(2, $response->json('pagination.current_page'));
        $this->assertCount(10, $response->json('data'));
    }

    // ─── ADMIN AUTHOR MANAGEMENT ─────────────────────────────

    public function test_admin_can_access_author_index()
    {
        $response = $this->actingAs($this->admin)
            ->get(route('admin.authors.index'));

        $response->assertStatus(200);
    }

    public function test_admin_can_create_author()
    {
        $response = $this->actingAs($this->admin)
            ->post(route('admin.authors.store'), [
                'name' => 'Penulis Baru',
                'bio'  => 'Seorang penulis hebat',
            ]);

        $response->assertRedirect(route('admin.authors.index'));
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('authors', ['name' => 'Penulis Baru']);
    }

    public function test_admin_cannot_create_author_without_name()
    {
        $response = $this->actingAs($this->admin)
            ->post(route('admin.authors.store'), [
                'bio' => 'Tanpa nama',
            ]);

        $response->assertSessionHasErrors('name');
    }

    public function test_admin_can_update_author()
    {
        $author = Author::factory()->create(['name' => 'Nama Lama']);

        $response = $this->actingAs($this->admin)
            ->put(route('admin.authors.update', $author), [
                'name' => 'Nama Baru',
                'bio'  => 'Bio diperbarui',
            ]);

        $response->assertRedirect(route('admin.authors.index'));
        $this->assertDatabaseHas('authors', ['name' => 'Nama Baru']);
    }

    public function test_admin_can_delete_author_with_no_books()
    {
        $author = Author::factory()->create();

        $response = $this->actingAs($this->admin)
            ->delete(route('admin.authors.destroy', $author));

        $response->assertRedirect(route('admin.authors.index'));
        $this->assertDatabaseMissing('authors', ['id' => $author->id]);
    }

    public function test_admin_cannot_delete_author_with_books()
    {
        $author = Author::factory()->hasBooks(1)->create();

        $response = $this->actingAs($this->admin)
            ->delete(route('admin.authors.destroy', $author));

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('authors', ['id' => $author->id]);
    }

    public function test_non_admin_cannot_access_admin_author_create()
    {
        $response = $this->actingAs($this->user)
            ->get(route('admin.authors.create'));

        $response->assertStatus(403);
    }
}
