{{-- resources/views/auth/register.blade.php --}}
@extends('layouts.app')
@section('title', __('nav_register'))
@section("scripts")
    @if(env('ASSET_MODE') == 'online')
        {!! RecaptchaV3::initJs() !!}
    @endif
@section('content')
<div class="min-h-screen flex items-center justify-center py-16 px-4">
    <div class="w-full max-w-lg">
        <div class="text-center mb-8 animate-fade-in">
            <div class="w-16 h-16 bg-gradient-to-br from-primary-400 to-primary-700 rounded-2xl flex items-center justify-center mx-auto mb-4 shadow-xl shadow-primary-200 animate-float">
                <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
            </div>
            <h1 class="font-display text-3xl font-bold text-ink-900">{{ __('auth_register_title') }}</h1>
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
                    $displayName .= $word ;
                } else {
                    $displayName .= $word ;
                }
            }
            @endphp
            <p class="text-ink-500 mt-1 text-sm">{{ __('auth_register_subtitle', ['name' => $displayName]) }}</p>
        </div>

        <div class="glass-card rounded-2xl shadow-xl p-8 stagger-2">
            <form method="POST" action="{{ route('register') }}" class="space-y-5">
                @csrf
                @if(env('ASSET_MODE') == 'online')
                    {!! RecaptchaV3::field('login') !!}
                @endif

                @error('g-recaptcha-response')
                    <div class="px-4 py-3 bg-orange-50 border border-orange-200 rounded-xl text-sm text-orange-700">{{ $message }}</div>
                @enderror
                <div class="grid grid-cols-2 gap-4">
                    <div class="col-span-2 sm:col-span-1">
                        <label class="block text-sm font-medium text-ink-700 mb-1.5">{{ __('auth_full_name') }}</label>
                        <input type="text" name="name" value="{{ old('name') }}" required
                            class="w-full px-4 py-3 rounded-xl border border-ink-200 focus:border-primary-400 focus:ring-2 focus:ring-primary-100 outline-none transition-all text-sm bg-white/80 @error('name') border-red-400 @enderror"
                            placeholder="{{ __('auth_name_placeholder') }}">
                        @error('name')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div class="col-span-2 sm:col-span-1">
                        <label class="block text-sm font-medium text-ink-700 mb-1.5">{{ __('auth_username') }}</label>
                        <div class="relative">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-ink-400 text-sm">@</span>
                            <input type="text" name="username" value="{{ old('username') }}" required
                                class="w-full pl-7 pr-4 py-3 rounded-xl border border-ink-200 focus:border-primary-400 focus:ring-2 focus:ring-primary-100 outline-none transition-all text-sm bg-white/80 @error('username') border-red-400 @enderror"
                                placeholder="{{ __('auth_username_placeholder') }}">
                        </div>
                        @error('username')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-ink-700 mb-1.5">{{ __('auth_email') }}</label>
                    <div class="relative">
                        <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-ink-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                        <input type="email" name="email" value="{{ old('email') }}" required
                            class="w-full pl-10 pr-4 py-3 rounded-xl border border-ink-200 focus:border-primary-400 focus:ring-2 focus:ring-primary-100 outline-none transition-all text-sm bg-white/80 @error('email') border-red-400 @enderror"
                            placeholder="{{ __('auth_email_placeholder') }}">
                    </div>
                    @error('email')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-ink-700 mb-1.5">{{ __('auth_password') }}</label>
                        <div class="relative" x-data="{ show: false }">
                            <input :type="show ? 'text' : 'password'" name="password" required
                                class="w-full px-4 pr-10 py-3 rounded-xl border border-ink-200 focus:border-primary-400 focus:ring-2 focus:ring-primary-100 outline-none transition-all text-sm bg-white/80"
                                placeholder="{{ __('auth_password_min_placeholder') }}">
                            <button type="button" @click="show=!show" class="absolute right-3 top-1/2 -translate-y-1/2 text-ink-400">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            </button>
                        </div>
                        @error('password')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-ink-700 mb-1.5">{{ __('auth_confirm') }}</label>
                        <input type="password" name="password_confirmation" required
                            class="w-full px-4 py-3 rounded-xl border border-ink-200 focus:border-primary-400 focus:ring-2 focus:ring-primary-100 outline-none transition-all text-sm bg-white/80"
                            placeholder="{{ __('auth_repeat_placeholder') }}">
                    </div>
                </div>









                <input type="hidden" name="form_time" value="{{ time() }}">

                <button type="submit" class="w-full py-3 bg-gradient-to-r from-primary-500 to-primary-700 text-white font-semibold rounded-xl hover:shadow-lg hover:shadow-primary-200 transition-all hover:-translate-y-0.5 text-sm">
                    {{ __('auth_create_account') }}
                </button>
            </form>

            <p class="mt-6 text-center text-sm text-ink-500">
                {{ __('auth_already_account') }}
                        <a href="{{ route('login') }}" class="text-primary-600 font-semibold hover:text-primary-700">{{ __('auth_login_here') }}</a>
            </p>
        </div>
    </div>
</div>
@endsection
