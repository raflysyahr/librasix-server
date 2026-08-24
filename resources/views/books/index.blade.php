{{-- resources/views/books/index.blade.php --}}
@extends('layouts.app')
@section('title', __('books_page_title'))

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

    {{-- Header --}}
    <div class="mb-6">
        <h1 class="font-display text-3xl font-bold text-ink-900">{{ __('books_page_title') }}</h1>
        <p id="books-count" class="text-ink-500 text-sm mt-1">{{ __('books_count_found', ['count' => $books->total()]) }}</p>
    </div>

    <div class="flex flex-col lg:flex-row gap-6">

        {{-- ===== SIDEBAR FILTERS ===== --}}
        <aside class="lg:w-64 flex-shrink-0" x-data="{ open: false }">
            <button @click="open = !open" class="lg:hidden w-full flex items-center justify-between px-4 py-3 bg-white rounded-xl border border-ink-200 text-sm font-medium mb-3">
                {{ __('books_filter_sort') }}
                <svg class="w-4 h-4 transition-transform" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
            </button>

            <div class="hidden lg:block" :class="open ? '!block' : ''">
                <form method="GET" action="{{ route('books.index') }}" id="filterForm" class="space-y-4">
                    {{-- Search --}}
                    <div class="bg-white rounded-2xl p-4 shadow-sm border border-ink-100">
                        <h3 class="font-semibold text-ink-800 text-sm mb-3">{{ __('books_search_title') }}</h3>
                        <div class="relative">
                            <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-ink-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            <input type="text" id="searchInput" name="search" value="{{ request('search') }}" placeholder="{{ __('books_search_placeholder') }}"
                                class="w-full pl-9 pr-3 py-2.5 rounded-xl border border-ink-200 focus:border-primary-400 focus:ring-2 focus:ring-primary-100 outline-none text-xs bg-white">
                        </div>
                    </div>

                    {{-- Category --}}
                    <div class="bg-white rounded-2xl p-4 shadow-sm border border-ink-100">
                        <h3 class="font-semibold text-ink-800 text-sm mb-3">{{ __('books_filter_category') }}</h3>
                        <div class="space-y-2">
                            <label class="flex items-center gap-2 cursor-pointer group">
                                <input type="radio" name="category" value="" {{ !request('category') ? 'checked' : '' }} class="text-primary-600 focus:ring-primary-400 filter-radio">
                                <span class="text-xs text-ink-600 group-hover:text-primary-600 transition-colors">{{ __('books_all_categories') }}</span>
                            </label>
                            @foreach($categories as $cat)
                            <label class="flex items-center gap-2 cursor-pointer group">
                                <input type="radio" name="category" value="{{ $cat->id }}" {{ request('category') == $cat->id ? 'checked' : '' }} class="text-primary-600 focus:ring-primary-400 filter-radio">
                                <span class="w-2 h-2 rounded-full flex-shrink-0" style="background-color: {{ $cat->color }}"></span>
                                <span class="text-xs text-ink-600 group-hover:text-primary-600 transition-colors">{{ $cat->name }}</span>
                            </label>
                            @endforeach
                        </div>
                    </div>

                    {{-- Author --}}
                    <div class="bg-white rounded-2xl p-4 shadow-sm border border-ink-100">
                        <h3 class="font-semibold text-ink-800 text-sm mb-3">{{ __('books_filter_author') }}</h3>
                        <select name="author" id="authorSelect" class="w-full py-2 px-3 rounded-xl border border-ink-200 focus:border-primary-400 outline-none text-xs bg-white">
                            <option value="">{{ __('books_all_authors') }}</option>
                            @foreach($authors as $author)
                            <option value="{{ $author->id }}" {{ request('author') == $author->id ? 'selected' : '' }}>{{ $author->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Publisher --}}
                    <div class="bg-white rounded-2xl p-4 shadow-sm border border-ink-100">
                        <h3 class="font-semibold text-ink-800 text-sm mb-3">{{ __('books_filter_publisher') }}</h3>
                        <select name="publisher" id="publisherSelect" class="w-full py-2 px-3 rounded-xl border border-ink-200 focus:border-primary-400 outline-none text-xs bg-white">
                            <option value="">{{ __('books_all_publishers') }}</option>
                            @foreach($publishers as $pub)
                            <option value="{{ $pub->id }}" {{ request('publisher') == $pub->id ? 'selected' : '' }}>{{ $pub->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Available Only --}}
                    <div class="bg-white rounded-2xl p-4 shadow-sm border border-ink-100">
                        <label class="flex items-center gap-3 cursor-pointer">
                            <input type="checkbox" name="available" value="1" {{ request('available') ? 'checked' : '' }} class="rounded text-primary-600 focus:ring-primary-400 filter-checkbox">
                            <span class="text-sm text-ink-700 font-medium">{{ __('books_available_only') }}</span>
                        </label>
                    </div>

                    {{-- Risk Level --}}
                    <div class="bg-white rounded-2xl p-4 shadow-sm border border-ink-100">
                        <h3 class="font-semibold text-ink-800 text-sm mb-3">{{ __('books_filter_risk') }}</h3>
                        <div class="space-y-2">
                            <label class="flex items-center gap-2 cursor-pointer group">
                                <input type="radio" name="risk" value="" {{ !request('risk') ? 'checked' : '' }} class="text-primary-600 focus:ring-primary-400 filter-radio">
                                <span class="text-xs text-ink-600">{{ __('books_all_levels') }}</span>
                            </label>
                            <label class="flex items-center gap-2 cursor-pointer group">
                                <input type="radio" name="risk" value="low" {{ request('risk') == 'low' ? 'checked' : '' }} class="text-green-600 focus:ring-green-400 filter-radio">
                                <span class="text-xs text-green-700">{{ __('books_risk_low') }}</span>
                            </label>
                            <label class="flex items-center gap-2 cursor-pointer group">
                                <input type="radio" name="risk" value="medium" {{ request('risk') == 'medium' ? 'checked' : '' }} class="text-orange-600 focus:ring-orange-400 filter-radio">
                                <span class="text-xs text-orange-700">{{ __('books_risk_medium') }}</span>
                            </label>
                            <label class="flex items-center gap-2 cursor-pointer group">
                                <input type="radio" name="risk" value="high" {{ request('risk') == 'high' ? 'checked' : '' }} class="text-red-600 focus:ring-red-400 filter-radio">
                                <span class="text-xs text-red-700">{{ __('books_risk_high') }}</span>
                            </label>
                        </div>
                    </div>

                    <a href="{{ route('books.index') }}" id="clearFiltersBtn" class="block w-full text-center py-2.5 border border-red-200 text-red-600 text-sm font-medium rounded-xl hover:bg-red-50 transition-colors {{ !request()->hasAny(['search', 'category', 'author', 'publisher', 'available', 'risk']) ? 'hidden' : '' }}">
                        {{ __('books_clear_filters') }}
                    </a>
                </form>
            </div>
        </aside>

        {{-- ===== BOOKS GRID ===== --}}
        <div class="flex-1" id="books-container">
            {{-- Loading overlay --}}
            <div id="books-loading" class="hidden">
                <div class="flex items-center justify-center py-20">
                    <svg class="animate-spin h-8 w-8 text-primary-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <span class="ml-3 text-ink-500 text-sm">{{ __('searching') }}</span>
                </div>
            </div>

            {{-- Grid content --}}
            <div id="books-content">
                @if($books->isEmpty())
                <div class="bg-white rounded-2xl p-12 text-center border border-ink-100">
                    <div class="text-5xl mb-3">🔍</div>
                    <h3 class="font-semibold text-ink-700 mb-1">{{ __('books_not_found') }}</h3>
                    <p class="text-sm text-ink-400">{{ __('books_try_different') }}</p>
                </div>
                @else
                <div id="books-grid" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 xl:grid-cols-5 gap-4">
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
                                    <span class="text-xs px-1.5 py-0.5 rounded truncate w-[43px]" style="background-color: {{ $book->category->color }}20; color: {{ $book->category->color }}">{{ $book->category->name }}</span>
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

                <div id="books-pagination" class="mt-8 flex items-center justify-center">
                    @if ($books->hasPages())
                    @php
                        $current = $books->currentPage();
                        $last = $books->lastPage();
                        $rangeStart = max(1, $current - 2);
                        $rangeEnd = min($last, $current + 2);
                    @endphp
                    <div class="relative z-0 inline-flex shadow-sm rounded-xl overflow-hidden gap-1">
                        {{-- Previous --}}
                        @if ($books->onFirstPage())
                        <span class="relative inline-flex items-center px-3 py-2 text-xs font-medium text-ink-400 bg-white border border-ink-200 cursor-default rounded-xl">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                        </span>
                        @else
                        <a href="{{ $books->previousPageUrl() }}" data-page="{{ $current - 1 }}" class="relative inline-flex items-center px-3 py-2 text-xs font-medium text-ink-700 bg-white border border-ink-200 rounded-xl hover:bg-primary-50/10 hover:text-primary-600 hover:border-primary-200 transition-all">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                        </a>
                        @endif

                        {{-- Page 1 + leading dots --}}
                        @if ($rangeStart > 2)
                        <a href="{{ $books->url(1) }}" data-page="1" class="relative inline-flex items-center px-3.5 py-2 text-xs font-medium text-ink-700 bg-white border border-ink-200 rounded-xl hover:bg-primary-50/10 hover:text-primary-600 hover:border-primary-200 transition-all">1</a>
                        <span class="relative inline-flex items-center px-3 py-2 text-xs font-medium text-ink-500 bg-white border border-ink-200 cursor-default rounded-xl">...</span>
                        @elseif ($rangeStart > 1)
                        <a href="{{ $books->url(1) }}" data-page="1" class="relative inline-flex items-center px-3.5 py-2 text-xs font-medium text-ink-700 bg-white border border-ink-200 rounded-xl hover:bg-primary-50/10 hover:text-primary-600 hover:border-primary-200 transition-all">1</a>
                        @endif

                        {{-- Pages in range --}}
                        @foreach ($books->getUrlRange($rangeStart, $rangeEnd) as $page => $url)
                            @if ($page == $current)
                            <span class="relative inline-flex items-center px-3.5 py-2 text-xs font-semibold text-white bg-gradient-to-br from-primary-500 to-primary-600 border border-primary-500 cursor-default rounded-xl shadow-sm">{{ $page }}</span>
                            @else
                            <a href="{{ $url }}" data-page="{{ $page }}" class="relative inline-flex items-center px-3.5 py-2 text-xs font-medium text-ink-700 bg-white border border-ink-200 rounded-xl hover:bg-primary-50/10 hover:text-primary-600 hover:border-primary-200 transition-all">{{ $page }}</a>
                            @endif
                        @endforeach

                        {{-- Trailing dots + last page --}}
                        @if ($rangeEnd < $last - 1)
                        <span class="relative inline-flex items-center px-3 py-2 text-xs font-medium text-ink-500 bg-white border border-ink-200 cursor-default rounded-xl">...</span>
                        <a href="{{ $books->url($last) }}" data-page="{{ $last }}" class="relative inline-flex items-center px-3.5 py-2 text-xs font-medium text-ink-700 bg-white border border-ink-200 rounded-xl hover:bg-primary-50/10 hover:text-primary-600 hover:border-primary-200 transition-all">{{ $last }}</a>
                        @elseif ($rangeEnd < $last)
                        <a href="{{ $books->url($last) }}" data-page="{{ $last }}" class="relative inline-flex items-center px-3.5 py-2 text-xs font-medium text-ink-700 bg-white border border-ink-200 rounded-xl hover:bg-primary-50/10 hover:text-primary-600 hover:border-primary-200 transition-all">{{ $last }}</a>
                        @endif

                        {{-- Next --}}
                        @if ($books->hasMorePages())
                        <a href="{{ $books->nextPageUrl() }}" data-page="{{ $current + 1 }}" class="relative inline-flex items-center px-3 py-2 text-xs font-medium text-ink-700 bg-white border border-ink-200 rounded-xl hover:bg-primary-50/10 hover:text-primary-600 hover:border-primary-200 transition-all">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        </a>
                        @else
                        <span class="relative inline-flex items-center px-3 py-2 text-xs font-medium text-ink-400 bg-white border border-ink-200 cursor-default rounded-xl">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        </span>
                        @endif
                    </div>
                    @endif
                </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function() {
    'use strict';

    const fetchUrl = '{{ route('books.fetch') }}';
    const container = document.getElementById('books-container');
    const contentEl = document.getElementById('books-content');
    const loadingEl = document.getElementById('books-loading');
    const paginationEl = document.getElementById('books-pagination');
    const countEl = document.getElementById('books-count');
    const form = document.getElementById('filterForm');
    const searchInput = document.getElementById('searchInput');
    const clearBtn = document.getElementById('clearFiltersBtn');

    let debounceTimer = null;
    let currentAbort = null;

    // ── helpers ──
    function getFilters() {
        const fd = new FormData(form);
        const params = new URLSearchParams();
        for (const [k, v] of fd) {
            if (v) params.set(k, v);
        }
        return params;
    }

    function buildUrl(page) {
        const params = getFilters();
        if (page && page > 1) params.set('page', page);
        return fetchUrl + '?' + params.toString();
    }

    function updateBrowserUrl(page) {
        const params = getFilters();
        if (page && page > 1) params.set('page', page);
        const newUrl = '{{ route('books.index') }}' + (params.toString() ? '?' + params.toString() : '');
        window.history.pushState({ page: page || 1, filters: params.toString() }, '', newUrl);
    }

    function escapeHtml(text) {
        if (!text) return '';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    // ── rendering ──
    function renderBookCard(book) {
        const slug = book.slug || book.id;
        const available = book.available_stock > 0;
        const riskLevel = book.risk_level || 'low';
        let riskClasses = 'bg-green-100 text-green-700';
        if (riskLevel === 'high') riskClasses = 'bg-red-100 text-red-700';
        else if (riskLevel === 'medium') riskClasses = 'bg-orange-100 text-orange-700';

        const catColor = book.category?.color || '#6b7280';
        const catName = book.category?.name || '';
        const authorName = book.author?.name || '';

        return `<a href="/books/${escapeHtml(slug)}" class="group block">
            <div class="relative overflow-hidden rounded-xl shadow-md hover-lift bg-white">
                <img src="${escapeHtml(book.cover_url)}" alt="${escapeHtml(book.title)}"
                    class="w-full aspect-[2/3] object-cover transition-transform duration-500 group-hover:scale-105"
                    onerror="this.src='https://placeholder.co/200x300/?text=📚'">
                <div class="absolute top-2 left-2">
                    <span class="px-1.5 py-0.5 rounded-md text-xs font-bold ${available ? 'bg-emerald-500 text-white' : 'bg-red-500 text-white'}">
                        ${available ? '✓' : '✗'}
                    </span>
                </div>
                <div class="absolute inset-0 bg-gradient-to-t from-ink-900/80 via-ink-900/20 to-transparent opacity-0 group-hover:opacity-100 transition-all duration-300 flex flex-col justify-end p-3">
                    <span class="px-2 py-1 bg-primary-500/90 text-white text-xs font-semibold rounded-lg text-center transform translate-y-3 group-hover:translate-y-0 transition-transform duration-300">
                        {{ __('books_view_details') }}
                    </span>
                </div>
            </div>
            <div class="mt-2 px-0.5">
                <h3 class="text-xs font-semibold text-ink-800 line-clamp-2 leading-snug group-hover:text-primary-600 transition-colors">${escapeHtml(book.title)}</h3>
                <p class="text-xs text-ink-400 mt-0.5 truncate">${escapeHtml(authorName)}</p>
                <div class="flex items-center flex-col justify-between mt-1">
                    <div class="flex gap-1">
                        <span class="text-xs px-1.5 py-0.5 rounded truncate w-[43px]" style="background-color: ${catColor}20; color: ${catColor}">${escapeHtml(catName)}</span>
                        <span class="text-xs px-1.5 py-0.5 rounded ${riskClasses}">⛑️ ${escapeHtml(book.risk_label || '')}</span>
                    </div>
                </div>
            </div>
        </a>`;
    }

    function renderGrid(books) {
        if (!books || books.length === 0) {
            return `<div class="bg-white rounded-2xl p-12 text-center border border-ink-100">
                <div class="text-5xl mb-3">🔍</div>
                <h3 class="font-semibold text-ink-700 mb-1">{{ __('books_not_found') }}</h3>
                <p class="text-sm text-ink-400">{{ __('books_try_different') }}</p>
            </div>`;
        }
        return `<div id="books-grid" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 xl:grid-cols-5 gap-4">
            ${books.map(b => renderBookCard(b)).join('')}
        </div>`;
    }

    function renderPagination(pagination) {
        if (!pagination || pagination.last_page <= 1) return '';

        const current = pagination.current_page;
        const last = pagination.last_page;
        let html = '<div class="relative  z-0 inline-flex shadow-sm rounded-xl overflow-hidden gap-1">';

        // Prev
        if (current === 1) {
            html += `<span class="relative inline-flex items-center px-3 py-2 text-xs font-medium text-ink-400 bg-white border border-ink-200 cursor-default rounded-xl">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            </span>`;
        } else {
            html += `<button type="button" data-page="${current - 1}" class="relative inline-flex items-center px-3 py-2 text-xs font-medium text-ink-700 bg-white border border-ink-200 rounded-xl hover:bg-primary-50/10 hover:text-primary-600 hover:border-primary-200 transition-all">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            </button>`;
        }

        // Page numbers
        const range = getPageRange(current, last);
        range.forEach(p => {
            if (p === '...') {
                html += '<span class="relative inline-flex items-center px-3 py-2 text-xs font-medium text-ink-500 bg-white border border-ink-200 cursor-default rounded-xl">...</span>';
            } else if (p === current) {
                html += `<span class="relative inline-flex items-center px-3.5 py-2 text-xs font-semibold text-white bg-gradient-to-br from-primary-500 to-primary-600 border border-primary-500 cursor-default rounded-xl shadow-sm">${p}</span>`;
            } else {
                html += `<button type="button" data-page="${p}" class="relative inline-flex items-center px-3.5 py-2 text-xs font-medium text-ink-700 bg-white border border-ink-200 rounded-xl hover:bg-primary-50/10 hover:text-primary-600 hover:border-primary-200 transition-all">${p}</button>`;
            }
        });

        // Next
        if (current === last) {
            html += `<span class="relative inline-flex items-center px-3 py-2 text-xs font-medium text-ink-400 bg-white border border-ink-200 cursor-default rounded-xl">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            </span>`;
        } else {
            html += `<button type="button" data-page="${current + 1}" class="relative inline-flex items-center px-3 py-2 text-xs font-medium text-ink-700 bg-white border border-ink-200 rounded-xl hover:bg-primary-50/10 hover:text-primary-600 hover:border-primary-200 transition-all">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            </button>`;
        }

        html += '</div>';
        return html;
    }

    function getPageRange(current, total) {
        if (total <= 7) return Array.from({length: total}, (_, i) => i + 1);
        if (current <= 3) return [1, 2, 3, 4, '...', total];
        if (current >= total - 2) return [1, '...', total - 3, total - 2, total - 1, total];
        return [1, '...', current - 1, current, current + 1, '...', total];
    }

    function updateCount(pagination) {
        if (!pagination || !pagination.total) {
            countEl.textContent = '{{ __('books_count_found', ['count' => 0]) }}';
            return;
        }
        countEl.textContent = '{{ __('books_count_found', ['count' => '___COUNT___']) }}'.replace('___COUNT___', pagination.total);
    }

    function toggleClearButton() {
        const params = getFilters();
        const hasFilters = params.toString().length > 0;
        clearBtn.classList.toggle('hidden', !hasFilters);
    }

    // ── fetch ──
    function fetchBooks(page) {
        // Abort previous request
        if (currentAbort) {
            currentAbort.abort();
        }
        currentAbort = new AbortController();

        const url = buildUrl(page);

        // Show loading
        contentEl.classList.add('hidden');
        loadingEl.classList.remove('hidden');

        fetch(url, {
            signal: currentAbort.signal,
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => {
            if (!res.ok) throw new Error('Fetch failed');
            return res.json();
        })
        .then(data => {
            const books = data.data || [];
            const pagination = data.pagination;

            // Render grid
            contentEl.innerHTML = renderGrid(books);

            // Render pagination inside content
            const pagWrapper = contentEl.querySelector('#books-pagination') || document.createElement('div');
            if (!pagWrapper.id) {
                pagWrapper.id = 'books-pagination';
                pagWrapper.className = 'mt-8 flex items-center justify-center';
                contentEl.appendChild(pagWrapper);
            }
            pagWrapper.innerHTML = renderPagination(pagination);

            // Update count
            updateCount(pagination);

            // Update URL
            const actualPage = pagination ? pagination.current_page : (page || 1);
            updateBrowserUrl(actualPage);
            toggleClearButton();

            // Show content
            loadingEl.classList.add('hidden');
            contentEl.classList.remove('hidden');

            // Scroll to top of container
            container.scrollIntoView({ behavior: 'smooth', block: 'start' });
        })
        .catch(err => {
            if (err.name === 'AbortError') return;
            loadingEl.classList.add('hidden');
            contentEl.classList.remove('hidden');
            console.error('AJAX fetch error:', err);
        });
    }

    // ── event listeners ──
    // Search input with debounce
    searchInput.addEventListener('input', function() {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => fetchBooks(1), 350);
    });

    // Radio buttons (category, risk)
    document.querySelectorAll('.filter-radio').forEach(el => {
        el.addEventListener('change', function() {
            if (this.checked) fetchBooks(1);
        });
    });

    // Checkbox (available)
    document.querySelectorAll('.filter-checkbox').forEach(el => {
        el.addEventListener('change', function() {
            fetchBooks(1);
        });
    });

    // Selects (author, publisher)
    document.getElementById('authorSelect').addEventListener('change', function() {
        fetchBooks(1);
    });
    document.getElementById('publisherSelect').addEventListener('change', function() {
        fetchBooks(1);
    });

    // Pagination delegation (clicks on buttons with data-page)
    contentEl.addEventListener('click', function(e) {
        const btn = e.target.closest('[data-page]');
        if (!btn || btn.disabled) return;
        e.preventDefault();
        const page = parseInt(btn.dataset.page);
        if (isNaN(page) || page < 1) return;
        fetchBooks(page);
    });

    // Clear filters
    clearBtn.addEventListener('click', function(e) {
        e.preventDefault();
        // Reset form
        form.querySelectorAll('input[name="search"]').forEach(el => el.value = '');
        form.querySelectorAll('input[type="radio"]').forEach(el => el.checked = el.value === '');
        form.querySelectorAll('input[type="checkbox"]').forEach(el => el.checked = false);
        form.querySelectorAll('select').forEach(el => el.selectedIndex = 0);
        fetchBooks(1);
    });

    // Browser back/forward
    window.addEventListener('popstate', function(e) {
        // Reload page from server to get correct state
        window.location.reload();
    });

    // Re-bind stagger animation classes after AJAX render
    const origRender = renderGrid;
    renderGrid = function(books) {
        const html = origRender(books);
        // No need to re-add stagger classes since they're not used in JS template
        return html;
    };
})();
</script>
@endpush
