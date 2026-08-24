<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OAuthSecurityReportCommand extends Command
{
    protected $signature = 'oauth:security-report';
    protected $description = 'Laporan insiden keamanan OAuth (reuse detection, token aktif, sesi per user)';

    public function handle()
    {
        $this->info('OAuth Security Report');
        $this->info(str_repeat('=', 40));

        // ─── 1. Insiden reuse (dari log channel security) ───
        // Daily driver → nama file security-YYYY-MM-DD.log (glob semua)
        $logFiles = glob(storage_path('logs/security-*.log')) ?: [];
        $reuse7d = 0;
        $reuse24h = 0;

        $reuseEvents = [];
        foreach ($logFiles as $file) {
            $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            $events = array_filter($lines, fn ($l) => str_contains($l, 'oauth.refresh_token_reuse'));
            $reuseEvents = array_merge($reuseEvents, array_values($events));
        }
        $reuse7d = count($reuseEvents);

        $reuse24h = count(array_filter($reuseEvents, function ($l) {
            $m = [];
            preg_match('/"time":"([^"]+)"/', $l, $m);
            return isset($m[1]) && strtotime($m[1]) > now()->subHours(24)->getTimestamp();
        }));

        $this->line("Reuse incidents (7d):        {$reuse7d}");
        $this->line("Reuse incidents (24h):       {$reuse24h}");

        // ─── 2. Ringkasan reuse dari log (detail) ───
        if ($reuse7d > 0) {
            $this->line('');
            $this->line('Recent reuse incidents:');
            $recent = array_slice(array_reverse($reuseEvents), 0, 5);
            foreach ($recent as $line) {
                $this->line('  - ' . $this->truncate($line, 140));
            }
        }

        // ─── 3. Token aktif ───
        $this->line('');
        $activeTokens = DB::table('personal_access_tokens')
            ->whereNull('revoked_at')
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->count();

        $this->line("Active access tokens:        {$activeTokens}");

        // ─── 4. Refresh token aktif (belum expired) ───
        $activeRefresh = DB::table('personal_access_tokens')
            ->whereNotNull('refresh_token_hash')
            ->whereNull('revoked_at')
            ->where('refresh_expires_at', '>', now())
            ->count();

        $this->line("Active refresh tokens:       {$activeRefresh}");

        // ─── 5. Sesi per user (top 5) ───
        $this->line('');
        $this->line('Sessions per user (top 5):');
        $topUsers = DB::table('personal_access_tokens')
            ->select('tokenable_id', DB::raw('COUNT(*) as total'))
            ->whereNull('revoked_at')
            ->groupBy('tokenable_id')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        foreach ($topUsers as $u) {
            $this->line("  - user_id={$u->tokenable_id}: {$u->total} sesi");
        }

        // ─── 6. Family (device) aktif ───
        $activeFamilies = DB::table('personal_access_tokens')
            ->whereNotNull('oauth_family_id')
            ->whereNull('revoked_at')
            ->distinct()
            ->count('oauth_family_id');

        $this->line('');
        $this->line("Active device families:      {$activeFamilies}");

        $this->line('');
        $this->info('Laporan selesai.');

        return 0;
    }

    protected function truncate(string $str, int $max): string
    {
        return strlen($str) > $max ? substr($str, 0, $max) . '...' : $str;
    }
}
