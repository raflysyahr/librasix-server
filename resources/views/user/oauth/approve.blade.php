{{-- resources/views/user/oauth/approve.blade.php --}}
@extends('layouts.app')
@section('title', __('oauth_approve_title'))

@section('content')

<div class="min-h-screen flex items-center justify-center py-16 px-4">
    <div class="w-full max-w-md">
        {{-- Logo --}}
        <div class="text-center mb-8 animate-fade-in">
            <div class="w-16 h-16 bg-gradient-to-br from-primary-400 to-primary-700 rounded-2xl flex items-center justify-center mx-auto mb-4 shadow-xl shadow-primary-200 animate-float">
                <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
            </div>
            <h1 class="font-display text-3xl font-bold text-ink-900">{{ __('oauth_approve_title') }}</h1>
            <p class="text-ink-500 mt-1 text-sm">{{ __('oauth_approve_desc') }}</p>
        </div>

        <div class="glass-card rounded-2xl shadow-xl p-8 stagger-2">
            {{-- Info client --}}
            <div class="flex items-start gap-3 p-4 bg-ink-50 rounded-xl mb-5">
                <div class="w-10 h-10 rounded-lg bg-primary-100 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                </div>
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-ink-900">{{ $clientId }}</p>
                    <p class="text-xs text-ink-500 mt-0.5 break-all">{{ $redirectUri }}</p>
                </div>
            </div>

            {{-- Info peminta (device/IP) --}}
            <div class="space-y-2.5 mb-6 text-sm">
                <div class="flex justify-between gap-3">
                    <span class="text-ink-500">{{ __('oauth_device') }}</span>
                    <span class="text-ink-800 font-medium text-right break-all max-w-[60%]">{{ $userAgent ?: '-' }}</span>
                </div>
                <div class="flex justify-between gap-3">
                    <span class="text-ink-500">{{ __('oauth_ip') }}</span>
                    <span class="text-ink-800 font-medium">{{ $ip }}</span>
                </div>
                <div class="flex justify-between gap-3">
                    <span class="text-ink-500">{{ __('oauth_account') }}</span>
                    <span class="text-ink-800 font-medium">{{ auth()->user()->email }}</span>
                </div>
            </div>

            <p class="text-xs text-ink-500 mb-6 leading-relaxed">{{ __('oauth_approve_note') }}</p>

            {{-- Actions --}}
            <div class="flex gap-3">
                <form method="POST" action="{{ route('oauth.approve') }}" class="flex-1">
                    @csrf
                    <button type="submit"
                            class="w-full px-4 py-3 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition-colors">
                        {{ __('oauth_allow') }}
                    </button>
                </form>
                <form method="POST" action="{{ route('oauth.deny') }}" class="flex-1">
                    @csrf
                    <button type="submit"
                            class="w-full px-4 py-3 bg-ink-100 hover:bg-ink-200 text-ink-700 text-sm font-bold rounded-xl transition-colors">
                        {{ __('oauth_deny') }}
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

@endsection
