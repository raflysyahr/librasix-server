<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->unsignedTinyInteger('fine_multiplier')
                ->default(1)
                ->after('late_fee_per_day')
                ->comment('Pengali denda per risk level (low=1, medium=2, high=3)');
        });

        // Backfill dari risk_level (sesuai getFineMultiplierAttribute)
        DB::table('books')->where('risk_level', 'high')->update(['fine_multiplier' => 3]);
        DB::table('books')->where('risk_level', 'medium')->update(['fine_multiplier' => 2]);
        DB::table('books')->where('risk_level', 'low')->orWhereNull('risk_level')->update(['fine_multiplier' => 1]);
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->dropColumn('fine_multiplier');
        });
    }
};
