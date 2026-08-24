{{-- resources/views/books/show.blade.php --}}
@extends('layouts.app')
@section('title', $book->title)

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <a href="{{ route('books.index') }}" class="inline-flex items-center gap-1.5 text-sm text-ink-500 hover:text-primary-600 mb-6 transition-colors">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
        {{ __('books_back_to_collection') }}
    </a>

    <div class="bg-white rounded-3xl shadow-sm border border-ink-100 overflow-hidden">
        <div class="grid md:grid-cols-3 gap-0">
            {{-- Cover --}}
            <div class="relative bg-gradient-to-br from-ink-100 to-ink-200 flex items-center justify-center p-8 min-h-[320px]">
                <img src="{{ $book->cover_url }}" alt="{{ $book->title }}"
                    class="max-h-80 w-auto shadow-2xl rounded-lg animate-float"
                    onerror="this.src='https://via.placeholder.com/250x380/e07710/fff?text=📚'">
                <div class="absolute top-4 left-4">
                    <span class="px-2.5 py-1 rounded-lg text-xs font-bold {{ $book->isAvailable() ? 'bg-emerald-500 text-white' : 'bg-red-500 text-white' }}">
                        {{ $book->isAvailable() ? __('books_available') : __('books_not_available') }}
                    </span>
                </div>
            </div>

            {{-- Info --}}
            <div class="md:col-span-2 py-8 px-6">
                <div class="flex flex-col items-start justify-between gap-4 mb-1">
                    <div class="grid grid-cols-2 gap-2 ">
                        <span class="px-2 py-1 flex items-center justify-center rounded-lg text-xs font-medium" style="background-color: {{ $book->category->color }}20; color: {{ $book->category->color }}">
                            {{ $book->category->name }}
                        </span>
                        <span class="px-2 py-1 flex items-center  justify-center  rounded-lg text-xs font-medium
                            @if($book->risk_level === 'high') bg-red-100 text-red-700 border border-red-300
                            @elseif($book->risk_level === 'medium') bg-orange-100 text-orange-700 border border-orange-300
                            @else bg-green-100 text-green-700 border border-green-300
                            @endif">
                            ⛑️ {{ $book->risk_label }}
                        </span>
                    </div>

                    {{-- Average Rating --}}
                    @if($averageRating > 0)
                    <div class="flex items-center gap-2 mb-4">
                        <div class="flex text-yellow-400 text-lg">
                            @for($i = 1; $i <= 5; $i++)
                                <span>{{ $i <= round($averageRating) ? '★' : '☆' }}</span>
                            @endfor
                        </div>
                        <span class="text-sm font-semibold text-ink-700">{{ $averageRating }}</span>
                        <span class="text-xs text-ink-400">({{ $reviews->count() }} {{ __("books_review_count") }})</span>
                    </div>
                    @endif

                    <div class="flex justify-between w-full">
                    @if($book->isbn)
                        <span class="text-xs text-ink-400">{{ __('books_isbn_label') }}: {{ $book->isbn }}</span>
                    @endif
                    @if($book->shelf_location)
                        <span class="text-xs text-ink-400">{{ __('books_shelf_label') }}: {{ $book->shelf_location}}</span>
                    @endif
                    </div>
                </div>

                <h1 class="font-display text-2xl sm:text-3xl font-bold text-ink-900 mt-3 mb-2">{{ $book->title }}</h1>
                <div class="text-ink-500 mb-6 flex items-center gap-2">
                    @if($book->author->photo)
                        <img src="{{ $book->author->photoUrl }}" alt="{{ $book->author->name }}" class="w-8 h-8 rounded-full object-cover border border-ink-200">
                    @else
                        <div class="w-8 h-8 rounded-full bg-primary-100 flex items-center justify-center text-primary-600 font-bold text-sm border border-primary-200">
                            {{ strtoupper(substr($book->author->name, 0, 1)) }}
                        </div>
                    @endif

                    {{ __('books_by_author') }} <a href="{{ route('books.index', ['author' => $book->author_id]) }}" class="text-primary-600 font-semibold hover:underline">{{ $book->author->name }}</a>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 gap-4 mb-6">


                    @foreach($details as $detail)
                    <div class="bg-ink-50 rounded-xl p-3">
                        <p class="text-xs text-ink-400 mb-0.5">{{ $detail['label'] }}</p>
                        @if(isset($detail['html']) && $detail['html'])
                            <p class="text-sm font-semibold text-ink-800">{!! $detail['value'] !!}</p>
                        @else
                            <p class="text-sm font-semibold text-ink-800">{{ $detail['value'] }}</p>
                        @endif
                    </div>
                    @endforeach
                </div>

                <div class="w-full mb-5">
                    <h3>{{ __('books_dimensions') }}</h3>

                    <div class="grid grid-cols-2 grid-rowd-2 gap-3  mt-3">
                    @php
                        $dimensions = [
                            [ "label" => __("books_dimension_weight"),"value"=> $book->weight ,"html" => false,"base_unit"=>"g"],
                            [ "label" => __("books_dimension_width"),"value"=> $book->width ,"html"=> false,"base_unit"=>"cm"],
                            [ "label"=> __("books_dimension_length"), "value"=> $book->length ,"html"=> false,"base_unit"=>"cm"]
                        ];
                    @endphp
                    @foreach($dimensions as $dimension)
                        <div class="bg-ink-50 p-2 rounded-md">
                            <p class="text-xs capitalize text-ink-400 mb-0.5">{{ $dimension["label"] }}</p>
                            @if(isset($dimension['html']) && $dimension['html'])
                            <p class="text-sm font-semibold text-ink-800">
                                {!! $dimension["value"] !!} {{ $dimension["base_unit"] }}
                            </p>
                            @else
                                <p class="text-sm font-semibold text-ink-800">
                                    {{ $dimension["value"] ?? '-' }} {{ $dimension["base_unit"]}}
                                </p>
                            @endif
                        </div>
                    @endforeach
                    </div>
                </div>

                @if($book->synopsis)
                <div class="mb-6">
                    <h3 class="font-semibold text-ink-800 text-sm mb-2">{{ __('books_synopsis') }}</h3>
                    <p class="text-sm text-ink-600 leading-relaxed">{{ $book->synopsis }}</p>
                </div>
                @endif

                @if($book->hasEbook())
                <div class="mb-4">
                    <a href="{{ route('books.ebook', $book) }}" target="_blank" class="flex items-center justify-center gap-2 w-full py-3 bg-blue-600 text-white font-semibold rounded-xl hover:bg-blue-700 text-sm transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                        {{ __('books_read_ebook') }}
                    </a>
                    <p class="text-xs text-center text-ink-400 mt-1">{{ $book->ebook_pages ?? '-' }} {{ __('books_ebook_pages') }}</p>
                </div>
                @endif

                {{-- Action Buttons --}}
                @auth
                    @if(auth()->user()->isAdmin())
                        {{-- Admin: Edit & Delete --}}
                        <div class="flex gap-3">
                            <a href="{{ route('admin.books.edit', $book) }}" class="flex-1 text-center py-3 border-2 border-primary-300 text-primary-700 font-semibold rounded-xl hover:bg-primary-50/10 text-sm transition-colors">{{ __('books_edit_book') }}</a>
                            <button type="button" onclick="openDeleteModal('{{ route('admin.books.destroy', $book->slug) }}', '{{ addslashes($book->title) }}')" class="px-4 py-3 border-2 border-red-300 text-red-600 font-semibold rounded-xl hover:bg-red-50 text-sm transition-colors">
                                {{ __('books_delete') }}
                            </button>
                        </div>
                    @else
                        {{-- User: Loan / Booking actions --}}

                        @if($activeLoan)
                            {{-- Case 1: User sedang meminjam buku ini --}}
                            <div class="space-y-3">
                                <div class="p-3 bg-blue-50 border border-blue-200 rounded-xl">
                                    <p class="text-sm text-blue-800 font-medium">{{ __('books_currently_borrowed') }}</p>
                                    <p class="text-xs text-blue-600 mt-1">{{ __('books_due_date') }}: {{ $activeLoan->due_date->format('d M Y') }} {{$activeLoan->canExtend() ? __('books_can_extend') : __('books_cannot_extend')}}</p>
                                    @if($activeLoan->is_extended)
                                        <p class="text-xs text-green-600 mt-1">✓ {{ __('books_extended_label') }} {{ $activeLoan->extended_at->format('d M') }}</p>
                                    @endif
                                </div>

                                @php $canExtend = $activeLoan->canExtend(); @endphp


                                @if($canExtend)
                                    <form method="POST" action="{{ route('user.loan.extend', $activeLoan) }}">
                                        @csrf @method('PUT')
                                        <button type="submit" class="w-full flex items-center justify-center gap-2 py-2.5 bg-blue-500 text-white font-medium rounded-xl hover:bg-blue-600 text-sm">
                                            {{ __('books_extend_3_days') }}
                                        </button>
                                    </form>
                                @elseif($hasWaitingQueue)
                                    <div class="p-2 bg-amber-50 border border-amber-200 rounded-xl text-center">
                                        <span class="text-xs text-amber-700">{{ __('books_cannot_extend_queue') }}</span>
                                    </div>
                                @elseif($activeLoan->is_extended)
                                    <div class="p-2 bg-ink-50 border border-ink-200 rounded-xl text-center">
                                        <span class="text-xs text-ink-500">{{ __('books_extension_limit') }} </span>
                                    </div>
                                @elseif($activeLoan->cooldownEndsAt())
                                    <div class="p-2 bg-ink-50 border border-ink-200 rounded-xl text-center">
                                        <span class="text-xs text-ink-500">{{ __('books_extension_cooldown')}}<br/> {{$activeLoan->cooldownEndsAt()->format('d M') }} </span>
                                    </div>
                                @endif

                            </div>

                        @elseif($userBooking)
                            {{-- Case 2: User punya booking waiting/active --}}
                            <div class="space-y-2">
                                @if($userBooking->status === 'active')
                                    {{-- Active booking → user bisa langsung borrow --}}
                                    <form method="POST" action="{{ route('user.request-loan', $book) }}">
                                        @csrf
                                        <button type="submit" class="w-full py-3.5 bg-gradient-to-r from-amber-500 to-orange-500 text-white font-semibold rounded-xl hover:shadow-lg hover:shadow-amber-200 transition-all hover:-translate-y-0.5 text-sm relative">
                                            {{ __('books_booking_active') }}
                                        </button>
                                    </form>
                                    @if($userBooking->expires_at)
                                        <p class="text-[9px] text-white dark:!text-white text-amber-600 text-center bottom-[-2px] left-[50%] truncate ">{{ __('books_expires_at') }}: {{ $userBooking->expires_at->format('H:i') }}</p>
                                    @endif

                                @else
                                    {{-- Waiting booking --}}
                                    <div class="p-3 bg-amber-50 border border-amber-200 rounded-xl">
                                        <p class="text-sm text-amber-800 font-medium">{{ __('books_in_queue') }}</p>
                                        <p class="text-xs text-amber-600">{{ __('books_wait_turn') }}</p>
                                    </div>
                                @endif
                                <form method="POST" action="{{ route('user.booking.cancel', $userBooking) }}">
                                    @csrf
                                    <button type="submit" class="w-full py-2.5 border border-red-300 text-red-600 font-medium rounded-xl hover:bg-red-50 text-sm">
                                        {{ __('books_cancel_booking') }}
                                    </button>
                                </form>
                            </div>
                        @elseif($pendingRequest)


                        <div class="space-y-2">
        <div class="p-4 bg-green-50 border border-green-200 rounded-xl">
            <div class="flex items-center gap-2 mb-2">
                <svg class="w-5 h-5 text-green-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <p class="text-sm font-semibold text-green-800">{{ __('books_loan_submitted') }}</p>
            </div>
            <div class="space-y-1 pl-7">
                <div class="flex items-center gap-1.5">
                    <span class="text-xs text-green-600">{{ __('books_status_label') }}:</span>
                    <span class="text-xs truncate font-medium bg-green-100 text-green-700 px-2 py-0.5 rounded-full">
                        {{ __('books_waiting_approval') }}
                    </span>
                </div>
                <div class="flex items-center gap-1.5">
                    <span class="text-xs text-green-600">{{ __('books_requested_at') }}:</span>
                    <span class="text-xs font-medium text-green-700">
                        {{ $pendingRequest->created_at->format('d M Y, H:i') }}
                    </span>
                </div>
            </div>
        </div>

        <form method="POST" action="{{ route('user.loan-requests.cancel', $book) }}">
            @csrf
            <input type="hidden" name="_method" value="DELETE">
            <button type="submit"
                class="w-full py-2.5 border border-red-300 text-red-600 font-medium rounded-xl hover:bg-red-50 transition-all text-sm">
                {{ __('books_cancel_request') }}
            </button>
        </form>
    </div>

                        @elseif($book->isAvailable() && !$hasWaitingQueue && !$pendingRequest)
                            {{-- Case 3: Stok ada, tidak ada antrian → langsung request loan --}}
                            @if($book->requiresDeposit())
                                <div class="p-3 bg-amber-50 border border-amber-200 rounded-xl mb-3">
                                    <div class="flex items-center gap-2">
                                        <svg class="w-5 h-5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.403-2.599-1M12 8V7"/></svg>
                                        <div>
                                            <p class="text-sm font-medium text-amber-800">{{ __('books_deposit_required') }}</p>
                                            <p class="text-xs text-amber-600">Rp {{ number_format($book->deposit_amount, 0, ',', '.') }} - {{ __('books_deposit_refundable') }}</p>
                                        </div>
                                    </div>
                                </div>
                            @endif
                            <form method="POST" action="{{ $pendingRequest ? route('user.loan-requests.cancel', $book) : route('user.request-loan', $book) }}">
                                @csrf
                                @if($pendingRequest)
                                    <input type="hidden" name="_method" value="DELETE">
                                @endif
                                <button type="submit" class="w-full py-3.5 font-semibold rounded-xl hover:shadow-lg transition-all hover:-translate-y-0.5 text-sm {{ $pendingRequest ? 'bg-red-500 text-white hover:bg-red-600' : 'bg-gradient-to-r from-primary-500 to-primary-700 text-white hover:shadow-primary-200' }}">
                                    {{ $pendingRequest ? __('books_cancel_request') : __('books_submit_loan_request') }}
                                </button>
                            </form>

                        @else
                            {{-- Case 4: Stok habis ATAU ada antrian → booking --}}
                            <form method="POST" action="{{ route('user.book-loan', $book) }}">
                                @csrf
                                <button type="submit" class="w-full py-3.5 bg-gradient-to-r from-amber-500 to-orange-500 text-white font-semibold rounded-xl hover:shadow-lg hover:shadow-amber-200 transition-all hover:-translate-y-0.5 text-sm relative">
                                    {{ __('books_book_this_book') }}
                                    <p class="text-[7px] text-white/80 dark:!text-white/80 text-ink-400 text-center mt-2 absolute bottom-[-2px] left-[50%] truncate translate-x-[-50%]">
                                        @if($hasWaitingQueue)
                                            {{ __('books_queue_priority') }}
                                        @else
                                            {{ __('books_unavailable_queue') }}
                                        @endif
                                    </p>
                                </button>
                            </form>
                        @endif

                        {{-- Wishlist (selalu tampil untuk semua case user) --}}
                        @if(!$inWishlist)
                            <form method="POST" action="{{ route('user.wishlist.add', $book) }}" class="mt-2">
                                @csrf
                                <button type="submit" class="w-full py-2 border border-pink-300 text-pink-600 font-medium rounded-xl hover:bg-pink-50 text-sm">
                                    {{ __('books_add_to_wishlist') }}
                                </button>
                            </form>
                        @else
                            <div class="mt-2 p-2 bg-pink-50 border border-pink-200 rounded-xl text-center">
                                <span class="text-xs text-pink-600">💝 {{ __("books_already_in_wishlist") }}</span>
                            </div>
                        @endif
                    @endif
                @else
                    {{-- Guest --}}
                    <a href="{{ route('login') }}" class="block w-full text-center py-3.5 bg-gradient-to-r from-primary-500 to-primary-700 text-white font-semibold rounded-xl hover:shadow-lg transition-all text-sm">
                        {{ __('books_login_to_borrow') }}
                    </a>
                @endauth
            </div>
        </div>
    </div>
