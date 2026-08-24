@extends('layouts.app')

@section('title', __('payment_page_title'))

@push('styles')
<style>

@keyframes marquee {
    from {
        transform: translate3d(0,0,0);
    }

    to {
        transform: translate3d(-50%,0,0);
    }
}

.animate-marquee {
    animation: marquee 15s linear infinite;
}















    /* ── Timer ring ── */
    .timer-ring {
        transition: stroke-dashoffset 1s linear;
        stroke-linecap: round;
    }

    /* ── Tab active ── */
    .pay-tab { transition: all 0.2s ease; }
    .pay-tab.active {
        background: #1e3a5f;
        color: #fff;
        box-shadow: 0 4px 12px rgba(30,58,95,0.25);
    }

    /* ── QR pulse ── */
    @keyframes qrPulse {
        0%, 100% { box-shadow: 0 0 0 0 rgba(30,58,95,0.15); }
        50%       { box-shadow: 0 0 0 16px rgba(30,58,95,0); }
    }
    .qr-pulse { animation: qrPulse 2.5s ease-in-out infinite; }

    /* ── Status states ── */
    @keyframes checkIn {
        0%   { transform: scale(0) rotate(-45deg); opacity: 0; }
        60%  { transform: scale(1.2) rotate(5deg); }
        100% { transform: scale(1) rotate(0); opacity: 1; }
    }
    .check-anim { animation: checkIn 0.5s cubic-bezier(0.34,1.56,0.64,1) both; }

    @keyframes fadeSlideUp {
        from { opacity: 0; transform: translateY(20px); }
        to   { opacity: 1; transform: translateY(0); }
    }
    .fade-slide { animation: fadeSlideUp 0.4s ease both; }
    .fade-slide-d1 { animation: fadeSlideUp 0.4s ease 0.1s both; }
    .fade-slide-d2 { animation: fadeSlideUp 0.4s ease 0.2s both; }

    /* ── Shimmer loading ── */
    @keyframes shimmer {
        0%   { background-position: -200% 0; }
        100% { background-position: 200% 0; }
    }
    .shimmer {
        background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%);
        background-size: 200% 100%;
        animation: shimmer 1.5s infinite;
        border-radius: 8px;
    }

    /* ── Copy button ── */
    .copy-btn { transition: all 0.15s ease; }
    .copy-btn:active { transform: scale(0.95); }

    /* ── Bank step ── */
    .bank-step {
        counter-increment: step;
        position: relative;
        padding-left: 2.5rem;
    }
    .bank-step::before {
        content: counter(step);
        position: absolute;
        left: 0;
        top: 0;
        width: 1.75rem;
        height: 1.75rem;
        background: #1e3a5f;
        color: white;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.75rem;
        font-weight: 700;
        flex-shrink: 0;
    }
    .bank-steps { counter-reset: step; }

    /* ── Polling dots ── */
    @keyframes dotBounce {
        0%, 80%, 100% { transform: scale(0.6); opacity: 0.4; }
        40%           { transform: scale(1); opacity: 1; }
    }
    .dot1 { animation: dotBounce 1.2s ease-in-out infinite; }
    .dot2 { animation: dotBounce 1.2s ease-in-out 0.2s infinite; }
    .dot3 { animation: dotBounce 1.2s ease-in-out 0.4s infinite; }
</style>
@endpush

