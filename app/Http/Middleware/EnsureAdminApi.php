<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EnsureAdminApi
{
    /**
     * Middleware authorization untuk API admin (token-based via Sanctum).
     *
     * Defense-in-depth (3 lapis):
     *   1. role check — user harus isAdmin()
     *   2. bearer token wajib — request harus pakai Authorization: Bearer ***
     *   3. ability check — token harus punya ability literal 'admin'
     *
     * Ability 'admin' hanya dimiliki token milik akun admin (ditetapkan saat
     * pembuatan token — lihat OAuthTokenController::token()). Token reader
     * atau legacy '*' TIDAK lolos.
     *
     * Cek abilities langsung dari DB (bukan via Sanctum tokenCan() yang treat
     * '*' sebagai all abilities, atau currentAccessToken() yang bisa return
     * TransientToken tanpa abilities).
     *
     * Berbeda dari AdminMiddleware (web, session-based, pakai abort HTML).
     */
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        // Layer 1: role check
        if (!$user || !$user->isAdmin()) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        // Layer 2: bearer token wajib + ability check dari DB
        // Sanctum bearer token format: "{id}|{token}"
        $bearer = $request->bearerToken();
        if (!$bearer) {
            return response()->json(['success' => false, 'message' => 'Admin API memerlukan bearer token.'], 401);
        }

        // Extract token ID dari bearer string
        $parts = explode('|', $bearer, 2);
        $tokenId = $parts[0] ?? null;

        if (!$tokenId || !ctype_digit($tokenId)) {
            return response()->json(['success' => false, 'message' => 'Format token tidak valid.'], 401);
        }

        // Query token langsung dari DB — single source of truth
        $tokenRow = DB::table('personal_access_tokens')
            ->where('id', $tokenId)
            ->first();

        if (!$tokenRow) {
            return response()->json(['success' => false, 'message' => 'Token tidak ditemukan.'], 401);
        }

        // Layer 3: ability check — token harus punya 'admin' secara literal
        // (bukan '*' yang berarti unrestricted, bukan 'reader')
        $abilities = json_decode($tokenRow->abilities, true) ?? [];
        if (!in_array('admin', $abilities)) {
            return response()->json(['success' => false, 'message' => 'Token tidak memiliki akses admin.'], 403);
        }

        return $next($request);
    }
}
