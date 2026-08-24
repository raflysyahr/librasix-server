<?php

namespace App\Modules\Loan\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Carbon\Carbon;
use Illuminate\Support\Str;
use App\Modules\Catalog\Models\Book;
use App\Modules\User\Models\User;

class BookLoan extends Model
{
    use HasFactory;

    protected $fillable = [
        'loan_code', 'user_id', 'book_id', 'loan_date', 'due_date',
        'return_date', 'status', 'fine_amount', 'fine_paid', 'notes', 'loan_duration_days',
        'current_page', 'total_pages', 'bookmark_notes', 'last_read_at',
        'is_extended', 'extended_at', 'pickup_at',
        'deposit_amount', 'deposit_status', 'deposit_paid_at', 'deposit_refunded_at'
    ];

    protected $casts = [
        'loan_date' => 'date',
        'due_date' => 'date',
        'return_date' => 'date',
        'last_read_at' => 'datetime',
        'extended_at' => 'datetime',
        'current_page' => 'integer',
        'total_pages' => 'integer',
        'is_extended' => 'boolean',
        'deposit_amount' => 'decimal:2',
        'deposit_paid_at' => 'datetime',
        'deposit_refunded_at' => 'datetime',
        'pickup_at' => 'datetime',
        'fine_paid' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function book()
    {
        return $this->belongsTo(Book::class);
    }

    public function getDaysOverdueAttribute(): int
    {
        if ($this->return_date) {
            return max(0, $this->due_date->diffInDays($this->return_date, false));
        }
        if (now()->gt($this->due_date)) {
            return (int) $this->due_date->diffInDays(now());
        }
        return 0;
    }

    public function calculateFine(): float
    {
        $daysOverdue = $this->days_overdue;
        $baseFine = $daysOverdue * ($this->book?->late_fee_per_day ?? 1000);
        return $baseFine * ($this->book?->fine_multiplier ?? 1);
    }

    public function calculateReplacementFee(): float
    {
        return $this->book?->replacement_price ?? ($this->book?->late_fee_per_day * 100);
    }

    public function getDaysRemainingAttribute(): int
    {
        if ($this->status === 'returned') return 0;
        return max(0, (int) now()->diffInDays($this->due_date, false));
    }

    public function getProgressPercentAttribute(): int
    {
        if (!$this->total_pages || $this->total_pages == 0) return 0;
        return min(100, round(($this->current_page / $this->total_pages) * 100));
    }

    public function updateBookmark(int $page, ?string $notes = null): void
    {
        $this->update([
            'current_page' => $page,
            'bookmark_notes' => $notes,
            'last_read_at' => now(),
        ]);
    }

    public function canExtend(): bool
    {
        if ($this->status === 'returned') {
            return false;
        }

        if (now()->gt($this->due_date)) {
            return false;
        }
        $daysUntilDue = now()->diffInDays($this->due_date, false);

        if ($daysUntilDue > 1) {
            return false;
        }


        $hasQueue = Booking::where('book_id', $this->book_id)
            ->where('status', 'waiting')
            ->exists();

        if ($hasQueue) {
            return false;
        }

        $lastExtendedReturn = self::where('book_id', $this->book_id)
            ->where('user_id', $this->user_id)
            ->where('status', 'returned')
            ->where('is_extended', true)
            ->whereNotNull('return_date')
            ->where('id', '!=', $this->id)
            ->orderByDesc('return_date')
            ->first();

        if ($lastExtendedReturn) {
            $daysSinceExtended = $lastExtendedReturn->return_date->diffInDays(now());
            if ($daysSinceExtended < 7) {
                return false;
            }
        }

        return true;
    }

    public function cooldownEndsAt(): ?Carbon
    {
        $lastExtendedReturn = self::where('book_id', $this->book_id)
            ->where('user_id', $this->user_id)
            ->where('status', 'returned')
            ->where('is_extended', true)
            ->whereNotNull('return_date')
            ->orderByDesc('return_date')
            ->first();

        if (!$lastExtendedReturn) {
            return null;
        }

        $cooldownEnd = $lastExtendedReturn->return_date->addDays(7);

        return now()->lt($cooldownEnd) ? $cooldownEnd : null;
    }

    public function extend(): bool
    {
        if (!$this->canExtend()) {
            return false;
        }

        $newDueDate = $this->due_date->addDays(3);

        $this->update([
            'due_date' => $newDueDate,
            'is_extended' => true,
            'extended_at' => now(),
            'loan_duration_days' => $this->loan_duration_days + 3,
        ]);

        return true;
    }

    public static function generateCode(): string
    {
        return 'LN-' . strtoupper(uniqid());
    }

    public function requiresDeposit(): bool
    {
        return $this->book?->requiresDeposit() ?? false;
    }

    public function hasDeposit(): bool
    {
        return $this->deposit_status !== 'none' && $this->deposit_status !== null;
    }

    public function isDepositPaid(): bool
    {
        return $this->deposit_status === 'paid';
    }

    public function isDepositPending(): bool
    {
        return $this->deposit_status === 'pending';
    }

    public function payDeposit(): bool
    {
        if (!$this->requiresDeposit()) {
            return true;
        }

        $this->update([
            'deposit_status' => 'paid',
            'deposit_paid_at' => now(),
        ]);

        return true;
    }

    public function refundDeposit(): bool
    {
        if (!$this->hasDeposit() || !$this->isDepositPaid()) {
            return false;
        }

        $this->update([
            'deposit_status' => 'refunded',
            'deposit_refunded_at' => now(),
        ]);

        return true;
    }

    public function forfeitDeposit(): bool
    {
        if (!$this->hasDeposit() || !$this->isDepositPaid()) {
            return false;
        }

        $this->update([
            'deposit_status' => 'forfeited',
        ]);

        return true;
    }

    // QR verification methods
    public function generateQrToken(): array
    {
        // Jika sudah pernah di-scan (ada token used=1), hentikan generate baru.
        $used = LoanQrVerification::where('loan_id', $this->id)
            ->where('used', true)
            ->exists();
        if ($used) {
            return [
                'plain'    => null,
                'hash'     => null,
                'url'      => null,
                'expiry'   => null,
                'consumed' => true,
            ];
        }

        // Hapus token lama yang belum dipakai agar tidak menumpuk
        LoanQrVerification::where('loan_id', $this->id)
            ->where('used', false)
            ->delete();

        $plain = Str::random(32);
        $hash = hash('sha256', $plain);
        $expiry = now()->addMinutes(15);

        LoanQrVerification::create([
            'loan_id' => $this->id,
            'token_hash' => $hash,
            'token_expiry' => $expiry,
            'used' => false,
            'generated_at' => now(),
        ]);

        return [
            'plain' => $plain,
            'hash' => $hash,
            'url' => $this->id . '.' . $plain,
            'expiry' => $expiry->toIso8601String(),
        ];
    }
}
