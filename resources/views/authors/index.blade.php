{{-- resources/views/authors/index.blade.php --}}
@extends('layouts.app')
@section('title', __('authors_page_title'))

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

    {{-- Header --}}
    <div class="mb-8">
        <h1 class="font-display text-3xl font-bold text-ink-900">{{ __('authors_page_title') }}</h1>
        <p id="authors-count" class="text-ink-500 text-sm mt-1">{{ __('authors_count_found', ['count' => $authors->total()]) }}</p>
    </div>

    {{-- Authors area --}}
    <div class="flex-1" id="authors-container">
        {{-- Loading --}}
        <div id="authors-loading" class="hidden">
            <div class="flex items-center justify-center py-20">
                <svg class="animate-spin h-8 w-8 text-primary-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span class="ml-3 text-ink-500 text-sm">{{ __('searching') }}</span>
            </div>
        </div>

        {{-- Content --}}
        <div id="authors-content">
            @if($authors->isEmpty())
            <div class="bg-white rounded-2xl p-12 text-center border border-ink-100">
                <div class="text-5xl mb-3">✍️</div>
                <h3 class="font-semibold text-ink-700 mb-1">{{ __('authors_not_found') }}</h3>
                <p class="text-sm text-ink-400">{{ __('authors_try_again') }}</p>
            </div>
            @else
            <div id="authors-grid" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-6">
                @foreach($authors as $author)
                <a href="{{ route('books.index', ['author' => $author->id]) }}"
                   class="group block stagger-{{ ($loop->index % 5) + 1 }}">
                    <div class="bg-white rounded-2xl shadow-sm border border-ink-100 p-5 text-center hover-lift transition-all">
                        {{-- Photo --}}
                        <div class="w-20 h-20 mx-auto mb-3">
                            @if($author->photo)
                                <img src="{{ $author->photo_url }}" alt="{{ $author->name }}"
                                     class="w-full h-full rounded-full object-cover border-2 border-ink-100 group-hover:border-primary-300 transition-colors">
                            @else
                                <div class="w-full h-full rounded-full bg-gradient-to-br from-primary-200 to-primary-500 flex items-center justify-center text-white font-bold text-xl border-2 border-ink-100 group-hover:border-primary-300 transition-colors">
                                    {{ strtoupper(substr($author->name, 0, 1)) }}
                                </div>
                            @endif
                        </div>

                        {{-- Name --}}
                        <h3 class="font-semibold text-ink-800 text-sm group-hover:text-primary-600 transition-colors line-clamp-2 truncate w-[100px]">
                            {{ $author->name }}
                        </h3>

                        {{-- Bio --}}
                        <p class="text-xs text-ink-400 mt-1 line-clamp-2 h-[2rem]">{{ $author->bio ?? '-' }}</p>

                        {{-- Books Count --}}
                        <div class="mt-3 pt-3 border-t border-ink-100">
                            <span class="inline-flex items-center gap-1 text-xs font-medium text-primary-600">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                                </svg>
                                {{ $author->books_count }} {{ __('books_nav') }}
                            </span>
                        </div>
                    </div>
                </a>
                @endforeach
            </div>

            {{-- Pagination --}}
            <div id="authors-pagination" class="mt-8 flex items-center justify-center">
                @if ($authors->hasPages())
                @php
                    $current = $authors->currentPage();
                    $last = $authors->lastPage();
                    $start = max(1, min($current - 1, $last - 2));
                    $end = min($last, $start + 2);
                @endphp
                <div class="relative z-0 inline-flex shadow-sm rounded-xl overflow-hidden gap-1">
                    {{-- Previous --}}
                    @if ($authors->onFirstPage())
                    <span class="relative inline-flex items-center px-3 py-2 text-xs font-medium text-ink-400 bg-white border border-ink-200 cursor-default rounded-xl">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                    </span>
                    @else
                    <button type="button" data-page="{{ $current - 1 }}" class="relative inline-flex items-center px-3 py-2 text-xs font-medium text-ink-700 bg-white border border-ink-200 rounded-xl hover:bg-primary-50/10 hover:text-primary-600 hover:border-primary-200 transition-all">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                    </button>
                    @endif

                    {{-- Page numbers (sliding window of 3) --}}
                    @for ($page = $start; $page <= $end; $page++)
                        @if ($page == $current)
                        <span class="relative inline-flex items-center px-3.5 py-2 text-xs font-semibold text-white bg-gradient-to-br from-primary-500 to-primary-600 border border-primary-500 cursor-default rounded-xl shadow-sm">{{ $page }}</span>
                        @else
                        <button type="button" data-page="{{ $page }}" class="relative inline-flex items-center px-3.5 py-2 text-xs font-medium text-ink-700 bg-white border border-ink-200 rounded-xl hover:bg-primary-50/10 hover:text-primary-600 hover:border-primary-200 transition-all">{{ $page }}</button>
                        @endif
                    @endfor

                    {{-- Next --}}
                    @if ($authors->hasMorePages())
                    <button type="button" data-page="{{ $current + 1 }}" class="relative inline-flex items-center px-3 py-2 text-xs font-medium text-ink-700 bg-white border border-ink-200 rounded-xl hover:bg-primary-50/10 hover:text-primary-600 hover:border-primary-200 transition-all">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </button>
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
@endsection