</div>

{{-- Review Form --}}
@auth
    @if(!auth()->user()->isAdmin())
        @if($hasReturned)
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            <div class="bg-white rounded-2xl shadow-sm border border-ink-100 p-6">
                <h2 class="font-semibold text-ink-900 mb-4">
                    {{ $userReview ? __('books_edit_review') : __('books_write_review') }}
                </h2>

                <form method="POST" action="{{ $userReview ? route('user.reviews.update', $userReview) : route('user.reviews.store', $book) }}">
                    @csrf
                    @if($userReview) @method('PUT') @endif

                    {{-- Star Rating --}}
                    <div class="mb-4">
                        <label class="text-xs text-ink-500 mb-2 block">{{ __('books_rating_label') }}</label>
                        <div class="flex gap-1" x-data="{ rating: {{ $userReview->rating ?? 0 }} }">
                            @for($i = 1; $i <= 5; $i++)
                                <button type="button" @click="rating = {{ $i }}" class="text-2xl focus:outline-none">
                                    <span x-text="rating >= {{ $i }} ? '★' : '☆'" :class="rating >= {{ $i }} ? 'text-yellow-400' : 'text-ink-300'"></span>
                                </button>
                            @endfor
                            <input type="hidden" name="rating" :value="rating" required>
                        </div>
                    </div>

                    {{-- Review Text --}}
                    <div class="mb-4">
                        <label class="text-xs text-ink-500 mb-2 block">{{ __('books_review_optional') }}</label>
                        <textarea name="review" rows="3" maxlength="500"
                            class="w-full px-3 py-2 text-sm border border-ink-200 rounded-lg focus:border-primary-500 focus:ring-0 resize-none"
                            placeholder="{{ __('books_review_placeholder') }}">{{ $userReview->review ?? '' }}</textarea>
                        <p class="text-xs text-ink-400 mt-1">{{ $userReview && $userReview->review ? strlen($userReview->review) : 0 }}/500</p>
                    </div>

                    <button type="submit" class="px-4 py-2 bg-primary-500 text-white text-sm font-medium rounded-lg hover:bg-primary-600">
                        {{ $userReview ? __('books_update_review') : __('books_submit_review') }}
                    </button>
                </form>
            </div>
        </div>
        @endif
    @endif
