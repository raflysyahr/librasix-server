<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */

    public function up()
{
    Schema::create('withdrawals', function (Blueprint $table) {
        $table->id();
        $table->foreignId('user_id')->constrained()->onDelete('cascade');
        $table->decimal('amount', 15, 2);
        $table->enum('account_type', ['bank', 'gopay', 'ovo', 'dana']);
        $table->string('account_number');
        $table->string('account_name');
        $table->enum('status', [
            'pending',
            'approved',
            'rejected'
        ])->default('pending');
        $table->text('note')->nullable();
        $table->timestamp('processed_at')->nullable();
        $table->timestamps();
    });
}








    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('withdrawals');
    }
};
