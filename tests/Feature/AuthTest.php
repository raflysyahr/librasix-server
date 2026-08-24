<?php

namespace Tests\Feature;

use App\Modules\User\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    // ─── LOGIN ───────────────────────────────────────────────

    public function test_login_page_can_be_accessed()
    {
        $response = $this->get(route('login'));
        $response->assertStatus(200);
        $response->assertViewIs('auth.login');
    }

    public function test_user_can_login_with_email()
    {
        $user = User::factory()->create([
            'email'    => 'user@test.com',
            'password' => bcrypt('password123'),
            'role'     => 'user',
        ]);

        $response = $this->post(route('login'), [
            'login'     => 'user@test.com',
            'password'  => 'password123',
            'human'     => '1',
            'form_time' => time() - 5,
        ]);

        $response->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_user_can_login_with_username()
    {
        $user = User::factory()->create([
            'username' => 'johndoe',
            'password' => bcrypt('password123'),
            'role'     => 'user',
        ]);

        $response = $this->post(route('login'), [
            'login'     => 'johndoe',
            'password'  => 'password123',
            'human'     => '1',
            'form_time' => time() - 5,
        ]);

        $response->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_admin_redirected_to_admin_dashboard_after_login()
    {
        $admin = User::factory()->create([
            'email'    => 'admin@test.com',
            'password' => bcrypt('password123'),
            'role'     => 'admin',
        ]);

        $response = $this->post(route('login'), [
            'login'     => 'admin@test.com',
            'password'  => 'password123',
            'human'     => '1',
            'form_time' => time() - 5,
        ]);

        $response->assertRedirect(route('admin.dashboard'));
    }

    public function test_login_fails_with_wrong_password()
    {
        User::factory()->create([
            'email'    => 'user@test.com',
            'password' => bcrypt('correctpassword'),
        ]);

        $response = $this->post(route('login'), [
            'login'     => 'user@test.com',
            'password'  => 'wrongpassword',
            'human'     => '1',
            'form_time' => time() - 5,
        ]);

        $response->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_login_rejected_if_form_submitted_too_fast()
    {
        $response = $this->post(route('login'), [
            'login'     => 'user@test.com',
            'password'  => 'password123',
            'human'     => '1',
            'form_time' => time(), // tepat sekarang = terlalu cepat
        ]);

        $response->assertSessionHasErrors('login');
    }

    public function test_login_rejected_if_bot_check_filled()
    {
        $response = $this->post(route('login'), [
            'login'     => 'user@test.com',
            'password'  => 'password123',
            'human'     => '1',
            'bot_check' => 'bot-value',
            'form_time' => time() - 5,
        ]);

        $response->assertSessionHasErrors('login');
    }

    public function test_user_can_logout()
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->post(route('logout'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    // ─── REGISTER ───────────────────────────────────────────

    public function test_register_page_can_be_accessed()
    {
        $response = $this->get(route('register'));
        $response->assertStatus(200);
        $response->assertViewIs('auth.register');
    }

    public function test_user_can_register()
    {
        $response = $this->post(route('register'), [
            'username'              => 'newuser',
            'name'                  => 'New User',
            'email'                 => 'new@test.com',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
            'human'                 => '1',
            'form_time'             => time() - 5,
        ]);

        $response->assertRedirect(route('verification.notice'));
        $this->assertDatabaseHas('users', ['email' => 'new@test.com', 'role' => 'user']);
    }

    public function test_register_fails_with_duplicate_email()
    {
        User::factory()->create(['email' => 'existing@test.com']);

        $response = $this->post(route('register'), [
            'username'              => 'anotheruser',
            'name'                  => 'Another User',
            'email'                 => 'existing@test.com',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
            'human'                 => '1',
            'form_time'             => time() - 5,
        ]);

        $response->assertSessionHasErrors('email');
    }

    public function test_register_fails_with_duplicate_username()
    {
        User::factory()->create(['username' => 'takenuser']);

        $response = $this->post(route('register'), [
            'username'              => 'takenuser',
            'name'                  => 'Someone Else',
            'email'                 => 'someone@test.com',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
            'human'                 => '1',
            'form_time'             => time() - 5,
        ]);

        $response->assertSessionHasErrors('username');
    }

    public function test_register_fails_when_password_not_confirmed()
    {
        $response = $this->post(route('register'), [
            'username'              => 'userxyz',
            'name'                  => 'User XYZ',
            'email'                 => 'xyz@test.com',
            'password'              => 'password123',
            'password_confirmation' => 'differentpass',
            'human'                 => '1',
            'form_time'             => time() - 5,
        ]);

        $response->assertSessionHasErrors('password');
    }

    public function test_register_rejected_if_too_fast()
    {
        $response = $this->post(route('register'), [
            'username'              => 'fastuser',
            'name'                  => 'Fast User',
            'email'                 => 'fast@test.com',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
            'human'                 => '1',
            'form_time'             => time(), // terlalu cepat
        ]);

        $response->assertSessionHasErrors('email');
    }
}
