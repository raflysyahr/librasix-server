<?php
namespace App\Modules\Payment\Models;

use App\Modules\User\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Wallet extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'balance',
        'locked_balance',
    ];

    protected $casts = [
        'balance'        => 'decimal:2',
        'locked_balance' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function isBalanceSufficient($amount): bool
    {
        return $this->balance >= $amount;
    }

    public function addBalance($amount): void
    {
        $this->increment('balance', $amount);
    }

    public function lockBalance($amount): void
    {
        if (!$this->isBalanceSufficient($amount)) {
            throw new \RuntimeException('Saldo tidak mencukupi untuk transaksi ini.');
        }
        $this->decrement('balance', $amount);
        $this->increment('locked_balance', $amount);
    }

    public function unlockBalance($amount): void
    {
        $this->decrement('locked_balance', $amount);
        $this->increment('balance', $amount);
    }

    public function deductFine($depositAmount, $fineAmount): void
    {
        $refund = max(0, $depositAmount - $fineAmount);
        $this->decrement('locked_balance', $depositAmount);
        $this->increment('balance', $refund);
    }
}
