<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            if (!Schema::hasColumn('books', 'ebook_file')) {
                $table->string('ebook_file', 255)->nullable()->after('cover');
            }
            if (!Schema::hasColumn('books', 'ebook_pages')) {
                $table->integer('ebook_pages')->nullable()->after('ebook_file');
            }
        });
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->dropColumn(['ebook_file', 'ebook_pages']);
        });
    }
};