<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('oauth_codes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('client_id', 100);
            $table->string('redirect_uri', 255);
            $table->string('code_hash', 64)->unique();
            $table->string('code_challenge', 128)->nullable();
            $table->string('code_challenge_method', 10)->default('S256');
            $table->timestamp('expires_at');
            $table->boolean('used')->default(false);
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('oauth_codes');
    }
};