@section('content')
<div class="min-h-screen py-8 px-4 overflow-hidden">
<div class="max-w-lg mx-auto">

    {{-- ── HEADER ── --}}
    <div class="flex items-center gap-3 mb-6 fade-slide">
        <a href="{{ route('user.wallet.index') }}"
            class="w-9 h-9 flex items-center justify-center rounded-xl bg-white border border-ink-200 dark:border-ink-50/10 hover:bg-ink-50 transition-colors shadow-sm">
            <svg class="w-4 h-4 text-ink-600 dark:text-ink-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
        </a>
        <div>
            <h1 class="text-lg font-bold text-ink-800 dark:text-ink-200">{{ __('payment_page_heading') }}</h1>
            <p class="text-xs text-ink-400">{{ __('payment_order_label') }} #{{ $transaction->order_id }}</p>
        </div>
    </div>

    {{-- ── STATUS SUCCESS ── --}}
    <div id="statusSuccess" class="hidden">
        <div class="bg-white rounded-2xl shadow-sm border border-ink-100 dark:border-ink-50/10 p-8 text-center">
            <div class="w-20 h-20 bg-green-50 rounded-full flex items-center justify-center mx-auto mb-4 check-anim">
                <svg class="w-10 h-10 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                </svg>
            </div>
            <h2 class="text-xl font-bold text-ink-800 mb-1">{{ __('payment_success_title') }}</h2>
            <p class="text-ink-500 text-sm mb-2">{{ __('payment_success_message') }}</p>
            <p class="text-3xl font-bold text-green-600 mb-6">
                +Rp {{ number_format($transaction->amount, 0, ',', '.') }}
            </p>
            <a href="{{ route('user.wallet.index') }}"
                class="inline-flex items-center gap-2 bg-[#1e3a5f] text-white text-sm font-semibold px-6 py-2.5 rounded-xl hover:bg-[#162d4a] transition-colors">
                {{ __('payment_view_wallet') }}
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
            </a>
        </div>
    </div>

    {{-- ── STATUS FAILED ── --}}
    <div id="statusFailed" class="hidden">
        <div class="bg-white rounded-2xl shadow-sm border border-ink-100 dark:border-ink-50/10 p-8 text-center">
            <div class="w-20 h-20 bg-red-50 rounded-full flex items-center justify-center mx-auto mb-4">
                <svg class="w-10 h-10 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </div>
            <h2 class="text-xl font-bold text-ink-800 mb-1">{{ __('payment_failed_title') }}</h2>
            <p class="text-ink-500 text-sm mb-6">{{ __('payment_failed_message') }}</p>
            <a href="{{ route('user.wallet.index') }}"
                class="inline-flex items-center gap-2 bg-ink-800 text-white text-sm font-semibold px-6 py-2.5 rounded-xl hover:bg-ink-900 transition-colors">
                {{ __('payment_back_to_wallet') }}
            </a>
        </div>
    </div>

    {{-- ── PAYMENT CONTENT ── --}}
    <div id="paymentContent">

        {{-- Amount Card --}}
        <div class="bg-[#1e3a5f] rounded-2xl p-5 mb-4 text-white relative overflow-hidden fade-slide">
            <div class="absolute top-0 right-0 w-32 h-32 bg-white/5 rounded-full -translate-y-1/2 translate-x-1/2"></div>
            <div class="absolute bottom-0 left-0 w-24 h-24 bg-white/5 rounded-full translate-y-1/2 -translate-x-1/2"></div>
            <div class="relative">
                <p class="text-xs opacity-60 mb-1">{{ __('payment_total_label') }}</p>
                <p class="text-3xl font-bold">Rp {{ number_format($transaction->amount, 0, ',', '.') }}</p>
                <div class="flex items-center justify-between mt-3">
                    <div class="flex items-center gap-2">
                        {{-- Polling indicator --}}
                        <div id="pollingIndicator" class="flex items-center gap-1.5">
                            <div class="w-2 h-2 bg-yellow-400 rounded-full dot1"></div>
                            <div class="w-2 h-2 bg-yellow-400 rounded-full dot2"></div>
                            <div class="w-2 h-2 bg-yellow-400 rounded-full dot3"></div>
                            <span class="text-xs opacity-70 ml-1">{{ __('payment_waiting_label') }}</span>
                        </div>
                    </div>
                    {{-- Timer --}}
                    <div class="flex items-center gap-2">
                        <svg class="w-10 h-10" viewBox="0 0 36 36">
                            <circle cx="18" cy="18" r="15" fill="none" stroke="rgba(255,255,255,0.2)" stroke-width="2.5"/>
                            <circle id="timerRing" cx="18" cy="18" r="15" fill="none"
                                stroke="rgba(255,255,255,0.8)" stroke-width="2.5"
                                stroke-dasharray="94.2" stroke-dashoffset="0"
                                transform="rotate(-90 18 18)" class="timer-ring"/>
                        </svg>
                        <div class="text-right">
                            <p id="timerDisplay" class="text-sm font-bold font-mono">23:59</p>
                            <p class="text-xs opacity-50">{{ __('payment_time_remaining') }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Tab Selector --}}
        <div class="bg-white rounded-2xl shadow-sm border border-ink-100 dark:border-ink-50/10 p-1.5 mb-4 flex gap-1.5 fade-slide-d1">
            <button onclick="switchTab('qris')" id="tabQris"
                class="pay-tab active flex-1 flex items-center justify-center gap-2 py-2.5 rounded-xl text-sm font-semibold">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/>
                </svg>
                QRIS
            </button>
            <button onclick="switchTab('bank')" id="tabBank"
                class="pay-tab flex-1 flex items-center justify-center gap-2 py-2.5 rounded-xl text-sm font-semibold text-ink-500">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                </svg>
                {{ __('wallet_bank_transfer') }}
            </button>
        </div>

        {{-- ── QRIS PANEL ── --}}
        <div id="panelQris" class="fade-slide-d2">
            <div class="bg-white rounded-2xl shadow-sm border border-ink-100 dark:border-ink-50/10 p-6">
                <p class="text-center text-sm text-ink-500 mb-5">
                    {{ __('payment_qris_instruction') }}
                </p>

                {{-- QR Code --}}
                <div class="flex justify-center mb-5">
                    @if(isset($qrCode))
                    <div class="qr-pulse rounded-2xl p-3 border-2 border-ink-100 dark:border-ink-50/10">
                        <img src="{{ $qrCode }}" alt="{{ __('payment_qr_alt') }}" class="w-52 h-52 rounded-xl">
                    </div>
                    @else
                    <div class="qr-pulse rounded-2xl p-3 border-2 border-ink-100 dark:border-ink-50/10">
                        {{-- Fallback: generate QR dari URL --}}
                        <div id="qrCodeContainer" class="w-52 h-52 shimmer rounded-xl flex items-center justify-center">
                            <span class="text-xs text-ink-400">{{ __('payment_loading_qr') }}</span>
                        </div>
                    </div>
                    @endif
                </div>

                {{-- Supported apps --}}
                <div class="flex gap-3 mb-5 animate-marquee will-change-transform">
                    <div class="flex shrink-0 gap-4 pr-4 items-center">
                    @foreach(['GoPay', 'OVO', 'Dana', 'ShopeePay', 'BCA', 'Mandiri'] as $app)
                        <span class="text-xs text-ink-400 bg-ink-50 dark:bg-ink-50/10 text-2-white px-2 py-1 rounded-lg">{{ $app }}</span>
                    @endforeach
                    </div>
                    <div class="flex shrink-0 gap-4 pr-4 items-center">
                    @foreach(['GoPay', 'OVO', 'Dana', 'ShopeePay', 'BCA', 'Mandiri'] as $app)
                        <span class="text-xs text-ink-400 bg-ink-50 dark:bg-ink-50/10 text-2-white px-2 py-1 rounded-lg">{{ $app }}</span>
                    @endforeach
                    </div>
                </div>

                {{-- QR String (jika ada) --}}
                @if(isset($qrString))
                <div class="bg-ink-50 dark:bg-ink-50/10 rounded-xl p-3 flex items-center justify-between gap-3">
                    <p class="text-xs text-ink-400 font-mono truncate">{{ Str::limit($qrString, 40) }}</p>
                    <button onclick="copyText('{{ $qrString }}', this)"
                        class="copy-btn flex-shrink-0 text-xs font-semibold text-[#1e3a5f] bg-blue-50 hover:bg-blue-100 px-3 py-1.5 rounded-lg">
                        {{ __('payment_copy') }}
                    </button>
                </div>
                @endif
            </div>
        </div>

        {{-- ── BANK TRANSFER PANEL ── --}}
        <div id="panelBank" class="hidden fade-slide-d2">
            <div class="bg-white rounded-2xl shadow-sm border border-ink-100 dark:border-ink-50/10 p-6">

                {{-- VA Number --}}
                @if(isset($vaNumber))
                <div class="mb-6">
                    <p class="text-xs text-ink-400 mb-1">{{ __('payment_bank_label') }}</p>
                    <p class="font-bold text-ink-800 text-lg mb-3">{{ strtoupper($vaBank ?? 'BCA') }}</p>

                    <p class="text-xs text-ink-400 mb-1">{{ __('payment_va_number') }}</p>
                    <div class="bg-ink-50 rounded-xl p-3.5 flex items-center justify-between">

                        <span onclick="copyText('{{ $vaNumber }}', this)" id="vaNumberText" class="font-mono font-bold text-[13px] text-ink-800 tracking-widest">
                            {{ $vaNumber }}
                        </span>




                    </div>
                    <p class="text-xs text-orange-500 mt-2 flex items-center gap-1">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        {{ __('payment_va_warning') }}
                    </p>
                </div>

                <div class="border-t border-ink-100 dark:border-ink-50/10 pt-5">
                    <p class="text-xs font-semibold text-ink-500 uppercase tracking-wider mb-3">{{ __('payment_how_to_transfer') }}</p>
                    <div class="bank-steps space-y-3 text-sm text-ink-600">
                        <div class="bank-step">{!! __('payment_step_open_app', ['bank' => strtoupper($vaBank ?? 'BCA')]) !!}</div>
                        <div class="bank-step">{!! __('payment_step_select_menu') !!}</div>
                        <div class="bank-step">{!! __('payment_step_enter_va', ['va' => $vaNumber]) !!}</div>
                        <div class="bank-step">{!! __('payment_step_check_amount', ['amount' => 'Rp ' . number_format($transaction->amount, 0, ',', '.')]) !!}</div>
                        <div class="bank-step">{!! __('payment_step_confirm') !!}</div>
                    </div>
                </div>
                @else
                <div class="text-center py-8">
                    <svg class="w-12 h-12 mx-auto text-ink-200 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                            d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                    </svg>
                    <p class="text-sm text-ink-400">{{ __('payment_va_unavailable') }}</p>
                </div>
                @endif
            </div>
        </div>

        {{-- Info & Cancel --}}
        <div class="mt-4 text-center fade-slide-d2">
            <p class="text-xs text-ink-400 mb-3">
                {{ __('payment_auto_confirm') }}
            </p>
            <form action="{{ route('user.wallet.cancel', $transaction->order_id) }}" method="POST" id="cancelForm">
                @csrf
                <button type="button" onclick="openCancelModal()" class="text-xs text-red-400 hover:text-red-600 transition-colors">
                    {{ __('payment_cancel') }}
                </button>
            </form>
        </div>

    </div>{{-- end paymentContent --}}

