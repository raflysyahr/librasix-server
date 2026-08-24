{{-- resources/views/admin/bookings/index.blade.php --}}
@extends('layouts.admin')
@section('title', __('manage_bookings'))

@section('page-content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    {{-- Header --}}
    <div class="mb-6">
        <h1 class="font-display text-xl sm:text-2xl font-bold text-ink-900">{{ __('manage_bookings') }}</h1>
        <p class="text-ink-500 text-sm mt-1">{{ __('manage_bookings_desc') }}</p>
    </div>

    {{-- Stats - Responsive Grid --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4 mb-6">
        <div class="bg-ink-50 border border-ink-200 rounded-xl p-3 sm:p-4">
            <div class="text-xl sm:text-2xl font-bold text-ink-600">{{ \App\Modules\Loan\Models\Booking::where('status', 'waiting')->count() }}</div>
            <div class="text-xs sm:text-sm text-ink-600">{{ __('queue') }}</div>
        </div>
        <div class="bg-amber-50 border border-amber-200 rounded-xl p-3 sm:p-4">
            <div class="text-xl sm:text-2xl font-bold text-amber-600">{{ \App\Modules\Loan\Models\Booking::where('status', 'active')->count() }}</div>
            <div class="text-xs sm:text-sm text-amber-600">{{ __('status_active') }}</div>
        </div>
        <div class="bg-red-50 border border-red-200 rounded-xl p-3 sm:p-4">
            <div class="text-xl sm:text-2xl font-bold text-red-600">{{ \App\Modules\Loan\Models\Booking::where('status', 'expired')->count() }}</div>
            <div class="text-xs sm:text-sm text-red-600">{{ __('expired') }}</div>
        </div>
        <div class="bg-emerald-50 border border-emerald-200 rounded-xl p-3 sm:p-4">
            <div class="text-xl sm:text-2xl font-bold text-emerald-600">{{ \App\Modules\Loan\Models\Booking::where('status', 'completed')->count() }}</div>
            <div class="text-xs sm:text-sm text-emerald-600">{{ __('completed') }}</div>
        </div>
    </div>

    {{-- Filter --}}
    <div class="mb-4 flex gap-2">
        <a href="{{ route('admin.bookings') }}" class="px-3 py-1.5 text-xs font-medium rounded-lg {{ !request('status') ? 'bg-primary-500 text-white' : 'bg-white text-ink-600 border border-ink-200 hover:bg-ink-50' }}">{{ __('all') }}</a>
        <a href="{{ route('admin.bookings', ['status' => 'waiting']) }}" class="px-3 py-1.5 text-xs font-medium rounded-lg {{ request('status') == 'waiting' ? 'bg-primary-500 text-white' : 'bg-white text-ink-600 border border-ink-200 hover:bg-ink-50' }}">{{ __('queue') }}</a>
        <a href="{{ route('admin.bookings', ['status' => 'active']) }}" class="px-3 py-1.5 text-xs font-medium rounded-lg {{ request('status') == 'active' ? 'bg-primary-500 text-white' : 'bg-white text-ink-600 border border-ink-200 hover:bg-ink-50' }}">{{ __('status_active') }}</a>
        <a href="{{ route('admin.bookings', ['status' => 'completed']) }}" class="px-3 py-1.5 text-xs font-medium rounded-lg {{ request('status') == 'completed' ? 'bg-primary-500 text-white' : 'bg-white text-ink-600 border border-ink-200 hover:bg-ink-50' }}">{{ __('completed') }}</a>
    </div>

{{-- Mobile: Card Layout --}}
    <div class="lg:hidden space-y-4">
        @forelse($bookings as $booking)
            <div class="bg-white rounded-2xl shadow-sm border border-ink-100 p-4">
                <div class="flex items-start justify-between gap-3 mb-3">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-full bg-primary-100 flex items-center justify-center text-primary-700 font-bold">
                            {{ substr($booking->user->name, 0, 1) }}
                        </div>
                        <div>
                            <p class="text-sm font-semibold text-ink-800">{{ $booking->user->name }}</p>
                            <p class="text-xs text-ink-400">{{ $booking->user->email }}</p>
                        </div>
                    </div>
                    @if($booking->status === 'waiting')
                        <span class="px-2 py-1 bg-ink-100 text-ink-700 text-xs font-medium rounded-full">{{ __('queue') }}</span>
                    @elseif($booking->status === 'active')
                        <span class="px-2 py-1 bg-amber-100 text-amber-700 text-xs font-medium rounded-full">{{ __('status_active') }}</span>
                    @elseif($booking->status === 'expired')
                        <span class="px-2 py-1 bg-red-100 text-red-700 text-xs font-medium rounded-full">{{ __('expired') }}</span>
                    @elseif($booking->status === 'completed')
                        <span class="px-2 py-1 bg-emerald-100 text-emerald-700 text-xs font-medium rounded-full">{{ __('completed') }}</span>
                    @endif
                </div>

                <div class="pl-13 mb-3">
                    <p class="text-sm font-medium text-ink-800">{{ $booking->book->title }}</p>
                    <p class="text-xs text-ink-400">{{ $booking->book->author->name }}</p>
                </div>

                <div class="flex items-center justify-between pt-3 border-t border-ink-100">
                    <div>
                        <p class="text-xs text-ink-400">{{ __('booking_time') }}</p>
                        <p class="text-xs text-ink-700">{{ $booking->created_at->format('d M, H:i') }}</p>
                        <p class="text-xs text-ink-400">{{ $booking->created_at->diffForHumans() }}</p>
                        @if($booking->status === 'waiting' && $booking->book->available_stock > 0)
                            <p class="text-xs text-amber-600">{{ __('available_since', ['time' => $booking->created_at->diffForHumans()]) }}</p>
                        @endif
                        @if(in_array($booking->status, ['completed', 'expired']))
                                <p class="text-xs text-emerald-600 mt-1">{{ __('returned_time', ['time' => $booking->updated_at->diffForHumans()]) }}</p>
                        @endif
                    </div>
                    <div class="text-right">
                        <p class="text-xs text-ink-400">{{ __('position') }}</p>
                        <p class="text-sm text-ink-700">#{{ \App\Modules\Loan\Models\Booking::where('book_id', $booking->book_id)->where('status', 'waiting')->where('created_at', '<', $booking->created_at)->count() + 1 }}</p>
                    </div>
                    @if(in_array($booking->status, ['waiting', 'active']))
                        <form method="POST" action="{{ route('admin.bookings.cancel', $booking) }}">
                            @csrf
                            <button type="submit" class="px-3 py-1.5 text-xs text-red-600 hover:text-red-800 border border-red-200 rounded-lg hover:bg-red-50">
                            {{ __('cancel') }}
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <div class="bg-white rounded-2xl p-8 text-center text-ink-400">
                {{ __('no_bookings') }}
            </div>
        @endforelse
    </div>

    {{-- Desktop: Table Layout --}}
    <div class="hidden lg:block bg-white rounded-2xl shadow-sm border border-ink-100 overflow-hidden">
        <table class="w-full">
            <thead class="bg-ink-100 border-b border-ink-200">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-ink-600 uppercase">{{ __('th_member') }}</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-ink-600 uppercase">{{ __('th_book') }}</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-ink-600 uppercase">{{ __('th_status') }}</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-ink-600 uppercase">{{ __('booking_time') }}</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-ink-600 uppercase">{{ __('position') }}</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-ink-600 uppercase">{{ __('th_action') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-ink-200">
                @forelse($bookings as $booking)
                    <tr class="hover:bg-ink-50">
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-full bg-primary-100 flex items-center justify-center text-primary-700 font-bold text-xs">
                                    {{ substr($booking->user->name, 0, 1) }}
                                </div>
                                <div>
                                    <p class="text-sm font-medium text-ink-800">{{ $booking->user->name }}</p>
                                    <p class="text-xs text-ink-400">{{ $booking->user->email }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <p class="text-sm font-medium text-ink-800">{{ $booking->book->title }}</p>
                            <p class="text-xs text-ink-400">{{ $booking->book->author->name }}</p>
                        </td>
                        <td class="px-6 py-4">
                            @if($booking->status === 'waiting')
                                <span class="px-2 py-1 bg-ink-100 text-ink-700 text-xs font-medium rounded-full">{{ __('queue') }}</span>
                            @elseif($booking->status === 'active')
                                <span class="px-2 py-1 bg-amber-100 text-amber-700 text-xs font-medium rounded-full">{{ __('status_active') }}</span>
                            @elseif($booking->status === 'expired')
                                <span class="px-2 py-1 bg-red-100 text-red-700 text-xs font-medium rounded-full">{{ __('expired') }}</span>
                            @elseif($booking->status === 'completed')
                                <span class="px-2 py-1 bg-emerald-100 text-emerald-700 text-xs font-medium rounded-full">{{ __('completed') }}</span>
                            @else
                                <span class="px-2 py-1 bg-ink-100 text-ink-600 text-xs font-medium rounded-full">{{ $booking->status }}</span>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            <p class="text-xs text-ink-700">{{ $booking->created_at->format('d M Y, H:i') }}</p>
                            <p class="text-xs text-ink-400">{{ $booking->created_at->diffForHumans() }}</p>
                            @if($booking->status === 'waiting' && $booking->book->available_stock > 0)
                                <p class="text-xs text-amber-600 mt-1">{{ __('available_since', ['time' => $booking->created_at->diffForHumans()]) }}</p>
                            @endif
                            @if(in_array($booking->status, ['completed', 'expired']))
                            <p class="text-xs text-emerald-600 mt-1">{{ __('returned_time', ['time' => $booking->updated_at->diffForHumans()]) }}</p>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            <p class="text-sm text-ink-700">#{{ \App\Modules\Loan\Models\Booking::where('book_id', $booking->book_id)->where('status', 'waiting')->where('created_at', '<', $booking->created_at)->count() + 1 }}</p>
                        </td>
                        <td class="px-6 py-4">
                            @if(in_array($booking->status, ['waiting', 'active']))
                                <form method="POST" action="{{ route('admin.bookings.cancel', $booking) }}">
                                    @csrf
                                    <button type="submit" class="text-xs text-red-600 hover:text-red-800">{{ __('cancel') }}</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-6 py-12 text-center text-ink-400">
                            {{ __('no_bookings') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Pagination --}}
    <div class="mt-4">
        {{ $bookings->links() }}
    </div>
</div>
@endsection
