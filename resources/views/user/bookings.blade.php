{{-- resources/views/user/bookings.blade.php --}}
@extends('layouts.app')
@section('title', __('bookings_page_title'))

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

    {{-- Header --}}
    <div class="mb-8">
        <h1 class="font-display text-3xl font-bold text-ink-900">{{ __('bookings_page_title') }}</h1>
        <p class="text-ink-500 text-sm mt-1">{{ __('bookings_description') }}</p>
    </div>

    @if($bookings->isEmpty())
        <div class="bg-white rounded-2xl p-12 shadow-sm border border-ink-100 text-center">
            <div class="text-6xl mb-4">📅</div>
            <h3 class="font-semibold text-ink-700 text-lg mb-2">{{ __('bookings_empty') }}</h3>
            <p class="text-ink-500 text-sm mb-6">{{ __('bookings_empty_desc') }}</p>
            <a href="{{ route('books.index') }}" class="inline-block px-6 py-3 bg-gradient-to-r from-primary-500 to-primary-700 text-white font-semibold rounded-xl hover:shadow-lg hover:shadow-primary-200 transition-all text-sm">
                {{ __('bookings_view_collection') }}
            </a>
        </div>
    @else
        <div class="space-y-4">
            @foreach($bookings as $booking)
                <div class="bg-white rounded-2xl p-4 sm:p-5 shadow-sm border border-ink-100">
                    <div class="flex items-start gap-3 sm:gap-4">
                        <img src="{{ $booking->book->cover_url }}" alt="{{ $booking->book->title }}"
                            class="w-12 h-16 sm:w-16 sm:h-24 object-cover rounded-lg flex-shrink-0"
                            onerror="this.src='https://via.placeholder.com/64x96/e07710/fff?text=📚'">

                        <div class="flex-1 min-w-0">
                            <h3 class="font-semibold text-ink-800 text-sm sm:text-base line-clamp-1">{{ $booking->book->title }}</h3>
                            <p class="text-xs sm:text-sm text-ink-500">{{ $booking->book->author->name }}</p>

                            <div class="flex flex-wrap items-center gap-2 mt-1 sm:mt-2">
                                @if($booking->status === 'waiting')
                                    <span class="px-2 py-0.5 bg-ink-100 text-ink-700 text-[10px] sm:text-xs font-medium rounded-full">{{ __('bookings_in_queue') }}</span>
                                @elseif($booking->status === 'active')
                                    <span class="px-2 py-0.5 bg-amber-100 text-amber-700 text-[10px] sm:text-xs font-medium rounded-full">{{ __('bookings_active_priority') }}</span>
                                @endif

                                @if($booking->status === 'active' && $booking->expires_at)
                                    @php $remaining = now()->diffInMinutes($booking->expires_at); @endphp
                                    @if($remaining > 0)
                                        <span class="text-[10px] sm:text-xs text-amber-600 font-medium countdown" data-expires="{{ $booking->expires_at->format('Y-m-d H:i:s') }}">
                                            <span class="countdown-text">{{ $remaining }}</span> {{ __('bookings_min') }}
                                        </span>
                                    @else
                                        <span class="text-[10px] sm:text-xs text-red-600 font-medium">{{ __('bookings_expired') }}</span>
                                    @endif
                                @else
                                    <span class="text-[10px] sm:text-xs text-ink-400">({{ $booking->created_at->diffForHumans() }})</span>
                                @endif
                            </div>
                        </div>

                        @if(in_array($booking->status, ['waiting', 'active']))
                            <form method="POST" action="{{ route('user.booking.cancel', $booking) }}" class="flex-shrink-0">
                                @csrf
                                <button type="submit" class="px-3 py-1.5 sm:px-4 sm:py-2 border border-red-300 text-red-600 font-medium rounded-lg sm:rounded-xl hover:bg-red-50 text-xs sm:text-sm">
                                    {{ __('bookings_cancel') }}
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    function updateCountdowns() {
        document.querySelectorAll('.countdown').forEach(function(el) {
            const expires = el.dataset.expires;
            if (expires) {
                const diff = new Date(expires) - new Date();
                const minutes = Math.max(0, Math.floor(diff / 60000));
                const textEl = el.querySelector('.countdown-text');
                if (textEl) {
                    textEl.textContent = minutes;
                }
                if (minutes <= 0) {
                    el.innerHTML = '<span class="text-red-600 font-medium">' + '{{ __("bookings_expired") }}' + '</span>';
                }
            }
        });
    }

    updateCountdowns();
    setInterval(updateCountdowns, 60000);
});
</script>
@endpush
