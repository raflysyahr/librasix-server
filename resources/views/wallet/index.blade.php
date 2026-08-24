@extends('layouts.app')

@section('title', __('wallet_page_title'))

@push('styles')
<style>
    .wallet-card {
{{--        background: linear-gradient(135deg, #1e3a5f 0%, #0f2744 60%, #162d4a 100%); --}}
        position: relative;
        overflow: hidden;
    }
    .wallet-card::before {
        content: '';
        position: absolute;
        top: -60px; right: -60px;
        width: 220px; height: 220px;
        border-radius: 50%;
        background: rgba(255,255,255,0.04);
    }
    .wallet-card::after {
        content: '';
        position: absolute;
        bottom: -40px; left: -40px;
        width: 160px; height: 160px;
        border-radius: 50%;
        background: rgba(255,255,255,0.03);
    }
    .badge-status {
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        padding: 0.25rem 0.65rem;
        border-radius: 9999px;
        font-size: 0.72rem;
        font-weight: 600;
        letter-spacing: 0.03em;
    }
    .badge-success { background: #dcfce7; color: #15803d; }
    .badge-pending { background: #fef9c3; color: #a16207; }
    .badge-failed  { background: #fee2e2; color: #b91c1c; }
    .badge-expired { background: #f3f4f6; color: #6b7280; }

    .type-icon {
        width: 36px; height: 36px;
        border-radius: 10px;
        display: flex; align-items: center; justify-content: center;
        flex-shrink: 0;
    }
    .type-topup          { background: #dcfce7; color: #16a34a; }
    .type-deposit_lock   { background: #fef3c7; color: #d97706; }
    .type-deposit_unlock { background: #dbeafe; color: #2563eb; }
    .type-fine           { background: #fee2e2; color: #dc2626; }
    .type-withdraw       { background: #f3e8ff; color: #9333ea; }

    .nominal-btn {
        transition: all 0.15s ease;
        border: 2px solid #e5e7eb;
    }
    .nominal-btn:hover, .nominal-btn.active {
        border-color: #E27E1B !important;
        background: #E27E1B !important;
        color: #fff !important;

    }

    @media (prefers-color-scheme: dark) {
    .nominal-btn:hover, .nominal-btn.active {
        border-color: #E27E1B;
        background-color: #E27E1B;
        color: #fff;
    }
}
    .pay-method-btn { transition: all 0.15s ease; }
    .pay-method-btn.active {
        border-color: #E27E1B !important;
        background: #fef3c7 !important;
        color: #b45309 !important;

    }
    .bank-btn { transition: all 0.15s ease; }
    .bank-btn.active {
        border-color: #E27E1B !important;
        background: #fef3c7 !important;
        color: #b45309 !important;
    }
    .snap-overlay {
        display: none;
        position: fixed; inset: 0;
        background: rgba(0,0,0,0.5);
        z-index: 9998;
    }
    .snap-overlay.show { display: flex; align-items: center; justify-content: center; }

    @keyframes fadeInUp {
        from { opacity: 0; transform: translateY(16px); }
        to   { opacity: 1; transform: translateY(0); }
    }
    .fade-in-up { animation: fadeInUp 0.4s ease both; }
    .fade-in-up-delay { animation: fadeInUp 0.4s ease 0.1s both; }
</style>
@endpush

@section('content')
<div class="max-w-4xl mx-auto px-4 py-8">

    {{-- ── HEADER ── --}}
    <div class="mb-8 fade-in-up">
        <h1 class="text-2xl font-bold text-ink-800 dark:text-ink-200">{{ __('wallet_page_title') }}</h1>
        <p class="text-sm text-ink-500 dark:text-ink-200 mt-1">{{ __('wallet_page_subtitle') }}</p>
    </div>

    {{-- ── ALERT ── --}}

    @if(isset($pendingTopup) && $pendingTopup)
    <div class="mb-5 flex items-center justify-between bg-yellow-50 border border-yellow-200 rounded-xl px-4 py-3">
        <div class="flex items-center gap-3">
            <div class="w-8 h-8 bg-yellow-100 rounded-lg flex items-center justify-center flex-shrink-0">
                <svg class="w-4 h-4 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <div>
                <p class="text-sm font-semibold text-yellow-800">{{ __('wallet_pending_topup') }}</p>
                <p class="text-xs text-yellow-600">
                    Rp {{ number_format($pendingTopup->amount, 0, ',', '.') }} —
                    {{ $pendingTopup->created_at->diffForHumans() }}
                </p>
            </div>
        </div>
        <a href="{{ route('user.wallet.payment', ['order_id' => $pendingTopup->order_id]) }}"
            class="text-xs font-semibold text-yellow-700 bg-yellow-100 hover:bg-yellow-200 px-4 py-2 rounded-lg transition-colors whitespace-nowrap ml-4">
            {{ __('wallet_continue_payment') }}
        </a>
    </div>
    @endif

















    <div class="grid grid-cols-1 lg:grid-cols-5 gap-6">

        {{-- ── KIRI: Kartu Saldo + Topup ── --}}
        <div class="lg:col-span-2 space-y-4 fade-in-up">

            {{-- Kartu Saldo --}}
            <div class="wallet-card bg-gradient-to-br from-amber-600 to-amber-800 rounded-2xl p-6 text-white shadow-xl">
                <div class="flex items-center justify-between mb-6">
                    <span class="text-xs font-semibold tracking-widest uppercase opacity-60">{{ __('wallet_available_balance') }}</span>
                    <svg class="w-6 h-6 opacity-40" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                            d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                    </svg>
                </div>
                <div class="mb-1">
                    <span class="text-xs opacity-50">Rp</span>
                    <span class="text-4xl font-bold tracking-tight ml-1">
                        {{ number_format($wallet->balance, 0, ',', '.') }}
                    </span>
                </div>
                @if($wallet->locked_balance > 0)
                <div class="mt-3 flex items-center gap-2 bg-white/10 rounded-lg px-3 py-2">
                    <svg class="w-4 h-4 opacity-60" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                    </svg>
                    <span class="text-xs opacity-70">{{ __('wallet_locked_deposit') }}:</span>
                    <span class="text-xs font-semibold">
                        Rp {{ number_format($wallet->locked_balance, 0, ',', '.') }}
                    </span>
                </div>
                @endif
                <div class="mt-6 pt-4 border-t border-white/10 text-xs opacity-40">
                    {{ auth()->user()->name }}
                </div>
            </div>

            {{-- Form Topup --}}
            <form action="{{ route('user.wallet.topup') }}" method="POST" id="topupForm"
                onsubmit="return validateTopup()">
                @csrf
                {{-- Hidden inputs diisi via JS --}}
                <input type="hidden" name="amount" id="topupAmountInput">
                <input type="hidden" name="payment_type" id="paymentTypeInput" value="qris">
                <input type="hidden" name="bank" id="bankInput" value="">

                <div class="bg-white rounded-2xl shadow-sm border border-ink-100 dark:border-ink-50/10 p-5">
                    <h2 class="text-sm font-bold text-ink-700 dark:text-ink-200 mb-4">{{ __('wallet_topup') }}</h2>

                    {{-- Nominal Cepat --}}
                    <div class="grid grid-cols-3 gap-2 mb-4">
                        @foreach([10000, 20000, 50000, 100000, 200000, 500000] as $nominal)
                        <button type="button"
                            onclick="setNominal({{ $nominal }})"
                            class="nominal-btn rounded-xl py-2 text-xs font-semibold text-ink-600 bg-ink-50 dark:bg-ink-900/80 dark:border-ink-50/10 dark:text-ink-200">
                            {{ number_format($nominal, 0, ',', '.') }}
                        </button>
                        @endforeach
                    </div>

                    {{-- Input Manual --}}
                    <div class="mb-4">
                        <label class="text-xs text-ink-500 mb-1 block">{{ __('wallet_or_enter_amount') }}</label>
                        <div class="relative">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-sm text-ink-400 font-medium">Rp</span>
                            <input type="number" id="topupAmount" min="10000" max="1000000"
                                placeholder="{{ __('wallet_min_amount_placeholder') }}"
                                data-error-min="{{ __('wallet_topup_min_error') }}"
                                data-error-max="{{ __('wallet_topup_max_error') }}"
                                oninput="document.getElementById('topupAmountInput').value = this.value"
                                class="w-full pl-10 pr-4 py-2.5 text-sm border border-ink-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-500/20 focus:border-amber-400">
                        </div>
                        <p id="amountError" class="text-xs text-red-500 mt-1 hidden">{{ __('wallet_invalid_amount') }}</p>
                    </div>

                    {{-- Pilih Metode Pembayaran --}}
                    <div class="mb-4">
                        <label class="text-xs text-ink-500 mb-2 block">{{ __('wallet_payment_method') }}</label>
                        <div class="grid grid-cols-2 gap-2">
                            <button type="button" onclick="setPaymentType('qris')" id="btnQris"
                                class="pay-method-btn active flex items-center gap-2 border-2 border-amber-500 bg-amber-50 rounded-xl px-3 py-2.5 text-xs font-semibold text-amber-700 transition-all">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/>
                                </svg>
                                QRIS
                            </button>
                            <button type="button" onclick="setPaymentType('bank_transfer')" id="btnBank"
                                class="pay-method-btn flex items-center gap-2 border-2 border-ink-200 bg-ink-50 rounded-xl px-3 py-2.5 text-xs font-semibold text-ink-500 transition-all">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                                </svg>
                                {{ __('wallet_bank_transfer') }}
                            </button>
                        </div>
                    </div>

                    {{-- Pilih Bank (tampil jika bank_transfer dipilih) --}}
                    <div id="bankSelector" class="hidden mb-4">
                        <label class="text-xs text-ink-500 mb-2 block">{{ __('wallet_select_bank') }}</label>
                        <div class="grid grid-cols-4 gap-2">
                            @foreach(['bca' => 'BCA', 'bni' => 'BNI', 'bri' => 'BRI', 'mandiri' => 'Mandiri'] as $val => $label)
                            <button type="button" onclick="setBank('{{ $val }}')" id="bank_{{ $val }}"
                                class="bank-btn border-2 border-ink-200 bg-ink-50 rounded-xl py-2 text-xs font-bold text-ink-500 transition-all hover:border-amber-400 hover:bg-amber-50 hover:text-amber-700">
                                {{ $label }}
                            </button>
                            @endforeach
                        </div>
                        <p id="bankError" class="text-xs text-red-500 mt-1 hidden">{{ __('wallet_select_bank_first') }}</p>
                    </div>

                    <button type="submit" id="topupBtn" data-processing="{{ __('wallet_processing') }}"
                        class="w-full bg-amber-600 hover:bg-amber-800 text-white text-sm font-semibold py-2.5 rounded-xl transition-colors flex items-center justify-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                        {{ __('wallet_topup_now') }}
                    </button>
                </div>
            </form>

            {{-- Tombol Withdraw --}}
            <div class="bg-white rounded-2xl shadow-sm border border-ink-100 dark:border-ink-50/10 p-5">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-bold text-ink-700 dark:text-ink-200">{{ __('wallet_withdraw_section') }}</h2>
                        <p class="text-xs text-ink-400 mt-0.5">{{ __('wallet_min_amount_placeholder') }}</p>
                    </div>
                    <button onclick="openWithdrawModal()"
                        class="text-sm font-semibold text-purple-600 hover:text-purple-700 bg-purple-50 hover:bg-purple-100 px-4 py-2 rounded-xl transition-colors">
                        {{ __('wallet_withdraw_btn') }}
                    </button>
                </div>
            </div>
        </div>

        {{-- ── KANAN: Riwayat Transaksi ── --}}
        <div class="lg:col-span-3 fade-in-up-delay">
            <div class="bg-white rounded-2xl shadow-sm border border-ink-100 dark:border-ink-50/10">
                {{-- ── FILTER BAR ── --}}
                <form action="{{ route('user.wallet.index') }}" method="GET" class="px-5 py-3 border-b border-ink-100 dark:border-ink-50/10">
                    <div class="flex flex-wrap items-center gap-3">
                        {{-- Dropdown Tipe --}}
                        <select name="type"
                            class="w-full sm:w-auto py-2 px-3 text-xs border border-ink-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-500/20 focus:border-amber-400 bg-white dark:bg-ink-900/80 dark:text-ink-200 dark:border-ink-50/10">
                            <option value="">{{ __('wallet_filter_all_types') }}</option>
                            <option value="topup" {{ request('type') === 'topup' ? 'selected' : '' }}>{{ __('wallet_type_topup') }}</option>
                            <option value="deposit_lock" {{ request('type') === 'deposit_lock' ? 'selected' : '' }}>{{ __('wallet_type_deposit_lock') }}</option>
                            <option value="deposit_unlock" {{ request('type') === 'deposit_unlock' ? 'selected' : '' }}>{{ __('wallet_type_deposit_unlock') }}</option>
                            <option value="fine" {{ request('type') === 'fine' ? 'selected' : '' }}>{{ __('wallet_type_fine') }}</option>
                            <option value="withdraw" {{ request('type') === 'withdraw' ? 'selected' : '' }}>{{ __('wallet_type_withdraw') }}</option>
                        </select>

                        {{-- Dropdown Status --}}
                        <select name="status"
                            class="w-full sm:w-auto py-2 px-3 text-xs border border-ink-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-500/20 focus:border-amber-400 bg-white dark:bg-ink-900/80 dark:text-ink-200 dark:border-ink-50/10">
                            <option value="">{{ __('wallet_filter_all_status') }}</option>
                            <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                            <option value="success" {{ request('status') === 'success' ? 'selected' : '' }}>Success</option>
                            <option value="failed" {{ request('status') === 'failed' ? 'selected' : '' }}>Failed</option>
                            <option value="expired" {{ request('status') === 'expired' ? 'selected' : '' }}>Expired</option>
                        </select>

                        {{-- Tombol Filter --}}
                        <button type="submit"
                            class="px-4 py-2 text-xs font-semibold bg-amber-600 hover:bg-amber-800 text-white rounded-xl transition-colors">
                            {{ __('wallet_filter_btn') }}
                        </button>

                        {{-- Link Reset (muncul hanya jika ada filter aktif) --}}
                        @if(request()->hasAny(['type', 'status']))
                            <a href="{{ route('user.wallet.index') }}"
                                class="px-4 py-2 text-xs font-semibold text-ink-500 hover:text-ink-700 bg-ink-100 hover:bg-ink-200 rounded-xl transition-colors">
                                {{ __('wallet_filter_reset') }}
                            </a>
                        @endif
                    </div>
                </form>

                <div class="px-5 py-4 border-b border-ink-100 dark:border-ink-50/10 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-ink-700 dark:text-ink-200">{{ __('wallet_transaction_history') }}</h2>
                    <span class="text-xs text-ink-400">{{ $transactions->total() }} {{ __('wallet_transactions_count') }}</span>
                </div>

                @if($transactions->isEmpty())
                <div class="py-16 text-center">
                    <svg class="w-10 h-10 mx-auto text-ink-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                            d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                    </svg>
                    <p class="text-sm text-ink-400">{{ __('wallet_no_transactions') }}</p>
                </div>
                @else
                <div class="divide-y divide-ink-100 dark:divide-ink-50/10">
                    @foreach($transactions as $trx)
                    @php
                        $typeLabels = [
                            'topup'          => __('wallet_type_topup'),
                            'deposit_lock'   => __('wallet_type_deposit_lock'),
                            'deposit_unlock' => __('wallet_type_deposit_unlock'),
                            'fine'           => __('wallet_type_fine'),
                            'withdraw'       => __('wallet_type_withdraw'),
                        ];
                        $typeIcons = [
                            'topup'          => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>',
                            'deposit_lock'   => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>',
                            'deposit_unlock' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z"/>',
                            'fine'           => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>',
                            'withdraw'       => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>',
                        ];
                        $isCredit = in_array($trx->type, ['topup', 'deposit_unlock']);
                    @endphp
                    <div class="flex items-center gap-3 px-5 py-3.5 hover:bg-ink-50 dark:hover:bg-ink-800/50 transition-colors">
                        {{-- Icon --}}
                        <div class="type-icon type-{{ $trx->type }}">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                {!! $typeIcons[$trx->type] ?? '' !!}
                            </svg>
                        </div>

                        {{-- Info --}}
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-semibold dark:text-ink-200 text-ink-700 truncate">
                                {{ $typeLabels[$trx->type] ?? $trx->type }}
                            </p>
                            <p class="text-xs text-ink-400 truncate">{{ $trx->description }}</p>
                            <p class="text-xs text-ink-400">{{ $trx->created_at->format('d M Y, H:i') }}</p>
                        </div>

                        {{-- Amount + Status --}}
                        <div class="text-right flex-shrink-0">
                            <p class="text-sm font-bold {{ $isCredit ? 'text-green-600' : 'text-red-500' }}">
                                {{ $isCredit ? '+' : '-' }}Rp {{ number_format($trx->amount, 0, ',', '.') }}
                            </p>
                            <span class="badge-status badge-{{ $trx->status }}">
                                {{ ucfirst($trx->status) }}
                            </span>
                        </div>
                    </div>
                    @endforeach
                </div>

                {{-- Pagination --}}
                @if($transactions->hasPages())
                <div class="px-5 py-4 border-t border-ink-100 dark:border-ink-50/10">
                    {{ $transactions->links() }}
                </div>
                @endif
                @endif
            </div>
        </div>
    </div>
</div>

{{-- ── MODAL WITHDRAW ── --}}
<div id="withdrawModal" class="snap-overlay" onclick="closeWithdrawModal(event)">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md mx-4 p-6">
        <div class="flex items-center justify-between mb-5">
            <h3 class="text-base font-bold text-ink-800">{{ __('wallet_withdraw_modal_title') }}</h3>
            <button onclick="closeWithdrawModal()" class="text-ink-400 hover:text-ink-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <form action="{{ route('user.wallet.withdraw') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="text-xs font-semibold text-ink-600 block mb-1">{{ __('wallet_withdraw_amount_label') }}</label>
                <div class="relative">
                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-sm text-ink-400">Rp</span>
                    <input type="number" name="amount" min="10000"
                        max="{{ $wallet->balance }}"
                        placeholder="{{ __('wallet_min_amount_placeholder') }}"
                        class="w-full pl-10 pr-4 py-2.5 text-sm border border-ink-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-purple-500/20 focus:border-purple-400"
                        required>
                </div>
                <p class="text-xs text-ink-400 mt-1">
                    {{ __('wallet_balance_info') }} Rp {{ number_format($wallet->balance, 0, ',', '.') }}
                </p>
            </div>

            <div>
                <label class="text-xs font-semibold text-ink-600 block mb-1">{{ __('wallet_payment_method') }}</label>
                <select name="account_type"
                    class="w-full py-2.5 px-3 text-sm border border-ink-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-purple-500/20 focus:border-purple-400"
                    required>
                    <option value="">{{ __('wallet_withdraw_select_method') }}</option>
                    <option value="bank">{{ __('wallet_withdraw_method_bank') }}</option>
                    <option value="gopay">GoPay</option>
                    <option value="ovo">OVO</option>
                    <option value="dana">DANA</option>
                </select>
            </div>

            <div>
                <label class="text-xs font-semibold text-ink-600 block mb-1">{{ __('wallet_account_number_label') }}</label>
                <input type="text" name="account_number" placeholder="{{ __('wallet_account_number_placeholder') }}"
                    class="w-full py-2.5 px-3 text-sm border border-ink-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-purple-500/20 focus:border-purple-400"
                    required>
            </div>

            <div>
                <label class="text-xs font-semibold text-ink-600 block mb-1">{{ __('wallet_account_name_label') }}</label>
                <input type="text" name="account_name" placeholder="{{ __('wallet_account_name_placeholder') }}"
                    class="w-full py-2.5 px-3 text-sm border border-ink-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-purple-500/20 focus:border-purple-400"
                    required>
            </div>

            <button type="submit"
                class="w-full bg-purple-600 hover:bg-purple-700 text-white text-sm font-semibold py-2.5 rounded-xl transition-colors mt-2">
                {{ __('wallet_submit_withdraw') }}
            </button>
        </form>
    </div>
</div>

{{-- ── SNAP JS ── --}}
<script>
    // ── Pilih nominal cepat ──
    function setNominal(amount) {
        document.getElementById('topupAmount').value = amount;
        document.getElementById('topupAmountInput').value = amount;
        document.querySelectorAll('.nominal-btn').forEach(btn => btn.classList.remove('active'));

        event.target.classList.add('active');
    }

    // ── Pilih metode pembayaran ──
    function setPaymentType(type) {
       document.getElementById('paymentTypeInput').value = type;

    // ✅ Reset dulu semua, baru set yang aktif
    const btnQris = document.getElementById('btnQris');
    const btnBank = document.getElementById('btnBank');

    btnQris.className = 'pay-method-btn flex items-center gap-2 border-2 rounded-xl px-3 py-2.5 text-xs font-semibold transition-all border-ink-200 bg-ink-50 text-ink-500';
    btnBank.className = 'pay-method-btn flex items-center gap-2 border-2 rounded-xl px-3 py-2.5 text-xs font-semibold transition-all border-ink-200 bg-ink-50 text-ink-500';

    if (type === 'qris') {
        btnQris.className = 'pay-method-btn dark:active active flex items-center gap-2 border-2 rounded-xl px-3 py-2.5 text-xs font-semibold transition-all border-amber-500 bg-amber-50 text-amber-700';
        document.getElementById('bankSelector').classList.add('hidden');
        document.getElementById('bankInput').value = '';
        document.querySelectorAll('.bank-btn').forEach(b => b.classList.remove('active'));
    } else {
        btnBank.className = 'pay-method-btn dark:active active flex items-center gap-2 border-2 rounded-xl px-3 py-2.5 text-xs font-semibold transition-all border-amber-500 bg-amber-50 text-amber-700';
        document.getElementById('bankSelector').classList.remove('hidden');
    }

    }

    // ── Pilih bank ──
    function setBank(bank) {
        document.getElementById('bankInput').value = bank;
        document.querySelectorAll('.bank-btn').forEach(b => b.classList.remove('active'));
        document.getElementById('bank_' + bank).classList.add('active');
        document.getElementById('bankError').classList.add('hidden');
    }

    // ── Validasi sebelum submit ──
    function validateTopup() {
        const amount      = parseInt(document.getElementById('topupAmount').value);
        const errorEl     = document.getElementById('amountError');
        const payType     = document.getElementById('paymentTypeInput').value;
        const bank        = document.getElementById('bankInput').value;
        const bankErrorEl = document.getElementById('bankError');



        errorEl.classList.add('hidden');

        if (!amount || amount < 10000) {
            errorEl.classList.remove('hidden');
            errorEl.textContent = document.getElementById('topupAmount').dataset.errorMin;
            return false;
        }
        if (amount > 1000000) {
            errorEl.classList.remove('hidden');
            errorEl.textContent = document.getElementById('topupAmount').dataset.errorMax;
            return false;
        }
        if (payType === 'bank_transfer' && !bank) {
            bankErrorEl.classList.remove('hidden');
            return false;
        }

        // Loading state
        const btn = document.getElementById('topupBtn');
        btn.disabled = true;
        btn.innerHTML = `
            <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"/>
            </svg>
            ${btn.dataset.processing}
        `;
        return true;
    }

    // ── Withdraw modal ──
    function openWithdrawModal() {
        document.getElementById('withdrawModal').classList.add('show');
    }
    function closeWithdrawModal(e) {
        if (!e || e.target === document.getElementById('withdrawModal')) {
            document.getElementById('withdrawModal').classList.remove('show');
        }
    }

    // ── Toast ──
    function showToast(type, message) {
        const colors = {
            success: 'bg-green-50 border-green-200 text-green-700',
            error:   'bg-red-50 border-red-200 text-red-700',
            warning: 'bg-yellow-50 border-yellow-200 text-yellow-700',
        };
        const toast = document.createElement('div');
        toast.className = `fixed top-6 right-3 w-[90%] z-[9999] flex items-center gap-2 border rounded-xl px-4 py-3 text-sm shadow-lg ${colors[type]} fade-in-up`;
        toast.innerHTML = message;
        document.body.appendChild(toast);
        setTimeout(() => toast.remove(), 4000);
    }
</script>
@endsection


