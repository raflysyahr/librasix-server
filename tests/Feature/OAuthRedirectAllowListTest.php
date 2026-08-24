<?php

namespace Tests\Feature;

use App\Modules\User\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

/**
 * Validasi redirect_uri di /oauth/authorize — mode KETAT.
 *
 * Hanya URI yang terdaftar di config('oauth.redirect_uris') yang boleh
 * menerima authorization code (exact match). Tidak ada mode bypass/dev —
 * validasi berlaku sama di semua environment.
 */
class OAuthRedirectAllowListTest extends TestCase
{
    use RefreshDatabase;

    private function authorizeQuery(string $redirectUri): string
    {
        $query = http_build_query([
            'client_id' => 'librasix-mobile',
            'redirect_uri' => $redirectUri,
            'state' => 'test-state-123',
            'code_challenge' => 'abc123',
            'code_challenge_method' => 'S256',
        ]);

        return '/oauth/authorize?' . $query;
    }

    public function test_allowlist_accepts_custom_scheme_librasix()
    {
        // Allowlist berisi custom scheme librasix:// → harus 200
        Config::set('oauth.redirect_uris', [
            'https://library.app/oauth/callback',
            'librasix://oauth/callback',
        ]);

        $user = User::factory()->create(['is_active' => true]);
        $this->actingAs($user);

        $this->get($this->authorizeQuery('librasix://oauth/callback'))
            ->assertStatus(200)
            ->assertSee('Authorize App');
    }

    public function test_default_mode_rejects_unknown_redirect_uri()
    {
        Config::set('oauth.redirect_uris', [
            'https://library.app/oauth/callback',
        ]);

        $user = User::factory()->create(['is_active' => true]);
        $this->actingAs($user);

        $this->get($this->authorizeQuery('https://evil.example.com/callback'))
            ->assertStatus(400);

        // URI kosong juga ditolak
        $this->get($this->authorizeQuery(''))
            ->assertStatus(400);
    }
}
