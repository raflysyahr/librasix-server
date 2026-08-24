<?php

namespace Tests\Feature;

use App\Modules\User\Models\Notification;
use App\Modules\User\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create(['role' => 'user']);
    }

    // ─── HOME ────────────────────────────────────────────────

    public function test_home_page_accessible()
    {
        $response = $this->get(route('home'));
        $response->assertStatus(200);
    }

    // ─── PROFILE ─────────────────────────────────────────────

    public function test_user_can_view_profile()
    {
        $response = $this->actingAs($this->user)
            ->get(route('user.profile'));

        $response->assertStatus(200);
        $response->assertViewIs('user.profile');
        $response->assertViewHas('user');
    }

    public function test_guest_cannot_view_profile()
    {
        $response = $this->get(route('user.profile'));
        $response->assertRedirect(route('login'));
    }

    public function test_user_can_update_profile_name()
    {
        $response = $this->actingAs($this->user)
            ->put(route('user.profile.update'), [
                'name' => 'Nama Baru Saya',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('users', [
            'id'   => $this->user->id,
            'name' => 'Nama Baru Saya',
        ]);
    }

    public function test_profile_update_requires_name()
    {
        $response = $this->actingAs($this->user)
            ->put(route('user.profile.update'), [
                'name' => '', // kosong
            ]);

        $response->assertSessionHasErrors('name');
    }

    public function test_user_can_update_username_if_unique()
    {
        $response = $this->actingAs($this->user)
            ->put(route('user.profile.update'), [
                'name'     => $this->user->name,
                'username' => 'newuniquename',
            ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('users', ['username' => 'newuniquename']);
    }

    public function test_user_cannot_take_existing_username()
    {
        User::factory()->create(['username' => 'takenname']);

        $response = $this->actingAs($this->user)
            ->put(route('user.profile.update'), [
                'name'     => $this->user->name,
                'username' => 'takenname',
            ]);

        $response->assertSessionHasErrors('username');
    }

    public function test_user_can_change_password()
    {
        $response = $this->actingAs($this->user)
            ->put(route('user.profile.update'), [
                'name'                  => $this->user->name,
                'password'              => 'newpassword123',
                'password_confirmation' => 'newpassword123',
            ]);

        $response->assertSessionHas('success');
    }

    // ─── NOTIFICATIONS ───────────────────────────────────────

    public function test_user_can_view_notifications_page()
    {
        $response = $this->actingAs($this->user)
            ->get(route('user.notifications'));

        $response->assertStatus(200);
        $response->assertViewIs('user.notifications');
    }

    public function test_user_can_mark_notification_as_read()
    {
        $notif = Notification::factory()->create([
            'user_id' => $this->user->id,
            'is_read' => false,
        ]);

        $response = $this->actingAs($this->user)
            ->post(route('user.notification.read', $notif->id));

        $response->assertRedirect();
        $this->assertDatabaseHas('notifications', [
            'id'      => $notif->id,
            'is_read' => true,
        ]);
    }

    public function test_user_cannot_mark_another_users_notification()
    {
        $otherUser = User::factory()->create();
        $notif = Notification::factory()->create([
            'user_id' => $otherUser->id,
            'is_read' => false,
        ]);

        $response = $this->actingAs($this->user)
            ->post(route('user.notification.read', $notif->id));

        $response->assertStatus(404);
    }

    // ─── CHECK USERNAME ──────────────────────────────────────

    public function test_check_username_returns_available_true()
    {
        $response = $this->actingAs($this->user)
            ->getJson(route('user.profile.check-username', ['username' => 'brandnewname']));

        $response->assertStatus(200);
        $response->assertJson(['available' => true]);
    }

    public function test_check_username_returns_available_false_when_taken()
    {
        User::factory()->create(['username' => 'existingname']);

        $response = $this->actingAs($this->user)
            ->getJson(route('user.profile.check-username', ['username' => 'existingname']));

        $response->assertJson(['available' => false]);
    }

    public function test_check_username_returns_same_when_unchanged()
    {
        $response = $this->actingAs($this->user)
            ->getJson(route('user.profile.check-username', ['username' => $this->user->username]));

        $response->assertJson(['available' => 'same']);
    }
}
