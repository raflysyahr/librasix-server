<?php

namespace Tests\Feature;

use App\Modules\Loan\Models\BookLoan;
use App\Modules\Loan\Models\LoanQrVerification;
use App\Modules\User\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Tests\TestCase;

class ScannerApiTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Endpoint /scanner/verify-qr wajib pakai Authorization Bearer (Sanctum PAT).
     * Ability literal 'admin' — hanya token milik akun admin yang bisa scan.
     * Token 'reader' atau legacy '*' TIDAK bisa scan.
     * Rate limit: 60/menit per IP (throttle:scanner-verify).
     *
     * Catatan: throttle di-disable per-test (kecuali test rate limit sendiri)
     * supaya counter 60/min tidak mengganggu test lain dalam proses yang sama.
     */
    public function test_scanner_endpoint_requires_token()
    {
        $this->withoutMiddleware(ThrottleRequests::class);

        $this->postJson('/scanner/verify-qr', ['token' => '1.abc'])
            ->assertStatus(401);
    }

    public function test_scanner_endpoint_rejects_reader_token()
    {
        $this->withoutMiddleware(ThrottleRequests::class);

        $user = User::factory()->create(['role' => 'user']);
        $token = $user->createToken('user-token', ['reader'])->plainTextToken;

        $this->withToken($token)
            ->postJson('/scanner/verify-qr', ['token' => '1.abc'])
            ->assertStatus(403);
    }

    public function test_scanner_endpoint_rejects_wildcard_token()
    {
        $this->withoutMiddleware(ThrottleRequests::class);

        // Token '*' (unrestricted, token lama) TIDAK boleh scan — harus literal 'admin'
        $user = User::factory()->create(['role' => 'admin']);
        $token = $user->createToken('legacy', ['*'])->plainTextToken;

        $this->withToken($token)
            ->postJson('/scanner/verify-qr', ['token' => '1.abc'])
            ->assertStatus(403);
    }

    public function test_scanner_endpoint_accepts_admin_token()
    {
        $this->withoutMiddleware(ThrottleRequests::class);

        // Token admin: PAT ability literal 'admin' (milik akun admin — bisa scan)
        $admin = User::factory()->admin()->create();
        $scannerToken = $admin->createToken('scanner-device', ['admin'])->plainTextToken;

        // Setup loan + QR token valid
        $loan = BookLoan::factory()->create(['status' => 'active', 'pickup_at' => null]);
        $rawToken = Str::random(32);

        LoanQrVerification::create([
            'loan_id'      => $loan->id,
            'token_hash'   => hash('sha256', $rawToken),
            'token_expiry' => now()->addMinutes(15),
            'used'         => false,
        ]);

        $this->withToken($scannerToken)
            ->postJson('/scanner/verify-qr', ['token' => "{$loan->id}.{$rawToken}"])
            ->assertStatus(200)
            ->assertJson(['valid' => true]);

        // Scan pertama → pickup_at terisi
        $this->assertDatabaseHas('book_loans', ['id' => $loan->id, 'pickup_at' => now()->toDateTimeString()]);
    }

    public function test_scanner_endpoint_rate_limited()
    {
        // Throttle AKTIF di test ini (tidak di-disable)
        $admin = User::factory()->admin()->create();
        $scannerToken = $admin->createToken('scanner-device', ['admin'])->plainTextToken;

        RateLimiter::clear('scanner-verify');

        // 60 request pertama → lolos throttle (mungkin 401/403/200, yang penting bukan 429)
        for ($i = 0; $i < 60; $i++) {
            $response = $this->withToken($scannerToken)
                ->postJson('/scanner/verify-qr', ['token' => '1.abc']);

            $this->assertNotSame(429, $response->getStatusCode(), "Request ke-{$i} kena 429 terlalu cepat");
        }

        // Request ke-61 → 429
        $this->withToken($scannerToken)
            ->postJson('/scanner/verify-qr', ['token' => '1.abc'])
            ->assertStatus(429);
    }
}
