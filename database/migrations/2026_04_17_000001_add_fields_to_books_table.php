<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->string('edition')->nullable()->after('total_pages');
            $table->decimal('weight', 8, 2)->nullable()->after('language');
            $table->decimal('width', 5, 1)->nullable()->after('weight');
            $table->decimal('length', 5, 1)->nullable()->after('width');
            $table->string('shelf_location', 20)->nullable()->after('length');
            $table->boolean('is_featured')->default(false)->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->dropColumn(['edition', 'weight', 'width', 'length', 'shelf_location', 'is_featured']);
        });
    }
};
