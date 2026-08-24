@extends('layouts.app')
@section('title', __('error_404_title'))

@section('content')
<div class="min-h-[70vh] flex items-center justify-center px-4">
    <div class="text-center">
        <div class="inline-flex items-center justify-center w-24 h-24 bg-primary-100 rounded-full mb-6">
            <svg class="w-12 h-12 text-primary-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
        </div>
        <h1 class="text-4xl font-bold text-ink-900 mb-2">404</h1>
        <p class="text-lg text-ink-600 mb-6">{{ __('error_404_message') }}</p>
        <div class="flex items-center justify-center gap-3">
            <a href="{{ route('home') }}" class="px-6 py-3 bg-primary-500 text-white rounded-xl hover:bg-primary-600 transition-colors font-medium">
                {{ __('error_back_home') }}
            </a>
            <a href="javascript:history.back()" class="px-6 py-3 border border-ink-300 text-ink-600 rounded-xl hover:bg-ink-50 transition-colors font-medium">
                {{ __('error_previous_page') }}
            </a>
        </div>
    </div>
</div>
@endsection