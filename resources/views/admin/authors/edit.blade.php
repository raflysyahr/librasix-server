{{-- resources/views/admin/authors/edit.blade.php --}}
@extends('layouts.app')
@section('title', __('edit_author'))

@section('content')
<div class="max-w-2xl mx-auto px-4 sm:px-6 py-8">
    <a href="{{ route('admin.authors.index') }}" class="inline-flex items-center gap-1.5 text-sm text-ink-500 hover:text-primary-600 mb-6 transition-colors">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
        {{ __('back') }}
    </a>
    <h1 class="font-display text-2xl font-bold text-ink-900 mb-6">{{ __('edit_author') }}</h1>
    <form method="POST" action="{{ route('admin.authors.update', $author) }}" enctype="multipart/form-data" x-data="{ photoSource: 'keep' }" class="bg-white rounded-2xl p-6 shadow-sm border border-ink-100 space-y-4">
        @csrf @method('PUT')
        <x-inputs.text name="name" :label="__('author_name')" :required="true" :value="$author->name" />
        <x-inputs.textarea name="bio" :label="__('bio_or_description')" :value="$author->bio" />

        <div>
            <label class="block text-sm font-medium text-ink-600 mb-2">{{ __('profile_photo') }}</label>

            @if($author->photo)
            <div class="mb-4">
                <label class="block text-xs font-medium text-ink-500 mb-2">{{ __('current_photo') }}</label>
                <img src="{{ $author->photoUrl }}" alt="{{ $author->name }}" class="w-24 h-24 object-cover rounded-xl border border-ink-200">
            </div>

            <div class="flex gap-4 mb-3">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="radio" name="photo_source" value="keep" x-model="photoSource" class="w-4 h-4 text-primary-600 focus:ring-primary-400">
                    <span class="text-sm text-ink-700">{{ __('keep') }}</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="radio" name="photo_source" value="file" x-model="photoSource" class="w-4 h-4 text-primary-600 focus:ring-primary-400">
                    <span class="text-sm text-ink-700">{{ __('replace_file') }}</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="radio" name="photo_source" value="url" x-model="photoSource" class="w-4 h-4 text-primary-600 focus:ring-primary-400">
                    <span class="text-sm text-ink-700">{{ __('replace_url') }}</span>
                </label>
            </div>
            @else
            <div class="flex gap-4 mb-3">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="radio" name="photo_source" value="file" x-model="photoSource" class="w-4 h-4 text-primary-600 focus:ring-primary-400">
                    <span class="text-sm text-ink-700">{{ __('upload_file') }}</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="radio" name="photo_source" value="url" x-model="photoSource" class="w-4 h-4 text-primary-600 focus:ring-primary-400">
                    <span class="text-sm text-ink-700">{{ __('from_url') }}</span>
                </label>
            </div>
            @endif

            <div x-show="photoSource === 'file'" x-transition>
                <x-inputs.file name="photo" label="" accept="image/*" />
            </div>

            <div x-show="photoSource === 'url'" x-transition>
                <div x-data="{ previewUrl: '' }">
                    <input type="url" name="photo_url" placeholder="{{ __('photo_url_placeholder') }}"
                        class="w-full px-3 py-2.5 rounded-xl border border-ink-200 focus:border-primary-400 outline-none text-sm"
                        @input="previewUrl = $event.target.value">
                    <div x-show="previewUrl" class="mt-3">
                        <img :src="previewUrl" onerror="this.style.display='none'" class="w-24 h-24 object-cover rounded-xl border border-ink-200">
                    </div>
                </div>
            </div>
        </div>

        <div class="flex gap-3 pt-2">
            <button type="submit" class="px-8 py-3 bg-gradient-to-r from-primary-500 to-primary-700 text-white font-semibold rounded-xl hover:shadow-lg hover:shadow-primary-200 transition-all text-sm flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                {{ __('update') }}
            </button>
            <a href="{{ route('admin.authors.index') }}" class="px-8 py-3 border border-ink-300 text-ink-600 rounded-xl hover:bg-ink-50 transition-colors text-sm text-center">{{ __('cancel') }}</a>
        </div>
    </form>
</div>
@endsection
