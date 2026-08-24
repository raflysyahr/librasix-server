{{-- resources/views/admin/reviews/index.blade.php --}}
@extends('layouts.app')
@section('title', __('manage_reviews'))

@section('content')
<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8" x-data="{ showModal: false, deleteUrl: '', reviewUser: '', reviewBook: '' }">

    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="font-display text-2xl font-bold text-ink-900">{{ __('manage_reviews') }}</h1>
            <p class="text-ink-500 text-sm mt-0.5">{{ __('total_reviews', ['count' => $totalReviews]) }}</p>
        </div>
    </div>

    {{-- Search + Filter --}}
    <form method="GET" class="mb-6">
        <input type="hidden" name="filter" id="filterInput" value="{{ request('filter', 'all') }}">
        <div class="flex flex-col sm:flex-row gap-4">
            <div class="relative flex-1 max-w-sm">
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-ink-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="{{ __('search_book_user') }}"
                    class="w-full pl-9 pr-4 py-2.5 rounded-xl border border-ink-200 focus:border-primary-400 focus:ring-2 focus:ring-primary-100 outline-none text-sm bg-white">
            </div>

            <div class="grid grid-cols-3 text-center rounded-xl border border-ink-200 overflow-hidden bg-white">
                <button type="button" data-filter="all" onclick="setFilter('all')"
                    class="px-4 py-2.5 text-sm font-medium transition-colors {{ request('filter', 'all') === 'all' ? 'bg-primary-500 text-white' : 'text-ink-600 hover:bg-ink-50' }}">
                    {{ __('all') }}
                </button>
                <button type="button" data-filter="normal" onclick="setFilter('normal')"
                    class="px-4 py-2.5 text-sm font-medium transition-colors border-l border-ink-200 {{ request('filter') === 'normal' ? 'bg-emerald-500 text-white' : 'text-ink-600 hover:bg-ink-50' }}">
                    {{ __('normal') }}
                </button>
                <button type="button" data-filter="flagged" onclick="setFilter('flagged')"
                    class="px-4 py-2.5 text-sm font-medium transition-colors border-l border-ink-200 {{ request('filter') === 'flagged' ? 'bg-amber-500 text-white' : 'text-ink-600 hover:bg-ink-50' }}">
                    {{ __('flagged') }}
                </button>
            </div>


        </div>
    </form>

    <div id="reviews-container" class="bg-white rounded-2xl shadow-sm border border-ink-100 overflow-hidden">
        @if($reviews->isNotEmpty())
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-ink-50 text-left">
                        <th class="px-5 py-3 text-xs font-semibold text-ink-500 uppercase">{{ __('th_member') }}</th>
                        <th class="px-5 py-3 text-xs font-semibold text-ink-500 uppercase">{{ __('th_book') }}</th>
                        <th class="px-5 py-3 text-xs font-semibold text-ink-500 uppercase">{{ __('th_rating') }}</th>
                        <th class="px-5 py-3 text-xs font-semibold text-ink-500 uppercase">{{ __('th_review') }}</th>
                        <th class="px-5 py-3 text-xs font-semibold text-ink-500 uppercase">{{ __('th_date') }}</th>
                        <th class="px-5 py-3 text-xs font-semibold text-ink-500 uppercase">{{ __('th_action') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-ink-100">
                    @foreach($reviews as $review)
                    <tr class="hover:bg-ink-50/30 transition-colors">
                        <td class="px-5 py-3.5">
                            <div class="flex items-center gap-2">
                                <img src="{{ $review->user->avatar_url }}" alt="{{ $review->user->name }}"
                                    class="w-8 h-8 rounded-full object-cover">
                                <div>
                                    <p class="font-medium text-ink-800 text-xs">{{ $review->user->name }}</p>
                                    <p class="text-ink-400 text-xs">{{ '@'.$review->user->username }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-5 py-3.5">
                            <p class="font-medium text-ink-800 text-xs">{{ $review->book->title }}</p>
                            <p class="text-ink-400 text-xs">{{ $review->book->author->name }}</p>
                        </td>
                        <td class="px-5 py-3.5">
                            <div class="text-yellow-400 text-sm">
                                @for($i = 1; $i <= 5; $i++)
                                    <span>{{ $i <= $review->rating ? '★' : '☆' }}</span>
                                @endfor
                            </div>
                        </td>
                        <td class="px-5 py-3.5">
                            @if($review->is_flagged)
                                <div class="inline-flex items-center gap-1 px-2 py-1 bg-amber-100 border border-amber-300 rounded-lg text-xs font-medium text-amber-700 mb-1">
                                    {{ __('flagged_badge') }}
                                </div>
                            @endif
                            @if($review->review)
                                <p class="text-ink-600 text-xs max-w-xs truncate">{{ $review->review }}</p>
                            @else
                                <span class="text-ink-400 text-xs">—</span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5">
                            <p class="text-ink-500 text-xs">{{ $review->created_at->format('d M Y') }}</p>
                        </td>
                        <td class="px-5 py-3.5">
                            <button type="button" @click="showModal = true; deleteUrl = '{{ route('admin.reviews.destroy', $review) }}'; reviewUser = '{{ addslashes($review->user->name) }}'; reviewBook = '{{ addslashes($review->book->title) }}'" class="px-3 py-1.5 bg-red-100 text-red-700 text-xs font-medium rounded-lg hover:bg-red-200 transition-colors">
                                {{ __('delete') }}
                            </button>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="px-5 py-3 border-t border-ink-100">
            {{ $reviews->links() }}
        </div>
        @else
        <div class="p-8 text-center">
            <div class="text-5xl mb-3">📭</div>
            <h3 class="font-semibold text-ink-700 mb-1">{{ __('no_reviews') }}</h3>
            <p class="text-sm text-ink-400">{{ __('no_reviews_desc') }}</p>
        </div>
        @endif
    </div>

    {{-- Modal Hapus Review --}}
    <div x-show="showModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center" role="dialog">
        <div x-show="showModal" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" class="absolute inset-0 bg-ink-900/50 backdrop-blur-sm" @click="showModal = false"></div>

        <div x-show="showModal" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100" x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95" class="relative bg-white rounded-2xl shadow-xl max-w-sm w-full mx-4 p-5">
            <div class="text-center">
                <div class="w-12 h-12 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-3">
                    <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                </div>
                <h3 class="font-display text-lg font-bold text-ink-900 mb-2">{{ __('delete_review') }}</h3>
                <p class="text-sm text-ink-600 mb-4">{!! __('confirm_delete_review', ['user' => '<span class="font-semibold text-ink-800" x-text="reviewUser"></span>', 'book' => '<span class="font-semibold text-ink-800" x-text="reviewBook"></span>']) !!}</p>
                <div class="flex gap-3">
                    <button type="button" @click="showModal = false" class="flex-1 px-4 py-2 border border-ink-300 text-ink-700 font-medium rounded-xl hover:bg-ink-50 transition-colors">
                        {{ __('cancel') }}
                    </button>
                    <form :action="deleteUrl" method="POST" class="flex-1">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="w-full px-4 py-2 bg-red-500 hover:bg-red-600 text-white font-medium rounded-xl transition-colors">
                            {{ __('yes_delete') }}
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<script>

function setFilter(value) {
    const url = new URL(window.location.href);
    url.searchParams.set('filter', value);
    history.pushState({}, '', url.toString());
    updateTabStyles(value);

    fetch(url.toString(), { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(res => res.text())
        .then(html => {
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');
            document.getElementById('reviews-container').innerHTML =
                doc.getElementById('reviews-container').innerHTML;
        });
}

function updateTabStyles(active) {
    const config = {
        all:     { bg: 'bg-primary-500' },
        normal:  { bg: 'bg-emerald-500' },
        flagged: { bg: 'bg-amber-500'   },
    };

    document.querySelectorAll('[data-filter]').forEach(btn => {
        const filter = btn.dataset.filter;

        // Hapus semua kemungkinan warna aktif
        btn.classList.remove('bg-primary-500', 'bg-emerald-500', 'bg-amber-500', 'text-white');
        // Hapus state inactive (kalau ada)
        btn.classList.remove('text-ink-600');
        // Tambah kembali base inactive
        btn.classList.add('text-ink-600');

        if (filter === active) {
            btn.classList.remove('text-ink-600', 'hover:bg-ink-50');
            btn.classList.add(config[filter].bg, 'text-white');
        } else {
            btn.classList.add('hover:bg-ink-50');
        }
    });
}


</script>
@endsection

