{{-- resources/views/user/loan-detail.blade.php --}}
@extends('layouts.app')
@section('title', __('loans_detail_title') . ' — ' . $loan->book->title)

@section('content')
<div class="max-w-3xl bg-transparent mx-auto px-4 sm:px-6 lg:px-8 py-8"
     x-data="loanDetailCard()">

    {{-- Back Button --}}
    <a href="{{ route('user.loans') }}"
       class="inline-flex items-center gap-1.5 text-sm text-ink-500 hover:text-primary-600 transition-colors mb-6 group">
        <svg class="w-4 h-4 transition-transform group-hover:-translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
        </svg>
        {{ __('loans_back_to_list') }}
    </a>

    {{-- ===== TICKET CARD ===== --}}
    <div id="ticket-card" class="ticket-card shadow-lg relative bg-white rounded-2xl   w-full max-w-lg mx-auto overflow-hidden">

        {{-- === TICKET HEADER === --}}
        <div class="bg-gradient-to-br from-blue-500 to-blue-800">
           <div class="absolute top-0 right-0 w-48 h-48 bg-primary-500/10 rounded-full -translate-y-1/2 translate-x-1/2"></div>
        <div class=" px-5 py-5  rounded-t-2xl">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                <div class="p-1 rounded-lg bg-ink-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5H9a2 2 0 00-2 2v10a2 2 0 002 2h6a2 2 0 002-2V7a2 2 0 00-2-2z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5V3m6 2V3"/>
                    </svg>
                </div>
                    <h1 class="font-display text-sm font-bold">{{ __('loans_detail_title') }}</h1>
                </div>
                    {{-- Status Badges --}}
                    <div class=" flex flex-wrap gap-1.5">
                        @if($loan->status === 'overdue')
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-red-100 text-red-700 text-xs font-bold rounded-full">
                                <span class="w-1.5 h-1.5 bg-red-500 rounded-full animate-pulse"></span>
                                {{ __('loans_overdue_badge') }}
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-emerald-100 text-emerald-700 text-xs font-medium rounded-full">                                                  <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                {{ __('status_active') }}</span>
                        @endif
                        @if($loan->is_extended)
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-blue-100 text-blue-700 text-xs font-medium rounded-full">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                {{ __('loans_extended') }}
                            </span>
                        @endif
                    </div>




            </div>
        </div>

        {{-- === OVERDUE BANNER === --}}
        @if($loan->status === 'overdue')
        <div class="bg-red-50 absolute w-full px-5 py-2.5 flex items-center gap-2 border-b border-red-100">
            <span class="w-1.5 h-1.5 bg-red-500 rounded-full animate-pulse"></span>
            <span class="text-xs font-bold text-red-700 uppercase tracking-wide">{{ __('loans_overdue_badge') }} — Rp {{ number_format($loan->calculateFine(), 0, ',', '.') }}</span>
        </div>
        @endif

        {{-- === BOOK INFO === --}}
        <div class="px-5 bg-transparent pt-6 pb-4">
            <div class="flex gap-5">
                <img src="{{ $loan->book->cover_url }}" alt="{{ $loan->book->title }}"
                     class="w-24 h-32 object-cover rounded-xl shadow-md flex-shrink-0"
                     onerror="this.src='https://via.placeholder.com/96x128/e07710/fff?text=📚'">
                <div class="flex-1 min-w-0 pt-1">
                    <h2 class="font-display text-lg font-bold text-ink-800 leading-snug">{{ $loan->book->title }}</h2>
                    <p class="text-sm text-ink-800 mt-0.5">{{ $loan->book->author->name }}</p>
                    <p class="text-xs text-ink-800 mt-1">{{ $loan->book->publisher->name ?? '' }} · {{ $loan->book->publish_year }}</p>


                </div>
            </div>
        </div>
        </div>

        {{-- === PERFORATED DIVIDER === --}}
        <div class="relative mx-5">
            <div class="border-t-2 border-dashed border-ink-200" id="perforation-ref"></div>
        </div>

        {{-- === TICKET STUB === --}}
        <div class="px-5 py-5">
            {{-- Meta Grid --}}
            <div class="grid grid-cols-3 gap-x-4 gap-y-4">
                <div class="col-span-2">
                    <p class="text-[10px] uppercase tracking-wider text-ink-400 font-semibold">{{ __('loans_loan_code') }}</p>
                    <code class="text-sm font-bold text-ink-800 bg-ink-50 px-2 py-1 rounded-md inline-block mt-0.5">{{ $loan->loan_code }}</code>
                </div>
                <div>
                    <p class="text-[10px] uppercase tracking-wider text-ink-400 font-semibold">{{ __('loans_loan_date') }}</p>
                    <p class="text-sm font-semibold text-ink-800 mt-0.5">{{ $loan->loan_date->format('d M Y') }}</p>
                </div>
                <div class="col-span-2">
                    <p class="text-[10px] uppercase tracking-wider text-ink-400 font-semibold">{{ __('loans_due_date') }}</p>
                    <p class="text-sm font-semibold mt-0.5 {{ $loan->status === 'overdue' ? 'text-red-600' : 'text-ink-800' }}">
                        {{ $loan->due_date->format('d M Y') }}
                    </p>
                </div>
                <div >
                    @if($loan->status === 'overdue')
                        <p class="text-[10px] uppercase tracking-wider text-red-400 font-semibold">{{ __('loans_fine_est') }}</p>
                        <p class="text-sm font-bold text-red-600 mt-0.5">Rp {{ number_format($loan->calculateFine(), 0, ',', '.') }}</p>
                    @else
                        <p class="text-[10px] uppercase tracking-wider text-ink-400 font-semibold">{{ __('loans_time_left') }}</p>
                        <p class="text-sm font-semibold text-emerald-600 mt-0.5">{{ $loan->days_remaining }} {{ __('loans_days_left') }}</p>
                    @endif
                </div>
            </div>

            {{-- Queue Warning --}}
            @if($hasQueue)
            <div class="mt-4 px-3 py-2.5 bg-amber-50 border border-amber-200 rounded-lg flex items-start gap-2">
                <svg class="w-4 h-4 text-amber-500 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <div>
                    <p class="text-xs text-amber-800 font-medium">{{ __('loans_cannot_extend_queue') }}</p>
                    <p class="text-xs text-amber-600 mt-0.5">{{ $queueCount }} {{ __('loans_people_queuing') }}</p>
                </div>
            </div>
            @endif

            {{-- Extension Info --}}
            @if($loan->is_extended && $loan->extended_at)
            <div class="mt-3 px-3 py-2.5 bg-blue-50 border border-blue-100 rounded-lg flex items-center gap-2">
                <svg class="w-4 h-4 text-blue-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                </svg>
                <span class="text-xs text-blue-700 font-medium">{{ __('loans_extended') }} {{ $loan->extended_at->format('d M Y') }}</span>
            </div>
            @endif

            {{-- Reading Progress --}}
            <div class="mt-4">
                <div class="flex items-center justify-between mb-1.5">
                    <span class="text-xs text-ink-500 font-medium">{{ __('loans_reading_progress') }}</span>
                    <span class="text-xs font-semibold text-ink-600">{{ $currentPage }} / {{ $totalPages ?: '?' }}</span>
                </div>
                <div class="w-full h-2.5 bg-ink-100 rounded-full overflow-hidden" role="progressbar" aria-valuenow="{{ $progressPercent }}" aria-valuemin="0" aria-valuemax="100">
                    <div class="h-full rounded-full transition-all duration-500 ease-out"
                         style="width: {{ $progressPercent }}%; background: linear-gradient(90deg, #f1ab47, #e07710, #c45c0a);"></div>
                </div>
                <p class="text-[10px] text-ink-400 mt-1">{{ $progressPercent }}% {{ __('loans_completed') }}</p>
            </div>

            {{-- Deposit Status --}}
            @if($loan->hasDeposit())
            <div class="mt-3 px-3 py-2.5 rounded-lg border
                @if($loan->isDepositPaid()) bg-emerald-50 border-emerald-200
                @elseif($loan->isDepositPending()) bg-amber-50 border-amber-200
                @else bg-ink-50 border-ink-200 @endif">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        @if($loan->isDepositPaid())
                            <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span class="text-xs font-medium text-emerald-700">{{ __('loans_deposit_paid', ['amount' => number_format($loan->deposit_amount, 0, ',', '.')]) }}</span>
                        @elseif($loan->isDepositPending())
                            <svg class="w-4 h-4 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span class="text-xs font-medium text-amber-700">{{ __('loans_deposit_label', ['amount' => number_format($loan->deposit_amount, 0, ',', '.')]) }}</span>
                        @else
                            <svg class="w-4 h-4 text-ink-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7"/></svg>
                            <span class="text-xs font-medium text-ink-600">{{ __('loans_deposit_label', ['amount' => number_format($loan->deposit_amount, 0, ',', '.')]) }}</span>
                        @endif
                    </div>
                    @if($loan->isDepositPending())
                    <button type="button"
                        @click="payDeposit({{ $loan->id }}, '{{ route('user.loan.pay-deposit', $loan) }}')"
                        :disabled="paying"
                        class="text-xs font-medium text-emerald-600 hover:text-emerald-700 underline disabled:opacity-50">
                        {{ __('loans_pay_now') }}
                    </button>
                    @endif
                </div>
            </div>
            @endif
        </div>



        <!-- === BARCODE === -->
                <div id="barcode-ref" class="px-5 py-4 text-center border-t border-dashed border-ink-200 mx-5">
                    @if($qrConsumed)
                        <div class="py-6 text-center h-[200px] flex justify-center items-center flex-col">
                            <span class="inline-flex items-center justify-center w-16 h-16 rounded-full  text-emerald-600 text-2xl">
                            <svg class="fill-current stroke-current" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><g id="SVGRepo_bgCarrier" stroke-width="0"></g><g id="SVGRepo_tracerCarrier" stroke-linecap="round" stroke-linejoin="round"></g><g id="SVGRepo_iconCarrier"> <path fill-rule="evenodd" clip-rule="evenodd" d="M12 22C7.28595 22 4.92893 22 3.46447 20.5355C2 19.0711 2 16.714 2 12C2 7.28595 2 4.92893 3.46447 3.46447C4.92893 2 7.28595 2 12 2C16.714 2 19.0711 2 20.5355 3.46447C22 4.92893 22 7.28595 22 12C22 16.714 22 19.0711 20.5355 20.5355C19.0711 22 16.714 22 12 22ZM16.0303 8.96967C16.3232 9.26256 16.3232 9.73744 16.0303 10.0303L11.0303 15.0303C10.7374 15.3232 10.2626 15.3232 9.96967 15.0303L7.96967 13.0303C7.67678 12.7374 7.67678 12.2626 7.96967 11.9697C8.26256 11.6768 8.73744 11.6768 9.03033 11.9697L10.5 13.4393L14.9697 8.96967C15.2626 8.67678 15.7374 8.67678 16.0303 8.96967Z" fill="#34d399"></path> </g></svg>
                            </span>
                            <p class="mt-3 text-sm text-ink-500">{{ __('qr_already_used') }}</p>
                        </div>
                    @else
                        <div class="relative inline-block" id="qr-wrapper"
                             @if($depositLocked) style="filter: blur(8px);" @endif>
                            <div class="qr-code-invert">
                                {!! QrCode::size(200)->backgroundColor(255, 255, 255, 0)->color(0,0,0)->generate($qrContent) !!}
                            </div>

                            <!-- Overlay pesan kalau belum depo -->
                            @if($depositLocked)
                                <div class="absolute inset-0 flex items-center justify-center rounded-lg px-4 pointer-events-none">
                                    <span class="text-sm font-semibold text-ink-700 text-center bg-white/70 dark:bg-dark-900/70 px-3 py-2 rounded-xl">{{ __('qr_deposit_locked') }}</span>
                                </div>
                            @endif

                            <!-- Overlay tombol muat ulang saat expired -->
                            <div id="qr-expired-overlay" style="display:none;"
                                 class="absolute inset-0 flex flex-col items-center justify-center gap-3 bg-white/85 dark:bg-dark-900/85 rounded-lg cursor-pointer"
                                 onclick="window.location.reload()">
                                <span class="text-red-500 font-semibold text-sm">{{ __('qr_expired') }}</span>
                                <button type="button"
                                        class="px-4 py-2 bg-primary-600 hover:bg-primary-700 text-white text-xs font-bold rounded-xl transition-colors">
                                    {{ __('qr_reload') }}
                                </button>
                            </div>
                        </div>
                        <code class="text-[10px] text-ink-400 tracking-[0.2em] font-mono">{{ $loan->loan_code }}</code>
                        <div class="mt-2 text-[11px] font-mono text-ink-400">
                            {{ __('qr_expires_in') }}
                            <span id="qr-countdown" class="text-primary-600 font-semibold">{{ $depositLocked ? '--:--' : '' }}</span>
                            <span id="qr-expired-text" style="display:none;" class="text-red-500 font-semibold">{{ __('qr_expired') }}</span>
                        </div>
                    @endif
                </div>

                            {{-- === FOOTER ACTIONS === --}}
                            <div class="px-5 pb-6 pt-2 flex flex-col sm:flex-row gap-2">
            @if($canExtend)
            <form method="POST" action="{{ route('user.loan.extend', $loan) }}" class="flex-1">
                @csrf @method('PUT')
                <button type="submit"
                        class="w-full py-3 bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold rounded-xl transition-colors flex items-center justify-center gap-2 shadow-lg shadow-blue-200">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    {{ __('loans_extend_3_days') }}
                </button>
            </form>
            @endif
            @if($loan->fine_amount > 0 && !$loan->fine_paid)
            <form method="POST" action="{{ route('user.loan.pay-fine', $loan) }}" class="flex-1">
                @csrf
                <button type="submit"
                        class="w-full py-3 bg-red-600 hover:bg-red-700 text-white text-sm font-bold rounded-xl transition-colors flex items-center justify-center gap-2 shadow-lg shadow-red-200">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                    {{ __('pay') }} — Rp {{ number_format($loan->fine_amount, 0, ',', '.') }}
                </button>
            </form>
            @endif
            <a href="{{ route('user.loan.print', $loan) }}" target="_blank"
               class="flex-1 py-3 bg-blue-100 hover:bg-blue-800 text-ink-700 text-sm font-bold rounded-xl transition-colors text-center">
                🖨️ Print / Download PDF
            </a>
        </div>

    </div>
