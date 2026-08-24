<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wallet_transactions', function (Blueprint $table) {
            $table->text('qr_code')->nullable()->after('snap_token');
            $table->text('qr_string')->nullable()->after('qr_code');
            $table->string('va_number')->nullable()->after('qr_string');
            $table->string('va_bank')->nullable()->after('va_number');
        });
    }

    public function down(): void
    {
        Schema::table('wallet_transactions', function (Blueprint $table) {
            $table->dropColumn(['qr_code', 'qr_string', 'va_number', 'va_bank']);
        });
    }
};
