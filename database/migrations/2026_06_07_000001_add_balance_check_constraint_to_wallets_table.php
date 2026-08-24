<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Tambah CHECK constraint agar balance / locked_balance tidak negatif.
     * Only applies to MySQL/MariaDB 10.2+ yang support CHECK constraint.
     */
    public function up(): void
    {
        // CHECK constraint hanya didukung MySQL/MariaDB, tidak SQLite
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE wallets ADD CONSTRAINT chk_wallet_balance CHECK (balance >= 0 AND locked_balance >= 0)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE wallets DROP CONSTRAINT chk_wallet_balance');
        }
    }
};
