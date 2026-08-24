<?php
namespace App\Modules\Payment\Models;

use App\Modules\User\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WalletTransaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'order_id',
        'snap_token',
        'type',
        'amount',
        'status',
        'expired_at',
        'description',
        'qr_code',
        'qr_string',
        'va_number',
        'va_bank',
    ];

    protected $casts = [
        'expired_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function isProcessed(): bool
    {
        return $this->status === 'success';
    }
}
