{{-- resources/views/user/loans.blade.php --}}
@extends('layouts.app')
@section('title', __('loans_page_title'))

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

    {{-- Header --}}
    <div class="mb-8">
        <h1 class="font-display text-3xl font-bold text-ink-900">{{ __('loans_page_title') }}</h1>
        <p class="text-ink-500 text-sm mt-1">{{ __('loans_description') }}</p>
    </div>

    {{-- Summary Cards --}}
    {{-- PERBAIKAN: Card ke-3 (Total Fines) dipindah masuk ke dalam grid yang sama --}}
    <div class="grid grid-cols-2 grid-rows-2 gap-4 mb-8">
        <div class="bg-white rounded-2xl p-4 shadow-sm border border-ink-100 text-center stagger-1">
            <div class="font-display text-2xl font-bold text-blue-600">{{ $activeLoans->count() }}</div>
            <div class="text-xs text-ink-500 mt-0.5">{{ __('loans_currently_borrowed') }}</div>
        </div>
        <div class="bg-white rounded-2xl p-4 shadow-sm border border-ink-100 text-center stagger-2">
            <div class="font-display text-2xl font-bold text-red-600">{{ $activeLoans->where('status', 'overdue')->count() }}</div>
            <div class="text-xs text-ink-500 mt-0.5">{{ __('loans_overdue') }}</div>
        </div>
        <div class="bg-white rounded-2xl p-4 shadow-sm border border-ink-100 text-center stagger-3">
            <div class="font-display text-2xl font-bold text-{{ $totalFines > 0 ? 'red' : 'emerald' }}-600">
                Rp {{ number_format($totalFines, 0, ',', '.') }}
            </div>
            <div class="text-xs text-ink-500 mt-0.5">{{ __('loans_total_fines') }}</div>
        </div>
    </div>

    {{-- Pending Loans (Menunggu Persetujuan) --}}
    @if($pendingLoans->isNotEmpty())
    <div class="mb-8">
        <h2 class="font-semibold text-ink-900 mb-4 flex items-center gap-2">
            <span class="w-2 h-2 bg-amber-500 rounded-full animate-pulse"></span>
            {{ __('loans_pending_approval') }}
        </h2>

        <div class="space-y-3">
            @foreach($pendingLoans as $req)
            <div class="bg-white rounded-2xl p-5 shadow-sm border border-ink-100">
                {{-- PERBAIKAN: hapus spasi ganda di class --}}
                <div class="flex items-start gap-4">
                    <img src="{{ $req->book->cover_url }}" alt="{{ $req->book->title }}"
                        class="w-14 h-20 object-cover rounded-lg shadow-sm flex-shrink-0"
                        onerror="this.src='https://via.placeholder.com/56x80/e07710/fff?text=📚'">
                    <div class="flex-1 min-w-0">
                        <h3 class="font-semibold text-ink-900 text-sm leading-snug">{{ $req->book->title }}</h3>
                        <p class="text-xs text-ink-500 mt-0.5">{{ $req->book->author->name }}</p>

                        @if($req->reason)
                        <p class="text-xs text-ink-500 mt-1 italic">"{{ $req->reason }}"</p>
                        @endif

                        <div class="flex items-center gap-2 mt-2">
                            <span class="px-2 py-0.5 bg-amber-100 text-amber-700 text-xs font-medium rounded-full">
                                {{ __('loans_pending') }}
                            </span>
                            <span class="text-xs text-ink-400">
                                {{ __('loans_submitted') }} {{ $req->created_at->diffForHumans() }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    {{-- Active Loans --}}
    @if($activeLoans->isNotEmpty())
    <div class="mb-8">
        <h2 class="font-semibold text-ink-900 mb-4 flex items-center gap-2">
            <span class="w-2 h-2 bg-blue-500 rounded-full"></span>
            {{ __('loans_currently_borrowed_books') }}
        </h2>

        {{-- Grouped by Author --}}
        @foreach($loansByAuthor as $authorName => $loans)
        <div class="mb-4">
            <div class="flex items-center gap-2 mb-2 px-1">
                <div class="w-6 h-6 bg-primary-100 rounded-md flex items-center justify-center text-xs">✍️</div>
                <span class="text-sm font-semibold text-ink-700">{{ $authorName }}</span>
                <span class="text-xs text-ink-400">({{ $loans->count() }} books)</span>
            </div>

            <div class="space-y-3">
                @foreach($loans as $loan)
                @php
                    $canExtend = $loan->canExtend();
                    $hasQueue  = isset($bookIdsWithQueue[$loan->book_id]);
                @endphp

                <div class="relative book-card bg-gradient-to-br from-blue-500 to-primary-100 rounded-2xl p-5 shadow-sm border border-ink-100 overflow-hidden stagger-{{ $loop->index + 1 }} pl-7 cursor-pointer">


                    {{-- Overdue warning badge --}}
                    @if($loan->status === 'overdue')
                        <div class="absolute top-3 right-2 px-2 py-0.5 bg-red-100 text-red-700 rounded-full text-[10px] font-bold animate-pulse">
                            {{ __('loans_overdue_badge') }}
                        </div>
                    @endif

                    {{-- Book Info --}}
                    {{-- PERBAIKAN: hapus spasi ganda di class "flex  items-start" --}}
                    <div class="flex items-start gap-4" onclick="window.location='{{ route('user.loan.show', $loan) }}'">
                        <img src="{{ $loan->book->cover_url }}" alt="{{ $loan->book->title }}"
                            class="w-20 h-20 object-cover rounded-lg shadow-sm flex-shrink-0"
                            onerror="this.src='https://via.placeholder.com/56x80/e07710/fff?text=📚'">
                        <div class="flex-1 min-w-0">
                            {{-- PERBAIKAN: hapus baris kosong berlebih --}}
                            <h3 class="font-semibold text-ink-900 text-sm leading-snug">{{ $loan->book->title }}</h3>
                            <p class="text-xs text-ink-500 mt-0.5">{{ $loan->book->publisher->name ?? '' }} · {{ $loan->book->publish_year }}</p>
                        </div>
                    </div>















































                </div>
                @endforeach
            </div>
        </div>
        @endforeach
    </div>
    @else
    <div class="mb-8 bg-white rounded-2xl p-10 text-center border border-ink-100">
        <div class="text-5xl mb-3">📭</div>
        <h3 class="font-semibold text-ink-700 mb-1">{{ __('loans_no_books') }}</h3>
        <p class="text-sm text-ink-400 mb-4">{{ __('loans_no_books_desc') }}</p>
        <a href="{{ route('books.index') }}" class="inline-flex items-center gap-2 px-5 py-2.5 bg-primary-500 text-white text-sm font-medium rounded-xl hover:bg-primary-600 transition-colors">
            {{ __('loans_explore_books') }}
        </a>
    </div>
    @endif



    {{-- History --}}
    <div>
        <h2 class="font-semibold text-ink-900 mb-4 flex items-center gap-2">
            <span class="w-2 h-2 bg-emerald-500 rounded-full"></span>
            {{ __('loans_history') }}
        </h2>

        @if($historyLoans->isNotEmpty())
        <div class="bg-white rounded-2xl shadow-sm border border-ink-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="bg-ink-50 text-left">
                            <th class="px-5 py-3 text-xs font-semibold text-ink-500 uppercase truncate">{{ __('loans_th_book') }}</th>
                            <th class="px-5 py-3 text-xs font-semibold text-ink-500 uppercase truncate">{{ __('loans_th_borrowed') }}</th>
                            <th class="px-5 py-3 text-xs font-semibold text-ink-500 uppercase truncate">{{ __('loans_th_returned') }}</th>
                            <th class="px-5 py-3 text-xs font-semibold text-ink-500 uppercase truncate">{{ __('loans_th_fine') }}</th>
                            <th class="px-5 py-3 text-xs font-semibold text-ink-500 uppercase truncate">{{ __('loans_th_status') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-ink-200">
                        @foreach($historyLoans as $loan)
                        <tr class="hover:bg-ink-50/30 transition-colors cursor-pointer" onclick="window.location='{{ route('user.loan.show', $loan) }}'">
                            <td class="px-5 py-3.5">
                                <p class="truncate font-medium text-ink-800 text-xs">{{ $loan->book->title }}</p>
                                <p class="truncate text-ink-400 text-xs">{{ $loan->book->author->name }}</p>
                            </td>
                            <td class="truncate px-5 py-3.5 text-xs text-ink-600">{{ $loan->loan_date->format('d M Y') }}</td>
                            <td class="truncate px-5 py-3.5 text-xs text-ink-600">{{ $loan->return_date?->format('d M Y') ?? '—' }}</td>
                            <td class="px-5 py-3.5">
                                @if($loan->fine_amount > 0)
                                    <span class="truncate text-xs font-semibold {{ $loan->fine_paid ? 'text-emerald-600' : 'text-red-600' }}">
                                        Rp {{ number_format($loan->fine_amount, 0, ',', '.') }}
                                        @if($loan->fine_paid)
                                            <span class="truncate text-xs">({{ __('loans_paid') }})</span>
                                        @endif
                                    </span>
                                @else
                                    <span class="truncate text-xs text-ink-400">—</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="px-2 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700 truncate">{{ __('loans_returned') }}</span>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="px-5 py-3 border-t truncate border-ink-100">
                {{ $historyLoans->links() }}
            </div>
        </div>
        @else
        <div class="bg-ink-50 rounded-2xl p-8 text-center">
            <p class="text-sm text-ink-400 truncate">{{ __('loans_no_history') }}</p>
        </div>
        @endif
    </div>

</div>


@endsection

