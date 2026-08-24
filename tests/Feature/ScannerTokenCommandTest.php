<?php

namespace Tests\Feature;

use App\Modules\User\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Command `scanner:token` — provisioning token untuk mesin scan QR.
 *
 * Desain ability (hanya 2): 'admin' (milik akun admin — bisa scan QR)
 * dan 'reader' (akun user biasa — tidak bisa scan).
 * Command ini WAJIB --user=<email admin>; user non-admin ditolak.
 */
class ScannerTokenCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_requires_user_option()
    {
        $this->artisan('scanner:token')
            ->assertExitCode(1); // FAILURE
    }

    public function test_command_rejects_unknown_email()
    {
        $this->artisan('scanner:token', ['--user' => 'nonexistent@library.com'])
            ->expectsOutput("User dengan email 'nonexistent@library.com' tidak ditemukan.")
            ->assertExitCode(1);
    }

    public function test_command_rejects_non_admin_user()
    {
        User::factory()->create([
            'role' => 'user',
            'email' => 'reader@library.com',
        ]);

        $this->artisan('scanner:token', ['--user' => 'reader@library.com'])
            ->expectsOutput("Akun 'reader@library.com' bukan admin. Hanya token milik akun admin yang bisa scan QR (ability 'admin').")
            ->assertExitCode(1);
    }

    public function test_command_issues_admin_token_for_machine_scan()
    {
        $admin = User::factory()->admin()->create([
            'email' => 'admin@library.com',
            'is_active' => true,
        ]);

        $this->artisan('scanner:token', [
            '--user' => 'admin@library.com',
            '--label' => 'Gerbang Utama',
        ])->assertExitCode(0);

        // Token harus milik admin dengan ability ['admin']
        $tokenRow = DB::table('personal_access_tokens')
            ->where('tokenable_id', $admin->id)
            ->where('name', 'scanner-device')
            ->first();

        $this->assertNotNull($tokenRow);
        $this->assertSame(['admin'], json_decode($tokenRow->abilities, true));
        $this->assertSame('Gerbang Utama', $tokenRow->device_info);
        $this->assertNull($tokenRow->expires_at); // tanpa expiry
    }
}
