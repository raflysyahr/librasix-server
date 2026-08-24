<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->enum('risk_level', ['low', 'medium', 'high'])->default('low')->after('shelf_location');
            $table->decimal('replacement_price', 10, 0)->nullable()->after('risk_level');
        });
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->dropColumn(['risk_level', 'replacement_price']);
        });
    }
};