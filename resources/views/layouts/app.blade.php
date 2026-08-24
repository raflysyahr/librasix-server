<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="strix-verification" content="strix-verify-bb1506ae821dae64d01a27cb4f578600">
    <title>@yield('title', config('app.name', 'Digital Library'))</title>
    @yield("scripts")
    @php
        $favicon = config('app.favicon', '/assets/favicon.ico');
    @endphp
    <link rel="icon" type="image/x-icon" href="{{ asset($favicon) }}">
    <link rel="shortcut icon" type="image/x-icon" href="{{ asset($favicon) }}">
    <link rel="apple-touch-icon" href="{{ asset($favicon) }}">

    <x-assets.fonts />
    <x-assets.tailwind />
    <script>
        window.loanDetailCard = function() {
            return {
                paying: false,
                csrf: document.querySelector('meta[name=csrf-token]')?.content || '',
                payDeposit(loanId, url) {
                    if (this.paying) return;
                    this.paying = true;
                    fetch(url, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': this.csrf,
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    })
                    .then(r => r.json())
                    .then(data => {
                        if (data.success && data.svg) {
                            window.dispatchEvent(new CustomEvent('deposit-paid', { detail: data }));
                        } else if (!data.success) {
                            alert(data.message || 'Gagal bayar deposit');
                        }
                    })
                    .catch(() => alert('Terjadi kesalahan'))
                    .finally(() => { this.paying = false; });
                }
            };
        };
    </script>
    <x-assets.alpine />
    <x-assets.chart />