</div>

<style>
.ticket-card {
    -webkit-mask-image:
        radial-gradient(circle 14px at 0px 0px, transparent 14px, black 14.5px),
        radial-gradient(circle 14px at 100% 0px, transparent 14px, black 14.5px),
        radial-gradient(circle 14px at 0px var(--mask-y, 200px), transparent 14px, black 14.5px),
        radial-gradient(circle 14px at 100% var(--mask-y, 200px), transparent 14px, black 14.5px),
        radial-gradient(circle 14px at 0px var(--mask-y2, 300px), transparent 14px, black 14.5px),
        radial-gradient(circle 14px at 100% var(--mask-y2, 300px), transparent 14px, black 14.5px),
        radial-gradient(circle 14px at 0px 100%, transparent 14px, black 14.5px),
        radial-gradient(circle 14px at 100% 100%, transparent 14px, black 14.5px);
    -webkit-mask-composite: source-in;
    mask-image:
        radial-gradient(circle 14px at 0px 0px, transparent 14px, black 14.5px),
        radial-gradient(circle 14px at 100% 0px, transparent 14px, black 14.5px),
        radial-gradient(circle 14px at 0px var(--mask-y, 200px), transparent 14px, black 14.5px),
        radial-gradient(circle 14px at 100% var(--mask-y, 200px), transparent 14px, black 14.5px),
        radial-gradient(circle 14px at 0px var(--mask-y2, 300px), transparent 14px, black 14.5px),
        radial-gradient(circle 14px at 100% var(--mask-y2, 300px), transparent 14px, black 14.5px),
        radial-gradient(circle 14px at 0px 100%, transparent 14px, black 14.5px),
        radial-gradient(circle 14px at 100% 100%, transparent 14px, black 14.5px);
    mask-composite: intersect;
}
.qr-code-invert svg { filter: invert(0); }
.dark .qr-code-invert svg { filter: invert(1); }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var card = document.getElementById('ticket-card');
    if (!card) return;
    var cardRect = card.getBoundingClientRect();

    // === Top perforation (between book info & stub) ===
    var ref = document.getElementById('perforation-ref');
    if (ref) {
        var refRect = ref.getBoundingClientRect();
        // circle center = ref top + 2px ( -top-3 = -12px + half circle 14px = +2px )
        var y = refRect.top - cardRect.top + 2;
        card.style.setProperty('--mask-y', Math.round(y) + 'px');
    }

    // === Barcode perforation (between stub & qrcode) ===
    var barcodeRef = document.getElementById('barcode-ref');
    if (barcodeRef) {
        var barcodeRect = barcodeRef.getBoundingClientRect();
        // circle center = top edge of barcode section (aligns with border-t)
        var y2 = barcodeRect.top - cardRect.top;
        card.style.setProperty('--mask-y2', Math.round(y2) + 'px');
    }

    // === QR Countdown (vanilla, no Alpine dependency) ===
    var qrCountdownEl = document.getElementById('qr-countdown');
    var qrExpiredText = document.getElementById('qr-expired-text');
    var qrExpiredOverlay = document.getElementById('qr-expired-overlay');
    @if(!$depositLocked)
    if (qrCountdownEl && qrExpiredText && qrExpiredOverlay) {
        var qrExpiry = new Date('{{ $qrExpiry }}');
        function qrTick() {
            var diff = Math.floor((qrExpiry - new Date()) / 1000);
            if (diff <= 0) {
                qrCountdownEl.style.display = 'none';
                qrExpiredText.style.display = 'inline';
                qrExpiredOverlay.style.display = 'flex';
                return;
            }
            var m = String(Math.floor(diff / 60)).padStart(2, '0');
            var s = String(diff % 60).padStart(2, '0');
            qrCountdownEl.textContent = m + ':' + s;
            setTimeout(qrTick, 1000);
        }
        qrTick();
    }
    @endif

    // Saat deposit lunas via AJAX (event dari loanDetailCard)
    window.addEventListener('deposit-paid', function(e) {
        var wrapper = document.getElementById('qr-wrapper');
        var overlay = document.getElementById('qr-deposit-overlay');
        if (wrapper) wrapper.style.filter = 'none';
        if (e.detail && e.detail.svg) {
            var box = wrapper ? wrapper.querySelector('.qr-code-invert') : null;
            if (box) box.innerHTML = e.detail.svg;
        }
        if (e.detail && e.detail.expiry) {
            var qrCountdownEl2 = document.getElementById('qr-countdown');
            var qrExpiredText2 = document.getElementById('qr-expired-text');
            var qrExpiredOverlay2 = document.getElementById('qr-expired-overlay');
            if (qrCountdownEl2 && qrExpiredText2 && qrExpiredOverlay2) {
                var qrExpiry2 = new Date(e.detail.expiry);
                qrCountdownEl2.style.display = 'inline';
                qrExpiredText2.style.display = 'none';
                qrExpiredOverlay2.style.display = 'none';
                function qrTick2() {
                    var diff = Math.floor((qrExpiry2 - new Date()) / 1000);
                    if (diff <= 0) {
                        qrCountdownEl2.style.display = 'none';
                        qrExpiredText2.style.display = 'inline';
                        qrExpiredOverlay2.style.display = 'flex';
                        return;
                    }
                    var m = String(Math.floor(diff / 60)).padStart(2, '0');
                    var s = String(diff % 60).padStart(2, '0');
                    qrCountdownEl2.textContent = m + ':' + s;
                    setTimeout(qrTick2, 1000);
                }
                qrTick2();
            }
        }
    });
});
</script>
@endsection
