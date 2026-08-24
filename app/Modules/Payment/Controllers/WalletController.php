<?php
namespace App\Modules\Payment\Controllers;

use App\Modules\Payment\Models\Wallet;
use App\Modules\Payment\Models\WalletTransaction;
use App\Modules\Payment\Models\Withdrawal;
use App\Modules\Payment\Services\MidtransService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class WalletController extends \App\Http\Controllers\Controller
{
    public function __construct()
    {
        \Midtrans\Config::$serverKey    = config('midtrans.server_key');
        \Midtrans\Config::$isProduction = config('midtrans.is_production');
        \Midtrans\Config::$isSanitized  = config('midtrans.is_sanitized');
        \Midtrans\Config::$is3ds        = config('midtrans.is_3ds');

        $this->midtrans = app(\App\Modules\Payment\Services\MidtransService::class);
    }

    protected MidtransService $midtrans;

    public function index(Request $request)
    {
        $user   = auth()->user();
        $wallet = $user->wallet ?? $user->wallet()->create([
            'balance' => 0, 'locked_balance' => 0,
        ]);

        $pendingTopup = $user->walletTransactions()
            ->where('type', 'topup')
            ->where('status', 'pending')
            ->latest()
            ->first();

        $query = auth()->user()->walletTransactions();

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $transactions = $query->latest()->paginate(10);

        return view('wallet.index', compact('wallet', 'transactions', 'pendingTopup', 'request'));
    }

    public function topup(Request $request)
    {
        Log::info('Midtrans topup');
        $request->validate([
            'amount'       => 'required|integer|min:10000|max:1000000',
            'payment_type' => 'required|in:qris,bank_transfer',
            'bank'         => 'nullable|required_if:payment_type,bank_transfer|in:bca,bni,bri,mandiri,permata',
        ]);

        Log::info('=====[Midtrans validate]=====');
        $user    = auth()->user();
        $orderId = 'TOPUP-' . $user->id . '-' . time();
        $amount  = $request->amount;

        \Midtrans\Config::$serverKey    = config('midtrans.server_key');
        \Midtrans\Config::$isProduction = config('midtrans.is_production');
        \Midtrans\Config::$isSanitized  = true;
        \Midtrans\Config::$is3ds        = true;

        $params = [
            'transaction_details' => [
                'order_id'     => $orderId,
                'gross_amount' => $amount,
            ],
            'customer_details' => [
                'first_name' => $user->name,
                'email'      => $user->email,
            ],
        ];

        try {
            WalletTransaction::create([
                'user_id'     => $user->id,
                'order_id'    => $orderId,
                'type'        => 'topup',
                'amount'      => $amount,
                'status'      => 'pending',
                'description' => __('wallet_desc_topup_via', ['method' => strtoupper($request->payment_type)]),
            ]);

            if ($request->payment_type === 'qris') {
                $params['payment_type'] = 'qris';
                $params['qris']         = ['acquirer' => 'gopay'];

                $params['item_details'] = [[
                    'id'       => 'topup',
                    'price'    => $amount,
                    'quantity' => 1,
                    'name'     => 'Topup Wallet',
                ]];
            } else {
                $params['payment_type']     = 'bank_transfer';
                $params['bank_transfer']    = ['bank' => $request->bank];
            }

            $response = \Midtrans\CoreApi::charge($params);

            Log::info('Midtrans QRIS response', [
                'transaction_status' => $response->transaction_status ?? null,
                'actions'            => $response->actions ?? null,
                'qr_string'          => $response->qr_string ?? null,
            ]);

            $qrCode   = null;
            $qrString = null;
            $vaNumber = null;
            $vaBank   = null;

            if ($request->payment_type === 'qris') {
                $qrCode   = $response->actions[0]->url ?? null;
                $qrString = $response->qr_string ?? null;
            } else {
                $vaNumbers = $response->va_numbers ?? [];
                if (!empty($vaNumbers)) {
                    $vaNumber = $vaNumbers[0]->va_number;
                    $vaBank   = $vaNumbers[0]->bank;
                }
                if ($request->bank === 'mandiri') {
                    $vaNumber = ($response->bill_key ?? '') . ' / ' . ($response->biller_code ?? '');
                    $vaBank   = 'mandiri';
                }
            }

            WalletTransaction::where('order_id', $orderId)
                ->where('user_id', $user->id)
                ->update([
                    'expired_at' => $response->expiry_time ?? now()->addHours(24),
                    'qr_code'    => $qrCode,
                    'qr_string'  => $qrString,
                    'va_number'  => $vaNumber,
                    'va_bank'    => $vaBank,
                ]);

            return redirect()->route('user.wallet.payment', [
                'order_id' => $orderId,
            ]);

        } catch (\Exception $e) {
            Log::error('Topup error: ' . $e->getMessage());
            return back()->with('error', __('wallet_payment_failed', ['message' => $e->getMessage()]));
        }
    }

    public function paymentPage(Request $request)
    {
        Log::info('paymentPage called', [
            'order_id' => $request->order_id,
            'user_id'  => auth()->id(),
        ]);

        $transaction = WalletTransaction::where('order_id', $request->order_id)
            ->where('user_id', auth()->id())
            ->where('type', 'topup')
            ->firstOrFail();

        if (in_array($transaction->status, ['success', 'failed', 'expired'])) {
            return redirect()->route('user.wallet.index')
                ->with('info', __('wallet_transaction_completed'));
        }

        $qrCode   = $transaction->qr_code;
        $qrString = $transaction->qr_string;
        $vaNumber = $transaction->va_number;
        $vaBank   = $transaction->va_bank;

        return view('wallet.payment', compact(
            'transaction',
            'qrCode',
            'qrString',
            'vaNumber',
            'vaBank'
        ));
    }

    public function checkStatus(Request $request)
    {
        $transaction = WalletTransaction::where('order_id', $request->order_id)
            ->where('user_id', auth()->id())
            ->first();

        if (!$transaction) {
            return response()->json(['status' => 'not_found'], 404);
        }

        // Kalau masih pending, cek langsung ke Midtrans API sebagai fallback
        // kalau callback (notification) gagal masuk (mis. ngrok timeout).
        if ($transaction->status === 'pending') {
            try {
                \Midtrans\Config::$serverKey    = config('midtrans.server_key');
                \Midtrans\Config::$isProduction = config('midtrans.is_production');

                $status = \Midtrans\Transaction::status($transaction->order_id);
                $transStatus = $status->transaction_status ?? null;
                $fraudStatus = $status->fraud_status ?? null;

                if ($transStatus) {
                    $this->midtrans->processStatus($transaction, $transStatus, $fraudStatus);
                }
            } catch (\Exception $e) {
                Log::warning('[MIDTRANS] Poll status check failed: ' . $e->getMessage());
            }
        }

        return response()->json([
            'status'  => $transaction->fresh()->status,
            'balance' => auth()->user()->wallet->balance,
        ]);
    }

    public function cancel($orderId)
    {
        $transaction = WalletTransaction::where('order_id', $orderId)
            ->where('user_id', auth()->id())
            ->where('status', 'pending')
            ->firstOrFail();

        try {
            \Midtrans\Config::$serverKey    = config('midtrans.server_key');
            \Midtrans\Config::$isProduction = config('midtrans.is_production');

            \Midtrans\Transaction::cancel($orderId);
        } catch (\Exception $e) {
            Log::warning('Cancel Midtrans error: ' . $e->getMessage());
        }

        $transaction->update(['status' => 'failed']);

        return redirect()->route('user.wallet.index')
            ->with('info', __('wallet_transaction_cancelled'));
    }

    public function topupWithSnap(Request $request)
    {
        Log::info('test ', [
            'server_key' => config('midtrans.server_key'),
            'is_production' => config('midtrans.is_production'),
        ]);

        if (app()->environment('local')) {
            config(['app.url' => $request->getSchemeAndHttpHost()]);
        }

        $request->validate([
            'amount' => 'required|integer|min:10000|max:1000000',
        ]);

        $user    = auth()->user();
        $orderId = 'TOPUP-' . $user->id . '-' . time();
        $amount  = $request->amount;

        $transaction = WalletTransaction::create([
            'user_id'     => $user->id,
            'order_id'    => $orderId,
            'type'        => 'topup',
            'amount'      => $amount,
            'status'      => 'pending',
            'description' => __('wallet_desc_topup'),
        ]);

        $params = [
            'transaction_details' => [
                'order_id'     => $orderId,
                'gross_amount' => $amount,
            ],
            'customer_details' => [
                'first_name' => $user->name,
                'email'      => $user->email,
            ],
        ];

        try {
            $snapToken = \Midtrans\Snap::getSnapToken($params);
            $transaction->update(['snap_token' => $snapToken]);

            return response()->json([
                'snap_token' => $snapToken,
                'order_id'   => $orderId,
            ]);
        } catch (\Exception $e) {
            $transaction->update(['status' => 'failed']);

            return response()->json([
                'message' => __('wallet_payment_failed', ['message' => $e->getMessage()])
            ], 500);
        }
    }

    public function withdraw(Request $request)
    {
        $request->validate([
            'amount'         => 'required|integer|min:10000',
            'account_type'   => 'required|in:bank,gopay,ovo,dana',
            'account_number' => 'required|string',
            'account_name'   => 'required|string',
        ]);

        $user   = auth()->user();
        $wallet = $user->wallet;

        if (!$wallet->isBalanceSufficient($request->amount)) {
            return redirect()->route('user.wallet.index')
                ->with('error', __('wallet_insufficient_balance'));
        }

        $hasPending = Withdrawal::where('user_id', $user->id)
            ->where('status', 'pending')
            ->exists();

        if ($hasPending) {
            return redirect()->route('user.wallet.index')
                ->with('error', __('wallet_withdraw_pending_exists'));
        }

        DB::transaction(function () use ($user, $wallet, $request) {
            $wallet->lockBalance($request->amount);

            Withdrawal::create([
                'user_id'        => $user->id,
                'amount'         => $request->amount,
                'account_type'   => $request->account_type,
                'account_number' => $request->account_number,
                'account_name'   => $request->account_name,
                'status'         => 'pending',
            ]);

            WalletTransaction::create([
                'user_id'     => $user->id,
                'order_id'    => 'WD-' . $user->id . '-' . time(),
                'type'        => 'withdraw',
                'amount'      => $request->amount,
                'status'      => 'pending',
                'description' => __('wallet_desc_withdraw'),
            ]);
        });

        return redirect()->route('user.wallet.index')
            ->with('success', __('wallet_withdraw_submitted'));
    }
}
