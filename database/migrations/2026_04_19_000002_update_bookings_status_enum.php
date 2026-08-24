<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // First, update existing records to 'waiting'
        \DB::table('bookings')->update(['status' => 'waiting']);
        
        // Drop and recreate the column with new enum values
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn('status');
            $table->enum('status', ['waiting', 'active', 'expired', 'completed', 'cancelled'])->default('waiting')->after('book_id');
            $table->timestamp('activated_at')->nullable()->after('expires_at');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn('activated_at');
            $table->enum('status', ['pending', 'fulfilled', 'cancelled', 'expired'])->default('pending')->change();
        });
    }
};