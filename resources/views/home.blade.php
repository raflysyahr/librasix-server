@extends('layouts.app')
@section('title', __('nav_home'))

@section('content')
{{-- ===== HERO SECTION ===== --}}
<section class="relative overflow-hidden py-16 sm:py-24">
    <div class="absolute inset-0 -z-10">
        <div class="absolute top-0 left-1/4 w-96 h-96 bg-primary-200/30 rounded-full blur-3xl"></div>
        <div class="absolute bottom-0 right-1/4 w-64 h-64 bg-primary-300/20 rounded-full blur-2xl"></div>
    </div>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid lg:grid-cols-2 gap-12 items-center">
            <div class="space-y-6">
                <div class="inline-flex items-center gap-2 px-3 py-1.5 bg-primary-100 text-primary-700 rounded-full text-sm font-medium stagger-1">
                    <span class="w-2 h-2 bg-primary-500 rounded-full animate-pulse"></span>
                    {{ __('home_hero_badge') }}
                </div>
                <h1 class="font-display text-4xl sm:text-5xl lg:text-6xl font-black text-ink-900 leading-tight stagger-2">
                    {{ __('home_hero_discover') }}<br>
                    <span class="text-transparent bg-clip-text bg-gradient-to-r from-primary-500 to-primary-700">{{ __('home_hero_world_books') }}</span><br>
                    {{ __('home_hero_right_here') }}
                </h1>
                <p class="text-lg text-ink-500 leading-relaxed stagger-3">
                    {{ __('home_hero_description') }}
                </p>
                <div class="flex flex-wrap gap-3 stagger-4">
                    <a href="{{ route('books.index') }}" class="px-6 py-3 bg-gradient-to-r from-primary-500 to-primary-700 text-white font-semibold rounded-xl hover:shadow-xl hover:shadow-primary-200 transition-all hover:-translate-y-1 flex items-center gap-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        {{ __('home_explore_books') }}
                    </a>
                    @guest
                        <a href="{{ route('register') }}" class="px-6 py-3 border-2 border-primary-300 text-primary-700 font-semibold rounded-xl hover:bg-primary-50/10 transition-colors">
                            {{ __('home_register_free') }}
                        </a>
                    @endguest
                </div>
                <div class="flex items-center gap-6 stagger-5 pt-2">
                    <div class="text-center">
                        <div class="font-display text-2xl font-bold text-ink-900">{{Number::abbreviate($bookCount) }}+</div>
                        <div class="text-xs text-ink-500">{{ __('home_book_collection_stat') }}</div>
                    </div>
                    <div class="w-px h-10 bg-ink-200"></div>
                    <div class="text-center">
                        <div class="font-display text-2xl font-bold text-ink-900">{{ Number::abbreviate( $userCount ) }}+</div>
                        <div class="text-xs text-ink-500">{{ __('home_members_stat') }}</div>
                    </div>
                    <div class="w-px h-10 bg-ink-200"></div>
                    <div class="text-center">
                        <div class="font-display text-2xl font-bold text-ink-900">{{ Number::abbreviate($loanCount) }}+</div>
                        <div class="text-xs text-ink-500">{{ __('home_loans_stat') }}</div>
                    </div>
                </div>
            </div>

            {{-- Hero illustration --}}
            <div class="relative stagger-3">
                <div class="relative z-10 grid grid-cols-3 gap-3">
                    @foreach($listBookOverview as $i => $book)
                        <div class="hover-lift rounded-xl overflow-hidden shadow-lg {{ $i === 1 ? 'col-start-2 -mt-4' : ($i === 3 ? 'mt-6' : ($i === 5 ? '-mt-4' : '')) }}">
                            <img src="{{ $book->cover_url }}" alt="{{ $book->title }}" class="w-full h-full object-cover" onerror="this.src='https://placehold.jp/e07710/fff/150x250?text=📚'">
                        </div>
                    @endforeach
                </div>
                <div class="absolute inset-0 bg-gradient-to-t from-primary-100/50 to-transparent rounded-2xl -z-0"></div>
            </div>
        </div>
    </div>
