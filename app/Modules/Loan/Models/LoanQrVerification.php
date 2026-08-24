<?php

namespace App\Modules\Loan\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class LoanQrVerification extends Model
{
    use HasFactory;

    protected $table = 'loan_qr_verifications';

    public $timestamps = false;

    protected $fillable = [
        'loan_id',
        'token_hash',
        'token_expiry',
        'used',
        'generated_at',
    ];

    protected $casts = [
        'token_expiry' => 'datetime',
        'generated_at' => 'datetime',
        'used' => 'boolean',
    ];

    // Opsional: relasi ke BookLoan jika dibutuhkan.
    // Tidak perlu FK karena modular.
}