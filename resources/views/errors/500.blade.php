@extends('layouts.app')
@section('title', __('error_500_title'))

@section('content')
<div class="min-h-[70vh] flex items-center justify-center px-4">
    <div class="text-center">
        <div class="inline-flex items-center justify-center w-24 h-24 bg-red-100 rounded-full mb-6">
            <svg class="w-12 h-12 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
            </svg>
        </div>
        <h1 class="text-4xl font-bold text-ink-900 mb-2">500</h1>
        <p class="text-lg text-ink-600 mb-6">{{ __('error_500_message') }}</p>
        <div class="flex items-center justify-center gap-3">
            <a href="{{ route('home') }}" class="px-6 py-3 bg-primary-500 text-white rounded-xl hover:bg-primary-600 transition-colors font-medium">
                {{ __('error_back_home') }}
            </a>
            <a href="mailto:admin@librasix.com" class="px-6 py-3 border border-ink-300 text-ink-600 rounded-xl hover:bg-ink-50 transition-colors font-medium">
                {{ __('error_report_issue') }}
            </a>
        </div>
    </div>
</div>
@endsection