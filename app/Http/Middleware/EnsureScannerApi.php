<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EnsureScannerApi
{
    /**
     * Middleware authorization untuk endpoint scanner QR (token-based via Sanctum).
     *
     * Defense-in-depth (3 lapis):
     *   1. Bearer token wajib — Authorization: Bearer ***
     *   2. Token harus terdaftar di tabel personal_access_tokens
     *   3. Ability literal 'admin' — hanya token milik akun admin yang bisa scan.
     *      Token reader / legacy '*' TIDAK bisa scan.
     *
     * Desain ability (hanya 2): 'admin' (milik akun admin — bisa scan QR + akses
     * admin API) dan 'reader' (akun user biasa — baca saja, tidak bisa scan).
     * Mesin scan memakai token admin yang diterbitkan via `php artisan scanner:token
     * --user=<email admin>`.
     *
     * Sumber kebenaran: query DB langsung (bukan currentAccessToken()/tokenCan()
     * yang treat '*' sebagai all-abilities).
     */
    public function handle(Request $request, Closure $next)
    {
        // Layer 1: bearer token wajib
        $bearer = $request->bearerToken();
        if (!$bearer) {
            return response()->json(['success' => false, 'message' => 'Scanner API memerlukan bearer token.'], 401);
        }

        $parts = explode('|', $bearer, 2);
        $tokenId = $parts[0] ?? null;

        if (!$tokenId || !ctype_digit($tokenId)) {
            return response()->json(['success' => false, 'message' => 'Format token tidak valid.'], 401);
        }

        // Layer 2: token terdaftar di DB
        $tokenRow = DB::table('personal_access_tokens')
            ->where('id', $tokenId)
            ->first();

        if (!$tokenRow) {
            return response()->json(['success' => false, 'message' => 'Token tidak ditemukan.'], 401);
        }

        // Layer 3: ability literal 'admin' — token reader atau '*' TIDAK bisa scan
        $abilities = json_decode($tokenRow->abilities, true) ?? [];
        if (!in_array('admin', $abilities)) {
            return response()->json(['success' => false, 'message' => 'Token tidak memiliki akses scanner.'], 403);
        }

        return $next($request);
    }
}
