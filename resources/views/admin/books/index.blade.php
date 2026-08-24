{{-- resources/views/admin/books/index.blade.php --}}
@extends('layouts.app')
@section('title', __('book_management'))

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    {{-- Header --}}
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="font-display text-2xl font-bold text-ink-900">{{ __('book_management') }}</h1>
            <p class="text-ink-500 text-sm mt-0.5">
                <span class="inline-flex items-center gap-1">
                    <span class="w-2 h-2 bg-emerald-400 rounded-full"></span>
                    {{ __('count_available', ['count' => \App\Modules\Catalog\Models\Book::where('available_stock', '>', 0)->count()]) }}
                </span>
                <span class="mx-2 text-ink-300">|</span>
                {{ __('count_total_books', ['count' => \App\Modules\Catalog\Models\Book::count()]) }}
                <span class="mx-2 text-ink-300">|</span>
                <span class="inline-flex items-center gap-1">
                    <svg class="w-3 h-3 text-amber-400" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                    {{ __('count_featured', ['count' => \App\Modules\Catalog\Models\Book::where('is_featured', true)->count()]) }}
                </span>
            </p>
        </div>
        <a href="{{ route('admin.books.create') }}" class="flex items-center gap-2 px-5 py-2.5 bg-gradient-to-r from-primary-500 to-primary-700 text-white text-sm font-semibold rounded-xl hover:shadow-lg hover:shadow-primary-200 transition-all hover:-translate-y-0.5">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            {{ __('add_book') }}
        </a>
    </div>

    {{-- Filters --}}
    <form method="GET" class="mb-6">
        <div class="flex flex-wrap items-center gap-3">
            <div class="relative flex-1 min-w-[200px] max-w-md">
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-ink-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <input type="text" id="liveSearchInput" name="search" value="{{ request('search') }}" placeholder="{{ __('search_title_isbn_author') }}"
                    class="w-full pl-9 pr-4 py-2.5 rounded-xl border border-ink-200 focus:border-primary-400 focus:ring-2 focus:ring-primary-100 outline-none text-sm bg-white">
            </div>

            <select name="category" class="px-3 py-2.5 rounded-xl border border-ink-200 focus:border-primary-400 outline-none text-sm bg-white min-w-[140px]">
                <option value="">{{ __('all_categories') }}</option>
                @foreach(\App\Modules\Catalog\Models\Category::all() as $cat)
                    <option value="{{ $cat->id }}" {{ request('category') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                @endforeach
            </select>

            <select name="status" class="px-3 py-2.5 rounded-xl border border-ink-200 focus:border-primary-400 outline-none text-sm bg-white min-w-[120px]">
                <option value="">{{ __('all_statuses') }}</option>
                <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>{{ __('status_active') }}</option>
                <option value="inactive" {{ request('status') == 'inactive' ? 'selected' : '' }}>{{ __('inactive') }}</option>
            </select>

            <label class="flex items-center gap-2 px-3 py-2.5 bg-amber-50 border border-amber-200 rounded-xl cursor-pointer hover:bg-amber-100 transition-colors">
                <input type="checkbox" name="featured" value="1" {{ request('featured') ? 'checked' : '' }} class="w-4 h-4 rounded text-amber-500 focus:ring-amber-400">
                <span class="text-sm font-medium text-amber-700 flex items-center gap-1">
                    <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                    {{ __('featured') }}
                </span>
            </label>

            @if(request()->has('search') || request()->has('category') || request()->has('status') || request()->has('featured'))
                <a href="{{ route('admin.books.index') }}" class="px-3 py-2.5 bg-red-50 border border-red-200 rounded-xl text-sm font-medium text-red-600 hover:bg-red-100 transition-colors flex items-center gap-1">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    {{ __('reset') }}
                </a>
            @endif
        </div>
    </form>

    {{-- Books Table --}}
    <div class="bg-white rounded-2xl shadow-sm border border-ink-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-ink-50 text-left">
                        <th class="px-4 py-3 text-xs font-semibold text-ink-500 uppercase tracking-wider">{{ __('th_book') }}</th>
                        <th class="px-4 py-3 text-xs font-semibold text-ink-500 uppercase tracking-wider">{{ __('th_publisher') }}</th>
                        <th class="px-4 py-3 text-xs font-semibold text-ink-500 uppercase tracking-wider">{{ __('th_category') }}</th>
                        <th class="px-4 py-3 text-xs font-semibold text-ink-500 uppercase tracking-wider">{{ __('th_year') }}</th>
                        <th class="px-4 py-3 text-xs font-semibold text-ink-500 uppercase tracking-wider text-center">{{ __('th_stock') }}</th>
                        <th class="px-4 py-3 text-xs font-semibold text-ink-500 uppercase tracking-wider text-center">{{ __('th_risk') }}</th>
                        <th class="px-4 py-3 text-xs font-semibold text-ink-500 uppercase tracking-wider text-center">{{ __('th_label') }}</th>
                        <th class="px-4 py-3 text-xs font-semibold text-ink-500 uppercase tracking-wider text-center">{{ __('th_action') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-ink-50/10" id="booksTableBody">
                    {{-- Rows will be rendered by JavaScript --}}
                    @php
                        $cachedBooks = \App\Modules\Catalog\Models\Book::with(['author','publisher','category'])
                            ->orderBy('created_at', 'desc')
                            ->take(200)
                            ->get();
                        $allBooksJson = $cachedBooks->map(fn($book) => [
                            'id' => $book->id,
                            'title' => $book->title,
                            'author_name' => $book->author?->name,
                            'publisher_name' => $book->publisher?->name,
                            'category_id' => $book->category_id,
                            'category_name' => $book->category?->name,
                            'publish_year' => $book->publish_year,
                            'available_stock' => $book->available_stock,
                            'stock' => $book->stock,
                            'risk_level' => $book->risk_level,
                            'risk_label' => $book->risk_label,
                            'is_featured' => $book->is_featured,
                            'is_active' => $book->is_active,
                            'cover_url' => $book->cover_url,
                            'isbn' => $book->isbn,
                            'edit_url' => route('admin.books.edit', $book),
                            'destroy_url' => route('admin.books.destroy', $book),
                        ])->toArray();
                        $totalBooks = \App\Modules\Catalog\Models\Book::count();
                    @endphp
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-ink-100 flex items-center justify-between">
            <p class="text-xs text-ink-500" id="booksCountInfo"></p>
            <div id="paginationButtons" class="flex items-center gap-1"></div>
        </div>
    </div>
</div>

<script>
(function() {
    const allBooks = @json($allBooksJson);
    const totalBooks = {{ $totalBooks }};
    const perPage = 6;
    let currentPage = 1;
    let filteredBooks = [...allBooks];
    let serverFallbackMode = false;
    let fallbackCooldown = false;
    let debounceTimer = null;
    let currentQuery = '';
    let currentFilters = {
        category: document.querySelector('select[name="category"]').value,
        status: document.querySelector('select[name="status"]').value,
        featured: document.querySelector('input[name="featured"]').checked ? '1' : ''
    };

    const input = document.getElementById('liveSearchInput');
    const tbody = document.getElementById('booksTableBody');
    const countInfo = document.getElementById('booksCountInfo');
    const paginationContainer = document.getElementById('paginationButtons');

    input.addEventListener('input', function() {
        clearTimeout(debounceTimer);
        const query = this.value.trim();
        if (query === currentQuery) return;
        currentQuery = query;

        showLoading();
        debounceTimer = setTimeout(() => applyFilters(query), 300);
    });

    document.querySelector('select[name="category"]').addEventListener('change', function() {
        currentFilters.category = this.value;
        showLoading();
        applyFilters(input.value.trim());
    });
    document.querySelector('select[name="status"]').addEventListener('change', function() {
        currentFilters.status = this.value;
        showLoading();
        applyFilters(input.value.trim());
    });
    document.querySelector('input[name="featured"]').addEventListener('change', function() {
        currentFilters.featured = this.checked ? '1' : '';
        showLoading();
        applyFilters(input.value.trim());
    });

    function applyFilters(query) {
        const search = query.toLowerCase();
        filteredBooks = allBooks.filter(book => {
            if (search) {
                const matchTitle = book.title.toLowerCase().includes(search);
                const matchIsbn = book.isbn && book.isbn.toLowerCase().includes(search);
                const matchAuthor = book.author_name && book.author_name.toLowerCase().includes(search);
                if (!matchTitle && !matchIsbn && !matchAuthor) return false;
            }
            if (currentFilters.category && book.category_id != currentFilters.category) return false;
            if (currentFilters.status === 'active' && !book.is_active) return false;
            if (currentFilters.status === 'inactive' && book.is_active) return false;
            if (currentFilters.featured && !book.is_featured) return false;
            return true;
        });

        if (filteredBooks.length === 0 && query.length >= 3 && !fallbackCooldown) {
            fallbackCooldown = true;
            fetchSearchResults(query);
            serverFallbackMode = true;
            setTimeout(() => { fallbackCooldown = false; }, 3000);
        } else {
            serverFallbackMode = false;
            currentPage = 1;
            renderBooks();
            renderPagination();
        }
    }

    function fetchSearchResults(query) {
        const params = new URLSearchParams();
        if (query) params.set('search', query);
        if (currentFilters.category) params.set('category', currentFilters.category);
        if (currentFilters.status) params.set('status', currentFilters.status);
        if (currentFilters.featured) params.set('featured', currentFilters.featured);

        fetch(`{{ route('admin.books.search') }}?${params}`)
            .then(res => res.json())
            .then(data => {
                filteredBooks = data.books;
                currentPage = 1;
                renderBooks();
                renderPagination();
            })
            .catch(() => showEmpty());
    }

    function renderBooks() {
        const start = (currentPage - 1) * perPage;
        const end = start + perPage;
        const pageBooks = filteredBooks.slice(start, end);

        if (pageBooks.length === 0) { showEmpty(); return; }

        tbody.innerHTML = pageBooks.map(book => `
            <tr class="hover:bg-ink-50/10 transition-colors">
                <td class="px-4 py-3">
                    <div class="flex items-center gap-3">
                        <img src="${book.cover_url}" alt="${escapeHtml(book.title)}" class="w-10 h-14 object-cover rounded-lg shadow-sm flex-shrink-0"
                            onerror="this.src='https://placeholder.co/40x56/e07710/fff?text=📚'">
                        <div class="min-w-0">
                            <p class="font-medium text-ink-800 text-xs line-clamp-2 hover:text-primary-600 cursor-pointer">${escapeHtml(book.title)}</p>
                            <p class="text-ink-400 text-xs truncate">${escapeHtml(book.author_name || '')}</p>
                            ${book.isbn ? `<p class="text-ink-300 text-[10px] truncate font-mono">{{ __('th_book') }}: <code onclick="navigator.clipboard.writeText(this.innerText);">${escapeHtml(book.isbn)}</code></p>` : ''}
                        </div>
                    </div>
                </td>
                <td class="px-4 py-3 text-xs text-ink-600">${escapeHtml(book.publisher_name || '')}</td>
                <td class="px-4 py-3">
                    <span class="px-2 py-1 rounded-lg text-xs font-medium bg-ink-100 text-ink-700 truncate">
                        ${escapeHtml(book.category_name || '-')}
                    </span>
                </td>
                <td class="px-4 py-3 text-xs text-ink-500">${book.publish_year}</td>
                <td class="px-4 py-3 text-center">
                    <div class="flex items-center truncate">
                        <span class="text-xs font-bold ${book.available_stock > 0 ? 'text-emerald-600' : 'text-red-600'}">
                            ${book.available_stock}
                        </span>
                        <span class="text-xs text-ink-300">/ ${book.stock}</span>
                    </div>
                </td>
                <td class="px-4 py-3 text-center">
                    <span class="px-2 py-1 truncate rounded-lg text-xs font-medium
                        ${book.risk_level === 'high' ? 'bg-red-100 text-red-700 border border-red-300' : ''}
                        ${book.risk_level === 'medium' ? 'bg-orange-100 text-orange-700 border border-orange-300' : ''}
                        ${book.risk_level === 'low' ? 'bg-green-100 text-green-700 border border-green-300' : ''}">
                        ⛑️ ${escapeHtml(book.risk_label || '')}
                    </span>
                </td>
                <td class="px-4 py-3">
                    <div class="flex items-center justify-center gap-1.5 flex-wrap">
                        ${book.is_featured ? `
                            <span class="px-2 py-0.5 bg-amber-100 text-amber-700 text-xs rounded-full font-medium flex items-center gap-0.5" title="{{ __('featured_book') }}">
                                <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                    {{ __('featured') }}
                            </span>` : ''}
                        ${!book.is_active ? `<span class="px-2 py-0.5 bg-ink-100 text-ink-500 text-xs rounded-full font-medium">{{ __('inactive') }}</span>` : ''}
                        ${book.available_stock == 0 ? `<span class="px-2 py-0.5 bg-red-100 text-red-600 text-xs rounded-full font-medium truncate">{{ __('out_of_stock') }}</span>` : ''}
                    </div>
                </td>
                <td class="px-4 py-3">
                    <div class="flex items-center justify-center gap-1">
                        <a href="${book.edit_url}" class="p-1.5 rounded-lg bg-blue-50 text-blue-600 hover:bg-blue-100 transition-colors" title="{{ __('edit') }}">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        </a>
                        <form method="POST" action="${book.destroy_url}" onsubmit="return confirm('{{ __('books_delete_confirm', ['title' => '']) }}'.replace(':title', escapeHtml(book.title)))">
                            @csrf @method('DELETE')
                            <button type="submit" class="p-1.5 rounded-lg bg-red-50 text-red-600 hover:bg-red-100 transition-colors" title="{{ __('delete') }}">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            </button>
                        </form>
                    </div>
                </td>
            </tr>
        `).join('');

        const from = start + 1;
        const to = Math.min(end, filteredBooks.length);
        const suffix = serverFallbackMode ? '{{ __('server_search_results') }}' : '';
        countInfo.textContent = '{{ __('showing_books', ['from' => '___FROM___', 'to' => '___TO___', 'count' => '___COUNT___']) }}'
            .replace('___FROM___', from)
            .replace('___TO___', to)
            .replace('___COUNT___', filteredBooks.length) + suffix;
    }

    function renderPagination() {
        const totalPages = Math.ceil(filteredBooks.length / perPage);
        paginationContainer.innerHTML = '';
        if (totalPages <= 1) return;

        const fragment = document.createDocumentFragment();

        const prevBtn = document.createElement('button');
        prevBtn.textContent = '\u00AB';
        prevBtn.className = 'px-2.5 py-1.5 text-sm rounded-lg border border-ink-200 text-ink-500 hover:bg-ink-50/10 transition-colors' + (currentPage === 1 ? ' opacity-40 cursor-not-allowed' : '');
        prevBtn.disabled = currentPage === 1;
        prevBtn.addEventListener('click', () => goToPage(currentPage - 1));
        fragment.appendChild(prevBtn);

        const pages = getPageRange(currentPage, totalPages);
        pages.forEach(p => {
            if (p === '...') {
                const dots = document.createElement('span');
                dots.textContent = '...';
                dots.className = 'px-1 text-sm text-ink-400';
                fragment.appendChild(dots);
            } else {
                const btn = document.createElement('button');
                btn.textContent = p ;
                btn.className = 'px-2.5 py-1.5 text-sm rounded-lg border transition-colors' + (p === currentPage ? ' bg-primary-50/10 text-ink-500 border-primary-500' : ' border-ink-200 text-ink-600 hover:bg-ink-50/10');
                btn.addEventListener('click', () => goToPage(p));
                fragment.appendChild(btn);
            }
        });

        const nextBtn = document.createElement('button');
        nextBtn.textContent = '\u00BB';
        nextBtn.className = 'px-2.5 py-1.5 text-sm rounded-lg border border-ink-200 text-ink-500 hover:bg-ink-50/0 transition-colors' + (currentPage === totalPages ? ' opacity-40 cursor-not-allowed' : '');
        nextBtn.disabled = currentPage === totalPages;
        nextBtn.addEventListener('click', () => goToPage(currentPage + 1));
        fragment.appendChild(nextBtn);

        paginationContainer.appendChild(fragment);
    }

    function getPageRange(current, total) {
 //       if (total <= 7) return Array.from({length: total}, (_, i) => i + 1);
//        if (current <= 3) return [1, 2, 3, 4, '...', total];
//        if (current >= total - 2) return [1, '...', total - 3, total - 2, total - 1, total];
//        return [1, '...', current - 1, current, current + 1, '...', total];
    if (total <= 3) return Array.from({length: total}, (_, i) => i + 1);
         let start = current;
         let end = Math.min(total, start + 2);
         if (end - start < 2) {
             start = Math.max(1, end - 2);
         }
         return Array.from({length: end - start + 1}, (_, i) => start + i);
    }

    function goToPage(page) {
        currentPage = page;
        renderBooks();
        renderPagination();
        document.querySelector('.bg-white.rounded-2xl').scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    function showLoading() {
        tbody.innerHTML = '<tr><td colspan="8" class="px-4 py-12 text-center text-ink-400"><div class="flex items-center justify-center gap-2"><svg class="animate-spin h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>{{ __('searching') }}</div></td></tr>';
        paginationContainer.innerHTML = '';
        countInfo.textContent = '';
    }

    function showEmpty() {
        tbody.innerHTML = `
            <tr>
                <td colspan="8" class="px-4 py-12 text-center">
                    <svg class="w-12 h-12 text-ink-200 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                    </svg>
                    <p class="text-ink-400 text-sm font-medium">{{ __('books_not_found') }}</p>
                </td>
            </tr>`;
        paginationContainer.innerHTML = '';
        countInfo.textContent = '{{ __('books_not_found') }}';
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    renderBooks();
    renderPagination();
})();
</script>

@endsection
