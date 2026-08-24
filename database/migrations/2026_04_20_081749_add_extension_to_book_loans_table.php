<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('book_loans', function (Blueprint $table) {
            $table->boolean('is_extended')->default(false)->after('last_read_at');
            $table->timestamp('extended_at')->nullable()->after('is_extended');
        });
    }

    public function down(): void
    {
        Schema::table('book_loans', function (Blueprint $table) {
            $table->dropColumn(['is_extended', 'extended_at']);
        });
    }
};