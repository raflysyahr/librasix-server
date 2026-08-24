<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('book_loans', function (Blueprint $table) {
            $table->integer('current_page')->default(0)->after('return_date');
            $table->integer('total_pages')->default(0)->after('current_page');
            $table->text('bookmark_notes')->nullable()->after('total_pages');
            $table->timestamp('last_read_at')->nullable()->after('bookmark_notes');
        });
    }

    public function down(): void
    {
        Schema::table('book_loans', function (Blueprint $table) {
            $table->dropColumn(['current_page', 'total_pages', 'bookmark_notes', 'last_read_at']);
        });
    }
};