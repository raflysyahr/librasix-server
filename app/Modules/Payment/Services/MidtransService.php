<?php

namespace App\Modules\Payment\Services;

use App\Modules\Payment\Models\Wallet;
use App\Modules\Payment\Models\WalletTransaction;
use App\Modules\User\Models\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Proses status transaksi Midtrans — dipakai bersama oleh:
 *  - PaymentController::notification()  (callback server-to-server dari Midtrans)
 *  - WalletController::checkStatus()     (polling dari frontend, fallback kalau callback gagal)
 *
 * Memisahkan "apa yang dilakukan terhadap status tertentu" dari sumbernya
 * (callback vs polling), agar logika tidak duplikat.
 */
class MidtransService
{
    /**
     * Proses status transaksi. Mengembalikan true jika status berubah.
     */
    public function processStatus(WalletTransaction $transaction, string $transStatus, ?string $fraudStatus = null): bool
    {
        if ($transaction->status === 'success') {
            Log::info('[MIDTRANS] Already processed', ['order_id' => $transaction->order_id]);
            return false;
        }

        if ($transStatus === 'settlement' || ($transStatus === 'capture' && $fraudStatus === 'accept')) {
            $this->handleSuccess($transaction);
            return true;
        }

        if (in_array($transStatus, ['cancel', 'deny', 'expire'])) {
            $this->handleFailed($transaction, $transStatus);
            return true;
        }

        // pending / status lain → tidak ada perubahan
        return false;
    }

    private function handleSuccess(WalletTransaction $transaction): void
    {
        DB::transaction(function () use ($transaction) {
            $wallet = Wallet::where('user_id', $transaction->user_id)
                ->lockForUpdate()
                ->first();

            if (!$wallet) {
                throw new \Exception('Wallet not found for user: ' . $transaction->user_id);
            }

            $transaction->update(['status' => 'success']);

            $wallet->increment('balance', $transaction->amount);

            Log::info('[MIDTRANS] Topup success', [
                'user_id'     => $transaction->user_id,
                'amount'      => $transaction->amount,
                'new_balance' => $wallet->fresh()->balance,
            ]);

            Notification::create([
                'user_id' => $transaction->user_id,
                'title'   => 'Topup Berhasil',
                'message' => 'Saldo wallet kamu berhasil ditambahkan sebesar Rp ' .
                             number_format($transaction->amount, 0, ',', '.'),
                'type'    => 'success',
                'icon'    => 'check-circle',
            ]);
        });
    }

    private function handleFailed(WalletTransaction $transaction, string $reason): void
    {
        $statusMap = [
            'cancel' => 'failed',
            'deny'   => 'failed',
            'expire' => 'expired',
        ];

        $newStatus = $statusMap[$reason] ?? 'failed';

        $transaction->update(['status' => $newStatus]);

        Log::info('[MIDTRANS] Payment failed', [
            'order_id' => $transaction->order_id,
            'reason'   => $reason,
        ]);

        Notification::create([
            'user_id' => $transaction->user_id,
            'title'   => 'Topup Gagal',
            'message' => 'Topup sebesar Rp ' . number_format($transaction->amount, 0, ',', '.') .
                         ' ' . ($reason === 'expire' ? 'kadaluarsa' : 'gagal/dibatalkan') . '.',
            'type'    => 'error',
            'icon'    => 'x-circle',
        ]);
    }
}