@endauth

{{-- Related Books --}}
@if($relatedBooks->isNotEmpty())
<div class="max-w-5xl mx-auto px-4 sm:px-3 lg:px-8 py-8">
    <div class="bg-white rounded-3xl  shadow-sm border border-ink-100 overflow-hidden mt-0 p-6 mx-auto">
        <h2 class="font-display text-xl font-bold text-ink-900 mb-4">{{ __('books_more_by_author', ['name' => $book->author->name]) }}</h2>
        <div class="overflow-x-scroll no-scrollbar w-full">
        <div class="flex  gap-4 w-fit ">
            @foreach($relatedBooks as $related)
            <a href="{{ route('books.show', $related->slug) }}" class="group block flex-1 w-[100px]">
                <div class="overflow-hidden rounded-xl shadow-md hover-lift">
                    <img src="{{ $related->cover }}" alt="{{ $related->title }}"
                        class="w-full aspect-[2/3] object-cover group-hover:scale-105 transition-transform duration-300"
                        onerror="this.src='https://via.placeholder.com/200x300/e07710/fff?text=📚'">
                </div>
                <p class="mt-2 text-xs font-semibold text-ink-700 line-clamp-2 group-hover:text-primary-600 transition-colors">{{ $related->title }}</p>
            </a>
            @endforeach
        </div>
        </div>
    </div>