</section>

{{-- ===== SEARCH SECTION ===== --}}
<section class="py-8 bg-gradient-to-r from-ink-900 to-ink-800">
    <div class="max-w-4xl mx-auto px-4 sm:px-6">
        <form action="{{ route('books.index') }}" method="GET" class="relative">
            <div class="flex items-center bg-white/10 backdrop-blur rounded-2xl border border-white/20 overflow-hidden">
                <svg class="w-5 h-5 text-white/50 ml-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <input type="text" name="search" placeholder="{{ __('home_search_placeholder') }}" class="flex-1 px-2.5 py-4 bg-transparent text-white placeholder-white/40 focus:outline-none text-sm">
                <button type="submit" class="my-2 mx-2 px-2 py-2.5 bg-primary-500 hover:bg-primary-600 text-white font-semibold rounded-xl transition-colors text-xs">
                    {{ __('home_search_button') }}
                </button>
            </div>
        </form>

        {{-- Quick filters --}}
        <div class="flex flex-wrap gap-2 mt-4 justify-center">
            @foreach($listCategory as $cat)
                <a href="{{ route('books.index', ['category' => $cat->id]) }}" class="px-3 py-1.5 rounded-full text-xs font-medium text-white/70 border border-white/20 hover:bg-white/10 transition-colors">
                    {{ $cat->name }}
                </a>
            @endforeach
        </div>
    </div>
</section>

{{-- ===== FEATURED BOOKS ===== --}}
<section class="py-16">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-end justify-between mb-8">
            <div>
                <p class="text-primary-600 text-sm font-medium mb-1">{{ __('home_latest_collection') }}</p>
                <h2 class="font-display text-3xl font-bold text-ink-900">{{ __('home_popular_books') }}</h2>
            </div>
            <a href="{{ route('books.index') }}" class="text-sm text-primary-600 hover:text-primary-700 font-medium flex items-center gap-1">
                {{ __('home_view_all') }}
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            </a>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 xl:grid-cols-6 gap-4">
            @foreach($listBook as $book)
                <a href="{{ route('books.show', $book->slug) }}" class="group block">
                    <div class="relative overflow-hidden rounded-xl shadow-md hover-lift">
                        <img src="{{ $book->cover_url }}" alt="{{ $book->title }}"
                            class="w-full aspect-[2/3] object-cover transition-transform duration-500 group-hover:scale-105"
                            onerror="this.src='https://placehold.jp/{{ ltrim($book->category->color, '#') }}/fff/200x300.png?text=📚'">
                        <div class="absolute inset-0 bg-gradient-to-t from-ink-900/70 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
                        <div class="absolute bottom-0 left-0 right-0 p-3 translate-y-full group-hover:translate-y-0 transition-transform duration-300">
                            <span class="inline-flex items-center gap-1 px-2 py-1 rounded-md text-xs font-medium text-white {{ $book->isAvailable() ? 'bg-emerald-500/90' : 'bg-red-500/90' }}">
                                {{ $book->isAvailable() ? __('home_available_label') : __('home_borrowed_label') }}
                            </span>
                        </div>
                        <div class="absolute top-2 right-2">
                            <span class="px-1.5 py-0.5 rounded text-xs font-medium text-white" style="background-color: {{ $book->category->color }}88">
                                {{ $book->category->name }}
                            </span>
                        </div>
                    </div>
                    <div class="mt-2 px-0.5">
                        <h3 class="text-xs font-semibold text-ink-800 line-clamp-2 leading-snug group-hover:text-primary-600 transition-colors">{{ $book->title }}</h3>
                        <p class="text-xs text-ink-400 mt-0.5">{{ $book->author->name }}</p>
                    </div>
                </a>
            @endforeach
        </div>
    </div>
</section>

