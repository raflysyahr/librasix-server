{{-- resources/views/admin/loans/index.blade.php --}}
@extends('layouts.app')
@section('title', __('loan_management'))

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8" x-data="{ showModal: false, returnUrl: '', bookTitle: '' }">

    {{-- Header --}}
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="font-display text-2xl font-bold text-ink-900">{{ __('loan_management') }}</h1>
            <p class="text-ink-500 text-sm mt-0.5">{{ __('loan_management_desc') }}</p>
        </div>
        <div class="flex gap-2">
            @if($overdueCount > 0)
            <span class="flex items-center gap-1.5 px-3 py-2 bg-red-50 text-red-700 rounded-xl text-xs font-semibold border border-red-100">
                <span class="w-1.5 h-1.5 bg-red-500 rounded-full animate-pulse"></span>
                {{ __('books_overdue', ['count' => $overdueCount]) }}
            </span>
            @endif
            @if($dueTodayCount > 0)
            <span class="flex items-center gap-1.5 px-3 py-2 bg-amber-50 text-amber-700 rounded-xl text-xs font-semibold border border-amber-100">
                ⏰ {{ __('books_due_today', ['count' => $dueTodayCount]) }}
            </span>
            @endif
        </div>
    </div>

    {{-- Filters --}}
    <form onsubmit="return false;" class="flex flex-wrap items-center gap-3 mb-6 bg-white rounded-2xl p-4 shadow-sm border border-ink-100">
        <div class="flex-1 min-w-[200px]">
            <input type="text" id="loanSearchInput" name="user_name" value="" placeholder="{{ __('search_member_name') }}"
                class="w-full px-4 py-2.5 rounded-xl border border-ink-200 focus:border-primary-400 outline-none text-sm">
        </div>
        <select name="status" id="loanStatusFilter" class="px-3 py-2.5 rounded-xl border border-ink-200 focus:border-primary-400 outline-none text-sm">
            <option value="">{{ __('all_status') }}</option>
            <option value="active">{{ __('status_active') }}</option>
            <option value="overdue">{{ __('status_overdue') }}</option>
            <option value="returned">{{ __('status_returned') }}</option>
        </select>
        <button type="button" id="filterButton" class="px-5 py-2.5 bg-primary-500 text-white text-sm font-medium rounded-xl hover:bg-primary-600 transition-colors">
            {{ __('filter') }}
        </button>
        <a href="{{ route('admin.loans.index') }}" class="px-4 py-2.5 border border-red-200 text-red-600 text-sm font-medium rounded-xl hover:bg-red-50 transition-colors" id="resetLink">{{ __('reset') }}</a>
    </form>

    {{-- Table --}}
    <div class="bg-white rounded-2xl shadow-sm border border-ink-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-ink-50 text-left">
                        <th class="px-5 py-3 text-xs font-semibold text-ink-500 uppercase tracking-wider">{{ __('th_code') }}</th>
                        <th class="px-5 py-3 text-xs font-semibold text-ink-500 uppercase tracking-wider">{{ __('th_member') }}</th>
                        <th class="px-5 py-3 text-xs font-semibold text-ink-500 uppercase tracking-wider">{{ __('th_book') }}</th>
                        <th class="px-5 py-3 truncate text-xs font-semibold text-ink-500 uppercase tracking-wider">{{ __('th_borrowed') }}</th>
                        <th class="px-5 py-3 text-xs font-semibold text-ink-500 uppercase tracking-wider">{{ __('th_due_date') }}</th>
                        <th class="px-5 py-3 text-xs font-semibold text-ink-500 uppercase tracking-wider">{{ __('th_fine') }}</th>
                        <th class="px-5 py-3 text-xs font-semibold text-ink-500 uppercase tracking-wider">{{ __('th_deposit') }}</th>
                        <th class="px-5 py-3 text-xs font-semibold text-ink-500 uppercase tracking-wider">{{ __('th_status') }}</th>
                        <th class="px-5 py-3 text-xs font-semibold text-ink-500 uppercase tracking-wider">{{ __('th_action') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-ink-100/30" id="loansTableBody">
                    {{-- Rows will be rendered by JavaScript --}}
                    @php
                        $cachedLoans = \App\Modules\Loan\Models\BookLoan::with(['user', 'book.author'])
                            ->latest()
                            ->take(200)
                            ->get();
                        $allLoansJson = $cachedLoans->map(fn($loan) => [
                            'id' => $loan->id,
                            'loan_code' => $loan->loan_code,
                            'user_name' => $loan->user?->name,
                            'user_username' => $loan->user?->username,
                            'user_id' => $loan->user_id,
                            'user_initial' => strtoupper(substr($loan->user?->name ?? '', 0, 1)),
                            'book_title' => $loan->book?->title,
                            'book_author' => $loan->book?->author?->name,
                            'loan_date_formatted' => $loan->loan_date->format('d M Y'),
                            'due_date_formatted' => $loan->due_date->format('d M Y'),
                            'fine_amount' => (float)$loan->fine_amount,
                            'fine_paid' => $loan->fine_paid,
                            'status' => $loan->status,
                            'days_overdue' => $loan->days_overdue,
                            'days_remaining' => $loan->days_remaining,
                            'has_deposit' => $loan->hasDeposit(),
                            'is_deposit_paid' => $loan->isDepositPaid(),
                            'is_deposit_pending' => $loan->isDepositPending(),
                            'can_return' => in_array($loan->status, ['active', 'overdue']) && (!$loan->hasDeposit() || $loan->isDepositPaid()),
                            'return_url' => route('admin.loans.return', $loan),
                            'user_stats_url' => route('admin.users.stats', $loan->user),
                            'pay_fine_url' => $loan->fine_amount > 0 && !$loan->fine_paid ? route('admin.loans.pay-fine', $loan) : null,
                            'estimated_fine' => $loan->status === 'overdue' ? $loan->calculateFine() : 0,
                        ])->toArray();
                        $totalLoans = \App\Modules\Loan\Models\BookLoan::count();
                    @endphp
                </tbody>
            </table>
        </div>
        <div class="px-5 py-4 border-t border-ink-100 flex items-center justify-between">
            <p class="text-xs text-ink-500" id="loansCountInfo"></p>
            <div id="paginationButtons" class="flex items-center gap-1"></div>
        </div>
    </div>

    {{-- Modal Konfirmasi --}}
    <div x-show="showModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center" role="dialog">
        <div x-show="showModal" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" class="absolute inset-0 bg-ink-900/50 backdrop-blur-sm" @click="showModal = false"></div>

        <div x-show="showModal" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100" x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95" class="relative bg-white rounded-2xl shadow-xl max-w-md w-full mx-4 p-6">
            <div class="text-center">
                <div class="w-16 h-16 bg-primary-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <h3 class="font-display text-xl font-bold text-ink-900 mb-2">{{ __('return_confirmation') }}</h3>
                <p class="text-ink-600 mb-6">{!! __('return_confirm_message', ['title' => '<span class="font-semibold text-ink-800" x-text="bookTitle"></span>']) !!}</p>

                <div class="flex gap-3">
                    <button type="button" @click="showModal = false" class="flex-1 px-4 py-2.5 border border-ink-300 text-ink-700 font-semibold rounded-xl hover:bg-ink-50 transition-colors">
                        {{ __('cancel') }}
                    </button>
                    <form :action="returnUrl" method="POST" class="flex-1">
                        @csrf
                        <button type="submit" class="w-full px-4 py-2.5 bg-primary-500 hover:bg-primary-600 text-white font-semibold rounded-xl transition-colors">
                            {{ __('yes_return') }}
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    const allLoans = @json($allLoansJson);
    const totalLoans = {{ $totalLoans }};
    const perPage = 6;
    let currentPage = 1;
    let filteredLoans = [...allLoans];
    let debounceTimer = null;
    let currentQuery = '';

    const tbody = document.getElementById('loansTableBody');
    const countInfo = document.getElementById('loansCountInfo');
    const paginationContainer = document.getElementById('paginationButtons');

    // Status config (translated via Blade)
    const statusConfig = {
        'active': 'bg-blue-100 text-blue-700',
        'overdue': 'bg-red-100 text-red-700',
        'returned': 'bg-emerald-100 text-emerald-700',
        'pending': 'bg-amber-100 text-amber-700',
        'lost': 'bg-ink-100 text-ink-600',
    };
    const statusLabel = {
        'active': '{{ __("status_active") }}',
        'overdue': '{{ __("status_overdue") }}',
        'returned': '{{ __("status_returned") }}',
        'pending': '{{ __("status_pending") }}',
        'lost': 'Lost',
    };

    // ── Helpers ──
    function formatRupiah(num) {
        return 'Rp ' + Number(num).toLocaleString('id-ID');
    }

    function escapeHtml(text) {
        if (!text) return '';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    // ── Filter Events ──
    document.getElementById('loanSearchInput').addEventListener('input', function() {
        clearTimeout(debounceTimer);
        const query = this.value.trim();
        if (query === currentQuery) return;
        currentQuery = query;
        showLoading();
        debounceTimer = setTimeout(() => applyFilters(), 300);
    });

    document.getElementById('loanStatusFilter').addEventListener('change', function() {
        showLoading();
        applyFilters();
    });

    document.getElementById('filterButton').addEventListener('click', function() {
        showLoading();
        applyFilters();
    });

    function applyFilters() {
        const search = document.getElementById('loanSearchInput').value.trim().toLowerCase();
        const status = document.getElementById('loanStatusFilter').value;

        filteredLoans = allLoans.filter(loan => {
            if (search) {
                const matchName = loan.user_name && loan.user_name.toLowerCase().includes(search);
                const matchUsername = loan.user_username && loan.user_username.toLowerCase().includes(search);
                const matchBook = loan.book_title && loan.book_title.toLowerCase().includes(search);
                if (!matchName && !matchUsername && !matchBook) return false;
            }
            if (status && loan.status !== status) return false;
            return true;
        });

        currentPage = 1;
        renderRows();
        renderPagination();
    }

    // ── Render Rows ──
    function renderRows() {
        const start = (currentPage - 1) * perPage;
        const end = start + perPage;
        const pageLoans = filteredLoans.slice(start, end);

        if (pageLoans.length === 0) { showEmpty(); return; }

        tbody.innerHTML = pageLoans.map(loan => {
            const overdueClass = loan.status === 'overdue' ? ' bg-red-500/10' : '';

            // Fine column
            let fineHtml = '';
            if (loan.fine_amount > 0) {
                fineHtml = `<div>
                    <p class="text-xs truncate font-semibold text-red-600">${formatRupiah(loan.fine_amount)}</p>`;
                if (!loan.fine_paid && loan.pay_fine_url) {
                    fineHtml += `<form method="POST" action="${loan.pay_fine_url}" class="mt-1">
                        @csrf
                        <button type="submit" class="text-xs text-primary-600 hover:underline truncate">{{ __('mark_as_paid') }}</button>
                    </form>`;
                } else if (loan.fine_paid) {
                    fineHtml += `<span class="text-xs truncate text-emerald-600">✓ {{ __('paid') }}</span>`;
                }
                fineHtml += `</div>`;
            } else if (loan.status === 'overdue') {
                fineHtml = `<p class="text-xs truncate font-semibold text-red-600">${formatRupiah(loan.estimated_fine)} (est.)</p>`;
            } else {
                fineHtml = `<span class="text-xs text-ink-400">—</span>`;
            }

            // Deposit column
            let depositHtml = '';
            if (loan.has_deposit) {
                if (loan.is_deposit_paid) {
                    depositHtml = `<span class="text-xs truncate font-semibold text-emerald-600">✓ {{ __('paid') }}</span>`;
                } else if (loan.is_deposit_pending) {
                    depositHtml = `<span class="text-xs truncate font-semibold text-amber-600">{{ __('pending_deposit') }}</span>`;
                } else {
                    depositHtml = `<span class="text-xs text-ink-400">—</span>`;
                }
            } else {
                depositHtml = `<span class="text-xs text-ink-400">—</span>`;
            }

            // Status badge
            const label = loan.is_deposit_pending ? '{{ __("pending_deposit") }}' : (statusLabel[loan.status] || loan.status);
            const statusHtml = `<span class="px-2 py-1 truncate rounded-full text-xs font-semibold ${statusConfig[loan.status] || 'bg-ink-100 text-ink-600'}">${escapeHtml(label)}</span>`;

            // Action column
            let actionHtml = '';
            const isActiveOrOverdue = ['active', 'overdue'].includes(loan.status);
            if (isActiveOrOverdue) {
                if (loan.can_return) {
                    actionHtml = `<button type="button" onclick="window.openReturnModal('${loan.return_url}', '${escapeHtml(loan.book_title)}')" class="px-3 py-1.5 bg-primary-500 hover:bg-primary-600 text-white text-xs font-semibold rounded-lg transition-colors truncate">
                        {{ __('btn_return') }}
                    </button>`;
                } else if (loan.has_deposit && !loan.is_deposit_paid) {
                    actionHtml = `<span class="text-xs text-amber-600" title="{{ __('waiting_deposit') }}">⏳ {{ __('pending_deposit') }}</span>`;
                }
            } else {
                actionHtml = `<span class="text-xs text-ink-300">—</span>`;
            }

            return `<tr class="hover:bg-ink-100/10 transition-colors${overdueClass}">
                <td class="px-5 py-3.5">
                    <code class="text-xs truncate bg-ink-100 px-2 py-0.5 rounded">${escapeHtml(loan.loan_code)}</code>
                </td>
                <td class="px-5 py-3.5">
                    <div class="flex items-center gap-2">
                        <div class="w-7 h-7 bg-gradient-to-br from-primary-200 to-primary-400 rounded-lg flex items-center justify-center text-white font-bold text-xs flex-shrink-0">${escapeHtml(loan.user_initial)}</div>
                        <div>
                            <a href="${loan.user_stats_url}" class="text-xs font-medium text-primary-600 hover:underline">${escapeHtml(loan.user_name)}</a>
                            <p class="text-xs text-ink-400">@${escapeHtml(loan.user_username)}</p>
                        </div>
                    </div>
                </td>
                <td class="px-5 py-3.5 max-w-[180px]">
                    <p class="text-xs font-medium text-ink-800 truncate">${escapeHtml(loan.book_title)}</p>
                    <p class="text-xs text-ink-400">${escapeHtml(loan.book_author || '')}</p>
                </td>
                <td class="px-5 py-3.5 text-xs text-ink-600">${escapeHtml(loan.loan_date_formatted)}</td>
                <td class="px-5 py-3.5">
                    <p class="text-xs truncate font-medium ${loan.status === 'overdue' ? 'text-red-600' : 'text-ink-700'}">${escapeHtml(loan.due_date_formatted)}</p>
                    ${loan.status === 'overdue'
                        ? `<p class="text-xs truncate text-red-500 font-semibold">{{ __('days_overdue', ['days' => '___DAYS___']) }}</p>`.replace('___DAYS___', loan.days_overdue)
                        : loan.status === 'active'
                            ? `<p class="text-xs truncate text-emerald-600">{{ __('days_left', ['days' => '___DAYS___']) }}</p>`.replace('___DAYS___', loan.days_remaining)
                            : ''}
                </td>
                <td class="px-5 py-3.5">${fineHtml}</td>
                <td class="px-5 py-3.5">${depositHtml}</td>
                <td class="px-5 py-3.5">${statusHtml}</td>
                <td class="px-5 py-3.5">${actionHtml}</td>
            </tr>`;
        }).join('');

        const from = start + 1;
        const to = Math.min(end, filteredLoans.length);
        countInfo.textContent = '{{ __('showing_entries', ['from' => '___FROM___', 'to' => '___TO___', 'count' => '___COUNT___']) }}'
            .replace('___FROM___', from)
            .replace('___TO___', to)
            .replace('___COUNT___', filteredLoans.length);
    }

    // ── Open Return Modal via Alpine ──
    window.openReturnModal = function(url, title) {
        const alpineEl = document.querySelector('[x-data]');
        if (window.Alpine && alpineEl) {
            const data = Alpine.$data(alpineEl);
            data.returnUrl = url;
            data.bookTitle = title;
            data.showModal = true;
        }
    };

    // ── Pagination ──
    function renderPagination() {
        const totalPages = Math.ceil(filteredLoans.length / perPage);
        paginationContainer.innerHTML = '';
        if (totalPages <= 1) return;

        const fragment = document.createDocumentFragment();

        const prevBtn = document.createElement('button');
        prevBtn.textContent = '\u00AB';
        prevBtn.className = 'px-2.5 py-1.5 text-sm rounded-lg border border-ink-200 text-ink-500 hover:bg-ink-50/10 transition-colors' + (currentPage === 1 ? ' opacity-40 cursor-not-allowed' : '');
        prevBtn.disabled = currentPage === 1;
        prevBtn.addEventListener('click', () => goToPage(currentPage - 1));
        fragment.appendChild(prevBtn);

        const pages = getPageRange(currentPage, totalPages);
        pages.forEach(p => {
            if (p === '...') {
                const dots = document.createElement('span');
                dots.textContent = '...';
                dots.className = 'px-1 text-sm text-ink-400';
                fragment.appendChild(dots);
            } else {
                const btn = document.createElement('button');
                btn.textContent = p;
                btn.className = 'px-2.5 py-1.5 text-sm rounded-lg border transition-colors' + (p === currentPage ? ' bg-primary-50/10 text-ink-500 border-primary-500' : ' border-ink-200 text-ink-600 hover:bg-ink-50/10');
                btn.addEventListener('click', () => goToPage(p));
                fragment.appendChild(btn);
            }
        });

        const nextBtn = document.createElement('button');
        nextBtn.textContent = '\u00BB';
        nextBtn.className = 'px-2.5 py-1.5 text-sm rounded-lg border border-ink-200 text-ink-500 hover:bg-ink-50/0 transition-colors' + (currentPage === totalPages ? ' opacity-40 cursor-not-allowed' : '');
        nextBtn.disabled = currentPage === totalPages;
        nextBtn.addEventListener('click', () => goToPage(currentPage + 1));
        fragment.appendChild(nextBtn);

        paginationContainer.appendChild(fragment);
    }

    function getPageRange(current, total) {
//        if (total <= 7) return Array.from({length: total}, (_, i) => i + 1);
//        if (current <= 3) return [1, 2, 3, 4, '...', total];
//        if (current >= total - 2) return [1, '...', total - 3, total - 2, total - 1, total];
//        return [1, '...', current - 1, current, current + 1, '...', total];


        if (total <= 3) return Array.from({length: total}, (_, i) => i + 1);
        let start = current;
        let end = Math.min(total, start + 2);
         if (end - start < 2) {
             start = Math.max(1, end - 2);
        }
         return Array.from({length: end - start + 1}, (_, i) => start + i);

    }

    function goToPage(page) {
        currentPage = page;
        renderRows();
        renderPagination();
        document.querySelector('.bg-white.rounded-2xl').scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    // ── States ──
    function showLoading() {
        tbody.innerHTML = '<tr><td colspan="9" class="px-4 py-12 text-center text-ink-400"><div class="flex items-center justify-center gap-2"><svg class="animate-spin h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>{{ __('searching') }}</div></td></tr>';
        paginationContainer.innerHTML = '';
        countInfo.textContent = '';
    }

    function showEmpty() {
        tbody.innerHTML = `
            <tr>
                <td colspan="9" class="px-5 py-12 text-center">
                    <div class="text-4xl mb-2">📭</div>
                    <p class="text-sm text-ink-400">{{ __('no_loan_data') }}</p>
                </td>
            </tr>`;
        paginationContainer.innerHTML = '';
        countInfo.textContent = '{{ __('no_loan_data') }}';
    }

    // ── Init ──
    renderRows();
    renderPagination();
})();
</script>
@endsection
