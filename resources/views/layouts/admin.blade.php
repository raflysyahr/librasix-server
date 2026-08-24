{{-- resources/views/layouts/admin.blade.php --}}
@extends('layouts.app')

@section('content')
<div class="flex min-h-screen">
    {{-- Sidebar --}}
    <aside class="hidden lg:flex flex-col w-60 bg-ink-900 fixed top-16 bottom-0 left-0 z-40 overflow-y-auto" id="adminSidebar">
        <div class="flex-1 px-3 py-5 space-y-1">
            {{-- Dashboard --}}
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('admin.dashboard') ? 'nav-active' : 'text-ink-400 hover:text-white hover:bg-ink-800' }}">
                <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"/></svg>
                {{ __('nav_dashboard') }}
            </a>

            <div class="px-3 pt-4 pb-1">
                <p class="text-xs font-semibold text-ink-600 uppercase tracking-wider">{{ __('sidebar_collection') }}</p>
            </div>
            <a href="{{ route('admin.books.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('admin.books.*') ? 'nav-active' : 'text-ink-400 hover:text-white hover:bg-ink-800' }}">
                <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                {{ __('sidebar_books') }}
            </a>
            <a href="{{ route('admin.authors.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('admin.authors.*') ? 'nav-active' : 'text-ink-400 hover:text-white hover:bg-ink-800' }}">
                <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                {{ __('sidebar_authors') }}
            </a>
            <a href="{{ route('admin.publishers.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('admin.publishers.*') ? 'nav-active' : 'text-ink-400 hover:text-white hover:bg-ink-800' }}">
                <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                {{ __('sidebar_publishers') }}
            </a>
            <a href="{{ route('admin.categories.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('admin.categories.*') ? 'nav-active' : 'text-ink-400 hover:text-white hover:bg-ink-800' }}">
                <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                {{ __('sidebar_categories') }}
            </a>

            <div class="px-3 pt-4 pb-1">
                <p class="text-xs font-semibold text-ink-600 uppercase tracking-wider">{{ __('sidebar_loans') }}</p>
            </div>
            <a href="{{ route('admin.loan-requests') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('admin.loan-requests') ? 'nav-active' : 'text-ink-400 hover:text-white hover:bg-ink-800' }}">
                <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                {{ __('sidebar_requests') }}

                @if($pendingCount > 0)
                    <span class="ml-auto bg-primary-500 text-white text-xs px-1.5 py-0.5 rounded-full font-bold">{{ $pendingCount }}</span>
                @endif
            </a>
            <a href="{{ route('admin.loans.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('admin.loans.*') ? 'nav-active' : 'text-ink-400 hover:text-white hover:bg-ink-800' }}">
                <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                {{ __('sidebar_all_loans') }}

                @if($activeLoansCount > 0)
                    <span class="ml-auto bg-emerald-500 text-white text-xs px-1.5 py-0.5 rounded-full font-bold">{{ $activeLoansCount }}</span>
                @endif
            </a>
            <a href="{{ route('admin.bookings') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('admin.bookings') ? 'nav-active' : 'text-ink-400 hover:text-white hover:bg-ink-800' }}">
                <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                {{ __('nav_booking') }}

                @if($bookingCount > 0)
                    <span class="ml-auto bg-amber-500 text-white text-xs px-1.5 py-0.5 rounded-full font-bold">{{ $bookingCount }}</span>
                @endif
            </a>

            <div class="px-3 pt-4 pb-1">
                <p class="text-xs font-semibold text-ink-600 uppercase tracking-wider">{{ __('sidebar_members') }}</p>
            </div>
            <a href="{{ route('admin.users.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('admin.users.*') ? 'nav-active' : 'text-ink-400 hover:text-white hover:bg-ink-800' }}">
                <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                {{ __('sidebar_member_list') }}
            </a>
        </div>
    </aside>

    {{-- Main Content with left margin for sidebar --}}
    <div class="flex-1 lg:ml-60">
        @yield('page-content')
    </div>
</div>
@endsection

{{-- resources/views/vendor/pagination/tailwind.blade.php --}}