{{-- ===== CATEGORIES ===== --}}
<section class="py-12 bg-ink-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <h2 class="font-display text-3xl font-bold text-ink-900 mb-8 text-center">{{ __('home_explore_categories') }}</h2>
        <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-3">
            @foreach($listCategory as $cat)
                <a href="{{ route('books.index', ['category' => $cat->id]) }}" class="group text-center p-4 bg-white rounded-2xl shadow-sm hover:shadow-md hover-lift transition-all border border-ink-100">
                    <div class="w-10 h-10 rounded-xl mx-auto mb-2 flex items-center justify-center text-white font-bold text-lg" style="background-color: {{ $cat->color }}">
                        📚
                    </div>
                    <p class="text-xs font-semibold text-ink-700 group-hover:text-primary-600 transition-colors leading-tight">{{ $cat->name }}</p>
                    <p class="text-xs text-ink-400 mt-0.5">{{ $cat->books_count }} {{ __('home_books_stat') }}</p>
                </a>
            @endforeach
        </div>
        <div class="w-full flex justify-center mt-5">
        <a href="{{ route('categories.index') }}" class="text-sm text-primary-600 hover:text-primary-700 font-medium flex items-center gap-1 ">
        {{ __('home_show_more') }}
        </a>
        </div>
    </div>
</section>

{{-- ===== AUTHORS SECTION ===== --}}
<section class="py-16">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-end justify-between mb-8">
            <div>
                <p class="text-primary-600 text-sm font-medium mb-1">{{ __('home_famous_authors') }}</p>
                <h2 class="font-display text-3xl font-bold text-ink-900">{{ __('home_favorite_authors') }}</h2>
            </div>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-4">
            @foreach($listAuthor as $author)

                <a href="{{ route('books.index', ['author' => $author->id]) }}" class="group text-center p-4 bg-white rounded-2xl shadow-sm hover:shadow-lg hover-lift border border-ink-100">
                    @if($author->photo)
                        <img src="{{ $author->photoUrl }}" alt="{{ $author->name }}" class="w-16 h-16 rounded-full mx-auto mb-3 object-cover border-2 border-primary-200 shadow-inner">
                    @else
                        <div class="w-16 h-16 rounded-full mx-auto mb-3 bg-gradient-to-br from-primary-100 to-primary-300 flex items-center justify-center text-2xl shadow-inner">
                            ✍️
                        </div>
                    @endif
                    <h3 class="text-sm font-semibold text-ink-800 group-hover:text-primary-600 transition-colors">{{ $author->name }}</h3>
                    <p class="text-xs text-ink-400 mt-1">{{ $author->books_count }} {{ __('home_works_stat') }}</p>
                </a>
            @endforeach
        </div>
        <div class="w-full flex justify-center mt-5">
            <a href="{{ route('authors.index') }}" class="text-sm text-primary-600 hover:text-primary-700 font-medium flex items-center gap-1 ">
                {{ __('home_show_more') }}
            </a>
        </div>
    </div>
</section>

{{-- ===== CTA ===== --}}
@guest
<section class="py-16">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 text-center">
        <div class="bg-gradient-to-br from-ink-900 to-ink-800 rounded-3xl p-12 relative overflow-hidden">
            <div class="absolute top-0 right-0 w-64 h-64 bg-primary-500/10 rounded-full -translate-y-1/2 translate-x-1/2"></div>
            <div class="absolute bottom-0 left-0 w-48 h-48 bg-primary-400/10 rounded-full translate-y-1/2 -translate-x-1/2"></div>
            <div class="relative z-10">
                <h2 class="font-display text-3xl sm:text-4xl font-bold text-white mb-4">{{ __('home_cta_title') }}</h2>
                <p class="text-ink-400 mb-8 max-w-lg mx-auto">{{ __('home_cta_description') }}</p>
                <a href="{{ route('register') }}" class="inline-flex items-center gap-2 px-8 py-3.5 bg-gradient-to-r from-primary-500 to-primary-600 text-white font-semibold rounded-xl hover:shadow-xl hover:shadow-primary-900/30 transition-all hover:-translate-y-1">
                    {{ __('home_cta_button') }}
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                </a>
            </div>
        </div>
    </div>
</section>
@endguest
@endsection
