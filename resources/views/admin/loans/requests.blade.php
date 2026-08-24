{{-- resources/views/admin/loans/requests.blade.php --}}
@extends('layouts.app')
@section('title', __('loan_requests'))
@php use Illuminate\Support\Str; @endphp

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

    <div class="mb-6">
        <h1 class="font-display text-2xl font-bold text-ink-900">{{ __('loan_requests') }}</h1>
        <p class="text-ink-500 text-sm mt-0.5">{{ __('loan_requests_desc') }}</p>
    </div>

    {{-- Pending Requests --}}

@if($pendingRequests->isNotEmpty())
    <div class="mb-8">
        <h2 class="font-semibold text-ink-800 text-sm mb-3 flex items-center gap-2">
            <span class="w-2 h-2 bg-amber-500 rounded-full animate-pulse"></span>
            {{ __('pending_approval_count', ['count' => $pendingRequests->count()]) }}
        </h2>
        <div class="space-y-3">
            @foreach($pendingRequests as $req)
            <div class="bg-white rounded-2xl p-4 shadow-sm border border-amber-100/30 hover:border-amber-200 transition-all">
                <div class="grid grid-cols-[auto,1fr] gap-3">
                    {{-- Col 1: Cover --}}
                    <img src="{{ $req->book->cover_url }}" alt="{{ $req->book->title }}"
                        class="w-12 h-16 object-cover rounded-lg shadow-sm"
                        onerror="this.src='https://placeholder.co/48x64/e07710/fff?text=📚'">

                    {{-- Col 2: Info (1 col, 2 rows) --}}
                    <div class="flex flex-col">
                        {{-- Row 1: Judul + Actions --}}
                        <div class="flex items-center justify-between gap-2">
                            <div class="min-w-0 flex-1">
                                <p class="font-semibold text-ink-900 text-sm">{{ Str::limit($req->book->title, 9, '..') }}</p>
                                <p class="text-xs text-ink-500">{{ __('by_author', ['name' => $req->book->author->name ]) }}</p>
                            </div>
                            <div class="flex gap-1 flex-shrink-0 items-center">
                                @if($req->book->isAvailable())
                                    <form method="POST" action="{{ route('admin.loan-requests.approve', $req) }}">
                                        @csrf
                                        <button type="submit" class="px-2 py-1 bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-medium rounded-lg">✓</button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('admin.loan-requests.reject', $req) }}">
                                    @csrf
                                    <button type="submit" class="px-2 py-1 bg-red-50 hover:bg-red-100 text-red-600 text-xs font-medium rounded-lg border border-red-200">✕</button>
                                </form>
                            </div>
                        </div>

                        {{-- Row 2: flex,flex wrap (2 cols, 2 rows) --}}
                        <div class="mt-auto grid grid-cols-2 grid-rows-2 gap-x-4 gap-y-0.5 text-xs text-ink-500">
                            <span class="text-ink-400"><a>@</a>{{ $req->user->username }}</span>
                            <span>{{ $req->created_at->diffForHumans() }}</span>
                            <span class="{{ $req->book->isAvailable() ? 'text-emerald-600' : 'text-red-600' }}">
                                {{ $req->book->isAvailable() ? __('stock') . ': ' . $req->book->available_stock : __('out_of_stock') }}
                            </span>
                            <span class="px-1.5 py-0.5 bg-amber-100 text-amber-700 rounded font-medium">{{ __('status_pending') }}</span>
                            @if($req->book->requiresDeposit())
                                <span class="text-amber-600 text-[10px]">⚠️ {{ __('deposit_required') }}</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @else
    <div class="bg-emerald-50 border border-emerald-100 rounded-2xl p-8 text-center mb-8">
        <div class="text-3xl mb-2">✅</div>
        <p class="text-sm font-medium text-emerald-700">{{ __('all_requests_processed') }}</p>
    </div>
    @endif

    {{-- Recent processed --}}
    @if($processedRequests->isNotEmpty())
    <div>
        <h2 class="font-semibold text-ink-800 text-sm mb-3">{{ __('request_history') }}</h2>
        <div class="bg-white rounded-2xl shadow-sm border border-ink-100 overflow-x-scroll">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-ink-50 text-left">
                        <th class="px-5 py-3 text-xs font-semibold text-ink-500 uppercase">{{ __('th_member') }}</th>
                        <th class="px-5 py-3 text-xs font-semibold text-ink-500 uppercase">{{ __('th_book') }}</th>
                        <th class="px-5 py-3 text-xs font-semibold text-ink-500 uppercase">{{ __('th_date') }}</th>
                        <th class="px-5 py-3 text-xs font-semibold text-ink-500 uppercase">{{ __('th_status') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-ink-100/20">
                    @foreach($processedRequests as $req)
                    <tr class="hover:bg-ink-50/30">
                        <td class="px-5 py-3 text-xs text-ink-700">{{ $req->user->name }}</td>
                        <td class="px-5 py-3 text-xs text-ink-700 max-w-[180px] truncate">{{ $req->book->title }}</td>
                        <td class="px-5 py-3 text-xs text-ink-500">{{ $req->updated_at->format('d M Y') }}</td>
                        <td class="px-4 py-3">
                            <span class="px-1 truncate  py-1 rounded-full text-xs font-semibold {{ $req->status === 'approved' ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700' }}">
                                <a>{{ $req->status === 'approved' ? '✓ ' . __('approved') : '✕ ' . __('rejected') }}</a>
                            </span>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif
</div>
@endsection
