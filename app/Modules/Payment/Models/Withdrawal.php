<?php
namespace App\Modules\Payment\Models;

use App\Modules\User\Models\User;
use Illuminate\Database\Eloquent\Model;

class Withdrawal extends Model
{
    protected $fillable = [
        'user_id',
        'amount',
        'account_type',
        'account_number',
        'account_name',
        'status',
        'note',
        'processed_at',
    ];

    protected $casts = [
        'processed_at' => 'datetime',
        'amount'       => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
