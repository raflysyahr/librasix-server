{{-- resources/views/user/wishlist.blade.php --}}
@extends('layouts.app')
@section('title', __('wishlist_page_title'))

@section('content')
<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

    <div class="mb-6">
        <h1 class="font-display text-2xl font-bold text-ink-900">{{ __('wishlist_page_title') }}</h1>
        <p class="text-ink-500 text-sm mt-1">{{ __('wishlist_description') }}</p>
    </div>

    @if($wishlists->isEmpty())
    <div class="bg-white rounded-2xl p-12 text-center border border-ink-100">
        <div class="text-5xl mb-3">💝</div>
        <h3 class="font-semibold text-ink-700 mb-1">{{ __('wishlist_empty') }}</h3>
        <p class="text-sm text-ink-400 mb-4">{{ __('wishlist_empty_desc') }}</p>
        <a href="{{ route('books.index') }}" class="inline-flex items-center gap-2 px-5 py-2.5 bg-primary-500 text-white text-sm font-medium rounded-xl hover:bg-primary-600 transition-colors">
            {{ __('wishlist_explore') }}
        </a>
    </div>
    @else
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 xl:grid-cols-5 gap-4">
        @foreach($wishlists as $wishlist)
        <div class="bg-white rounded-xl shadow-sm border border-ink-100 overflow-hidden group">
            <a href="{{ route('books.show', $wishlist->book->slug) }}">
                <img src="{{ $wishlist->book->cover_url }}" alt="{{ $wishlist->book->title }}"
                    class="w-full aspect-[2/3] object-cover"
                    onerror="this.src='https://placeholder.co/200x300/e07710/fff?text=📚'">
            </a>
            <div class="p-3">
                <a href="{{ route('books.show', $wishlist->book->slug) }}" class="block">
                    <h3 class="text-xs font-semibold text-ink-800 line-clamp-2 leading-snug group-hover:text-primary-600 transition-colors">{{ $wishlist->book->title }}</h3>
                    <p class="text-xs text-ink-400 mt-0.5 truncate">{{ $wishlist->book->author->name }}</p>
                </a>
                <div class="flex items-center justify-between mt-2">
                    <span class="text-xs px-1.5 py-0.5 rounded
                        @if($wishlist->book->risk_level === 'high') bg-red-100 text-red-700
                        @elseif($wishlist->book->risk_level === 'medium') bg-orange-100 text-orange-700
                        @else bg-green-100 text-green-700
                        @endif">
                        {{ $wishlist->book->risk_label }}
                    </span>
                    <form method="POST" action="{{ route('user.wishlist.remove', $wishlist) }}">
                        @csrf @method('DELETE')
                        <button type="submit" class="text-xs text-red-500 hover:text-red-700">{{ __('wishlist_remove') }}</button>
                    </form>
                </div>
            </div>
        </div>
        @endforeach
    </div>

    <div class="mt-6">
        {{ $wishlists->links() }}
    </div>
    @endif
</div>
@endsection
