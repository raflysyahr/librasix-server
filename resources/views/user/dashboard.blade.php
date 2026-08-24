{{-- resources/views/user/dashboard.blade.php --}}
@extends('layouts.app')
@section('title', __('dashboard'))

@section('content')
<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

    {{-- Header --}}
    <div class="mb-8">
        <h1 class="font-display text-3xl font-bold text-ink-900">{{ __('dashboard') }}</h1>
        <p class="text-ink-500 text-sm mt-1">{{ __('dashboard_welcome_back', ['name' => auth()->user()->name]) }}</p>
    </div>

    {{-- Stats Cards --}}
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-4 mb-8">
        <div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-2xl p-5 text-white shadow-lg relative">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-blue-100 text-xs">{{ __('dashboard_currently') }}<br/>{{ __('dashboard_borrowed') }}</p>
                    <p class="font-display text-3xl font-bold mt-1">{{ $stats['totalLoans'] }}</p>
                </div>
                <div class="w-12 h-12 bg-white/20 rounded-xl flex items-center justify-center absolute touch-none select-none pointer-events-none top-[50%] -translate-y-[50%] right-4">
                    📚
                </div>
            </div>
        </div>

        <div class="bg-gradient-to-br from-red-500 to-red-600 rounded-2xl p-5 text-white shadow-lg relative">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-red-100 text-xs">{{ __('stat_overdue') }}</p>
                    <p class="font-display text-3xl font-bold mt-1">{{ $stats['overdue'] }}</p>
                </div>
                <div class="w-12 h-12 bg-white/20 rounded-xl flex items-center justify-center absolute touch-none select-none pointer-events-none top-[50%] -translate-y-[50%] right-4">
                    ⚠️
                </div>
            </div>
        </div>

        <div class="bg-gradient-to-br from-amber-500 to-orange-500 rounded-2xl p-5 text-white shadow-lg relative">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-amber-100 text-xs">{{ __('dashboard_active') }}<br/>{{ __('dashboard_bookings') }}</p>
                    <p class="font-display text-3xl font-bold mt-1">{{ $stats['totalBookings'] }}</p>
                </div>
                <div class="w-12 h-12 bg-white/20 rounded-xl flex items-center justify-center absolute touch-none select-none pointer-events-none top-[50%] -translate-y-[50%] right-4">
                    📅
                </div>
            </div>
        </div>

        <div class="bg-gradient-to-br from-emerald-500 to-green-600 rounded-2xl p-5 text-white shadow-lg relative relative">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-emerald-100 text-xs">{{ __('dashboard_active') }}<br/>{{ __('dashboard_bookmarks') }}</p>
                    <p class="font-display text-3xl font-bold mt-1">{{ $stats['totalBookmarks'] }}</p>
                </div>
                <div class="w-12 h-12 bg-white/20 rounded-xl flex items-center justify-center absolute touch-none select-none pointer-events-none top-[50%] -translate-y-[50%] right-4">
                    🔖
                </div>
            </div>
        </div>

        <div class="bg-gradient-to-br from-pink-500 to-rose-600 rounded-2xl p-5 text-white shadow-lg relative">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-pink-100 text-xs">{{ __('dashboard_wishlist') }}</p>
                    <p class="font-display text-3xl font-bold mt-1">{{ $stats['totalWishlist'] }}</p>
                </div>
                <div class="w-12 h-12 bg-white/20 rounded-xl flex items-center justify-center absolute touch-none select-none pointer-events-none top-[50%] -translate-y-[50%] right-4">
                    💝
                </div>
            </div>
        </div>
    </div>

    {{-- Wallet Card --}}
    <div class="mb-8">
        <div class="bg-gradient-to-br from-amber-600 to-amber-800 rounded-2xl p-6 text-white shadow-lg relative overflow-hidden">
            <div class="absolute top-0 right-0 w-48 h-48 bg-white/5 rounded-full -translate-y-1/2 translate-x-1/2"></div>
            <div class="absolute bottom-0 left-0 w-32 h-32 bg-white/5 rounded-full translate-y-1/2 -translate-x-1/2"></div>
            <div class="relative z-10 flex items-center justify-between">
                <div>
                    <p class="text-amber-100 text-xs font-medium uppercase tracking-wider">{{ __('wallet_dashboard_title') }}</p>
                    <p class="font-display text-xl font-bold mt-1">
                        Rp {{ number_format(auth()->user()->wallet?->balance ?? 0, 0, ',', '.') }}
                    </p>
                    @if(auth()->user()->wallet?->locked_balance > 0)
                    <p class="text-amber-200 text-xs mt-1">
                        {{ __('wallet_dashboard_locked') }} Rp {{ number_format(auth()->user()->wallet->locked_balance, 0, ',', '.') }}
                    </p>
                    @endif
                </div>
                <div class="flex items-center gap-3">
                    <a href="{{ route('user.wallet.index') }}"
                       class="inline-flex items-center gap-2 px-3 py-3 bg-white/10 hover:bg-white/20 backdrop-blur-sm text-white text-sm font-bold rounded-xl transition-all border border-white/10">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                        </svg>
                        {{ __('wallet_dashboard_deposit_btn') }}
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="grid lg:grid-cols-3 gap-6 ">
        {{-- Left: Peminjaman Aktif --}}
        <div class="lg:col-span-2 space-y-6 col-span-1">
            <div class="bg-white rounded-2xl shadow-sm border border-ink-100 p-5">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="font-semibold text-ink-900 flex items-center gap-2">
                        <span>📚</span> {{ __('dashboard_active_loans') }}
                    </h2>
                    <a href="{{ route('user.loans') }}" class="text-xs text-primary-600 hover:underline">{{ __('dashboard_view_all') }}</a>
                </div>

                @if($activeLoans->isEmpty())
                    <div class="text-center py-8 text-ink-400">
                        <div class="text-4xl mb-2">📭</div>
                        <p class="text-sm">{{ __('dashboard_no_active_loans') }}</p>
                    </div>
                @else
                    <div class="space-y-3">
                        @foreach($activeLoans->take(6) as $loan)
                        <div class="flex items-center gap-4 p-3 bg-ink-50 rounded-xl">
                            <img src="{{ $loan->book->cover_url }}" alt="{{ $loan->book->title }}"
                                class="w-12 h-16 object-cover rounded-lg"
                                onerror="this.src='https://placeholder.co/48x64/e07710/fff?text=📚'">
                            <div class="flex-1 min-w-0 ">
                                <h3 class="font-medium  text-ink-800 text-sm truncate">{{ $loan->book->title }}</h3>
                                <div class="flex gap-4 items-center h-[30px]">
                                <p class="text-xs text-ink-500">{{ __('dashboard_due_label') }} {{ $loan->due_date->format('d M') }}</p>

                                    @if($loan->status === 'overdue')
                                    <span class="px-2 bg-red-100 text-red-700 text-xs rounded-full font-medium">{{ __('status_overdue') }}</span>
                                    @else
                                        <span class="text-xs text-ink-500">{{ __('dashboard_days_remaining', ['days' => $loan->days_remaining]) }}</span>
                                    @endif

                                </div>
                                @if($loan->current_page > 0)
                                    <div class="mt-1">
                                        <div class="flex items-center gap-1 text-xs text-emerald-600">
                                            <span>🔖</span>
                                            <span>{{ $loan->current_page }}/{{ $loan->total_pages ?: $loan->book->total_pages }} ({{ $loan->progress_percent }}%)</span>
                                        </div>
                                        <div class="w-20 h-1.5 bg-ink-200 rounded-full mt-0.5">
                                            <div class="bg-emerald-500 h-full rounded-full" style="width: {{ $loan->progress_percent }}%"></div>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Booking --}}
            <div class="bg-white rounded-2xl shadow-sm border border-ink-100 p-5">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="font-semibold text-ink-900 flex items-center gap-2">
                        <span>📅</span> {{ __('dashboard_bookings_section') }}
                    </h2>
                    <a href="{{ route('user.bookings') }}" class="text-xs text-primary-600 hover:underline">{{ __('dashboard_view_all') }}</a>
                </div>

                @if($bookings->isEmpty())
                    <div class="text-center py-8 text-ink-400">
                        <div class="text-4xl mb-2">📭</div>
                        <p class="text-sm">{{ __('dashboard_no_active_bookings') }}</p>
                    </div>
                @else
                    <div class="space-y-3">
                        @foreach($bookings as $booking)
                        <div class="flex items-center gap-4 p-3 bg-amber-50 rounded-xl border border-amber-100">
                            <img src="{{ $booking->book->cover_url }}" alt="{{ $booking->book->title }}"
                                class="w-12 h-16 object-cover rounded-lg"
                                onerror="this.src='https://placeholder.co/48x64/e07710/fff?text=📚'">
                            <div class="flex-1 min-w-0">
                                <h3 class="font-medium text-ink-800 text-sm truncate">{{ $booking->book->title }}</h3>
                                <p class="text-xs text-amber-600 mt-0.5">
                                    @if($booking->status === 'active')
                                        🎯 {{ __('dashboard_booking_active_now') }}
                                    @else
                                        ⏳ {{ __('dashboard_in_queue') }}
                                    @endif
                                </p>
                            </div>
                            <form method="POST" action="{{ route('user.booking.cancel', $booking) }}">
                                @csrf
                                <button type="submit" class="text-xs text-red-500 hover:text-red-700">{{ __('cancel') }}</button>
                            </form>
                        </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        {{-- Right: Bookmark & Quick Actions --}}
        <div class="space-y-6">
            {{-- Bookmark --}}
            <div class="bg-white rounded-2xl shadow-sm border border-ink-100 p-5">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="font-semibold text-ink-900 flex items-center gap-2">
                        <span>🔖</span> {{ __('dashboard_bookmark_section') }}
                    </h2>
                </div>

                @if($loansWithBookmark->isEmpty())
                    <div class="text-center py-6 text-ink-400">
                        <div class="text-3xl mb-2">📖</div>
                        <p class="text-sm">{{ __('dashboard_no_bookmarks') }}</p>
                        <p class="text-xs mt-1">{{ __('dashboard_bookmark_hint') }}</p>
                    </div>
                @else
                    <div class="space-y-3">
                        @foreach($loansWithBookmark as $loan)
                        <div class="p-3 bg-emerald-50 rounded-xl border border-emerald-100">
                            <h3 class="font-medium text-ink-800 text-sm truncate">{{ $loan->book->title }}</h3>
                            <div class="mt-2">
                                <div class="flex justify-between text-xs text-ink-600 mb-1">
                                    <span>{{ __('dashboard_page_label') }} {{ $loan->current_page }}</span>
                                    <span>{{ $loan->progress_percent }}%</span>
                                </div>
                                <div class="h-2 bg-ink-200 rounded-full overflow-hidden">
                                    <div class="bg-emerald-500 h-full rounded-full" style="width: {{ $loan->progress_percent }}%"></div>
                                </div>
                            </div>
                            @if($loan->bookmark_notes)
                                <p class="text-xs text-ink-500 mt-2 italic">"{{ $loan->bookmark_notes }}"</p>
                            @endif
                        </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Quick Actions --}}
            <div class="bg-white rounded-2xl shadow-sm border border-ink-100 p-5 dark:bg-ink-900/80 dark:border-ink-50/10">
                <h2 class="font-semibold text-ink-900 dark:text-ink-200 mb-4">{{ __('dashboard_quick_actions') }}</h2>
                <div class="space-y-2">
                    <a href="{{ route('books.index') }}" class="flex items-center gap-3 p-3 rounded-xl hover:bg-ink-50 dark:hover:bg-ink-800/50 transition-colors">
                        <span class="text-lg">📚</span>
                        <span class="text-sm font-medium text-ink-700 dark:text-ink-300">{{ __('dashboard_explore_books') }}</span>
                    </a>
                    <a href="{{ route('user.loans') }}" class="flex items-center gap-3 p-3 rounded-xl hover:bg-ink-50 dark:hover:bg-ink-800/50 transition-colors">
                        <span class="text-lg">📋</span>
                        <span class="text-sm font-medium text-ink-700 dark:text-ink-300">{{ __('dashboard_loan_history') }}</span>
                    </a>
                    <a href="{{ route('user.profile') }}" class="flex items-center gap-3 p-3 rounded-xl hover:bg-ink-50 dark:hover:bg-ink-800/50 transition-colors">
                        <span class="text-lg">👤</span>
                        <span class="text-sm font-medium text-ink-700 dark:text-ink-300">{{ __('dashboard_my_profile') }}</span>
                    </a>
                    <a href="{{ route('user.wishlist') }}" class="flex items-center gap-3 p-3 rounded-xl hover:bg-ink-50 dark:hover:bg-ink-800/50 transition-colors">
                        <span class="text-lg">💝</span>
                        <span class="text-sm font-medium text-ink-700 dark:text-ink-300">{{ __('dashboard_my_wishlist') }}</span>
                    </a>
                </div>
            </div>

            {{-- Wishlist Preview --}}
            <div class="bg-white rounded-2xl shadow-sm border border-ink-100 p-5 dark:bg-ink-900/80 dark:border-ink-50/10">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="font-semibold text-ink-900 dark:text-ink-200 flex items-center gap-2">
                        <span>💝</span> {{ __('dashboard_wishlist_section') }}
                    </h2>
                    <a href="{{ route('user.wishlist') }}" class="text-xs text-primary-600 hover:underline">{{ __('dashboard_view_all') }}</a>
                </div>

                @if($wishlists->isEmpty())
                    <div class="text-center py-6 text-ink-400">
                        <div class="text-3xl mb-2">💝</div>
                        <p class="text-sm">{{ __('dashboard_wishlist_empty') }}</p>
                    </div>
                @else
                    <div class="space-y-2">
                        @foreach($wishlists as $wishlist)
                        <a href="{{ route('books.show', $wishlist->book) }}" class="flex items-center gap-3 p-2 bg-pink-50 dark:bg-pink-900/20 rounded-xl border border-pink-100 dark:border-pink-800">
                            <img src="{{ $wishlist->book->cover_url }}" alt="{{ $wishlist->book->title }}"
                                class="w-8 h-10 object-cover rounded"
                                onerror="this.src='https://placeholder.co/32x40/e07710/fff?text=📚'">
                            <div class="flex-1 min-w-0">
                                <h3 class="text-xs font-medium text-ink-800 dark:text-ink-300 truncate">{{ $wishlist->book->title }}</h3>
                            </div>
                        </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
