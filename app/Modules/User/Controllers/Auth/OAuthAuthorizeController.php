<?php

namespace App\Modules\User\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class OAuthAuthorizeController extends Controller
{
    /**
     * Tampilkan halaman approve OAuth.
     * Validasi redirect_uri ke allowlist SEBELUM render apapun.
     */
    public function show(Request $request)
    {
        $redirectUri = $request->query('redirect_uri');
        $clientId = $request->query('client_id');
        $state = $request->query('state');
        $codeChallenge = $request->query('code_challenge');
        $challengeMethod = $request->query('code_challenge_method', 'S256');

        // ─── Validasi redirect_uri ke allowlist (paling awal) ───
        // Exact match — hanya URI yang terdaftar di config('oauth.redirect_uris')
        // yang boleh menerima authorization code.
        if (!$redirectUri || !in_array($redirectUri, config('oauth.redirect_uris'), true)) {
            abort(400, __('oauth_invalid_redirect_msg'));
        }

        // client_id wajib match config
        if (!$clientId || $clientId !== config('oauth.client_id')) {
            abort(400, __('oauth_invalid_client_msg'));
        }

        // PKCE wajib (config pkce_required)
        if (config('oauth.pkce_required') && !$codeChallenge) {
            abort(400, __('oauth_pkce_required_msg'));
        }

        // state wajib (anti-CSRF callback)
        if (!$state) {
            abort(400, __('oauth_invalid_state_msg'));
        }

        // ─── Simpan param ke session (untuk approve/deny) ───
        session([
            'oauth' => [
                'client_id' => $clientId,
                'redirect_uri' => $redirectUri,
                'state' => $state,
                'code_challenge' => $codeChallenge,
                'code_challenge_method' => $challengeMethod,
            ],
        ]);

        // ─── Info peminta (device/IP) untuk halaman approve ───
        $userAgent = $request->header('User-Agent', '');
        $ip = $request->ip();

        return view('user.oauth.approve', [
            'clientId' => $clientId,
            'redirectUri' => $redirectUri,
            'state' => $state,
            'userAgent' => $userAgent,
            'ip' => $ip,
        ]);
    }

    /**
     * User menyetujui → generate authorization code → redirect balik.
     */
    public function approve(Request $request)
    {
        $oauth = session('oauth');
        if (!$oauth) {
            return redirect()->route('login');
        }

        $code = Str::random(64);
        $ttl = (int) config('oauth.code_ttl', 300);

        \DB::table('oauth_codes')->insert([
            'user_id' => Auth::id(),
            'client_id' => $oauth['client_id'],
            'redirect_uri' => $oauth['redirect_uri'],
            'code_hash' => hash('sha256', $code),
            'code_challenge' => $oauth['code_challenge'] ?? null,
            'code_challenge_method' => $oauth['code_challenge_method'] ?? 'S256',
            'expires_at' => now()->addSeconds($ttl),
            'used' => false,
            'created_at' => now(),
        ]);

        session()->forget('oauth');

        $separator = str_contains($oauth['redirect_uri'], '?') ? '&' : '?';
        return redirect($oauth['redirect_uri'] . $separator . 'code=' . urlencode($code) . '&state=' . urlencode($oauth['state']));
    }

    /**
     * User menolak → redirect error access_denied.
     */
    public function deny(Request $request)
    {
        $oauth = session('oauth');
        if (!$oauth) {
            return redirect()->route('login');
        }

        session()->forget('oauth');

        $separator = str_contains($oauth['redirect_uri'], '?') ? '&' : '?';
        return redirect($oauth['redirect_uri'] . $separator . 'error=access_denied&state=' . urlencode($oauth['state']));
    }
}