@push('scripts')
<script>
(function() {
    'use strict';

    const fetchUrl = '{{ route('authors.fetch') }}';
    const container = document.getElementById('authors-container');
    const contentEl = document.getElementById('authors-content');
    const loadingEl = document.getElementById('authors-loading');
    const paginationEl = document.getElementById('authors-pagination');
    const countEl = document.getElementById('authors-count');

    let currentAbort = null;

    // ── helpers ──
    function buildUrl(page) {
        const params = new URLSearchParams();
        if (page && page > 1) params.set('page', page);
        return fetchUrl + '?' + params.toString();
    }

    function updateBrowserUrl(page) {
        const params = new URLSearchParams();
        if (page && page > 1) params.set('page', page);
        const newUrl = '{{ route('authors.index') }}' + (params.toString() ? '?' + params.toString() : '');
        window.history.pushState({ page: page || 1 }, '', newUrl);
    }

    function escapeHtml(text) {
        if (!text) return '';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    // ── rendering ──
    function renderAuthorCard(author, idx) {
        const initial = (author.name || '')[0]?.toUpperCase() || '?';
        const photoHtml = author.photo
            ? `<img src="${escapeHtml(author.photo_url)}" alt="${escapeHtml(author.name)}"
                   class="w-full h-full rounded-full object-cover border-2 border-ink-100 group-hover:border-primary-300 transition-colors">`
            : `<div class="w-full h-full rounded-full bg-gradient-to-br from-primary-200 to-primary-500 flex items-center justify-center text-white font-bold text-xl border-2 border-ink-100 group-hover:border-primary-300 transition-colors">${initial}</div>`;

        return `<a href="/books?author=${author.id}" class="group block stagger-${(idx % 5) + 1}">
            <div class="bg-white rounded-2xl shadow-sm border border-ink-100 p-5 text-center hover-lift transition-all">
                <div class="w-20 h-20 mx-auto mb-3">${photoHtml}</div>
                <h3 class="font-semibold text-ink-800 text-sm group-hover:text-primary-600 transition-colors line-clamp-2 truncate w-[100px] mx-auto">${escapeHtml(author.name)}</h3>
                <p class="text-xs text-ink-400 mt-1 line-clamp-2 h-[2rem]">${escapeHtml(author.bio || '-')}</p>
                <div class="mt-3 pt-3 border-t border-ink-100">
                    <span class="inline-flex items-center gap-1 text-xs font-medium text-primary-600">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                        </svg>
                        ${author.books_count} {{ __('books_nav') }}
                    </span>
                </div>
            </div>
        </a>`;
    }

    function renderGrid(authors) {
        if (!authors || authors.length === 0) {
            return `<div class="bg-white rounded-2xl p-12 text-center border border-ink-100">
                <div class="text-5xl mb-3">✍️</div>
                <h3 class="font-semibold text-ink-700 mb-1">{{ __('authors_not_found') }}</h3>
                <p class="text-sm text-ink-400">{{ __('authors_try_again') }}</p>
            </div>`;
        }
        return `<div id="authors-grid" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-6">
            ${authors.map((a, i) => renderAuthorCard(a, i)).join('')}
        </div>`;
    }

    function renderPagination(pagination) {
        if (!pagination || pagination.last_page <= 1) return '';

        const current = pagination.current_page;
        const last = pagination.last_page;
        let html = '<div class="relative z-0 inline-flex shadow-sm rounded-xl overflow-hidden gap-1">';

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
            if (p === current) {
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
        if (total <= 3) return Array.from({length: total}, (_, i) => i + 1);
        const start = Math.max(1, Math.min(current - 1, total - 2));
        return Array.from({length: 3}, (_, i) => start + i);
    }

    function updateCount(pagination) {
        if (!pagination || !pagination.total) {
            countEl.textContent = '{{ __('authors_count_found', ['count' => 0]) }}';
            return;
        }
        countEl.textContent = '{{ __('authors_count_found', ['count' => '___COUNT___']) }}'.replace('___COUNT___', pagination.total);
    }

    // ── fetch ──
    function fetchBooks(page) {
        if (currentAbort) currentAbort.abort();
        currentAbort = new AbortController();

        const url = buildUrl(page);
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
            const authors = data.data || [];
            const pagination = data.pagination;

            contentEl.innerHTML = renderGrid(authors);

            const pagWrapper = contentEl.querySelector('#authors-pagination') || document.createElement('div');
            if (!pagWrapper.id) {
                pagWrapper.id = 'authors-pagination';
                pagWrapper.className = 'mt-8 flex items-center justify-center';
                contentEl.appendChild(pagWrapper);
            }
            pagWrapper.innerHTML = renderPagination(pagination);

            updateCount(pagination);

            const actualPage = pagination ? pagination.current_page : (page || 1);
            updateBrowserUrl(actualPage);

            loadingEl.classList.add('hidden');
            contentEl.classList.remove('hidden');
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

    contentEl.addEventListener('click', function(e) {
        const btn = e.target.closest('[data-page]');
        if (!btn || btn.disabled || btn.closest('[disabled]')) return;
        e.preventDefault();
        const page = parseInt(btn.dataset.page);
        if (isNaN(page) || page < 1) return;
        fetchBooks(page);
    });

    window.addEventListener('popstate', function() {
        window.location.reload();
    });
})();
</script>
@endpush