<style>
[x-cloak] { display: none !important; }
        .mesh-bg { background: radial-gradient(ellipse at 20% 50%, rgba(237,144,32,0.08) 0%, transparent 60%), radial-gradient(ellipse at 80% 20%, rgba(163,66,12,0.06) 0%, transparent 50%), radial-gradient(ellipse at 50% 80%, rgba(240,183,102,0.07) 0%, transparent 50%), #fdf8f0; }

        /* Dark Mode */
        .dark { color-scheme: dark; }
        .dark .mesh-bg { background: radial-gradient(ellipse at 20% 50%, rgba(196,92,10,0.15) 0%, transparent 60%), radial-gradient(ellipse at 80% 20%, rgba(237,144,32,0.1) 0%, transparent 50%), #0a0a0a; }

        /* Typography - lebih terang untuk readability */
        .dark .text-ink-900, .dark .text-ink-800, .dark .text-ink-700 { color: #ffffff !important; }
        .dark .text-ink-600, .dark .text-ink-500 { color: #c0c0c0 !important; }
        .dark .text-ink-400, .dark .text-ink-300 { color: #909090 !important; }

        /* Card - lebih terang + border */
        .dark .bg-white { background-color: #252525 !important; }
        .dark .bg-ink-50, .dark .bg-ink-100 { background-color: #1f1f1f !important; }
        .dark .shadow-sm { box-shadow: 0 1px 2px rgba(0,0,0,0.3), 0 0 0 1px rgba(255,255,255,0.05) !important; }
        .dark .shadow-lg, .dark .shadow-xl { box-shadow: 0 10px 15px rgba(0,0,0,0.4), 0 0 0 1px rgba(255,255,255,0.05) !important; }

        .dark .glass-card { background: rgba(35,35,35,0.95) !important; border: 1px solid rgba(255,255,255,0.08) !important; }

        .dark nav.glass-card { background: rgba(35,35,35,0.95) !important; }
        /*.dark input, .dark select, .dark textarea { background-color: #2a2a2a !important; border-color: #3a3a3a !important; color: #ffffff !important; }*/
        /* Jadi: */
        .dark input:not(.bg-transparent), .dark select:not(.bg-transparent), .dark textarea:not(.bg-transparent) { background-color: #2a2a2a !important; border-color: #3a3a3a !important; color: #ffffff !important; }
        .dark .bg-gradient-to-br.from-primary-400 { background: linear-gradient(to bottom right, #a3420c, #853612) !important; }

        /* Perforation circles untuk ticket detail — ikut warna mesh-bg */
        .perforation-circle { background: #fdf8f0; }
        .dark .perforation-circle { background: #0a0a0a !important; }
        .dark a:hover { background-color: rgba(255,255,255,0.05) !important; }
        .dark .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
        .dark .no-scrollbar::-webkit-scrollbar { display: none; }

        /* Bell button dark mode */
        .dark button:hover.bg-primary-50 { background-color: rgba(255,255,255,0.08) !important; }

        /* Status colors - lebih bright di dark mode */
        .dark .bg-amber-50, .dark .bg-amber-100 { background-color: #3a2f00 !important; }
        .dark .text-amber-700 { color: #ffd54f !important; }
        .dark .bg-emerald-50, .dark .bg-emerald-100 { background-color: #042f1f !important; }
        .dark .text-emerald-700 { color: #34d399 !important; }
        .dark .bg-red-50, .dark .bg-red-100 { background-color: #2f1215 !important; }
        .dark .text-red-700 { color: #f87171 !important; }
        .dark .bg-blue-50, .dark .bg-blue-100 { background-color: #0f1f2e !important; }
        .dark .text-blue-700 { color: #60a5fa !important; }

        /* Button outline - lebih jelas */
        .dark button.border-red-200 { border-color: #f87171 !important; background-color: rgba(248,113,113,0.15) !important; }
    </style>
    @stack('styles')
</head>
<body x-data="{ notifOpen: false, darkMode: localStorage.getItem('darkMode') === 'true' }" x-init="$watch('darkMode', val => localStorage.setItem('darkMode', val)); document.documentElement.classList.toggle('dark', darkMode)" :class="darkMode ? 'dark' : ''" class="mesh-bg min-h-screen text-ink-900 dark:text-dark-100">

    {{-- ===== NAVBAR ===== --}}
    <nav class="sticky top-0 z-50 glass-card shadow-sm border-b border-primary-100 w-full" x-data="{ scrolled: false }" @scroll.window="scrolled = window.scrollY > 20">
        <div class="max-w-full px-4  sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">

                {{-- Logo --}}
                <a href="{{ route('home') }}" class="flex items-center gap-3 group">
                    @php
                        $logoPath = config('app.logo');
                    @endphp
                    @if($logoPath && file_exists(public_path($logoPath)))
                        {{-- <img src="{{ asset($logoPath) }}" alt="{{ config('app.name') }}" class="w-9 h-9 rounded-lg object-contain bg-white p-1"> --}}
                    @else
                        <div class="w-9 h-9 bg-gradient-to-br from-primary-400 to-primary-700 rounded-lg flex items-center justify-center shadow-md group-hover:shadow-primary-300/50 transition-shadow">
                            <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                            </svg>
                        </div>
                    @endif
                    @php
                        $appName = config('app.name', 'Library');
                        $words = preg_split('/(?=[A-Z])|\s+/', $appName);
                        $words = array_filter($words);
                        $words = array_values($words);
                        $firstWord = isset($words[0]) ? substr($words[0], 0, 10) : '';
                        $lastWord = $words[count($words) - 1] ?? '';
                    @endphp
                    <span class="font-display text-xl font-bold text-ink-900">
                        {{ $firstWord }}<span class="text-primary-600">{{ $lastWord }}</span>
                    </span>
                </a>

                {{-- Desktop Nav --}}
                <div class="hidden w-full  md:flex items-center gap-6">
                    <a href="{{ route('home') }}" class="text-sm font-medium text-ink-600 hover:text-primary-600 transition-colors {{ request()->routeIs('home') ? 'text-primary-600' : '' }}"></a>
                    <a href="{{ route('user.dashboard') }}" class="text-sm font-medium text-ink-600 hover:text-primary-600 transition-colors {{ request()->routeIs('user.dashboard') ? 'text-primary-600' : '' }}">{{ __('nav_dashboard') }}</a>
                    <a href="{{ route('books.index') }}" class="text-sm font-medium text-ink-600 hover:text-primary-600 transition-colors {{ request()->routeIs('books.*') ? 'text-primary-600' : '' }}">{{ __('nav_book_collection') }}</a>
                    @auth
                        @if(auth()->user()->isAdmin())
                            <a href="{{ route('admin.dashboard') }}" class="text-sm font-medium text-ink-600 hover:text-primary-600 transition-colors">{{ __('nav_admin_dashboard') }}</a>
                            <a href="{{ route('user.notifications') }}" class="text-sm font-medium text-ink-600 hover:text-primary-600 transition-colors {{ request()->routeIs('user.notifications') ? 'text-primary-600' : '' }}">{{ __('nav_notifications') }}</a>
                        @else
                            <a href="{{ route('user.bookings') }}" class="text-sm font-medium text-ink-600 hover:text-primary-600 transition-colors {{ request()->routeIs('user.bookings') ? 'text-primary-600' : '' }}">{{ __('nav_my_bookings') }}</a>
                            <a href="{{ route('user.notifications') }}" class="text-sm font-medium text-ink-600 hover:text-primary-600 transition-colors {{ request()->routeIs('user.notifications') ? 'text-primary-600' : '' }}">{{ __('nav_notifications') }}</a>
                            <a href="{{ route('user.loans') }}" class="text-sm font-medium text-ink-600 hover:text-primary-600 transition-colors {{ request()->routeIs('user.loans') ? 'text-primary-600' : '' }}">{{ __('nav_my_loans') }}</a>
                        @endif
                    @endauth
                </div>



                    {{-- Dark Mode Toggle --}}
                    <button @click="darkMode = !darkMode; document.documentElement.classList.toggle('dark', darkMode)" class="p-2 rounded-lg hover:bg-primary-50/10 dark:hover:bg-dark-700 transition-colors" title="{{ __('toggle_dark_mode') }}">
                        <svg x-show="!darkMode" class="w-5 h-5 text-ink-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
                        </svg>
                        <svg x-show="darkMode" x-cloak class="w-5 h-5 text-yellow-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
                        </svg>
                    </button>

                    @auth
                        {{-- Notifications --}}
                        <div class="relative" @click.outside="notifOpen = false">
                            <button @click="notifOpen = !notifOpen" class="relative p-2 rounded-lg hover:bg-primary-50/10 transition-colors">
                                <svg class="w-5 h-5 text-ink-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                                </svg>
                                @php $unread = auth()->user()->unreadNotifications()->count() @endphp
                                @if($unread > 0)
                                    <span class="absolute -top-0.5 -right-0.5 w-4 h-4 bg-red-500 text-white text-xs rounded-full flex items-center justify-center font-bold animate-pulse">{{ $unread }}</span>
                                @endif
                            </button>
                            <div x-show="notifOpen" x-cloak x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100" class="fixed top-16 left-2 right-2 sm:absolute sm:left-1/2 sm:right-auto sm:-translate-x-1/2 sm:top-auto sm:mt-2 sm:w-80 glass-card rounded-xl shadow-xl border border-primary-100 overflow-hidden z-50">
                                <div class="p-3 border-b border-primary-100 flex items-center justify-between">
                                    <span class="font-semibold text-sm text-ink-800">{{ __('nav_notifications') }}</span>
                                    @if($unread > 0)
                                        <span class="text-xs text-primary-600">{{ $unread }} {{ __('unread_count') }}</span>
                                    @endif
                                </div>
                                <div class="max-h-72 overflow-y-auto">
                                    @forelse(auth()->user()->notifications()->take(6)->get() as $notif)
                                        <a href="{{ $notif->action_url ? $notif->action_url : (auth()->user()->isAdmin() ? route('admin.notifications') : route('user.notifications')) }}"
                                           onclick="event.preventDefault(); markAsRead({{ $notif->id }}, this.href);"
                                           class="block p-3 hover:bg-primary-50/10 transition-colors border-b border-ink-200 {{ !$notif->is_read ? 'bg-primary-50/30' : '' }}">
                                            <div class="flex items-start gap-2">
                                                <div class="w-2 h-2 rounded-full mt-1.5 flex-shrink-0 {{ !$notif->is_read ? 'bg-primary-500' : 'bg-ink-200' }}"></div>
                                                <div class="flex-1 min-w-0">
                                                    <p class="text-xs font-medium text-ink-800 truncate">{{ $notif->title }}</p>
                                                    <p class="text-xs text-ink-500 mt-0.5 truncate">{{ $notif->message }}</p>
                                                    <p class="text-xs text-ink-400 mt-1">{{ $notif->created_at->diffForHumans() }}</p>
                                                </div>
                                                <svg class="w-4 h-4 text-ink-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                            </div>
                                        </a>
                                    @empty
                                        <div class="p-6 text-center text-ink-400 text-sm">{{ __('no_notifications') }}</div>
                                    @endforelse
                                </div>
                                <a href="{{ auth()->user()->isAdmin() ? route('admin.notifications') : route('user.notifications') }}" class="block p-3 text-center text-sm text-primary-600 hover:bg-primary-50/10 font-medium border-t border-primary-100">
                                    {{ __('view_all_notifications') }}
                                </a>
                            </div>
                        </div>

                        {{-- User Menu --}}
                        <div class="relative" x-cloak x-data="{ open: false }" @click.outside="open = false">
                            <button @click="open = !open" class="flex items-center gap-2 p-1.5 rounded-lg hover:bg-primary-50/10 transition-colors">
                            @if(auth()->user()->avatarUrl)
                                <div style="background-image:url('{{ auth()->user()->avatarUrl }}')" class="w-8 h-8 rounded-[50%] bg-cover bg-center"></div>
                            @else
                                <div class="w-8 h-8 bg-gradient-to-br from-primary-300 to-primary-600 rounded-lg flex items-center justify-center text-white font-bold text-sm">

                                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}

                                </div>
                            @endif
                                <span class="hidden sm:block text-sm font-medium text-ink-700">{{ auth()->user()->name }}</span>
                                <svg class="w-4 h-4 text-ink-400 transition-transform" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                            <div x-show="open" x-transition class="absolute right-0 mt-2 w-48 glass-card rounded-xl shadow-xl border border-primary-100 overflow-hidden z-50">
                                <a href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : route('user.dashboard') }}" class="flex items-center gap-2 px-4 py-3 text-sm text-ink-700 hover:bg-primary-50/10 transition-colors">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                                    {{ __('nav_dashboard') }}
                                </a>
                                <a href="{{ auth()->user()->isAdmin() ? route('admin.profile') : route('user.profile') }}" class="flex items-center gap-2 px-4 py-3 text-sm text-ink-700 hover:bg-primary-50/10 transition-colors">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                    {{ __('nav_profile') }}
                                </a>
                                @if(!auth()->user()->phone_verified)
                                <a href="{{ route('user.phone-verify') }}" class="flex items-center gap-2 px-4 py-3 text-sm text-amber-600 hover:bg-amber-50 transition-colors">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                                    {{ __('nav_verify_phone') }}
                                </a>
                                @endif
                                <div class="border-t border-ink-100"></div>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="w-full flex items-center gap-2 px-4 py-3 text-sm text-red-600 hover:bg-red-50 transition-colors text-left">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                                        {{ __('nav_logout') }}
                                    </button>
                                </form>
                            </div>
                        </div>
                    @else
                        <a href="{{ route('login') }}" class="text-xs font-medium text-ink-600 hover:text-primary-600 transition-colors">{{ __('nav_login') }}</a>
                        <a href="{{ route('register') }}" class="px-3 py-1.5 bg-gradient-to-r from-primary-500 to-primary-700 text-white text-xs font-medium rounded-lg hover:shadow-lg hover:shadow-primary-200 transition-all hover:-translate-y-0.5">{{ __('nav_register') }}</a>
                    @endauth
                </div>
            </div>
    </nav>

    {{-- Flat Navigation Bar (hanya di home & books) --}}
    @if(request()->routeIs('home') || request()->routeIs('books.*'))
    <div class="max-w-full  mx-auto px-2 bg-white sm:px-6 lg:px-8">
        <div class="flex items-center justify-start gap-1 py-2 bg-white border-b border-ink-100 overflow-x-auto no-scrollbar" style="-ms-overflow-style: none; scrollbar-width: none;">
            <style>
                .no-scrollbar::-webkit-scrollbar { display: none; }
            </style>
            <a href="{{ route('home') }}" class="px-4 py-2 rounded-full text-xs font-medium whitespace-nowrap transition-colors {{ request()->routeIs('home') ? 'bg-primary-500 text-white' : 'text-ink-600 hover:bg-primary-50/10' }}">
                {{ __('nav_home') }}
            </a>
            <a href="{{ route('books.index') }}" class="px-4 py-2 rounded-full text-xs font-medium whitespace-nowrap transition-colors {{ request()->routeIs('books.*') ? 'bg-primary-500 text-white' : 'text-ink-600 hover:bg-primary-50/10' }}">
                {{ __('nav_book_collection') }}
            </a>
            @auth
            @if(!auth()->user()->isAdmin())
            <a href="{{ route('user.bookings') }}" class="px-4 py-2 rounded-full text-xs font-medium whitespace-nowrap transition-colors {{ request()->routeIs('user.bookings') ? 'bg-primary-500 text-white' : 'text-ink-600 hover:bg-primary-50/10' }}">
                {{ __('nav_booking') }}
            </a>
            <a href="{{ route('user.wishlist') }}" class="px-4 py-2 rounded-full text-xs font-medium whitespace-nowrap transition-colors {{ request()->routeIs('user.wishlist') ? 'bg-primary-500 text-white' : 'text-ink-600 hover:bg-primary-50/10' }}">
                {{ __('nav_wishlist') }}
            </a>
            <a href="{{ route('user.notifications') }}" class="px-4 py-2 rounded-full text-xs font-medium whitespace-nowrap transition-colors {{ request()->routeIs('user.notifications') ? 'bg-primary-500 text-white' : 'text-ink-600 hover:bg-primary-50/10' }}">
                {{ __('nav_notifications') }}
            </a>
            <a href="{{ route('user.loans') }}" class="px-4 py-2 rounded-full text-xs font-medium whitespace-nowrap transition-colors {{ request()->routeIs('user.loans') ? 'bg-primary-500 text-white' : 'text-ink-600 hover:bg-primary-50/10' }}">
                {{ __('nav_loans') }}
            </a>
            @endif
            @endauth
        </div>
    </div>
    @endif

    {{-- Flash Messages --}}

    @if(session("success"))
        <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 4000)" x-show="show" x-transition class="fixed top-20 right-4 w-[90%] z-50 toast-enter">
            <div class="flex items-center gap-3 px-4 py-3 bg-emerald-500 text-white rounded-xl shadow-xl max-w-sm w-full h-fit">
                <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span class="text-sm font-medium">{{ session('success') }}</span>
            </div>
        </div>
    @endif
    @if(session('error'))
        <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 4000)" x-show="show" x-transition class="fixed top-20 w-[90%] right-4 z-50 toast-enter">
            <div class="flex items-center gap-3 px-4 py-3 bg-red-500 text-white rounded-xl shadow-xl max-w-sm">
                <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span class="text-sm font-medium ">{{ session('error') }}</span>
            </div>
        </div>
    @endif
    @if(session('info'))
        <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 4000)" x-show="show" x-transition class="fixed top-20 w-[90%] right-4 z-50 toast-enter">
            <div class="flex items-center gap-3 px-4 py-3 bg-blue-500 text-white rounded-xl shadow-xl max-w-sm">
                <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span class="text-sm font-medium">{{ session('info') }}</span>
            </div>
        </div>
    @endif

    {{-- Main Content --}}
    <main>
        @yield('content')
    </main>

    {{-- Footer --}}
    <footer class="bg-ink-900 text-ink-300 mt-16">
        <div class="max-w-7xl mx-auto px-4 py-12 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
                <div class="md:col-span-2">
                {{-- Language Switcher --}}
                <div x-data="{ langOpen: false }" class="relative w-fit mb-5">
                    <button @click="langOpen = !langOpen"
                            class="flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-semibold uppercase tracking-wider transition-all hover:shadow-sm
                                   bg-ink-700 text-ink-200 hover:bg-primary-600 hover:text-white"
                            title="{{ app()->getLocale() === 'id' ? 'Ganti Bahasa' : 'Switch Language' }}">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>{{ config('app.supported_locales.' . app()->getLocale() . '.native', strtoupper(app()->getLocale())) }}</span>
                        <svg class="w-3 h-3 transition-transform" :class="langOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <div x-show="langOpen" @click.outside="langOpen = false" x-cloak
                         x-transition:enter="transition ease-out duration-200"
                         x-transition:enter-start="opacity-0 scale-95"
                         x-transition:enter-end="opacity-100 scale-100"
                         class="absolute left-0 top-full mt-2 w-44 rounded-xl shadow-xl border border-ink-700 overflow-hidden z-50"
                         style="background: rgba(35,35,35,0.98);">
                        <div class="py-1">
                            @foreach(config('app.supported_locales') as $locale => $lang)
                                <a href="{{ route('lang.switch', $locale) }}"
                                   class="flex items-center gap-3 px-4 py-2.5 text-sm transition-colors
                                          {{ app()->getLocale() === $locale
                                              ? 'bg-primary-600/20 text-primary-400 font-semibold'
                                              : 'text-ink-300 hover:bg-ink-700 hover:text-white' }}">
                                    <span class="w-5 flex-shrink-0">
                                        @if(app()->getLocale() === $locale)
                                            <svg class="w-4 h-4 text-primary-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                            </svg>
                                        @endif
                                    </span>
                                    <span>{{ $lang['native'] ?? $lang['name'] ?? strtoupper($locale) }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>
                    <div class="flex items-center gap-3 mb-4">
                        @php
                            $logoPath = config('app.logo');
                        @endphp
                        @if($logoPath && file_exists(public_path($logoPath)))
                            <img src="{{ asset($logoPath) }}" alt="{{ config('app.name') }}" class="w-9 h-9 rounded-lg object-contain bg-white p-1">
                        @else
                            <div class="w-9 h-9 bg-gradient-to-br from-primary-400 to-primary-700 rounded-lg flex items-center justify-center">
                                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                            </div>
                        @endif
                        @php
                        $appName = config('app.name', 'Library');
                        $words = preg_split('/(?=[A-Z])|\s+/', $appName);
                        $words = array_filter($words);
                        $words = array_values($words);
                        $firstWord = isset($words[0]) ? substr($words[0], 0, 10) : '';
                        $lastWord = $words[count($words) - 1] ?? '';
                    @endphp
                    <span class="font-display text-xl font-bold text-white">
                        {{ $firstWord }}<span class="text-primary-400">{{ $lastWord }}</span>
                    </span>
                    </div>
                    <p class="text-sm text-ink-400 leading-relaxed">{{ __('footer_description') }}</p>
                </div>
                <div>
                    {{-- Navigasi --}}
                    <h4 class="font-semibold text-white mb-3 text-sm">{{ __('footer_navigation') }}</h4>
                    <ul class="space-y-2 text-sm">
                        <li><a href="{{ route('home') }}" class="hover:text-primary-400 transition-colors">{{ __('nav_home') }}</a></li>
                        <li><a href="{{ route('books.index') }}" class="hover:text-primary-400 transition-colors">{{ __('nav_book_collection') }}</a></li>
                        <li><a href="{{ route('register') }}" class="hover:text-primary-400 transition-colors">{{ __('footer_member_registration') }}</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="font-semibold text-white mb-3 text-sm">{{ __('footer_contact') }}</h4>
                    <ul class="space-y-2 text-sm text-ink-400">
                        <li>📍 Library St. No. 1</li>
                        <li>📞 (021) 555-0100</li>
                        <li>✉️ info@librasix.id</li>
                    </ul>
                </div>
            </div>
<div class="mt-8 pt-8 border-t border-ink-800 text-center text-xs text-ink-500">
                &copy; {{ date('Y') }} {{ config('app.name', 'Library') }}. {{ __('footer_all_rights_reserved') }}
            </div>
        </div>
    </footer>

    <!-- Notification Modal -->
    <div id="notificationModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ink-900/50" style="display: none;" onclick="if(event.target === this) this.style.display='none'">
        <div class="bg-white rounded-2xl shadow-xl w-full max-w-sm overflow-hidden">
            <div id="modalHeader" class="px-4 sm:px-6 py-4 text-white flex items-center justify-between">
                <h3 id="modalTitle" class="font-display text-base sm:text-lg font-bold">{{ __('modal_notification') }}</h3>
                <button type="button" onclick="document.getElementById('notificationModal').style.display='none'" class="text-white/80 hover:text-white p-1">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <div class="p-4 sm:p-6 text-center">
                <div id="modalIcon" class="mb-4"></div>
                <p id="modalMessage" class="text-sm text-ink-700"></p>
                <button onclick="document.getElementById('notificationModal').style.display='none'" class="mt-4 px-4 py-2 bg-primary-500 text-white text-sm font-medium rounded-lg hover:bg-primary-600">
                    {{ __('modal_close') }}
                </button>
            </div>
        </div>

        <!-- Modal Alert -->
<div x-data="alertModal()"
     x-show="show"
     x-cloak
     @show-alert.window="open($event.detail.title, $event.detail.message)"
     class="fixed inset-0 z-50 flex items-center justify-center">

    <!-- Backdrop -->
    <div class="absolute inset-0 bg-black/50" @click="close()"></div>

    <!-- Modal -->
    <div class="relative bg-white rounded-2xl shadow-xl p-6 max-w-sm w-full mx-4 z-10">
        <div class="flex items-center gap-3 mb-3">
            <div class="w-10 h-10 rounded-full bg-red-100 flex items-center justify-center flex-shrink-0">
                <svg class="w-5 h-5 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M12 3a9 9 0 100 18A9 9 0 0012 3z"/>
                </svg>
            </div>
            <h3 class="font-semibold text-ink-900" x-text="title"></h3>
        </div>
        <p class="text-sm text-ink-500 mb-5" x-text="message"></p>
                <button @click="close()"
                        class="w-full py-2.5 bg-red-500 hover:bg-red-600 text-white font-semibold rounded-xl text-sm transition-colors">
            {{ __('modal_got_it') }}
        </button>
    </div>
</div>
    </div>

    <style>
        * { font-family: 'DM Sans', sans-serif; }
        h1, h2, h3, .font-display { font-family: 'Playfair Display', serif; }

        :root {
            --color-primary-50: #fdf4e7; --color-primary-100: #fbe8c7; --color-primary-200: #f6cd8c;
            --color-primary-300: #f1ab47; --color-primary-400: #ed9020; --color-primary-500: #e07710;
            --color-primary-600: #c45c0a; --color-primary-700: #a3420c; --color-primary-800: #853612;
            --color-primary-900: #6e2e12;
            --color-ink-50: #f5f3ef; --color-ink-100: #e8e4dc; --color-ink-200: #d4cdc0;
            --color-ink-300: #b8ae9d; --color-ink-400: #998a77; --color-ink-500: #7d6e5d;
            --color-ink-600: #645749; --color-ink-700: #4e4239; --color-ink-800: #332c26;
            --color-ink-900: #1a1510;
        }

        @keyframes fadeIn { 0% { opacity: 0; } 100% { opacity: 1; } }
        @keyframes slideUp { 0% { opacity: 0; transform: translateY(20px); } 100% { opacity: 1; transform: translateY(0); } }
        @keyframes slideDown { 0% { opacity: 0; transform: translateY(-10px); } 100% { opacity: 1; transform: translateY(0); } }
        @keyframes float { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-8px); } }
        @keyframes toastIn { from { opacity: 0; transform: translateX(100%) scale(0.8); } to { opacity: 1; transform: translateX(0) scale(1); } }

        .animate-fade-in { animation: fadeIn 0.6s ease-out forwards; }
        .animate-slide-up { animation: slideUp 0.5s ease-out forwards; }
        .animate-slide-down { animation: slideDown 0.3s ease-out forwards; }
        .animate-float { animation: float 3s ease-in-out infinite; }
        .toast-enter { animation: toastIn 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards; }

        .stagger-1 { animation: slideUp 0.5s ease-out 0.1s both; }
        .stagger-2 { animation: slideUp 0.5s ease-out 0.2s both; }
        .stagger-3 { animation: slideUp 0.5s ease-out 0.3s both; }
        .stagger-4 { animation: slideUp 0.5s ease-out 0.4s both; }
        .stagger-5 { animation: slideUp 0.5s ease-out 0.5s both; }

        .glass-card {
            background: rgba(255, 252, 245, 0.95) !important;
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
        }
        .mesh-bg {
            background: #fdf8f0;
        }
        .hover-lift {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .hover-lift:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 40px rgba(26, 21, 16, 0.15);
        }
        .book-card::before {
            content: '';
            position: absolute;
            display:none;
            left: 0; top: 0; bottom: 0;
            width: 6px;
            background: linear-gradient(180deg, #e07710, #a3420c);
            border-radius: 4px 0 0 4px;
            transition: width 0.3s ease;
        }
        .book-card:hover::before { width: 8px; }
        .alert-pulse { animation: alertPulse 2s ease-in-out infinite; }
        @keyframes alertPulse {
            0%, 100% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.2); }
            50% { box-shadow: 0 0 0 8px rgba(239, 68, 68, 0); }
        }
        .nav-active {
            background: linear-gradient(135deg, #e07710, #c45c0a) !important;
            color: white !important;
            box-shadow: 0 4px 12px rgba(224, 119, 16, 0.35);
        }
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: #f5f3ef; }
        ::-webkit-scrollbar-thumb { background: #c45c0a; border-radius: 3px; }
    </style>

<script>
function alertModal() {
    return {
        show: false,
        title: '',
        message: '',
        open(title, message) {
            this.title = title;
            this.message = message;
            this.show = true;
        },
        close() {
            this.show = false;
        }
    }
}

// Global helper biar bisa dipanggil dari mana saja
window.showAlert = function(title, message) {
    window.dispatchEvent(new CustomEvent('show-alert', {
        detail: { title, message }
    }));
}

// ── Global Confirm Modal ──
window.confirmCallbacks = {};

window.openConfirmModal = function(id, onConfirm) {
    confirmCallbacks[id] = onConfirm;
    const el = document.getElementById(id);
    if (el) el.classList.remove('hidden');
}

window.closeConfirmModal = function(id) {
    const el = document.getElementById(id);
    if (el) el.classList.add('hidden');
    delete confirmCallbacks[id];
}

window.executeConfirm = function(id) {
    const cb = confirmCallbacks[id];
    if (typeof cb === 'function') cb();
    closeConfirmModal(id);
}

function showNotificationModal(success, message) {
    const modal = document.getElementById('notificationModal');
    const header = document.getElementById('modalHeader');
    const iconDiv = document.getElementById('modalIcon');
    const title = document.getElementById('modalTitle');
    const messageEl = document.getElementById('modalMessage');

    if (success) {
        header.className = 'px-4 sm:px-6 py-4 text-white flex items-center justify-between bg-emerald-500';
        title.textContent = '{{ __("modal_success") }}';
        iconDiv.innerHTML = '<svg class="w-12 h-12 mx-auto text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>';
    } else {
        header.className = 'px-4 sm:px-6 py-4 text-white flex items-center justify-between bg-red-500';
        title.textContent = '{{ __("modal_failed") }}';
        iconDiv.innerHTML = '<svg class="w-12 h-12 mx-auto text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>';
    }

    messageEl.textContent = message;
    modal.style.display = 'flex';

    if (success) {
        setTimeout(() => {
            modal.style.display = 'none';
        }, 3000);
    }
}

function refreshCaptcha(key) {
    const img = document.querySelector('form img[alt="captcha"]');
    if (img) {
        img.src = '/captcha/image?' + Date.now();
    }
    const input = document.querySelector('input[name="captcha"]');
    if (input) input.value = '';
}

function updateBookmark(loanId, form) {
    const formData = new FormData(form);
    fetch('/user/loans/' + loanId + '/bookmark', {
        method: 'PUT',
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            current_page: formData.get('current_page'),
            notes: formData.get('notes')
        })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            showNotificationModal(true, '{{ __("bookmark_saved") }}');
            setTimeout(() => location.reload(), 1000);
        } else {
            showNotificationModal(false, data.message || '{{ __("bookmark_failed") }}');
        }
    })
    .catch(err => {
        showNotificationModal(false, '{{ __("error") }}: ' + err.message);
    });
}

function checkUsername(username) {
    fetch('/user/profile/check-username?username=' + encodeURIComponent(username))
    .then(res => res.json())
    .then(data => {
        const parent = event.target.closest('[x-data]');
        if (parent) {
            parent.__x.$data.checking = false;
            parent.__x.$data.status = data.available === 'same' ? 'same' : (data.available ? 'available' : 'taken');
        }
    })
    .catch(err => {
        console.error(err);
    });
}
</script>

@auth
<script>
function markAsRead(id, actionUrl) {
    const isAdmin = {{ auth()->user()->isAdmin() ? 'true' : 'false' }};
    const url = isAdmin ? '/admin/notifications/' + id + '/read' : '/user/notifications/' + id + '/read';
    fetch(url, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Content-Type': 'application/json'
        }
    }).finally(() => {
        if (actionUrl && actionUrl !== '#' && actionUrl !== window.location.href) {
            window.location.href = actionUrl;
        }
    });
}
</script>
@endauth

@stack('scripts')

@if(config('app.debug'))
<script src="https://cdn.jsdelivr.net/npm/eruda"></script>
<script>eruda.init();</script>
@endif

</body>
</html>