</div>
@endif

{{-- Reviews List --}}
@if($reviews->isNotEmpty())
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="bg-white rounded-2xl shadow-sm border border-ink-100 p-6">
        <h2 class="font-display text-xl font-bold text-ink-900 mb-6">{{ __('books_reader_reviews') }}</h2>

        <div class="space-y-6">
            @foreach($reviews as $review)
            <div class="flex gap-4 {{ !$loop->last ? 'pb-6 border-b border-ink-100' : '' }}">
                <img src="{{ $review->user->avatar_url }}" alt="{{ $review->user->name }}"
                    class="w-10 h-10 rounded-full object-cover flex-shrink-0">
                <div class="flex-1 min-w-0">
                    <div class="flex items-center justify-between mb-1">
                        <h4 class="text-sm font-semibold text-ink-800">{{ $review->user->name }}</h4>
                        <span class="text-xs text-ink-400">{{ $review->created_at->diffForHumans() }}</span>
                    </div>
                    <div class="text-yellow-400 text-sm mb-2">
                        @for($i = 1; $i <= 5; $i++)
                            <span>{{ $i <= $review->rating ? '★' : '☆' }}</span>
                        @endfor
                    </div>
                    @if($review->is_flagged)
                        <div class="mb-2 px-2 py-1 bg-amber-100 border border-amber-300 rounded-lg text-xs font-medium text-amber-700">
                            {{ __('books_inappropriate_language') }}
                        </div>
                    @endif
                    @if($review->review)
                        <p class="text-sm text-ink-600 leading-relaxed">{{ $review->review }}</p>
                    @endif
                </div>
            </div>
            @endforeach
        </div>
    </div>
