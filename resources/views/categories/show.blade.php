{{-- resources/views/categories/show.blade.php --}}
@extends('layouts.app')
@section('title', __('categories_show_title', ['name' => $category->name]))

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

    {{-- Category Header --}}
    <div class="bg-white rounded-2xl shadow-sm border border-ink-100 p-6 mb-8">
        <div class="flex items-center gap-4">
            <div class="w-16 h-16 rounded-xl flex items-center justify-center flex-shrink-0"
                 style="background-color: {{ $category->color }}20;">
                <div class="w-10 h-10 rounded-lg" style="background-color: {{ $category->color }}"></div>
            </div>
            <div>
                <h1 class="font-display text-2xl font-bold text-ink-900">{{ $category->name }}</h1>
                @if($category->description)
                    <p class="text-sm text-ink-500 mt-1">{{ $category->description }}</p>
                @endif
                <p class="text-xs text-ink-400 mt-1">{{ __('categories_books_count', ['count' => $books->total()]) }}</p>
            </div>
        </div>
    </div>

    @if($books->isEmpty())
        {{-- Empty State --}}
        <div class="bg-white rounded-2xl p-12 text-center border border-ink-100">
            <div class="text-5xl mb-3">📚</div>
            <h3 class="font-semibold text-ink-700 mb-1">{{ __('books_not_found') }}</h3>
            <p class="text-sm text-ink-400">{{ __('books_try_different') }}</p>
        </div>
    @else
        {{-- Books Grid --}}
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 xl:grid-cols-5 gap-4">
            @foreach($books as $book)
            <a href="{{ route('books.show', $book->slug) }}" class="group block stagger-{{ ($loop->index % 5) + 1 }}">
                <div class="relative overflow-hidden rounded-xl shadow-md hover-lift bg-white">
                    <img src="{{ $book->cover_url }}" alt="{{ $book->title }}"
                        class="w-full aspect-[2/3] object-cover transition-transform duration-500 group-hover:scale-105"
                        onerror="this.src='https://placeholder.co/200x300/?text=📚'">

                    {{-- Availability badge --}}
                    <div class="absolute top-2 left-2">
                        <span class="px-1.5 py-0.5 rounded-md text-xs font-bold {{ $book->isAvailable() ? 'bg-emerald-500 text-white' : 'bg-red-500 text-white' }}">
                            {{ $book->isAvailable() ? '✓' : '✗' }}
                        </span>
                    </div>

                    {{-- Hover overlay --}}
                    <div class="absolute inset-0 bg-gradient-to-t from-ink-900/80 via-ink-900/20 to-transparent opacity-0 group-hover:opacity-100 transition-all duration-300 flex flex-col justify-end p-3">
                        <span class="px-2 py-1 bg-primary-500/90 text-white text-xs font-semibold rounded-lg text-center transform translate-y-3 group-hover:translate-y-0 transition-transform duration-300">
                            {{ __('books_view_details') }}
                        </span>
                    </div>
                </div>
                <div class="mt-2 px-0.5">
                    <h3 class="text-xs font-semibold text-ink-800 line-clamp-2 leading-snug group-hover:text-primary-600 transition-colors">{{ $book->title }}</h3>
                    <p class="text-xs text-ink-400 mt-0.5 truncate">{{ $book->author->name }}</p>
                    <div class="flex items-center flex-col justify-between mt-1">
                        <div class="flex gap-1">
                            <span class="text-xs px-1.5 py-0.5 rounded truncate w-[43px]"
                                  style="background-color: {{ $book->category->color }}20; color: {{ $book->category->color }}">
                                {{ $book->category->name }}
                            </span>
                            <span class="text-xs px-1.5 py-0.5 rounded
                                @if($book->risk_level === 'high') bg-red-100 text-red-700
                                @elseif($book->risk_level === 'medium') bg-orange-100 text-orange-700
                                @else bg-green-100 text-green-700
                                @endif">
                                ⛑️ {{ $book->risk_label }}
                            </span>
                        </div>
                    </div>
                </div>
            </a>
            @endforeach
        </div>

        {{-- Pagination --}}
        <div class="mt-8">
            {{ $books->links() }}
        </div>
    @endif
</div>
@endsection
