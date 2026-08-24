<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('loan_qr_verifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('loan_id'); // references book_loans, modular monolith avoids foreign keys
            $table->string('token_hash', 255); // SHA256 hash of the plain token
            $table->timestamp('token_expiry'); // 15 min TTL
            $table->boolean('used')->default(false);
            $table->timestamp('generated_at')->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('loan_qr_verifications');
    }
};
