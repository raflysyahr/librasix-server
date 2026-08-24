{{-- resources/views/auth/verify.blade.php --}}
@extends('layouts.app')
@section('title', __('auth_verify_title'))

@section('content')
<div class="max-w-md mx-auto px-4 py-16">
    <div class="bg-white rounded-3xl shadow-sm border border-ink-100 p-8 text-center">
        <div class="w-20 h-20 bg-primary-100 rounded-full flex items-center justify-center mx-auto mb-6">
            <svg class="w-10 h-10 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
            </svg>
        </div>

        <h1 class="font-display text-xl font-bold text-ink-900 mb-2">{{ __('auth_verify_title') }}</h1>
        <p class="text-ink-500 text-sm mb-6">
            {{ __('auth_verify_description') }}<br>
            <span class="font-semibold text-ink-700">{{ auth()->user()->email }}</span>
        </p>

        @if(session('success'))
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-xl text-sm mb-4">
                {{ session('success') }}
            </div>
        @endif

        <form method="POST" action="{{ route('verification.resend') }}" class="mb-4">
            @csrf
            <button type="submit" class="text-primary-600 hover:text-primary-700 text-sm font-medium">
                {{ __('auth_resend_link') }}
            </button>
        </form>

        <div class="text-xs text-ink-400">
            {{ __('auth_already_verified') }} <a href="{{ route('home') }}" class="text-primary-600 hover:underline">{{ __('auth_back_to_home') }}</a>
        </div>
    </div>
</div>
@endsection
