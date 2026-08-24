{{-- resources/views/admin/dashboard.blade.php --}}
@extends('layouts.app')
@section('title', __('admin_dashboard'))

@push('scripts')
<style>
[x-cloak] { display: none !important; }
</style>
@endpush

@section('content')
<div class="max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8">

    {{-- ===== OVERDUE & DUE TODAY ALERTS ===== --}}
    @if($overdueAlerts->isNotEmpty() || $dueTodayAlerts->isNotEmpty())
    <div class="mb-6 space-y-3">
        @if($overdueAlerts->isNotEmpty())
        <div class="alert-pulse bg-red-50 border border-red-200 rounded-2xl p-1">
            <div class="flex p-3 flex-col items-start gap-3">
               <div class="flex gap-2 m items-center">
                    <div class="w-8 h-8 bg-red-100 rounded-lg flex items-center justify-center flex-shrink-0">
                        <svg class="w-4 h-4 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.834-1.964-.834-2.732 0L3.082 16.5c-.77.833.193 2.5 1.732 2.5z"/></svg>
                    </div>
                    <h3 class="font-semibold text-red-800 text-sm mb-2">{{__('books_overdue', ['count' => $overdueAlerts->count()]) }}</h3>
                </div>
                <div class="w-full">
                    <div class="grid  md:grid-cols-2 lg:grid-cols-3 gap-2">
                        @foreach($overdueAlerts as $loan)
                        <div class="bg-white rounded-2xl p-2.5 text-xs border border-red-200">
                            <p class="font-medium text-ink-800 truncate">{{ $loan->book->title }}</p>
                            <p class="text-ink-500">👤 {{ $loan->user->name }}</p>
                            <p class="text-red-600 font-semibold">{{ __('overdue_by_days', ['days' => $loan->days_overdue]) }}</p>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
        @endif

        @if($dueTodayAlerts->isNotEmpty())
        <div class="bg-amber-50 border border-amber-200 rounded-2xl p-4">
            <div class="flex items-start gap-3">
                <div class="w-8 h-8 bg-amber-100 rounded-lg flex items-center justify-center flex-shrink-0">
                    <svg class="w-4 h-4 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <div>
                    <h3 class="font-semibold text-amber-800 text-sm mb-1">🔔 {{ __('books_due_today', ['count' => $dueTodayAlerts->count()]) }}</h3>
                    <div class="flex flex-wrap gap-2">
                        @foreach($dueTodayAlerts as $loan)
                        <span class="px-2 py-1 bg-amber-100 text-amber-700 rounded-md text-xs">{{ $loan->book->title }} — {{ $loan->user->name }}</span>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
        @endif
    </div>
    @endif

    {{-- ===== PAGE HEADER ===== --}}
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="font-display text-2xl font-bold text-ink-900">{{ __('dashboard') }}</h1>
            <p class="text-ink-500 text-sm mt-0.5">{{ __('welcome_user') }} {{ auth()->user()->name }} 👋</p>
        </div>
        <div class="text-sm text-ink-500">{{ now()->isoFormat('dddd, D MMMM Y') }}</div>
    </div>

    {{-- ===== QUICK ACTIONS ===== --}}
    <div class="mb-6">
        <p class="text-xs font-semibold text-ink-400 uppercase tracking-wider mb-3">{{ __('quick_shortcuts') }}</p>
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
            <a href="{{ route('admin.books.create') }}" class="group flex flex-col items-center gap-2 p-4 bg-white rounded-2xl border border-ink-200 hover:border-primary-300 hover:shadow-md transition-all">
                <div class="w-11 h-11 bg-gradient-to-br from-primary-400 to-primary-600 rounded-xl flex items-center justify-center text-white shadow-sm group-hover:scale-110 transition-transform">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                </div>
                <span class="text-xs font-medium text-ink-600 group-hover:text-primary-600 transition-colors">{{ __('add_book') }}</span>
            </a>

            <a href="{{ route('admin.authors.create') }}" class="group flex flex-col items-center gap-2 p-4 bg-white rounded-2xl border border-ink-200 hover:border-violet-300 hover:shadow-md transition-all">
                <div class="w-11 h-11 bg-gradient-to-br from-violet-400 to-violet-600 rounded-xl flex items-center justify-center text-white shadow-sm group-hover:scale-110 transition-transform">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                </div>
                <span class="text-xs font-medium text-ink-600 group-hover:text-violet-600 transition-colors">{{ __('add_author') }}</span>
            </a>

            <a href="{{ route('admin.publishers.create') }}" class="group flex flex-col items-center gap-2 p-4 bg-white rounded-2xl border border-ink-200 hover:border-emerald-300 hover:shadow-md transition-all">
                <div class="w-11 h-11 bg-gradient-to-br from-emerald-400 to-emerald-600 rounded-xl flex items-center justify-center text-white shadow-sm group-hover:scale-110 transition-transform">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                </div>
                <span class="text-xs font-medium text-ink-600 group-hover:text-emerald-600 transition-colors">{{ __('add_publisher') }}</span>
            </a>

            <a href="{{ route('admin.categories.create') }}" class="group flex flex-col items-center gap-2 p-4 bg-white rounded-2xl border border-ink-200 hover:border-amber-300 hover:shadow-md transition-all">
                <div class="w-11 h-11 bg-gradient-to-br from-amber-400 to-amber-600 rounded-xl flex items-center justify-center text-white shadow-sm group-hover:scale-110 transition-transform">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                </div>
                <span class="text-xs font-medium text-ink-600 group-hover:text-amber-600 transition-colors">{{ __('add_category') }}</span>
            </a>

            <a href="{{ route('admin.loan-requests') }}" class="group flex flex-col items-center gap-2 p-4 bg-white rounded-2xl border border-ink-200 hover:border-blue-300 hover:shadow-md transition-all relative">
                <div class="w-11 h-11 bg-gradient-to-br from-blue-400 to-blue-600 rounded-xl flex items-center justify-center text-white shadow-sm group-hover:scale-110 transition-transform">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                </div>
                @if($pendingRequests > 0)
                    <span class="absolute -top-1 -right-1 w-5 h-5 bg-red-500 text-white text-xs font-bold rounded-full flex items-center justify-center animate-pulse">{{ $pendingRequests > 9 ? '9+' : $pendingRequests }}</span>
                @endif
                <span class="text-xs font-medium text-ink-600 group-hover:text-blue-600 transition-colors">{{ __('requests') }}</span>
            </a>

            <a href="{{ route('admin.bookings') }}" class="group flex flex-col items-center gap-2 p-4 bg-white rounded-2xl border border-ink-200 hover:border-amber-300 hover:shadow-md transition-all relative">
                <div class="w-11 h-11 bg-gradient-to-br from-amber-400 to-orange-500 rounded-xl flex items-center justify-center text-white shadow-sm group-hover:scale-110 transition-transform">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                </div>
                @if($bookingCount > 0)
                    <span class="absolute -top-1 -right-1 w-5 h-5 bg-amber-500 text-white text-xs font-bold rounded-full flex items-center justify-center animate-pulse">{{ $bookingCount > 9 ? '9+' : $bookingCount }}</span>
                @endif
                <span class="text-xs font-medium text-ink-600 group-hover:text-amber-600 transition-colors">{{ __('bookings') }}</span>
            </a>

            <a href="{{ route('admin.reviews.index') }}" class="group flex flex-col items-center gap-2 p-4 bg-white rounded-2xl border border-ink-200 hover:border-pink-300 hover:shadow-md transition-all">
                <div class="w-11 h-11 bg-gradient-to-br from-pink-400 to-pink-600 rounded-xl flex items-center justify-center text-white shadow-sm group-hover:scale-110 transition-transform">

                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><g id="SVGRepo_bgCarrier" stroke-width="0"></g><g id="SVGRepo_tracerCarrier" stroke-linecap="round" stroke-linejoin="round"></g><g id="SVGRepo_iconCarrier"> <path d="M11.2691 4.41115C11.5006 3.89177 11.6164 3.63208 11.7776 3.55211C11.9176 3.48263 12.082 3.48263 12.222 3.55211C12.3832 3.63208 12.499 3.89177 12.7305 4.41115L14.5745 8.54808C14.643 8.70162 14.6772 8.77839 14.7302 8.83718C14.777 8.8892 14.8343 8.93081 14.8982 8.95929C14.9705 8.99149 15.0541 9.00031 15.2213 9.01795L19.7256 9.49336C20.2911 9.55304 20.5738 9.58288 20.6997 9.71147C20.809 9.82316 20.8598 9.97956 20.837 10.1342C20.8108 10.3122 20.5996 10.5025 20.1772 10.8832L16.8125 13.9154C16.6877 14.0279 16.6252 14.0842 16.5857 14.1527C16.5507 14.2134 16.5288 14.2807 16.5215 14.3503C16.5132 14.429 16.5306 14.5112 16.5655 14.6757L17.5053 19.1064C17.6233 19.6627 17.6823 19.9408 17.5989 20.1002C17.5264 20.2388 17.3934 20.3354 17.2393 20.3615C17.0619 20.3915 16.8156 20.2495 16.323 19.9654L12.3995 17.7024C12.2539 17.6184 12.1811 17.5765 12.1037 17.56C12.0352 17.5455 11.9644 17.5455 11.8959 17.56C11.8185 17.5765 11.7457 17.6184 11.6001 17.7024L7.67662 19.9654C7.18404 20.2495 6.93775 20.3915 6.76034 20.3615C6.60623 20.3354 6.47319 20.2388 6.40075 20.1002C6.31736 19.9408 6.37635 19.6627 6.49434 19.1064L7.4341 14.6757C7.46898 14.5112 7.48642 14.429 7.47814 14.3503C7.47081 14.2807 7.44894 14.2134 7.41394 14.1527C7.37439 14.0842 7.31195 14.0279 7.18708 13.9154L3.82246 10.8832C3.40005 10.5025 3.18884 10.3122 3.16258 10.1342C3.13978 9.97956 3.19059 9.82316 3.29993 9.71147C3.42581 9.58288 3.70856 9.55304 4.27406 9.49336L8.77835 9.01795C8.94553 9.00031 9.02911 8.99149 9.10139 8.95929C9.16534 8.93081 9.2226 8.8892 9.26946 8.83718C9.32241 8.77839 9.35663 8.70162 9.42508 8.54808L11.2691 4.41115Z" stroke="#ffffff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path> </g></svg>

                </div>
                <span class="text-xs font-medium text-ink-600 group-hover:text-pink-600 transition-colors">{{ __('manage_reviews') }}</span>
            </a>

            <a href="#" onclick="document.getElementById('reportModal').showModal()" class="group flex flex-col items-center gap-2 p-4 bg-white rounded-2xl border border-ink-200 hover:border-emerald-300 hover:shadow-md transition-all">
                <div class="w-11 h-11 bg-gradient-to-br from-emerald-400 to-emerald-600 rounded-xl flex items-center justify-center text-white shadow-sm group-hover:scale-110 transition-transform">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                </div>
                <span class="text-xs font-medium text-ink-600 group-hover:text-emerald-600 transition-colors">{{ __('pdf_reports') }}</span>
            </a>
        </div>
    </div>

    {{-- PDF Report Modal --}}
    <dialog id="reportModal" class="rounded-2xl shadow-xl max-w-md w-[90%] md:w-full lg:w-full mx-auto   p-0 backdrop:bg-ink-900/30">
        <div class="bg-white rounded-2xl overflow-hidden">
            <div class="bg-gradient-to-r from-emerald-500 to-emerald-700 px-6 py-4 text-white flex items-center justify-between">
                <h3 class="font-display text-lg font-bold">{{ __('download_pdf_report') }}</h3>
                <button type="button" onclick="document.getElementById('reportModal').close()" class="text-white/80 hover:text-white transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <div class="p-6 space-y-4">
                <a href="{{ route('admin.reports.loans') }}" class="flex items-center gap-3 p-4 bg-ink-50 rounded-xl hover:bg-ink-100 transition-colors group">
                    <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center text-blue-600 group-hover:bg-blue-200 transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                    </div>
                    <div>
                        <p class="font-semibold text-ink-800 text-sm">{{ __('loan_report') }}</p>
                        <p class="text-xs text-ink-500">{{ __('loan_report_desc') }}</p>
                    </div>
                </a>
                <a href="{{ route('admin.reports.books') }}" class="flex items-center gap-3 p-4 bg-ink-50 rounded-xl hover:bg-ink-100 transition-colors group">
                    <div class="w-10 h-10 bg-violet-100 rounded-lg flex items-center justify-center text-violet-600 group-hover:bg-violet-200 transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                    </div>
                    <div>
                        <p class="font-semibold text-ink-800 text-sm">{{ __('book_report') }}</p>
                        <p class="text-xs text-ink-500">{{ __('book_report_desc') }}</p>
                    </div>
                </a>
                <a href="{{ route('admin.reports.fines') }}" class="flex items-center gap-3 p-4 bg-ink-50 rounded-xl hover:bg-ink-100 transition-colors group">
                    <div class="w-10 h-10 bg-red-100 rounded-lg flex items-center justify-center text-red-600 group-hover:bg-red-200 transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.403-2.599-1M12 8V7m0 1"/></svg>
                    </div>
                    <div>
                        <p class="font-semibold text-ink-800 text-sm">{{ __('fine_report') }}</p>
                        <p class="text-xs text-ink-500">{{ __('fine_report_desc') }}</p>
                    </div>
                </a>
                <a href="{{ route('admin.reports.users') }}" class="flex items-center gap-3 p-4 bg-ink-50 rounded-xl hover:bg-ink-100 transition-colors group">
                    <div class="w-10 h-10 bg-amber-100 rounded-lg flex items-center justify-center text-amber-600 group-hover:bg-amber-200 transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a3 3 0 015.356-1.857M7 18V2m10 0a3 3 0 015.356 1.857M17 18V2m-5 0a3 3 0 00-5.356 1.857M7 18V2"/></svg>
                    </div>
                    <div>
                        <p class="font-semibold text-ink-800 text-sm">{{ __('report_user') }}</p>
                        <p class="text-xs text-ink-500">{{ __('report_user_desc') }}</p>
                    </div>
                </a>
            </div>
        </div>
    </dialog>

    {{-- ===== STAT CARDS ===== --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
        @php
        $stats = [
            ['label' => __('stat_total_books'), 'value' => $totalBooks, 'icon' => '📚', 'color' => 'from-blue-400 to-blue-600', 'change' => '+5%'],
            ['label' => __('stat_active_members'), 'value' => $totalUsers, 'icon' => '👥', 'color' => 'from-violet-400 to-violet-600', 'change' => '+12%'],
            ['label' => __('stat_borrowed'), 'value' => $activeLoans, 'icon' => '📖', 'color' => 'from-primary-400 to-primary-600', 'change' => null],
            ['label' => __('stat_overdue'), 'value' => $overdueLoans, 'icon' => '⚠️', 'color' => 'from-red-400 to-red-600', 'change' => null],
        ];
        @endphp
        @foreach($stats as $i => $stat)
        <div class="bg-white rounded-2xl p-5 shadow-sm border border-ink-200 hover-lift stagger-{{ $i+1 }}">
            <div class="flex items-start justify-between mb-3">
                <div class="w-10 h-10 bg-gradient-to-br {{ $stat['color'] }} rounded-xl flex items-center justify-center text-lg shadow-sm">
                    {{ $stat['icon'] }}
                </div>
                @if($stat['change'])
                    <span class="text-xs text-emerald-600 bg-emerald-50 px-2 py-0.5 rounded-full font-medium">{{ $stat['change'] }}</span>
                @endif
            </div>
            <div class="font-display text-3xl font-bold text-ink-900">{{ number_format($stat['value']) }}</div>
            <div class="text-ink-500 text-sm mt-0.5">{{ $stat['label'] }}</div>
        </div>
        @endforeach
    </div>

    {{-- ===== FINES & REQUESTS ===== --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
        <div class="bg-gradient-to-br from-ink-900 to-ink-800 rounded-2xl p-5 text-white">
            <p class="text-ink-400 text-xs font-medium mb-1">{{ __('total_unpaid_fines') }}</p>
            <p class="font-display text-2xl font-bold">Rp {{ number_format($totalFinesUnpaid, 0, ',', '.') }}</p>
            <a href="{{ route('admin.loans.fines') }}" class="mt-3 inline-flex items-center text-xs text-primary-400 hover:text-primary-300">
                {{ __('manage_fines') }}
            </a>
        </div>
        <div class="bg-white rounded-2xl p-5 shadow-sm border border-ink-200">
            <p class="text-ink-500 text-xs font-medium mb-1">{{ __('loan_requests') }}</p>
            <p class="font-display text-2xl font-bold text-ink-900">{{ $pendingRequests }}</p>
            @if($pendingRequests > 0)
                <a href="{{ route('admin.loan-requests') }}" class="mt-3 inline-flex items-center gap-1 text-xs text-primary-600 font-medium">
                    <span class="w-1.5 h-1.5 bg-primary-500 rounded-full animate-pulse"></span>
                    {{ __('process_now') }}
                </a>
            @else
                <p class="text-xs text-ink-400 mt-3">{{ __('no_new_requests') }}</p>
            @endif
        </div>
        <div class="bg-emerald-50 rounded-2xl p-5 border border-emerald-100">
            <p class="text-emerald-700 text-xs font-medium mb-1">{{ __('available_books') }}</p>
            <p class="font-display text-2xl font-bold text-emerald-800">{{ \App\Modules\Catalog\Models\Book::where('available_stock', '>', 0)->count() }}</p>
            <p class="text-xs text-emerald-600 mt-3">{{ __('out_of_total_books', ['total' => $totalBooks]) }}</p>
        </div>
        <a href="{{ route('admin.users.index') }}" class="bg-violet-50 rounded-2xl p-5 border border-violet-100 hover:bg-violet-100 hover:border-violet-200 transition-all group">
            <p class="text-violet-700 text-xs font-medium mb-1">{{ __('member_list') }}</p>
            <p class="font-display text-2xl font-bold text-violet-800">{{ $totalUsers }}</p>
            <p class="text-xs text-violet-600 mt-3 group-hover:text-violet-700">{{ __('view_all_members') }}</p>
        </a>
    </div>

    {{-- ===== CHARTS ===== --}}
    <div class="grid relative lg:grid-cols-3 gap-6 mx-auto mb-8">
        {{-- Monthly Chart --}}
        <div class="lg:col-span-2  bg-white rounded-2xl p-4 shadow-sm border border-ink-200">
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h2 class="font-semibold text-ink-900">{{ __('loan_trends') }}</h2>
                    <p class="text-ink-400 text-xs mt-0.5">{{ __('last_12_months') }}</p>
                </div>
                <div class="flex gap-2">
                    <button onclick="showChart('monthly')" id="btn-monthly" class="px-3 py-1.5 text-xs font-medium rounded-lg bg-primary-500 text-white transition-all">{{ __('monthly') }}</button>
                    <button onclick="showChart('weekly')" id="btn-weekly" class="px-3 py-1.5 text-xs font-medium rounded-lg bg-ink-100 text-ink-600 hover:bg-ink-200 transition-all">{{ __('weekly') }}</button>
                </div>
            </div>
            <div class="w-full relative h-48 sm:h-56 lg:h-64">
                <canvas id="trendChart" style="width: 100% !important; height: 100% !important;"></canvas>
            </div>
        </div>

        {{-- Pie Chart --}}
        <div class="bg-white  rounded-2xl p-6 shadow-sm border border-ink-200">
            <h2 class="font-semibold text-ink-900 mb-1">{{ __('category_distribution') }}</h2>
            <p class="text-ink-400 text-xs mb-4">{{ __('books_per_category') }}</p>
            <div class="w-full h-48 sm:h-56 lg:h-64">
                <canvas id="categoryChart" style="width: 100% !important; height: 100% !important;"></canvas>
            </div>
        </div>
    </div>

    {{-- ===== RECENT LOANS TABLE ===== --}}
    <div class="bg-white rounded-2xl shadow-sm border border-ink-200 overflow-hidden">
        <div class="flex items-center justify-between p-5 border-b border-ink-200">
            <h2 class="font-semibold text-ink-900">{{ __('recent_loans') }}</h2>
            <a href="{{ route('admin.loans.index') }}" class="text-sm text-primary-600 hover:text-primary-700 font-medium">{{ __('view_all') }}</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-ink-100 text-left">
                        <th class="px-5 py-3 text-xs font-semibold text-ink-600 uppercase tracking-wider">{{ __('th_code') }}</th>
                        <th class="px-5 py-3 text-xs font-semibold text-ink-600 uppercase tracking-wider">{{ __('th_member') }}</th>
                        <th class="px-5 py-3 text-xs font-semibold text-ink-600 uppercase tracking-wider">{{ __('th_book') }}</th>
                        <th class="px-5 py-3 text-xs font-semibold text-ink-600 uppercase tracking-wider">{{ __('th_due_date') }}</th>
                        <th class="px-5 py-3 text-xs font-semibold text-ink-600 uppercase tracking-wider">{{ __('th_status') }}</th>
                        <th class="px-5 py-3 text-xs font-semibold text-ink-600 uppercase tracking-wider">{{ __('th_action') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-ink-100/30">
                    @foreach($recentLoans as $loan)
                    <tr class="hover:bg-ink-100/20 transition-colors">
                        <td class="px-5 py-3.5">
                            <code class="text-xs truncate bg-ink-100 px-2 py-0.5 rounded text-ink-600">{{ $loan->loan_code }}</code>
                        </td>
                        <td class="px-5 py-3.5">
                            <div class="flex items-center gap-2">
                                <div class="w-7 h-7 bg-gradient-to-br from-primary-200 to-primary-400 rounded-lg flex items-center justify-center text-white font-bold text-xs">
                                    {{ strtoupper(substr($loan->user->name, 0, 1)) }}
                                </div>
                                <div>
                                    <p class="font-medium text-ink-800 text-xs">{{ $loan->user->name }}</p>
                                    <p class="text-ink-400 text-xs">{{ $loan->user->email }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-5 py-3.5 max-w-[200px]">
                            <p class="font-medium text-ink-800 text-xs truncate">{{ $loan->book->title }}</p>
                            <p class="text-ink-400 text-xs">{{ $loan->book->author->name }}</p>
                        </td>
                        <td class="px-5 py-3.5">
                            <p class="text-xs truncate font-medium text-ink-700">{{ $loan->due_date->format('d M Y') }}</p>
                            @if($loan->status !== 'returned')
                                @if($loan->days_overdue > 0)
                                    <p class="text-xs truncate text-red-500">{{ __('days_overdue', ['days' => $loan->days_overdue]) }}</p>
                                @else
                                    <p class="text-xs truncate text-emerald-600">{{ __('days_remaining', ['days' => $loan->days_remaining]) }}</p>
                                @endif
                            @endif
                        </td>
                        <td class="px-5 py-3.5">
                            @php
                            $statusConfig = [
                                'active' => ['bg-blue-100 text-blue-700', __('status_active')],
                                'overdue' => ['bg-red-100 text-red-700', __('status_overdue')],
                                'returned' => ['bg-emerald-100 text-emerald-700', __('status_returned')],
                                'pending' => ['bg-amber-100 text-amber-700', __('status_pending')],
                            ];
                            $config = $statusConfig[$loan->status] ?? ['bg-ink-100 text-ink-700', ucfirst($loan->status)];
                            @endphp
                            <span class="px-2 py-1 truncate rounded-full text-xs font-semibold {{ $config[0] }}">{{ $config[1] }}</span>
                        </td>
                        <td class="px-5 py-3.5">
                            @if(in_array($loan->status, ['active', 'overdue']))
                                <button type="button" onclick="openReturnModal('{{ route('admin.loans.return', $loan) }}', '{{ addslashes($loan->book->title) }}')" class="px-3 py-1.5 bg-primary-500 hover:bg-primary-600 text-white text-xs font-medium rounded-lg transition-colors truncate">
                                    {{ __('btn_return') }}
                                </button>
                            @else
                                <span class="text-xs text-ink-400">—</span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Return Confirmation Modal --}}
    <div id="returnModal" class="fixed inset-0 z-50 flex items-center justify-center" role="dialog" style="display: none;">
        <div class="absolute inset-0 bg-ink-900/50 backdrop-blur-sm" onclick="closeReturnModal()"></div>

        <div class="relative bg-white rounded-2xl shadow-xl max-w-md w-full mx-4 p-6">
            <div class="text-center">
                <div class="w-16 h-16 bg-primary-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <h3 class="font-display text-xl font-bold text-ink-900 mb-2">{{ __('return_confirmation') }}</h3>
                <p class="text-ink-600 mb-6">{!! __('return_confirm_message', ['title' => '<span id="modalBookTitle" class="font-semibold text-ink-800"></span>']) !!}</p>

                <div class="flex gap-3">
                    <button type="button" onclick="closeReturnModal()" class="flex-1 px-4 py-2.5 border border-ink-300 text-ink-700 font-semibold rounded-xl hover:bg-ink-100 transition-colors">
                        {{ __('cancel') }}
                    </button>
                    <form id="returnForm" method="POST" class="flex-1">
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
function openReturnModal(url, title) {
    document.getElementById('returnModal').style.display = 'flex';
    document.getElementById('modalBookTitle').textContent = title;
    document.getElementById('returnForm').action = url;
}

function closeReturnModal() {
    document.getElementById('returnModal').style.display = 'none';
}
const monthlyLabels = @json(array_column($monthlyData, 'month'));
const monthlyValues = @json(array_column($monthlyData, 'count'));

const categoryData = @json(\App\Modules\Catalog\Models\Category::withCount('books')->get()->map(fn($c) => ['name' => $c->name, 'count' => $c->books_count, 'color' => $c->color]));

// Trend Chart
const trendCtx = document.getElementById('trendChart').getContext('2d');
const gradient = trendCtx.createLinearGradient(0, 0, 0, 200);
gradient.addColorStop(0, 'rgba(224, 119, 16, 0.3)');
gradient.addColorStop(1, 'rgba(224, 119, 16, 0)');

const trendChart = new Chart(trendCtx, {
    type: 'line',
    data: {
        labels: monthlyLabels,
        datasets: [{
            label: '{{ __('chart_loans_label') }}',
            data: monthlyValues,
            borderColor: '#e07710',
            backgroundColor: gradient,
            borderWidth: 2.5,
            fill: true,
            tension: 0.4,
            pointBackgroundColor: '#e07710',
            pointRadius: 4,
            pointHoverRadius: 6,
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: false },
            tooltip: {
                backgroundColor: '#1a1510',
                titleColor: '#f5f3ef',
                bodyColor: '#b8ae9d',
                padding: 12,
                cornerRadius: 8,
            }
        },
        scales: {
            y: { beginAtZero: true, grid: { color: '#f0ece4' }, ticks: { color: '#998a77' } },
            x: { grid: { display: false }, ticks: { color: '#998a77', maxRotation: 45 } }
        }
    }
});

// Category Donut Chart
new Chart(document.getElementById('categoryChart').getContext('2d'), {
    type: 'doughnut',
    data: {
        labels: categoryData.map(c => c.name),
        datasets: [{
            data: categoryData.map(c => c.count || 0),
            backgroundColor: categoryData.map(c => c.color),
            borderWidth: 3,
            borderColor: '#fff',
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '65%',
        plugins: {
            legend: {
                position: 'bottom',
                labels: { padding: 12, usePointStyle: true, pointStyleWidth: 8, font: { size: 11 }, color: '#4e4239' }
            },
            tooltip: { backgroundColor: '#1a1510', titleColor: '#f5f3ef', bodyColor: '#b8ae9d', padding: 10, cornerRadius: 8 }
        }
    }
});

function showChart(type) {
    document.getElementById('btn-monthly').className = 'px-3 py-1.5 text-xs font-medium rounded-lg bg-ink-100 text-ink-600 hover:bg-ink-200 transition-all';
    document.getElementById('btn-weekly').className = 'px-3 py-1.5 text-xs font-medium rounded-lg bg-ink-100 text-ink-600 hover:bg-ink-200 transition-all';
    document.getElementById('btn-' + type).className = 'px-3 py-1.5 text-xs font-medium rounded-lg bg-primary-500 text-white transition-all';
}
</script>
@endsection
