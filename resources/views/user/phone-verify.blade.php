{{-- resources/views/user/phone-verify.blade.php --}}
@extends('layouts.app')
@section('title', __('phone_verify_title'))

@section('content')
<div class="max-w-md mx-auto px-4 py-8">
    <div class="bg-white rounded-2xl shadow-sm border border-ink-100 p-6">
        <div class="text-center mb-6">
            <div class="w-16 h-16 bg-primary-100 rounded-full flex items-center justify-center mx-auto mb-4">

<svg class="w-8 h-8 text-primary-600" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><g id="SVGRepo_bgCarrier" stroke-width="0"></g><g id="SVGRepo_tracerCarrier" stroke-linecap="round" stroke-linejoin="round"></g><g id="SVGRepo_iconCarrier"> <path d="M14.3308 15.9402L15.6608 14.6101C15.8655 14.403 16.1092 14.2384 16.3778 14.1262C16.6465 14.014 16.9347 13.9563 17.2258 13.9563C17.517 13.9563 17.8052 14.014 18.0739 14.1262C18.3425 14.2384 18.5862 14.403 18.7908 14.6101L20.3508 16.1702C20.5579 16.3748 20.7224 16.6183 20.8346 16.887C20.9468 17.1556 21.0046 17.444 21.0046 17.7351C21.0046 18.0263 20.9468 18.3146 20.8346 18.5833C20.7224 18.8519 20.5579 19.0954 20.3508 19.3L19.6408 20.02C19.1516 20.514 18.5189 20.841 17.8329 20.9541C17.1469 21.0672 16.4427 20.9609 15.8208 20.6501C10.4691 17.8952 6.11008 13.5396 3.35083 8.19019C3.03976 7.56761 2.93414 6.86242 3.04914 6.17603C3.16414 5.48963 3.49384 4.85731 3.99085 4.37012L4.70081 3.65015C5.11674 3.23673 5.67937 3.00464 6.26581 3.00464C6.85225 3.00464 7.41488 3.23673 7.83081 3.65015L9.40082 5.22021C9.81424 5.63615 10.0463 6.19871 10.0463 6.78516C10.0463 7.3716 9.81424 7.93416 9.40082 8.3501L8.0708 9.68018C8.95021 10.8697 9.91617 11.9926 10.9608 13.04C11.9994 14.0804 13.116 15.04 14.3008 15.9102L14.3308 15.9402Z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></path> </g></svg>

            </div>
            <h1 class="font-display text-xl font-bold text-ink-900">{{ __('phone_verify_title') }}</h1>
            <p class="text-ink-500 text-sm mt-1">{{ __('phone_verify_description') }}</p>
        </div>

        @if($user->phone_verified)
            <div class="bg-emerald-50 border border-emerald-200 rounded-xl p-4 text-center">
                <div class="w-12 h-12 bg-emerald-100 rounded-full flex items-center justify-center mx-auto mb-2">
                    <svg class="w-6 h-6 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                </div>
                <p class="font-semibold text-emerald-700">{{ __('phone_verify_verified') }}</p>
                <p class="text-sm text-emerald-600 mt-1">{{ $user->phone }}</p>
            </div>
        @else
            @if(!$user->phone)
                <form method="POST" action="{{ route('user.phone-verify.send') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-sm font-medium text-ink-600 mb-1">{{ __('phone_verify_phone_label') }}</label>
                        <input type="tel" name="phone" required placeholder="81234567890"
                            class="w-full px-4 py-3 border border-ink-200 rounded-xl focus:ring-2 focus:ring-primary-400 focus:border-primary-400 outline-none">
                        <p class="text-xs text-ink-400 mt-1">{{ __('phone_verify_example') }}</p>
                    </div>
                    <button type="submit" class="w-full py-3 bg-gradient-to-r from-primary-500 to-primary-700 text-white font-semibold rounded-xl hover:shadow-lg transition-all">
                        {{ __('phone_verify_send_code') }}
                    </button>
                </form>
            @else
                <div class="space-y-4">
                    <div class="bg-amber-50 border border-amber-200 rounded-xl p-4">
                        <p class="text-sm text-amber-700">{{ __('phone_verify_code_sent') }}</p>
                        <p class="font-semibold text-amber-800">{{ $user->phone }}</p>
                    </div>

                    <form method="POST" action="{{ route('user.phone-verify.verify') }}" class="space-y-4">
                        @csrf
                        <div>
                            <label class="block text-sm font-medium text-ink-600 mb-1">{{ __('phone_verify_code_label') }}</label>
                            <input type="text" name="code" required placeholder="XXXXXX" maxlength="6"
                                class="w-full px-4 py-3 text-center text-xl font-mono tracking-widest border border-ink-200 rounded-xl focus:ring-2 focus:ring-primary-400 focus:border-primary-400 outline-none">
                        </div>
                        <button type="submit" class="w-full py-3 bg-gradient-to-r from-primary-500 to-primary-700 text-white font-semibold rounded-xl hover:shadow-lg transition-all">
                            {{ __('phone_verify_verify_button') }}
                        </button>
                    </form>

                    <form method="POST" action="{{ route('user.phone-verify.send') }}">
                        @csrf
                        <input type="hidden" name="phone" value="{{ $user->phone }}">
                        <button type="submit" class="w-full py-2 text-sm text-primary-600 hover:text-primary-700">
                            {{ __('phone_verify_resend') }}
                        </button>
                    </form>

                    <form method="POST" action="{{ route('user.phone-verify.send') }}">
                        @csrf
                        <button type="submit" class="w-full py-2 text-sm text-ink-500 hover:text-ink-700">
                            {{ __('phone_verify_change') }}
                        </button>
                    </form>
                </div>
            @endif
        @endif
    </div>
</div>
@endsection
