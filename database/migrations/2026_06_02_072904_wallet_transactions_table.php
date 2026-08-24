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
    Schema::create('wallet_transactions', function (Blueprint $table) {
        $table->id();
        $table->foreignId('user_id')->constrained()->onDelete('cascade');
        $table->string('order_id')->unique();
        $table->enum('type', [
            'topup',
            'deposit_lock',
            'deposit_unlock',
            'fine',
            'withdraw'
        ]);
        $table->decimal('amount', 15, 2);
        $table->enum('status', [
            'pending',
            'success',
            'failed',
            'expired'
        ])->default('pending');
        $table->string('description')->nullable();
        $table->timestamps();
    });
}





    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
