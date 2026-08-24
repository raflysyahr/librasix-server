<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel penyimpanan token QR verifikasi pinjaman.
     *
     * CATATAN: tabel ini SUDAH ada di DB production (dibuat manual via SQL
     * langsung saat fitur QR dikembangkan — tanpa file migration). Migration ini
     * dibuat belakangan supaya fresh install / test suite (sqlite :memory:)
     * punya tabel yang sama. Guard `hasTable` menjaga DB production yang sudah
     * punya tabel agar tidak error "table already exists".
     */
    /** Tandai apakah migration ini yang membuat tabel (vs tabel sudah ada). */
    protected bool $created = false;

    public function up(): void
    {
        if (Schema::hasTable('loan_qr_verifications')) {
            return; // tabel sudah ada di production (dibuat manual) — jangan sentuh
        }

        $this->created = true;

        Schema::create('loan_qr_verifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('loan_id');          // no FK (modular monolith)
            $table->string('token_hash', 255);              // SHA256 dari raw token
            $table->timestamp('token_expiry');              // TTL 15 menit
            $table->boolean('used')->default(false);        // single-use
            $table->timestamp('generated_at')->useCurrent();
        });
    }

    public function down(): void
    {
        // Hanya drop kalau migration ini yang membuat tabel (fresh install).
        // Di production (tabel sudah ada sebelum migration), down() no-op —
        // mencegah rollback menghapus data QR asli.
        if ($this->created) {
            Schema::dropIfExists('loan_qr_verifications');
        }
    }
};
