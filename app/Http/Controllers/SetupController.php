<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class SetupController extends Controller
{
    private const PROGRESS_FILE = 'install-progress.json';
    private const INSTALLED_FILE = 'installed';

    private function getProgress(): ?array
    {
        $path = storage_path(self::PROGRESS_FILE);
        if (!file_exists($path)) {
            return null;
        }
        return json_decode(file_get_contents($path), true);
    }

    private function saveProgress(int $step, string $status): void
    {
        file_put_contents(storage_path(self::PROGRESS_FILE), json_encode([
            'step' => $step,
            'status' => $status,
            'updated_at' => now()->toDateTimeString(),
        ]));
    }

    private function hasInstalled(): bool
    {
        return file_exists(storage_path(self::INSTALLED_FILE));
    }

    private function getCurrentStep(): int
    {
        $progress = $this->getProgress();
        return $progress ? (int) $progress['step'] : 1;
    }

    // ─────────────────────────────────────────
    // STEP 1 — Form database
    // ─────────────────────────────────────────
    public function index()
    {
        // Jika sudah installed → redirect ke home
        if ($this->hasInstalled()) {
            return redirect('/');
        }

        $progress = $this->getProgress();
        $currentStep = $progress ? (int) $progress['step'] : 1;

        // Jika step > 1 → redirect ke step tersebut
        if ($currentStep > 1) {
            return $currentStep === 2
                ? redirect()->route('setup.admin')
                : ($currentStep === 3
                    ? redirect()->route('setup.settings')
                    : redirect()->route('setup.complete'));
        }

        // Buat progress file jika belum ada
        if (!$progress) {
            $this->saveProgress(1, 'progress');
        }

        return view('setup.index');
    }

    // ─────────────────────────────────────────
    // STEP 1 — POST: Create Database
    // ─────────────────────────────────────────
    public function saveDatabase(Request $request)
    {
        if ($this->hasInstalled()) {
            return redirect('/');
        }

        $currentStep = $this->getCurrentStep();
        if ($currentStep !== 1) {
            return response()->json(['success' => false, 'message' => __('start_from_step_one')], 422);
        }

        $request->validate([
            'db_host'     => 'required|string|max:255',
            'db_port'     => 'required|string|max:10',
            'db_database' => 'required|string|max:64',
            'db_username' => 'required|string|max:255',
        ]);

        // Sanitasi nama database — hanya izinkan karakter aman untuk MySQL identifier
        $dbName = $request->db_database;
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $dbName)) {
            return response()->json([
                'success' => false,
                'message' => __('invalid_database_name'),
            ], 422);
        }

        // Test koneksi + CREATE DATABASE
        try {
            $pdo = new \PDO(
                "mysql:host={$request->db_host};port={$request->db_port}",
                $request->db_username,
                $request->db_password,
                [\PDO::ATTR_TIMEOUT => 5, \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]
            );
            // Create database — pakai variable yang sudah disanitasi
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}`");
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => __('connection_failed', ['error' => $e->getMessage()])], 422);
        }

        $configData = [
            'DB_HOST'     => trim($request->db_host),
            'DB_PORT'     => preg_replace('/[^0-9]/', '', $request->db_port),
            'DB_DATABASE' => $dbName,
            'DB_USERNAME' => trim($request->db_username),
            'DB_PASSWORD' => $request->db_password ?? '',
        ];

        // Simpan config ke file sementara — strict permission agar tidak terbaca publik
        $configPath = storage_path('install-config.json');
        file_put_contents($configPath, json_encode($configData));
        chmod($configPath, 0600);

        // Write .env di step 1 - ini akan trigger restart
        $this->writeEnv($configData);

        // Update progress ke step 2
        $this->saveProgress(2, 'progress');

        return response()->json([
            'success' => true,
            'redirect' => route('setup.admin'),
        ]);
    }

    // ─────────────────────────────────────────
    // Test koneksi (AJAX)
    // ─────────────────────────────────────────
    public function testDatabase(Request $request)
    {
        try {
            new \PDO(
                "mysql:host={$request->db_host};port={$request->db_port}",
                $request->db_username,
                $request->db_password,
                [\PDO::ATTR_TIMEOUT => 5, \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]
            );
            return response()->json(['success' => true, 'message' => __('connection_success')]);
        } catch (\Exception $e) {
            Log::error('DB connection failed: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => __('connection_failed', ['error' => $e->getMessage()])]);
        }
    }

    // ─────────────────────────────────────────
    // STEP 2 — Form admin (GET & POST)
    // ─────────────────────────────────────────
    public function admin(Request $request)
    {
        // Jika sudah installed → redirect ke home
        if ($this->hasInstalled()) {
            return redirect('/');
        }

        $currentStep = $this->getCurrentStep();

        // Proteksi skip: step tidak sesuai
        if ($currentStep === 1) {
            return redirect()->route('setup.index');
        }
        if ($currentStep >= 3) {
            return $currentStep === 3
                ? redirect()->route('setup.settings')
                : redirect()->route('setup.complete');
        }

        // POST: Proses migrate + seed + create admin
        if ($request->isMethod('post')) {
            return $this->processAdmin($request);
        }

        // GET: Tampilkan form admin
        return view('setup.admin');
    }

    // ─────────────────────────────────────────
    // STEP 3 — App Settings (GET & POST)
    // ─────────────────────────────────────────
    public function settings(Request $request)
    {
        // Jika sudah installed → redirect ke home
        if ($this->hasInstalled()) {
            return redirect('/');
        }

        $currentStep = $this->getCurrentStep();

        // Proteksi skip: step tidak sesuai
        if ($currentStep === 1) {
            return redirect()->route('setup.index');
        }
        if ($currentStep === 2) {
            return redirect()->route('setup.admin');
        }
        if ($currentStep >= 4) {
            return redirect()->route('setup.complete');
        }

        // POST: Simpan settings
        if ($request->isMethod('post')) {
            return $this->saveAppSettings($request);
        }

        // GET: Tampilkan form
        return view('setup.settings');
    }

    // ─────────────────────────────────────────
    // Simpan App Settings
    // ─────────────────────────────────────────
    private function saveAppSettings(Request $request)
    {
        $currentStep = $this->getCurrentStep();
        if ($currentStep !== 3) {
            return response()->json(['success' => false, 'message' => __('start_from_step_one')], 422);
        }

        $this->logSetup('START saveAppSettings');

        $envData = [];

        // App Name - jika diisi, simpan ke .env
        if ($request->filled('app_name')) {
            $envData['APP_NAME'] = $request->app_name;
            $this->logSetup('App name: ' . $request->app_name);
        }

        // Upload Header Logo - jika ada file
        if ($request->hasFile('logo')) {
            try {
                $logo = $request->file('logo');
                $logoPath = $logo->storeAs('app', 'logo.' . $logo->getClientOriginalExtension(), 'public');
                $envData['APP_LOGO'] = '/storage/' . $logoPath;
                $this->logSetup('Logo uploaded: ' . $logoPath);
            } catch (\Exception $e) {
                $this->logSetup('ERROR: Logo upload failed: ' . $e->getMessage());
            }
        }

        // Upload Favicon - jika ada file
        if ($request->hasFile('favicon')) {
            try {
                $favicon = $request->file('favicon');
                $faviconPath = $favicon->storeAs('app', 'favicon.' . $favicon->getClientOriginalExtension(), 'public');
                $envData['APP_FAVICON'] = '/storage/' . $faviconPath;
                $this->logSetup('Favicon uploaded: ' . $faviconPath);
            } catch (\Exception $e) {
                $this->logSetup('ERROR: Favicon upload failed: ' . $e->getMessage());
            }
        }

        // Update .env jika ada data baru
        if (!empty($envData)) {
            $this->writeEnv($envData);
            $this->logSetup('Updated .env');
        }

        // Tandai sudah terinstall (setelah settings)
        file_put_contents(storage_path(self::INSTALLED_FILE), now()->toDateTimeString());
        $this->logSetup('Installed file created');

        // Update progress ke step 4
        $this->saveProgress(4, 'installed');
        $this->logSetup('Progress updated to step 4 (installed)');

        $this->logSetup('Return success response');
        return response()->json([
            'success' => true,
            'redirect' => route('setup.complete'),
        ]);
    }

    // ─────────────────────────────────────────
    // Proses: migrate + seed + create admin
    // ─────────────────────────────────────────
    private function processAdmin(Request $request)
    {
        $this->logSetup('START processAdmin');

        $currentStep = $this->getCurrentStep();
        if ($currentStep !== 2) {
            $this->logSetup('ERROR: Step not valid. Current step: ' . $currentStep);
            return response()->json(['success' => false, 'message' => __('start_from_step_one')], 422);
        }

        $this->logSetup('Validation starting...');
        $request->validate([
            'name'     => 'required|string|max:100',
            'username' => 'required|string|min:3|max:50',
            'email'    => 'required|email',
            'password' => 'required|min:8|confirmed',
        ]);
        $this->logSetup('Validation passed');

        // Baca config
        $configPath = storage_path('install-config.json');
        if (!file_exists($configPath)) {
            $this->logSetup('ERROR: Config file not found: ' . $configPath);
            return response()->json(['success' => false, 'message' => __('config_not_found')], 422);
        }
        $config = json_decode(file_get_contents($configPath), true);
        $this->logSetup('Config loaded');

        // Apply config ke Laravel
        config(['database.connections.mysql.host'     => $config['DB_HOST']]);
        config(['database.connections.mysql.port'     => $config['DB_PORT']]);
        config(['database.connections.mysql.database' => $config['DB_DATABASE']]);
        config(['database.connections.mysql.username' => $config['DB_USERNAME']]);
        config(['database.connections.mysql.password' => $config['DB_PASSWORD'] ?? '']);
        DB::purge('mysql');
        DB::reconnect('mysql');
        $this->logSetup('DB reconnected');

        // Jalankan migrate
        $this->logSetup('Migrate starting...');
        try {
            Artisan::call('migrate', ['--force' => true]);
        } catch (\Exception $e) {
            $this->logSetup('ERROR: Migrasi gagal: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => __('migration_failed', ['error' => $e->getMessage()])], 422);
        }
        $this->logSetup('Migrate completed');

        // Jalankan seeder
        $this->logSetup('Seed starting...');
        try {
            Artisan::call('db:seed', ['--force' => true]);
        } catch (\Exception $e) {
            $this->logSetup('ERROR: Seeder gagal: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => __('seeder_failed', ['error' => $e->getMessage()])], 422);
        }
        $this->logSetup('Seed completed');

        // Cek unique username dan email setelah migrate
        $existingUser = DB::table('users')
            ->where('username', $request->username)
            ->orWhere('email', $request->email)
            ->first();

        if ($existingUser) {
            if ($existingUser->username === $request->username) {
                $this->logSetup('ERROR: Username already exists: ' . $request->username);
                return response()->json(['success' => false, 'message' => __('username_taken')], 422);
            }
            if ($existingUser->email === $request->email) {
                $this->logSetup('ERROR: Email already exists: ' . $request->email);
                return response()->json(['success' => false, 'message' => __('email_already_taken')], 422);
            }
        }
        $this->logSetup('Unique check passed');

        // Hapus config temp
        @unlink($configPath);
        $this->logSetup('Config temp deleted');

        // Create admin user
        $this->logSetup('Create user starting...');
        try {
            DB::table('users')->insert([
                'name'       => $request->name,
                'username'   => $request->username,
                'email'      => $request->email,
                'password'   => Hash::make($request->password),
                'role'       => 'admin',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Exception $e) {
            $this->logSetup('ERROR: Gagal membuat akun: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => __('failed_create_account', ['error' => $e->getMessage()])], 422);
        }
        $this->logSetup('Create user completed');

        // Hapus installed file - karena ada step tambahan (settings)
        // Nanti baru buat installed di step final
        // file_put_contents(storage_path(self::INSTALLED_FILE), now()->toDateTimeString());
        // this->logSetup('Installed file created');

        // Update progress ke step 3 (settings)
        $this->saveProgress(3, 'progress');
        $this->logSetup('Progress updated to step 3 (settings)');

        $this->logSetup('Return success response');
        return response()->json([
            'success' => true,
            'redirect' => route('setup.settings'),
        ]);
    }

    // ─────────────────────────────────────────
    // STEP 4 — Halaman selesai
    // ─────────────────────────────────────────
    public function complete()
    {
        // Cek utama: installed file - ini adalah tanda yang lebih reliable
        if (!file_exists(storage_path(self::INSTALLED_FILE))) {
            // Bukan installed → redirect sesuai step
            $progress = $this->getProgress();
            $step = $progress ? (int) $progress['step'] : 1;
            return $step === 1
                ? redirect()->route('setup.index')
                : ($step === 2
                    ? redirect()->route('setup.admin')
                    : redirect()->route('setup.settings'));
        }

        return view('setup.complete');
    }

    // ─────────────────────────────────────────
    // HELPER — tulis .env
    // ─────────────────────────────────────────
    private function writeEnv(array $data): void
    {
        $envPath = base_path('.env');
        $env     = file_get_contents($envPath);

        foreach ($data as $key => $value) {
            // Validasi key — hanya izinkan format Laravel env variable (UPPER_CASE)
            if (!preg_match('/^[A-Z_]+$/', $key)) {
                $this->logSetup("WARNING: Skipped invalid env key: {$key}");
                continue;
            }

            // Validasi value — tolak jika mengandung newline (cegah env injection)
            if (is_string($value) && preg_match('/[\r\n]/', $value)) {
                $this->logSetup("WARNING: Skipped env key {$key} — value contains newline");
                continue;
            }

            // Quote value jika mengandung spasi atau karakter spesial shell
            if (is_string($value) && (preg_match('/[\s#$\\\\\'"]/', $value) || $value === '')) {
                $value = '"' . str_replace(['"', '\\'], ['\\"', '\\\\'], $value) . '"';
            }

            $escapedKey = preg_quote($key, '/');
            if (preg_match("/^{$escapedKey}=/m", $env)) {
                $env = preg_replace("/^{$escapedKey}=.*/m", "{$key}={$value}", $env);
            } else {
                $env .= "\n{$key}={$value}";
            }
        }

        file_put_contents($envPath, $env);
    }

    // ─────────────────────────────────────────
    // HELPER — Logging
    // ─────────────────────────────────────────
    private function logSetup(string $message): void
    {
        $logPath = storage_path('logs/setup-process.log');
        $logMessage = '[' . now()->toDateTimeString() . '] ' . $message . PHP_EOL;
        file_put_contents($logPath, $logMessage, FILE_APPEND);
    }
}
