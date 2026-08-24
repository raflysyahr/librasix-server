<?php
namespace App\Modules\Payment\Controllers\Admin;

use App\Modules\Payment\Models\Withdrawal;
use App\Modules\Payment\Models\WalletTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WithdrawalController extends \App\Http\Controllers\Controller
{
    public function index()
    {
        $withdrawals = Withdrawal::with('user')
            ->latest()
            ->paginate(10);

        return view('admin.withdrawals.index', compact('withdrawals'));
    }

    public function approve(Request $request, $id)
    {
        $withdrawal = Withdrawal::where('id', $id)
            ->where('status', 'pending')
            ->firstOrFail();

        DB::transaction(function () use ($withdrawal, $request) {
            $wallet = $withdrawal->user->wallet;

            if ($wallet->locked_balance < $withdrawal->amount) {
                throw new \RuntimeException('Saldo terkunci tidak mencukupi untuk withdraw ini.');
            }

            $wallet->decrement('locked_balance', $withdrawal->amount);

            $withdrawal->update([
                'status'       => 'approved',
                'note'         => $request->note,
                'processed_at' => now(),
            ]);

            WalletTransaction::where('user_id', $withdrawal->user_id)
                ->where('type', 'withdraw')
                ->where('status', 'pending')
                ->latest()
                ->first()
                ?->update(['status' => 'success']);
        });

        return response()->json(['message' => 'Withdraw disetujui']);
    }

    public function reject(Request $request, $id)
    {
        $withdrawal = Withdrawal::where('id', $id)
            ->where('status', 'pending')
            ->firstOrFail();

        DB::transaction(function () use ($withdrawal, $request) {
            $withdrawal->user->wallet->unlockBalance($withdrawal->amount);

            $withdrawal->update([
                'status'       => 'rejected',
                'note'         => $request->note,
                'processed_at' => now(),
            ]);

            WalletTransaction::where('user_id', $withdrawal->user_id)
                ->where('type', 'withdraw')
                ->where('status', 'pending')
                ->latest()
                ->first()
                ?->update(['status' => 'failed']);
        });

        return response()->json(['message' => 'Withdraw ditolak, saldo dikembalikan']);
    }
}
