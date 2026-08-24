<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Tidak jadi drop unique constraint
        // Unique constraint tetap dipertahankan untuk mencegah duplikasi
        // Aplikasi akan menghapus record lama (completed/cancelled) sebelum booking baru
    }

    public function down(): void
    {
        // Nothing to do
    }
};
