{{-- resources/views/publishers/index.blade.php --}}
@extends('layouts.app')
@section('title', __('publishers_page_title'))

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

    {{-- Header --}}
    <div class="mb-8">
        <h1 class="font-display text-3xl font-bold text-ink-900">{{ __('publishers_page_title') }}</h1>
        <p class="text-ink-500 text-sm mt-1">{{ __('publishers_count_found', ['count' => $publishers->total()]) }}</p>
    </div>

    @if($publishers->isEmpty())
        {{-- Empty State --}}
        <div class="bg-white rounded-2xl p-12 text-center border border-ink-100">
            <div class="text-5xl mb-3">🏢</div>
            <h3 class="font-semibold text-ink-700 mb-1">{{ __('publishers_not_found') }}</h3>
            <p class="text-sm text-ink-400">{{ __('publishers_try_again') }}</p>
        </div>
    @else
        {{-- Publishers Grid --}}
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-6">
            @foreach($publishers as $pub)
            <a href="{{ route('books.index', ['publisher' => $pub->id]) }}"
               class="group block stagger-{{ ($loop->index % 5) + 1 }}">
                <div class="bg-white rounded-2xl shadow-sm border border-ink-100 p-5 text-center hover-lift transition-all">
                    {{-- Logo --}}
                    <div class="w-20 h-20 mx-auto mb-3">
                        @if($pub->logo)
                            <img src="{{ $pub->logoUrl }}" alt="{{ $pub->name }}"
                                 class="w-full h-full rounded-xl object-cover border border-ink-100 group-hover:border-primary-300 transition-colors">
                        @else
                            <div class="w-full h-full rounded-xl bg-gradient-to-br from-primary-100 to-primary-300 flex items-center justify-center text-primary-700 font-bold text-xl border border-ink-100 group-hover:border-primary-300 transition-colors">
                                {{ strtoupper(substr($pub->name, 0, 2)) }}
                            </div>
                        @endif
                    </div>

                    {{-- Name --}}
                    <h3 class="font-semibold text-ink-800 text-sm group-hover:text-primary-600 transition-colors line-clamp-2">
                        {{ $pub->name }}
                    </h3>

                    {{-- City --}}

                    <p class="text-xs text-ink-400 mt-1 truncate">{{  $pub->city ?? '-' }}</p>


                    {{-- Books Count --}}
                    <div class="mt-3 pt-3 border-t border-ink-100">
                        <span class="inline-flex items-center gap-1 text-xs font-medium text-primary-600">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                            </svg>
                            {{ __('publishers_books_count', ['count' => $pub->books_count]) }}
                        </span>
                    </div>
                </div>
            </a>
            @endforeach
        </div>

        {{-- Pagination --}}
        <div class="mt-8">
            {{ $publishers->links() }}
        </div>
    @endif
</div>
@endsection
