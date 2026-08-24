{{-- resources/views/auth/login.blade.php --}}
@extends('layouts.app')
@section('title', __('nav_login'))
@section("scripts")
    @if(env('ASSET_MODE') == 'online')
        {!! RecaptchaV3::initJs() !!}
    @endif
@section('content')

<div class="min-h-screen flex items-center justify-center py-16 px-4">
    <div class="w-full max-w-md">
        {{-- Logo --}}
        <div class="text-center mb-8 animate-fade-in">
            <div class="w-16 h-16 bg-gradient-to-br from-primary-400 to-primary-700 rounded-2xl flex items-center justify-center mx-auto mb-4 shadow-xl shadow-primary-200 animate-float">
                <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
            </div>
            <h1 class="font-display text-3xl font-bold text-ink-900">{{ __('auth_welcome') }}</h1>
            @php
            $appName = config('app.name', 'Library');
            $words = preg_split('/(?=[A-Z])|\s+/', $appName);
            $words = array_filter($words);
            $words = array_values($words);
            $maxChars = 10;
            $displayName = '';
            foreach ($words as $i => $word) {
                if ($i === 0) {
                    $word = substr($word, 0, $maxChars);
                    }
                    if ($i === count($words) - 1) {
                        $displayName .=  $word ;
                        } else {
                            $displayName .= $word;
                        }
                    }
            @endphp
            <p class="text-ink-500 mt-1 text-sm">{{ __('auth_login_to_account', ['name' => $displayName]) }}</p>
        </div>

        <div class="glass-card rounded-2xl shadow-xl p-8 stagger-2">
            <form method="POST" action="{{ route('login') }}" class="space-y-5">
                @csrf

                @if(env('ASSET_MODE') == 'online')
                    {!! RecaptchaV3::field('login') !!}
                @endif


                {{-- Error Messages --}}
                @if(session('error'))
                    <div class="px-4 py-3 bg-red-50 border border-red-200 rounded-xl text-sm text-red-700 flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        {{ session('error') }}
                    </div>
                @endif
                @if($errors->has('login'))
                    <div class="px-4 py-3 bg-red-50 border border-red-200 rounded-xl text-sm text-red-700 flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        {{ $errors->first('login') }}
                    </div>
                @endif
                @if(session('sisa_percobaan'))
                    <div class="px-4 py-3 bg-orange-50 border border-orange-200 rounded-xl text-sm text-orange-700">
                        {{ __('auth_remaining_attempts') }}: {{ session('sisa_percobaan') }}
                    </div>
                @endif
                @error('g-recaptcha-response')
                    <div class="px-4 py-3 bg-orange-50 border border-orange-200 rounded-xl text-sm text-orange-700">{{ $message }}</div>
                @enderror

                <div class="space-y-5">
                <div>
                    <label class="block text-sm font-medium text-ink-700 mb-1.5">{{ __('auth_email_or_username') }}</label>
                    <div class="relative">
                        <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-ink-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207"/></svg>
                        <input type="text" name="login" value="{{ old('login') }}" required autofocus
                            class="w-full pl-10 pr-4 py-3 rounded-xl border border-ink-200 focus:border-primary-400 focus:ring-2 focus:ring-primary-100 outline-none transition-all text-sm bg-white/80"
                            placeholder="{{ __('auth_email_or_username_placeholder') }}">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-ink-700 mb-1.5">{{ __('auth_password') }}</label>
                    <div class="relative" x-data="{ show: false }">
                        <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-ink-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                        <input :type="show ? 'text' : 'password'" name="password" required
                            class="w-full pl-10 pr-10 py-3 rounded-xl border border-ink-200 focus:border-primary-400 focus:ring-2 focus:ring-primary-100 outline-none transition-all text-sm bg-white/80"
                            placeholder="••••••••">
                        <button type="button" @click="show = !show" class="absolute right-3 top-1/2 -translate-y-1/2 text-ink-400 hover:text-ink-600">
                            <svg x-show="!show" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            <svg x-show="show" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                        </button>
                    </div>
                </div>
                </div>

                <div class="flex items-center justify-between">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="remember" class="w-4 h-4 rounded border-ink-300 text-primary-500 focus:ring-primary-100">
                        <span class="text-sm text-ink-600">{{ __('auth_remember_me') }}</span>
                    </label>
                </div>














                <button type="submit" class="w-full py-3 bg-gradient-to-r from-primary-500 to-primary-700 text-white font-semibold rounded-xl hover:shadow-lg hover:shadow-primary-200 transition-all hover:-translate-y-0.5">
                    {{ __('auth_login_button') }}
                </button>
            </form>
        </div>

        <p class="text-center text-sm text-ink-500 mt-6">
            {{ __('auth_no_account') }} <a href="{{ route('register') }}" class="text-primary-600 hover:text-primary-700 font-medium">{{ __('auth_register_link') }}</a>
        </p>
    </div>
</div>
@endsection
