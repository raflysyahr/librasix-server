{{-- resources/views/categories/index.blade.php --}}
@extends('layouts.app')
@section('title', __('categories_page_title'))

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

    {{-- Header --}}
    <div class="mb-8">
        <h1 class="font-display text-3xl font-bold text-ink-900">{{ __('categories_page_title') }}</h1>
        <p id="categories-count" class="text-ink-500 text-sm mt-1">{{ __('categories_count_found', ['count' => $categories->total()]) }}</p>
    </div>

    {{-- Categories area --}}
    <div class="flex-1" id="categories-container">
        {{-- Loading --}}
        <div id="categories-loading" class="hidden">
            <div class="flex items-center justify-center py-20">
                <svg class="animate-spin h-8 w-8 text-primary-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span class="ml-3 text-ink-500 text-sm">{{ __('searching') }}</span>
            </div>
        </div>

        {{-- Content --}}
        <div id="categories-content">
            @if($categories->isEmpty())
            <div class="bg-white rounded-2xl p-12 text-center border border-ink-100">
                <div class="text-5xl mb-3">📂</div>
                <h3 class="font-semibold text-ink-700 mb-1">{{ __('categories_not_found') }}</h3>
                <p class="text-sm text-ink-400">{{ __('categories_try_again') }}</p>
            </div>
            @else
            <div id="categories-grid" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-5">
                @foreach($categories as $cat)
                <a href="{{ route('categories.show', $cat->slug) }}"
                   class="group block stagger-{{ ($loop->index % 5) + 1 }}">
                    <div class="bg-white rounded-2xl shadow-sm border border-ink-100 p-5 hover-lift transition-all">
                        {{-- Color Circle --}}
                        <div class="w-14 h-14 rounded-xl flex items-center justify-center mb-4"
                             style="background-color: {{ $cat->color }}20;">
                            <div class="w-8 h-8 rounded-lg" style="background-color: {{ $cat->color }}"></div>
                        </div>

                        {{-- Name --}}
                        <h3 class="font-semibold text-ink-800 text-sm group-hover:text-primary-600 transition-colors line-clamp-2 h-[2.4rem]">
                            {{ $cat->name }}
                        </h3>

                        {{-- Description --}}
                        <p class="text-xs text-ink-400 mt-1 line-clamp-2 h-[2rem] w-[100px]">{{ $cat->description ?? '-' }}</p>

                        {{-- Books Count --}}
                        <div class="mt-3 pt-3 border-t border-ink-100">
                            <span class="inline-flex items-center gap-1 text-xs font-medium text-primary-600">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                                </svg>
                                {{ __('categories_books_count', ['count' => $cat->books_count]) }}
                            </span>
                        </div>
                    </div>
                </a>
                @endforeach
            </div>

            {{-- Pagination --}}
            <div id="categories-pagination" class="mt-8 flex items-center justify-center">
                @if ($categories->hasPages())
                @php
                    $current = $categories->currentPage();
                    $last = $categories->lastPage();
                    $start = max(1, min($current - 1, $last - 2));
                    $end = min($last, $start + 2);
                @endphp
                <div class="relative z-0 inline-flex shadow-sm rounded-xl overflow-hidden gap-1">
                    {{-- Previous --}}
                    @if ($categories->onFirstPage())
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
                    @if ($categories->hasMorePages())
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

    const fetchUrl = '{{ route('categories.fetch') }}';
    const container = document.getElementById('categories-container');
    const contentEl = document.getElementById('categories-content');
    const loadingEl = document.getElementById('categories-loading');
    const countEl = document.getElementById('categories-count');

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
        const newUrl = '{{ route('categories.index') }}' + (params.toString() ? '?' + params.toString() : '');
        window.history.pushState({ page: page || 1 }, '', newUrl);
    }

    function escapeHtml(text) {
        if (!text) return '';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    // ── rendering ──
    function renderCategoryCard(cat, idx) {
        return `<a href="/categories/${escapeHtml(cat.slug)}" class="group block stagger-${(idx % 5) + 1}">
            <div class="bg-white rounded-2xl shadow-sm border border-ink-100 p-5 hover-lift transition-all">
                <div class="w-14 h-14 rounded-xl flex items-center justify-center mb-4" style="background-color: ${cat.color}20;">
                    <div class="w-8 h-8 rounded-lg" style="background-color: ${cat.color}"></div>
                </div>
                <h3 class="font-semibold text-ink-800 text-sm group-hover:text-primary-600 transition-colors line-clamp-2 h-[2.4rem]">${escapeHtml(cat.name)}</h3>
                <p class="text-xs text-ink-400 mt-1 line-clamp-2 h-[2rem] w-[100px]">${escapeHtml(cat.description || '-')}</p>
                <div class="mt-3 pt-3 border-t border-ink-100">
                    <span class="inline-flex items-center gap-1 text-xs font-medium text-primary-600">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                        </svg>
                        ${'{{ __('categories_books_count', ['count' => '___BOOKS___']) }}'.replace('___BOOKS___', cat.books_count)}
                    </span>
                </div>
            </div>
        </a>`;
    }

    function renderGrid(categories) {
        if (!categories || categories.length === 0) {
            return `<div class="bg-white rounded-2xl p-12 text-center border border-ink-100">
                <div class="text-5xl mb-3">📂</div>
                <h3 class="font-semibold text-ink-700 mb-1">{{ __('categories_not_found') }}</h3>
                <p class="text-sm text-ink-400">{{ __('categories_try_again') }}</p>
            </div>`;
        }
        return `<div id="categories-grid" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-5">
            ${categories.map((c, i) => renderCategoryCard(c, i)).join('')}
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
            countEl.textContent = '{{ __('categories_count_found', ['count' => 0]) }}';
            return;
        }
        countEl.textContent = '{{ __('categories_count_found', ['count' => '___COUNT___']) }}'.replace('___COUNT___', pagination.total);
    }

    // ── fetch ──
    function fetchCategories(page) {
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
            const categories = data.data || [];
            const pagination = data.pagination;

            contentEl.innerHTML = renderGrid(categories);

            const pagWrapper = contentEl.querySelector('#categories-pagination') || document.createElement('div');
            if (!pagWrapper.id) {
                pagWrapper.id = 'categories-pagination';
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
        fetchCategories(page);
    });

    window.addEventListener('popstate', function() {
        window.location.reload();
    });
})();
</script>
@endpush
