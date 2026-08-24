<?php
namespace App\Modules\Payment\Controllers;

use App\Modules\Payment\Models\WalletTransaction;
use App\Modules\Payment\Services\MidtransService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PaymentController extends \App\Http\Controllers\Controller
{
    public function __construct(
        private MidtransService $midtrans
    ) {}

    public function notification(Request $request)
    {
        try {
            $payload     = $request->all();
            $orderId     = $payload['order_id'] ?? null;
            $statusCode  = $payload['status_code'] ?? null;
            $grossAmount = $payload['gross_amount'] ?? null;
            $transStatus = $payload['transaction_status'] ?? null;
            $paymentType = $payload['payment_type'] ?? null;
            $fraudStatus = $payload['fraud_status'] ?? null;

            if (!$orderId || !$statusCode || !$grossAmount) {
                return response()->json(['message' => 'Invalid payload'], 400);
            }

            Log::info('[MIDTRANS] Notification received', [
                'order_id' => $orderId,
                'status'   => $transStatus,
                'amount'   => $grossAmount,
                'payment'  => $paymentType,
            ]);

            $serverKey    = config('midtrans.server_key');
            $signatureKey = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);

            if ($signatureKey !== ($payload['signature_key'] ?? '')) {
                Log::warning('[MIDTRANS] Invalid signature', ['order_id' => $orderId]);
                return response()->json(['message' => 'Invalid signature'], 403);
            }

            $transaction = WalletTransaction::where('order_id', $orderId)->first();

            if (!$transaction) {
                Log::warning('[MIDTRANS] Transaction not found', ['order_id' => $orderId]);
                return response()->json(['message' => 'Transaction not found'], 404);
            }

            $this->midtrans->processStatus($transaction, $transStatus, $fraudStatus);

            return response()->json(['message' => 'OK'], 200);

        } catch (\Exception $e) {
            Log::error('[MIDTRANS] Notification error: ' . $e->getMessage());
            return response()->json(['message' => 'Server error'], 500);
        }
    }
}
