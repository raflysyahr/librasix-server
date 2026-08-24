<?php

namespace App\Modules\User\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class OAuthTokenController extends Controller
{
    /**
     * Tukar authorization code + PKCE verifier → access token + refresh token.
     * POST /api/oauth/token
     */
    public function token(Request $request)
    {
        $code = $request->input('code');
        $verifier = $request->input('code_verifier');
        $redirectUri = $request->input('redirect_uri');
        $clientId = $request->input('client_id');

        // ─── 1. Validasi input dasar ───
        if (!$code || !$verifier || !$redirectUri || !$clientId) {
            return $this->error('invalid_request', 'Missing required parameter.');
        }

        // ─── 2. client_id wajib match config ───
        if ($clientId !== config('oauth.client_id')) {
            return $this->error('invalid_client', 'Invalid client.');
        }

        // ─── 3. Cari code (hash, belum used, belum expired) ───
        $row = DB::table('oauth_codes')
            ->where('code_hash', hash('sha256', $code))
            ->where('used', false)
            ->where('expires_at', '>', now())
            ->first();

        if (!$row) {
            return $this->error('invalid_grant', 'Invalid or expired authorization code.');
        }

        // ─── 4. redirect_uri exact-match dengan yang disimpan ───
        if ($redirectUri !== $row->redirect_uri) {
            return $this->error('invalid_grant', 'Redirect URI mismatch.');
        }

        // ─── 5. PKCE verification (S256) ───
        if (config('oauth.pkce_required')) {
            if (!$row->code_challenge) {
                return $this->error('invalid_grant', 'PKCE challenge missing for this code.');
            }
            $challenge = $this->pkceChallenge($verifier);
            if (!hash_equals($row->code_challenge, $challenge)) {
                return $this->error('invalid_grant', 'PKCE verification failed.');
            }
        }

        // ─── 6. Mark code used (atomic, cegah race double-use) ───
        $affected = DB::table('oauth_codes')
            ->where('id', $row->id)
            ->where('used', false)
            ->update(['used' => true]);

        if ($affected !== 1) {
            return $this->error('invalid_grant', 'Authorization code already used.');
        }

        // ─── 7. Buat access token (Sanctum) + refresh token ───
        $user = \App\Modules\User\Models\User::find($row->user_id);
        if (!$user || !$user->is_active) {
            return $this->error('invalid_grant', 'User not found or inactive.');
        }

        $accessTtl = (int) config('oauth.access_ttl', 3600);
        $refreshTtl = (int) config('oauth.refresh_ttl', 7776000);

        // Ability mengikuti role (hanya 2: 'admin' atau 'reader').
        // Admin = akses admin API + bisa scan QR; user lain = baca saja.
        $abilities = $user->isAdmin() ? ['admin'] : ['reader'];

        // Setiap login device = 1 family baru
        $familyId = Str::random(32);

        $accessToken = $user->createToken('mobile-app', $abilities, now()->addSeconds($accessTtl));
        $accessTokenPlain = $accessToken->accessToken; // objek token
        $plainText = $accessToken->plainTextToken;

        $refreshToken = Str::random(64);
        DB::table('personal_access_tokens')
            ->where('id', $accessTokenPlain->id)
            ->update([
                'oauth_family_id' => $familyId,
                'device_info' => $request->userAgent(),
                'refresh_token_hash' => hash('sha256', $refreshToken),
                'refresh_expires_at' => now()->addSeconds($refreshTtl),
                'revoked_at' => null,
            ]);

        // ─── 8. Return ───
        return response()->json([
            'access_token' => $plainText,
            'token_type' => 'Bearer',
            'expires_in' => $accessTtl,
            'refresh_token' => $refreshToken,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'username' => $user->username,
            ],
        ]);
    }

    /**
     * Tukar refresh token → access token baru + refresh token baru (rotating).
     * POST /api/oauth/refresh
     */
    public function refresh(Request $request)
    {
        $refreshToken = $request->input('refresh_token');

        // ─── 1. Validasi input ───
        if (!$refreshToken) {
            return $this->error('invalid_request', 'Missing refresh_token.', 400);
        }

        $hash = hash('sha256', $refreshToken);
        $row = DB::table('personal_access_tokens')
            ->where('refresh_token_hash', $hash)
            ->first();

        // ─── 2. Token tidak dikenal ───
        if (!$row) {
            return $this->error('invalid_grant', 'Refresh token not found.', 401);
        }

        // ─── 3. Token sudah di-revoke → REUSE DETECTED (bocor/retry ganda) ───
        if ($row->revoked_at !== null) {
            // diffInSeconds negatif kalau revoked_at di masa lalu → abs()
            $secondsSinceRevoke = abs((int) now()->diffInSeconds($row->revoked_at));

            // Grace window: token yang baru di-rotate (retry jaringan) — log, jangan auto-revoke
            if ($secondsSinceRevoke <= (int) env('OAUTH_REUSE_GRACE_SECONDS', 10)) {
                $this->securityLog('oauth.refresh_token_reuse_within_grace', $row, $request);
                return $this->error('invalid_grant', 'Refresh token reused; please retry with the latest token.', 401);
            }

            // Di luar grace → sinyal kuat token bocor dipegang 2 pihak → revoke semua sesi user
            $this->securityLog('oauth.refresh_token_reuse', $row, $request);
            $this->revokeTokens('all', $row->tokenable_id);
            return $this->error('invalid_grant', 'refresh_token_reused', 401);
        }

        // ─── 4. Token expired ───
        if ($row->refresh_expires_at === null || $row->refresh_expires_at < now()) {
            return $this->error('invalid_grant', 'Refresh token expired.', 401);
        }

        // ─── 5. User valid? ───
        $user = \App\Modules\User\Models\User::find($row->tokenable_id);
        if (!$user || !$user->is_active) {
            $this->revokeTokens('one', $row->tokenable_id, null, $row->id);
            return $this->error('invalid_grant', 'User not found or inactive.', 401);
        }

        // ─── 6. Atomic revoke refresh lama (rotating) ───
        $affected = DB::table('personal_access_tokens')
            ->where('id', $row->id)
            ->where('revoked_at', null)
            ->update(['revoked_at' => now()]);

        if ($affected !== 1) {
            // Race double-refresh → yang kalah dianggap reuse (sudah direvoke oleh request lain)
            $this->securityLog('oauth.refresh_token_reuse', $row, $request);
            $this->revokeTokens('all', $row->tokenable_id);
            return $this->error('invalid_grant', 'refresh_token_reused', 401);
        }

        // ─── 7. Buat access + refresh BARU (rotasi dalam family sama) ───
        $accessTtl = (int) config('oauth.access_ttl', 3600);
        $refreshTtl = (int) config('oauth.refresh_ttl', 7776000);

        // Preserve abilities dari token lama (JSON column) — jangan reset ke '*'
        $abilities = json_decode($row->abilities, true) ?? ['*'];

        $newAccess = $user->createToken('mobile-app', $abilities, now()->addSeconds($accessTtl));
        $newRefresh = Str::random(64);

        DB::table('personal_access_tokens')
            ->where('id', $newAccess->accessToken->id)
            ->update([
                'oauth_family_id' => $row->oauth_family_id,
                'device_info' => $request->userAgent(),
                'refresh_token_hash' => hash('sha256', $newRefresh),
                'refresh_expires_at' => now()->addSeconds($refreshTtl),
                'revoked_at' => null,
            ]);

        // ─── 8. Return ───
        return response()->json([
            'access_token' => $newAccess->plainTextToken,
            'token_type' => 'Bearer',
            'expires_in' => $accessTtl,
            'refresh_token' => $newRefresh,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'username' => $user->username,
            ],
        ]);
    }

    /**
     * SATU-SATUNYA jalur revoke token — jangan pernah update `revoked_at` manual
     * di tempat lain, atau update kolom lain di baris PAT di luar method ini.
     * Sanctum hanya cek `expires_at`, jadi UPDATE revoked_at = token masih hidup
     * (lubang keamanan). DELETE = langsung mati.
     *
     * Consumer saat ini: refresh() reuse-detection, ConnectedAppsController.
     * Future: endpoint admin "force logout user" — panggil scope 'all' di sini,
     * jangan buat jalur revoke baru.
     *
     * $scope: 'one' (tokenId) | 'family' (familyId) | 'all' (userId)
     */
    public function revokeTokens(string $scope, int $userId, ?string $familyId = null, ?int $tokenId = null): int
    {
        $q = DB::table('personal_access_tokens')->where('tokenable_id', $userId);

        match ($scope) {
            'one'    => $q->where('id', $tokenId),
            'family' => $q->where('oauth_family_id', $familyId),
            'all'    => $q,
            default  => throw new \InvalidArgumentException("Unknown scope: {$scope}"),
        };

        return $q->delete();
    }

    /**
     * Log insiden keamanan ke channel 'security'.
     */
    protected function securityLog(string $event, object $row, Request $request): void
    {
        Log::channel('security')->warning($event, [
            'user_id' => $row->tokenable_id,
            'token_id' => $row->id,
            'family_id' => $row->oauth_family_id,
            'ip' => $request->ip(),
            'user_agent' => $request->header('User-Agent', ''),
            'time' => now()->toDateTimeString(),
        ]);
    }

    /**
     * PKCE S256: base64url(sha256(verifier)).
     */
    protected function pkceChallenge(string $verifier): string
    {
        return rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
    }

    protected function error(string $error, string $description, int $status = 400): \Illuminate\Http\JsonResponse
    {
        return response()->json([
            'error' => $error,
            'error_description' => $description,
        ], $status);
    }
}
