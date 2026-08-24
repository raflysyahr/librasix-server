<?php

namespace Tests\Feature;

use App\Modules\User\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OAuthAdminApiTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test 1: tanpa token → 401.
     */
    public function test_admin_api_requires_token()
    {
        $response = $this->withHeader('Accept', 'application/json')
                         ->getJson('/api/admin/loans');
        $response->assertStatus(401);
    }

    /**
     * Test 2: token user biasa (reader) → 403.
     */
    public function test_admin_api_rejects_regular_user()
    {
        $user = User::factory()->create([
            'role' => 'user',
            'is_active' => true,
        ]);

        // Token dengan ability reader (bukan admin)
        $token = $user->createToken('test-mobile', ['reader'])->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
                         ->getJson('/api/admin/loans');

        $response->assertStatus(403);
    }

    /**
     * Test 3: token admin (admin) → 200 + struktur {success, data, meta}.
     */
    public function test_admin_api_allows_admin()
    {
        $admin = User::factory()->admin()->create([
            'is_active' => true,
        ]);

        // Token dengan ability admin
        $token = $admin->createToken('test-admin', ['admin'])->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
                         ->getJson('/api/admin/loans');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'data',
            'meta' => ['current_page', 'per_page', 'total', 'last_page'],
        ]);
        $response->assertJson(['success' => true]);
    }

    /**
     * Test 4 (RED-GREEN): refresh admin → ability tetap admin.
     *
     * RED state (sebelum fix refresh()): refresh() pakai ['*'] hardcoded.
     * Token hasil refresh punya ability ['*'], lalu middleware admin.api
     * cek tokenCan('admin') → false (karena '*' !== 'admin') → 403.
     *
     * GREEN state (sesudah fix): refresh() preserve abilities dari token lama.
     * Token admin hasil refresh tetap ['admin'] → 200.
     */
    public function test_admin_token_preserves_ability_after_refresh()
    {
        $admin = User::factory()->admin()->create([
            'is_active' => true,
        ]);

        // Buat token admin via OAuth token() flow
        $accessToken = $admin->createToken('test-admin', ['admin']);
        $plainText = $accessToken->plainTextToken;
        $refreshToken = \Illuminate\Support\Str::random(64);

        // Simpan refresh token hash (sama seperti OAuthTokenController)
        \Illuminate\Support\Facades\DB::table('personal_access_tokens')
            ->where('id', $accessToken->accessToken->id)
            ->update([
                'refresh_token_hash' => hash('sha256', $refreshToken),
                'refresh_expires_at' => now()->addDays(90),
                'oauth_family_id' => 'test-family',
            ]);

        // Refresh token → dapat access + refresh baru
        $refreshResponse = $this->postJson('/api/oauth/refresh', [
            'refresh_token' => $refreshToken,
        ]);

        $refreshResponse->assertStatus(200);
        $newToken = $refreshResponse->json('access_token');

        // Token baru harus bisa akses admin API → ability admin preserved
        $adminResponse = $this->withHeader('Authorization', 'Bearer ' . $newToken)
                              ->getJson('/api/admin/loans');

        $adminResponse->assertStatus(200);
        $adminResponse->assertJson(['success' => true]);
    }

    /**
     * Test tambahan: token admin dengan ability '*' TIDAK lolos admin.api
     * (karena admin.api cek ability literal 'admin', bukan '*'),
     * Ini memastikan least-privilege defense-in-depth.
     */
    public function test_admin_api_rejects_wildcard_ability_token()
    {
        $admin = User::factory()->admin()->create([
            'is_active' => true,
        ]);

        // Token dengan ability '*' (bukan 'admin') — ini token "lama" / non-granular
        $token = $admin->createToken('test-wildcard', ['*'])->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
                         ->getJson('/api/admin/loans');

        // Harus 403 karena ability '*' ≠ 'admin'
        $response->assertStatus(403);
    }
}
