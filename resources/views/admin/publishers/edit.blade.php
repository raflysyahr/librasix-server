{{-- resources/views/admin/publishers/edit.blade.php --}}
@extends('layouts.app')
@section('title', __('edit_publisher'))

@section('content')
<div class="max-w-2xl mx-auto px-4 sm:px-6 py-8">
    <a href="{{ route('admin.publishers.index') }}" class="inline-flex items-center gap-1.5 text-sm text-ink-500 hover:text-primary-600 mb-6 transition-colors">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
        {{ __('back') }}
    </a>
    <h1 class="font-display text-2xl font-bold text-ink-900 mb-6">{{ __('edit_publisher') }}</h1>
    <form method="POST" action="{{ route('admin.publishers.update', $publisher) }}" class="bg-white rounded-2xl p-6 shadow-sm border border-ink-100 space-y-4">
        @csrf @method('PUT')
        <x-inputs.text name="name" :label="__('publisher_name')" :required="true" :value="$publisher->name" />
        <div class="grid sm:grid-cols-2 gap-4">
            <x-inputs.text name="city" :label="__('city')" :value="$publisher->city" />
            <x-inputs.text name="website" :label="__('website')" type="url" :value="$publisher->website" />
        </div>
        <div class="flex gap-3 pt-2">
            <button type="submit" class="px-8 py-3 bg-gradient-to-r from-primary-500 to-primary-700 text-white font-semibold rounded-xl hover:shadow-lg hover:shadow-primary-200 transition-all text-sm flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                {{ __('update') }}
            </button>
            <a href="{{ route('admin.publishers.index') }}" class="px-8 py-3 border border-ink-300 text-ink-600 rounded-xl hover:bg-ink-50 transition-colors text-sm text-center">{{ __('cancel') }}</a>
        </div>
    </form>
</div>
@endsection
