<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateBooksTable extends Migration
{
    public function up()
    {
        Schema::create('books', function (Blueprint $table) {
            $table->id();
            $table->string('isbn')->unique()->nullable();
            $table->string('title');
            $table->string('slug')->unique();

            $table->foreignId('author_id')->constrained()->cascadeOnDelete();
            $table->foreignId('publisher_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();

            $table->smallInteger('publish_year');
            $table->integer('total_pages')->nullable();
            $table->string('language')->default('Indonesia');
            $table->string('cover')->nullable();
            $table->text('synopsis')->nullable();

            $table->integer('stock')->default(1);
            $table->integer('available_stock')->default(1);

            $table->decimal('late_fee_per_day', 8, 2)->default(1000);
            $table->boolean('is_active')->default(true);

            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('books');
    }
}


























