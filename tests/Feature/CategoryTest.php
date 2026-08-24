<?php

namespace Tests\Feature;

use App\Modules\Catalog\Models\Category;
use App\Modules\User\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryTest extends TestCase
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

    // ─── PUBLIC CATEGORIES INDEX ────────────────────────────

    public function test_categories_index_page_accessible_by_guest()
    {
        Category::factory()->count(3)->create();

        $response = $this->get(route('categories.index'));

        $response->assertStatus(200);
        $response->assertViewIs('categories.index');
        $response->assertViewHas('categories');
    }

    public function test_categories_index_displays_category_names()
    {
        Category::factory()->create(['name' => 'Fiksi']);
        Category::factory()->create(['name' => 'Non-Fiksi']);

        $response = $this->get(route('categories.index'));

        $response->assertSee('Fiksi');
        $response->assertSee('Non-Fiksi');
    }

    // ─── PUBLIC CATEGORIES FETCH (JSON) ─────────────────────

    public function test_categories_fetch_returns_json_pagination()
    {
        Category::factory()->count(15)->create();

        $response = $this->getJson(route('categories.fetch', ['per_page' => 15]));

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [['id', 'name', 'slug', 'color', 'description', 'books_count']],
            'pagination' => ['current_page', 'last_page', 'per_page', 'total', 'from', 'to'],
        ]);
        $this->assertCount(15, $response->json('data'));
        $this->assertEquals(15, $response->json('pagination.total'));
    }

    public function test_categories_fetch_respects_per_page_parameter()
    {
        Category::factory()->count(30)->create();

        $response = $this->getJson(route('categories.fetch', ['per_page' => 5]));

        $response->assertStatus(200);
        $this->assertCount(5, $response->json('data'));
        $this->assertEquals(5, $response->json('pagination.per_page'));
        $this->assertEquals(30, $response->json('pagination.total'));
    }

    public function test_categories_fetch_second_page()
    {
        Category::factory()->count(25)->create();

        $response = $this->getJson(route('categories.fetch', ['page' => 2, 'per_page' => 5]));

        $response->assertStatus(200);
        $this->assertEquals(2, $response->json('pagination.current_page'));
        $this->assertCount(5, $response->json('data'));
    }
}