</div>
@endif

{{-- Modal Jumlah Peminjam --}}
<dialog id="borrowersModal" class="rounded-2xl shadow-xl max-w-sm w-90 mx-auto p-0 backdrop:bg-ink-900/30">
    <div class="bg-white rounded-2xl overflow-hidden">
        <div class="bg-gradient-to-r from-primary-500 to-primary-700 px-6 py-4 text-white flex items-center justify-between gap-3">
            <h3 class="font-display text-lg font-bold">{{ __('books_total_borrowers') }}</h3>
            <button type="button" onclick="document.getElementById('borrowersModal').close()" class="text-white/80 hover:text-white transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <div class="p-6 text-center">
            <p id="borrowersCount" class="font-display text-5xl font-bold text-primary-600">—</p>
            <p class="text-ink-500 text-sm mt-2">{{ __('books_times_borrowed') }}</p>
        </div>
    </div>
</dialog>

{{-- Modal Hapus Buku --}}
<div id="deleteBookModal" class="fixed inset-0 z-50 flex items-center justify-center" role="dialog" style="display: none;">
    <div class="absolute inset-0 bg-ink-900/50 backdrop-blur-sm" onclick="closeDeleteModal()"></div>
    <div class="relative bg-white rounded-2xl shadow-xl max-w-md w-full mx-4 p-6">
        <div class="text-center">
            <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
            </div>
            <h3 class="font-display text-xl font-bold text-ink-900 mb-2">{{ __('books_delete_title') }}</h3>
            <p class="text-ink-600 mb-6">{!! __("books_delete_confirm", ["title" => "<span id=\"modalBookTitle\" class=\"font-semibold text-ink-800\"></span>"]) !!}</p>
            <div class="flex gap-3">
                <button type="button" onclick="closeDeleteModal()" class="flex-1 px-4 py-2.5 border border-ink-300 text-ink-700 font-semibold rounded-xl hover:bg-ink-100 transition-colors">
                    {{ __('books_modal_cancel') }}
                </button>
                <form id="deleteBookForm" method="POST" class="flex-1">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="w-full px-4 py-2.5 bg-red-500 hover:bg-red-600 text-white font-semibold rounded-xl transition-colors">
                        {{ __('books_modal_yes_delete') }}
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    function showBorrowersModal(total) {
        document.getElementById('borrowersCount').textContent = total.toLocaleString('id-ID');
        document.getElementById('borrowersModal').showModal();
    }

    function openDeleteModal(url, title) {
        document.getElementById('deleteBookModal').style.display = 'flex';
        document.getElementById('modalBookTitle').textContent = title;
        document.getElementById('deleteBookForm').action = url;
    }

    function closeDeleteModal() {
        document.getElementById('deleteBookModal').style.display = 'none';
    }
</script>
@endsection
