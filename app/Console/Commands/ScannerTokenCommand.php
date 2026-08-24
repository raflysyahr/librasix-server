<?php

namespace App\Console\Commands;

use App\Modules\User\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ScannerTokenCommand extends Command
{
    protected $signature = 'scanner:token
        {--user= : Email akun ADMIN pemilik token (wajib — hanya token admin yang bisa scan)}
        {--revoke : Revoke semua token scanner-device user tsb sebelum menerbitkan yang baru}
        {--label= : Label device scanner (disimpan sebagai device_info)}';

    protected $description = 'Terbitkan (atau rotasi) Personal Access Token untuk mesin scan QR. Hanya akun admin — ability token = [\'admin\'] (bisa scan). Output: satu baris plainTextToken — simpan sekali di config scanner app, jangan dibagikan.';

    public function handle(): int
    {
        $email = $this->option('user');

        if (!$email) {
            $this->error('Wajib --user=<email admin>. Contoh: php artisan scanner:token --user=admin@library.com --label="Gerbang Utama"');
            return self::FAILURE;
        }

        $user = User::where('email', $email)->first();

        if (!$user) {
            $this->error("User dengan email '{$email}' tidak ditemukan.");
            return self::FAILURE;
        }

        // Ability mengikuti role — hanya token milik akun admin yang bisa scan QR
        // (middleware EnsureScannerApi cek ability literal 'admin').
        if (!$user->isAdmin()) {
            $this->error("Akun '{$email}' bukan admin. Hanya token milik akun admin yang bisa scan QR (ability 'admin').");
            return self::FAILURE;
        }

        if ($this->option('revoke')) {
            $deleted = $user->tokens()
                ->where('name', 'scanner-device')
                ->delete();
            $this->info("Revoked {$deleted} token scanner-device lama milik {$email}.");
        }

        // Tanpa expiry (setara perilaku X-Scanner-Token lama — KISS).
        $token = $user->createToken('scanner-device', ['admin']);

        if ($label = $this->option('label')) {
            DB::table('personal_access_tokens')
                ->where('id', $token->accessToken->id)
                ->update(['device_info' => $label]);
        }

        $this->info('Scanner token baru (simpan sekali, jangan dibagikan):');
        $this->line($token->plainTextToken);

        return self::SUCCESS;
    }
}
