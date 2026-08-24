<?php
namespace App\Modules\User\Models;

use App\Services\SmsService;
use App\Helpers\AssetHelper;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable, HasApiTokens;

    protected $fillable = [
        'username', 'name', 'email', 'password', 'role', 'avatar', 'phone', 'address', 'is_active',
        'phone_verified', 'phone_verify_code', 'phone_verify_expires_at'
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'phone_verified' => 'boolean',
        'phone_verify_expires_at' => 'datetime',
    ];

    public function getAvatarUrlAttribute(): string
    {
        return AssetHelper::image($this->avatar, 'images/default-avatar.png');
    }

    public function isPhoneVerified(): bool
    {
        return $this->phone_verified === true;
    }

    public function canVerifyPhone(): bool
    {
        if ($this->phone_verified) {
            return false;
        }

        if (!$this->phone_verify_code || !$this->phone_verify_expires_at) {
            return false;
        }

        return $this->phone_verify_expires_at->isFuture();
    }

    public function sendPhoneVerificationCode(): bool
    {
        if (!$this->phone) {
            return false;
        }

        $code = strtoupper(substr(md5(uniqid()), 0, 6));

        $this->update([
            'phone_verify_code' => $code,
            'phone_verify_expires_at' => now()->addMinutes(10),
        ]);

        $sms = new SmsService();
        $sms->sendOtp($this->phone, $code);

        return true;
    }

    public function verifyPhone(string $code): bool
    {
        if (!$this->canVerifyPhone()) {
            return false;
        }

        if (strtoupper($code) !== strtoupper($this->phone_verify_code)) {
            return false;
        }

        $this->update([
            'phone_verified' => true,
            'phone_verify_code' => null,
            'phone_verify_expires_at' => null,
        ]);

        return true;
    }

    public static function isTemporaryPhone(string $phone): bool
    {
        $phone = preg_replace('/[^0-9]/', '', $phone);
        $tempPrefixes = [
            '62811', '62812', '62813', '62814', '62815', '62816', '62817', '62818', '62819',
            '62821', '62822', '62823',
            '62852', '62853', '62854', '62855', '62856', '62857', '62858',
            '62877', '62878', '62879',
        ];

        foreach ($tempPrefixes as $prefix) {
            if (str_starts_with($phone, $prefix)) {
                return true;
            }
        }

        return false;
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function loans()
    {
        return $this->hasMany(\App\Modules\Loan\Models\BookLoan::class);
    }

    public function reviews()
    {
        return $this->hasMany(\App\Modules\Review\Models\Review::class);
    }

    public function activeLoans()
    {
        return $this->hasMany(\App\Modules\Loan\Models\BookLoan::class)->whereIn('status', ['active', 'overdue']);
    }

    public function overdueLoans()
    {
        return $this->hasMany(\App\Modules\Loan\Models\BookLoan::class)->where('status', 'overdue');
    }

    public function totalFines()
    {
        return $this->loans()
            ->where('fine_amount', '>', 0)
            ->where('fine_paid', false)
            ->sum('fine_amount');
    }

    public function notifications()
    {
        return $this->hasMany(Notification::class)->latest();
    }

    public function unreadNotifications()
    {
        return $this->hasMany(Notification::class)->where('is_read', false);
    }

    public function sendEmailVerificationNotification()
    {
        $this->notify(new VerifyEmailNotification());
    }

    public function wallet()
    {
        return $this->hasOne(\App\Modules\Payment\Models\Wallet::class);
    }

    public function walletTransactions()
    {
        return $this->hasMany(\App\Modules\Payment\Models\WalletTransaction::class);
    }

    public function withdrawals()
    {
        return $this->hasMany(\App\Modules\Payment\Models\Withdrawal::class);
    }

    protected static function booted()
    {
        static::created(function ($user) {
            $user->wallet()->create([
                'balance'        => 0,
                'locked_balance' => 0,
            ]);
        });
    }
}
