@extends('layouts.app')
@section('title', __('error_403_title'))

@section('content')
<div class="min-h-[70vh] flex items-center justify-center px-4">
    <div class="text-center">
        <div class="inline-flex items-center justify-center w-24 h-24 bg-amber-100 rounded-full mb-6">
            <svg class="w-12 h-12 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
            </svg>
        </div>
        <h1 class="text-4xl font-bold text-ink-900 mb-2">403</h1>
        <p class="text-lg text-ink-600 mb-6">{{ __('error_403_message') }}</p>
        <div class="flex items-center justify-center gap-3">
            <a href="{{ route('home') }}" class="px-6 py-3 bg-primary-500 text-white rounded-xl hover:bg-primary-600 transition-colors font-medium">
                {{ __('error_back_home') }}
            </a>
        </div>
    </div>
</div>
@endsection