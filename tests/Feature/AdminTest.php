<?php

namespace Tests\Feature;

use App\Modules\Catalog\Models\Author;
use App\Modules\Catalog\Models\Book;
use App\Modules\Loan\Models\BookLoan;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Publisher;
use App\Modules\User\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminTest extends TestCase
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

    // ─── ADMIN DASHBOARD ─────────────────────────────────────

    public function test_admin_can_access_dashboard()
    {
        $response = $this->actingAs($this->admin)
            ->get(route('admin.dashboard'));

        $response->assertStatus(200);
        $response->assertViewIs('admin.dashboard');
    }

    public function test_regular_user_cannot_access_admin_dashboard()
    {
        $response = $this->actingAs($this->user)
            ->get(route('admin.dashboard'));

        $response->assertStatus(403);
    }

    public function test_guest_redirected_from_admin_dashboard()
    {
        $response = $this->get(route('admin.dashboard'));
        $response->assertRedirect(route('login'));
    }

    // ─── ADMIN USERS ─────────────────────────────────────────

    public function test_admin_can_view_users_list()
    {
        User::factory()->count(3)->create(['role' => 'user']);

        $response = $this->actingAs($this->admin)
            ->get(route('admin.users.index'));

        $response->assertStatus(200);
        $response->assertViewIs('admin.users.index');
        $response->assertViewHas('users');
    }

    public function test_admin_can_view_user_stats()
    {
        $targetUser = User::factory()->create(['role' => 'user']);

        $response = $this->actingAs($this->admin)
            ->get(route('admin.users.stats', $targetUser));

        $response->assertStatus(200);
        $response->assertViewIs('admin.users.stats');
        $response->assertViewHas('user');
    }

    public function test_admin_can_search_users()
    {
        User::factory()->create(['name' => 'Budi Santoso', 'role' => 'user']);
        User::factory()->create(['name' => 'Ani Lestari', 'role' => 'user']);

        $response = $this->actingAs($this->admin)
            ->get(route('admin.users.index', ['search' => 'Budi']));

        $response->assertStatus(200);
        $response->assertSee('Budi Santoso');
        $response->assertDontSee('Ani Lestari');
    }

    // ─── ADMIN PROFILE ───────────────────────────────────────

    public function test_admin_can_view_own_profile()
    {
        $response = $this->actingAs($this->admin)
            ->get(route('admin.profile'));

        $response->assertStatus(200);
        $response->assertViewIs('admin.profile');
    }

    public function test_admin_can_update_profile()
    {
        $response = $this->actingAs($this->admin)
            ->put(route('admin.profile.update'), [
                'name' => 'Admin Baru',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('users', [
            'id'   => $this->admin->id,
            'name' => 'Admin Baru',
        ]);
    }

    public function test_admin_can_update_password_with_correct_old_password()
    {
        $response = $this->actingAs($this->admin)
            ->put(route('admin.profile.update'), [
                'name'         => $this->admin->name,
                'old_password' => 'password',
                'new_password' => 'new-secure-pass-123',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertTrue(
            Hash::check('new-secure-pass-123', $this->admin->fresh()->password)
        );
    }

    public function test_admin_cannot_update_password_with_wrong_old_password()
    {
        $response = $this->actingAs($this->admin)
            ->put(route('admin.profile.update'), [
                'name'         => $this->admin->name,
                'old_password' => 'wrong-password',
                'new_password' => 'new-secure-pass-123',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $response->assertSessionMissing('success');

        $this->assertTrue(
            Hash::check('password', $this->admin->fresh()->password)
        );
    }

    // ─── ADMIN NOTIFICATIONS ─────────────────────────────────

    public function test_admin_can_view_notifications()
    {
        $response = $this->actingAs($this->admin)
            ->get(route('admin.notifications'));

        $response->assertStatus(200);
        $response->assertViewIs('admin.notifications');
    }

    // ─── CATEGORY CRUD ───────────────────────────────────────

    public function test_admin_can_view_categories_list()
    {
        Category::factory()->count(3)->create();

        $response = $this->actingAs($this->admin)
            ->get(route('admin.categories.index'));

        $response->assertStatus(200);
        $response->assertViewIs('admin.categories.index');
        $response->assertViewHas('categories');
    }

    public function test_admin_can_access_category_create_form()
    {
        $response = $this->actingAs($this->admin)
            ->get(route('admin.categories.create'));

        $response->assertStatus(200);
        $response->assertViewIs('admin.categories.create');
    }

    public function test_admin_can_create_category()
    {
        $response = $this->actingAs($this->admin)
            ->post(route('admin.categories.store'), [
                'name'        => 'Teknologi',
                'color'       => '#3490dc',
                'description' => 'Buku-buku teknologi',
            ]);

        $response->assertRedirect(route('admin.categories.index'));
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('categories', ['name' => 'Teknologi']);
    }

    public function test_category_store_requires_name_and_color()
    {
        $response = $this->actingAs($this->admin)
            ->post(route('admin.categories.store'), [
                // name dan color kosong
            ]);

        $response->assertSessionHasErrors(['name', 'color']);
    }

    public function test_admin_can_edit_category()
    {
        $category = Category::factory()->create();

        $response = $this->actingAs($this->admin)
            ->get(route('admin.categories.edit', $category));

        $response->assertStatus(200);
        $response->assertViewIs('admin.categories.edit');
    }

    public function test_admin_can_update_category()
    {
        $category = Category::factory()->create(['name' => 'Lama']);

        $response = $this->actingAs($this->admin)
            ->put(route('admin.categories.update', $category), [
                'name'  => 'Nama Baru',
                'color' => '#ff0000',
            ]);

        $response->assertRedirect(route('admin.categories.index'));
        $this->assertDatabaseHas('categories', ['name' => 'Nama Baru']);
    }

    public function test_admin_can_delete_empty_category()
    {
        $category = Category::factory()->create();

        $response = $this->actingAs($this->admin)
            ->delete(route('admin.categories.destroy', $category));

        $response->assertRedirect(route('admin.categories.index'));
        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_admin_cannot_delete_category_with_books()
    {
        $category = Category::factory()->create();
        Book::factory()->create([
            'category_id'  => $category->id,
            'author_id'    => Author::factory()->create()->id,
            'publisher_id' => Publisher::factory()->create()->id,
        ]);

        $response = $this->actingAs($this->admin)
            ->delete(route('admin.categories.destroy', $category));

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_regular_user_cannot_create_category()
    {
        $response = $this->actingAs($this->user)
            ->post(route('admin.categories.store'), [
                'name'  => 'Kategori Baru',
                'color' => '#000',
            ]);

        $response->assertStatus(403);
    }
}