</div>
</div>

    {{-- ── Cancel Confirm Modal ── --}}
    <x-confirm-modal
        title="{{ __('payment_cancel_title') }}"
        confirmText="{{ __('payment_cancel_confirm_btn') }}"
        confirmClass="bg-red-500 hover:bg-red-600"
    >
        {{ __('payment_cancel_desc') }}
    </x-confirm-modal>
@endsection

@push('scripts')
<script>
    // ── Config ──
    const ORDER_ID   = '{{ $transaction->order_id }}';
    const CHECK_URL  = '{{ route("user.wallet.check-status") }}';
    const CSRF_TOKEN = '{{ csrf_token() }}';
    const EXPIRED_AT = new Date('{{ $transaction->expired_at?->toIso8601String() ?? $transaction->created_at->addHours(24)->toIso8601String() }}');
    const CREATED_AT = new Date('{{ $transaction->created_at->toIso8601String() }}');
    const DURATION_SEC = Math.floor((EXPIRED_AT - CREATED_AT) / 1000);

    // ── Timer ──
    const timerDisplay = document.getElementById('timerDisplay');
    const timerRing    = document.getElementById('timerRing');
    const circumference = 94.2;

    // Hitung sisa detik SEKALI di awal
    let remain = Math.max(0, Math.floor((EXPIRED_AT - new Date()) / 1000));

    function updateTimer() {
        // Display HH:MM:SS
        const hours = Math.floor(remain / 3600);
        const mins  = Math.floor((remain % 3600) / 60);
        const secs  = remain % 60;

        timerDisplay.textContent =
          `${String(hours).padStart(2, '0')}:` +
          `${String(mins).padStart(2, '0')}:` +
          `${String(secs).padStart(2, '0')}`;

        // Ring progress
        const progress = DURATION_SEC > 0 ? remain / DURATION_SEC : 0;
        timerRing.style.strokeDashoffset = circumference * (1 - progress);

        // Warna ring saat hampir habis
        if (remain < 300) {
            timerRing.style.stroke = 'rgba(239,68,68,0.8)';
        } else if (remain < 600) {
            timerRing.style.stroke = 'rgba(251,191,36,0.8)';
        }

        if (remain <= 0) {
            clearInterval(timerInterval);
            showFailed();
            return;
        }

        remain--; // Decrement — stabil, tanpa Date arithmetic
    }

    const timerInterval = setInterval(updateTimer, 1000);
    updateTimer();

    // ── Tab Switch ──
    function switchTab(tab) {
        const tabs = { qris: 'tabQris', bank: 'tabBank' };
        const panels = { qris: 'panelQris', bank: 'panelBank' };

        Object.keys(tabs).forEach(t => {
            const tabEl   = document.getElementById(tabs[t]);
            const panelEl = document.getElementById(panels[t]);
            if (t === tab) {
                tabEl.classList.add('active');
                tabEl.classList.remove('text-ink-500');
                panelEl.classList.remove('hidden');
            } else {
                tabEl.classList.remove('active');
                tabEl.classList.add('text-ink-500');
                panelEl.classList.add('hidden');
            }
        });
    }

    // ── Copy to clipboard ──
    async function copyText(text, btn) {
        try {
            await navigator.clipboard.writeText(text);
            const original = btn.textContent;
            btn.textContent = '{{ __('payment_copied') }}';
            btn.classList.add('bg-green-100', 'text-green-700');
            setTimeout(() => {
                btn.textContent = original;
                btn.classList.remove('bg-green-100', 'text-green-700');
            }, 2000);
        } catch {
            // Fallback
            const el = document.createElement('textarea');
            el.value = text;
            document.body.appendChild(el);
            el.select();
            document.execCommand('copy');
            document.body.removeChild(el);
        }
    }

    // ── Show success/failed ──
    function showSuccess() {
        clearInterval(timerInterval);
        clearInterval(pollingInterval);
        document.getElementById('paymentContent').classList.add('hidden');
        document.getElementById('statusFailed').classList.add('hidden');
        const el = document.getElementById('statusSuccess');
        el.classList.remove('hidden');
        el.classList.add('fade-slide');
    }

    function showFailed() {
        clearInterval(timerInterval);
        clearInterval(pollingInterval);
        document.getElementById('paymentContent').classList.add('hidden');
        document.getElementById('statusSuccess').classList.add('hidden');
        const el = document.getElementById('statusFailed');
        el.classList.remove('hidden');
        el.classList.add('fade-slide');
    }

    // ── Polling ──
    let pollAttempt = 0;
    const maxAttempts = 120; // 120 x 3 detik = 6 menit

    async function checkPaymentStatus() {
        pollAttempt++;
        try {
            const res = await fetch(`${CHECK_URL}?order_id=${ORDER_ID}`, {
                headers: {
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                    'ngrok-skip-browser-warning': 'true',
                    'Accept': 'application/json',
                }
            });

            if (!res.ok) return;
            const data = await res.json();

            if (data.status === 'success') {
                showSuccess();
            } else if (data.status === 'failed' || data.status === 'expired') {
                showFailed();
            } else if (pollAttempt >= maxAttempts) {
                // Stop polling tapi tidak show failed — biarkan user di halaman
                clearInterval(pollingInterval);
            }
        } catch (err) {
            console.warn('Polling error:', err);
        }
    }

    // Mulai polling setiap 3 detik
    const pollingInterval = setInterval(checkPaymentStatus, 3000);
    checkPaymentStatus(); // Langsung cek pertama kali

    // ── Cleanup saat user tinggalkan halaman ──
    window.addEventListener('beforeunload', () => {
        clearInterval(timerInterval);
        clearInterval(pollingInterval);
    });

    // ── Cancel Confirm Modal ──
    function openCancelModal() {
        openConfirmModal('confirmModal', () => {
            document.getElementById('cancelForm').submit();
        });
    }
</script>
@endpush

