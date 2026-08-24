{{-- resources/views/vendor/pagination/tailwind.blade.php --}}
@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination Navigation" class="flex items-center justify-between">
        <div class="flex justify-between flex-1 sm:hidden">
            @if ($paginator->onFirstPage())
                <span class="relative inline-flex items-center px-4 py-2 text-sm font-medium text-ink-400 bg-white border border-ink-200 cursor-default rounded-xl">
                    {{ __('pagination_previous') }}
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="relative inline-flex items-center px-4 py-2 text-sm font-medium text-ink-700 bg-white border border-ink-200 rounded-xl hover:bg-ink-50 transition-colors">
                    {{ __('pagination_previous') }}
                </a>
            @endif

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="relative inline-flex items-center px-4 py-2 ml-3 text-sm font-medium text-ink-700 bg-white border border-ink-200 rounded-xl hover:bg-ink-50 transition-colors">
                    {{ __('pagination_next') }}
                </a>
            @else
                <span class="relative inline-flex items-center px-4 py-2 ml-3 text-sm font-medium text-ink-400 bg-white border border-ink-200 cursor-default rounded-xl">
                    {{ __('pagination_next') }}
                </span>
            @endif
        </div>

        <div class="hidden sm:flex-1 sm:flex sm:items-center sm:justify-between">
            <div>
                <p class="text-xs text-ink-500">
                    {{ __('pagination_showing') }}
                    <span class="font-medium text-ink-700">{{ $paginator->firstItem() }}</span>
                    –
                    <span class="font-medium text-ink-700">{{ $paginator->lastItem() }}</span>
                    {{ __('pagination_of') }}
                    <span class="font-medium text-ink-700">{{ $paginator->total() }}</span>
                    {{ __('pagination_entries') }}
                </p>
            </div>

            <div>
                <span class="relative z-0 inline-flex shadow-sm rounded-xl overflow-hidden gap-1">
                    {{-- Previous Page Link --}}
                    @if ($paginator->onFirstPage())
                        <span class="relative inline-flex items-center px-3 py-2 text-xs font-medium text-ink-400 bg-white border border-ink-200 cursor-default rounded-xl">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                        </span>
                    @else
                        <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="relative inline-flex items-center px-3 py-2 text-xs font-medium text-ink-700 bg-white border border-ink-200 rounded-xl hover:bg-primary-50/10 hover:text-primary-600 hover:border-primary-200 transition-all">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                        </a>
                    @endif

                    {{-- Pagination Elements --}}
                    @foreach ($elements as $element)
                        @if (is_string($element))
                            <span class="relative inline-flex items-center px-3 py-2 text-xs font-medium text-ink-500 bg-white border border-ink-200 cursor-default rounded-xl">
                                {{ $element }}
                            </span>
                        @endif

                        @if (is_array($element))
                            @foreach ($element as $page => $url)
                                @if ($page == $paginator->currentPage())
                                    <span class="relative inline-flex items-center px-3.5 py-2 text-xs font-semibold text-white bg-gradient-to-br from-primary-500 to-primary-600 border border-primary-500 cursor-default rounded-xl shadow-sm">
                                        {{ $page }}
                                    </span>
                                @else
                                    <a href="{{ $url }}" class="relative inline-flex items-center px-3.5 py-2 text-xs font-medium text-ink-700 bg-white border border-ink-200 rounded-xl hover:bg-primary-50/10 hover:text-primary-600 hover:border-primary-200 transition-all">
                                        {{ $page }}
                                    </a>
                                @endif
                            @endforeach
                        @endif
                    @endforeach

                    {{-- Next Page Link --}}
                    @if ($paginator->hasMorePages())
                        <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="relative inline-flex items-center px-3 py-2 text-xs font-medium text-ink-700 bg-white border border-ink-200 rounded-xl hover:bg-primary-50/10 hover:text-primary-600 hover:border-primary-200 transition-all">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        </a>
                    @else
                        <span class="relative inline-flex items-center px-3 py-2 text-xs font-medium text-ink-400 bg-white border border-ink-200 cursor-default rounded-xl">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        </span>
                    @endif
                </span>
            </div>
        </div>
    </nav>
@endif
