<?php

namespace Tests\Feature;

use App\Modules\User\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class OAuthFlowE2ETest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test alur penuh: code → token → admin API → refresh → reuse → revoke.
     */
    public function test_full_oauth_flow()
    {
        $admin = User::factory()->admin()->create([
            'is_active' => true,
            'email' => 'admin@library.com',
        ]);

        // ─── Langkah 1: Insert authorization code (simulasi approve flow) ───
        $code = Str::random(64);
        $codeChallenge = rtrim(strtr(base64_encode(hash('sha256', 'test-code-verifier', true)), '+/', '-_'), '=');
        $codeHash = hash('sha256', $code);

        \Illuminate\Support\Facades\DB::table('oauth_codes')->insert([
            'user_id' => $admin->id,
            'client_id' => 'librasix-mobile',
            'redirect_uri' => 'https://library.app/oauth/callback',
            'code_hash' => $codeHash,
            'code_challenge' => $codeChallenge,
            'code_challenge_method' => 'S256',
            'expires_at' => now()->addMinutes(5),
            'used' => 0,
            'created_at' => now(),
        ]);

        $this->assertDatabaseHas('oauth_codes', ['code_hash' => $codeHash]);

        // ─── Langkah 2: Tukar code + PKCE → access + refresh token ───
        $tokenResponse = $this->postJson('/api/oauth/token', [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'code_verifier' => 'test-code-verifier',
            'redirect_uri' => 'https://library.app/oauth/callback',
            'client_id' => 'librasix-mobile',
        ]);

        $tokenResponse->assertStatus(200);
        $accessToken = $tokenResponse->json('access_token');
        $refreshToken = $tokenResponse->json('refresh_token');

        // ─── Langkah 2b: Ability token = ['admin'] (admin login app → otomatis bisa scan) ───
        $tokenRow = \Illuminate\Support\Facades\DB::table('personal_access_tokens')
            ->where('tokenable_id', $admin->id)
            ->latest('id')
            ->first();
        $this->assertSame(['admin'], json_decode($tokenRow->abilities, true));

        // ─── Langkah 3: Admin token → admin API → 200 ───
        $r1 = $this->call('GET', '/api/admin/loans', [], [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $accessToken,
            'HTTP_ACCEPT' => 'application/json',
        ]);
        $this->assertEquals(200, $r1->getStatusCode(), 'Step 3 admin loans: ' . $r1->getContent());

        // ─── Langkah 4: Refresh → access + refresh baru ───
        $refreshResponse = $this->postJson('/api/oauth/refresh', [
            'refresh_token' => $refreshToken,
        ]);

        $refreshResponse->assertStatus(200);
        $newAccessToken = $refreshResponse->json('access_token');

        // ─── Langkah 5: Token baru → admin API → 200 ───
        $r2 = $this->call('GET', '/api/admin/loans', [], [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $newAccessToken,
            'HTTP_ACCEPT' => 'application/json',
        ]);
        $this->assertEquals(200, $r2->getStatusCode(), 'Step 5 new token loans: ' . $r2->getContent());

        // ─── Langkah 6: Refresh token LAMA (reuse) → 401 ───
        $this->postJson('/api/oauth/refresh', [
            'refresh_token' => $refreshToken,
        ])->assertStatus(401);

        // ─── Langkah 7: User biasa token → admin API → 403 ───
        $user = User::factory()->create([
            'role' => 'user',
            'is_active' => true,
        ]);

        $userToken = $user->createToken('user-mobile', ['reader'])->plainTextToken;

        $r3 = $this->call('GET', '/api/admin/loans', [], [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $userToken,
            'HTTP_ACCEPT' => 'application/json',
        ]);

        $this->assertEquals(403, $r3->getStatusCode(), 'Step 7 user→admin: ' . $r3->getContent());

        // ─── Langkah 8: Admin revoke devices user → user token mati ───
        $r4 = $this->call('POST', "/api/admin/users/{$user->id}/revoke-devices", [], [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $newAccessToken,
            'HTTP_ACCEPT' => 'application/json',
            'CONTENT_TYPE' => 'application/json',
        ]);

        $this->assertEquals(200, $r4->getStatusCode(), 'Step 8 revoke: ' . $r4->getContent());

        // Token user setelah revoke → 401
        $r5 = $this->call('GET', '/api/admin/loans', [], [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $userToken,
            'HTTP_ACCEPT' => 'application/json',
        ]);

        $this->assertEquals(401, $r5->getStatusCode(), 'Step 8 revoked user→admin: ' . $r5->getContent());
    }
}
