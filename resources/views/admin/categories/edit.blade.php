{{-- resources/views/admin/categories/edit.blade.php --}}
@extends('layouts.app')
@section('title', __('edit_category'))

@section('content')
<div class="max-w-2xl mx-auto px-4 sm:px-6 py-8">
    <a href="{{ route('admin.categories.index') }}" class="inline-flex items-center gap-1.5 text-sm text-ink-500 hover:text-primary-600 mb-6 transition-colors">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
        {{ __('back') }}
    </a>
    <h1 class="font-display text-2xl font-bold text-ink-900 mb-6">{{ __('edit_category') }}</h1>
    <form method="POST" action="{{ route('admin.categories.update', $category) }}" class="bg-white rounded-2xl p-6 shadow-sm border border-ink-100 space-y-4">
        @csrf @method('PUT')
        <x-inputs.text name="name" :label="__('category_name')" :required="true" :value="$category->name" />
        
        <div>
            <label class="block text-xs font-medium text-ink-700 mb-1.5">{{ __('color') }} <span class="text-red-500">*</span></label>
            <div class="flex items-center gap-3">
                <input type="color" name="color" value="{{ old('color', $category->color) }}"
                    class="w-12 h-10 rounded-lg border border-ink-200 cursor-pointer">
                <div class="flex gap-2">
                    <button type="button" onclick="document.querySelector('input[name=color]').value = '#ef4444'" class="w-8 h-8 rounded-full bg-red-500 hover:ring-2 ring-offset-2 ring-red-400 transition-all"></button>
                    <button type="button" onclick="document.querySelector('input[name=color]').value = '#f97316'" class="w-8 h-8 rounded-full bg-orange-500 hover:ring-2 ring-offset-2 ring-orange-400 transition-all"></button>
                    <button type="button" onclick="document.querySelector('input[name=color]').value = '#eab308'" class="w-8 h-8 rounded-full bg-yellow-500 hover:ring-2 ring-offset-2 ring-yellow-400 transition-all"></button>
                    <button type="button" onclick="document.querySelector('input[name=color]').value = '#22c55e'" class="w-8 h-8 rounded-full bg-green-500 hover:ring-2 ring-offset-2 ring-green-400 transition-all"></button>
                    <button type="button" onclick="document.querySelector('input[name=color]').value = '#3b82f6'" class="w-8 h-8 rounded-full bg-blue-500 hover:ring-2 ring-offset-2 ring-blue-400 transition-all"></button>
                    <button type="button" onclick="document.querySelector('input[name=color]').value = '#8b5cf6'" class="w-8 h-8 rounded-full bg-violet-500 hover:ring-2 ring-offset-2 ring-violet-400 transition-all"></button>
                    <button type="button" onclick="document.querySelector('input[name=color]').value = '#ec4899'" class="w-8 h-8 rounded-full bg-pink-500 hover:ring-2 ring-offset-2 ring-pink-400 transition-all"></button>
                    <button type="button" onclick="document.querySelector('input[name=color]').value = '#6366f1'" class="w-8 h-8 rounded-full bg-indigo-500 hover:ring-2 ring-offset-2 ring-indigo-400 transition-all"></button>
                </div>
            </div>
            <p class="text-xs text-ink-400 mt-2">{{ __('select_color_for_badge') }}</p>
        </div>

        <x-inputs.textarea name="description" :label="__('description')" rows="3" :value="$category->description" />
        
        <div class="flex gap-3 pt-2">
            <button type="submit" class="px-8 py-3 bg-gradient-to-r from-primary-500 to-primary-700 text-white font-semibold rounded-xl hover:shadow-lg hover:shadow-primary-200 transition-all text-sm flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                {{ __('update') }}
            </button>
            <a href="{{ route('admin.categories.index') }}" class="px-8 py-3 border border-ink-300 text-ink-600 rounded-xl hover:bg-ink-50 transition-colors text-sm text-center">{{ __('cancel') }}</a>
        </div>
    </form>
</div>
@endsection
