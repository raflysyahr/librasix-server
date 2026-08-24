{{-- resources/views/admin/profile.blade.php --}}
@extends('layouts.app')
@section('title', __('admin_profile'))

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

    <div class="mb-6">
        <h1 class="font-display text-2xl font-bold text-ink-900">{{ __('admin_profile') }}</h1>
        <p class="text-ink-500 text-sm mt-0.5">{{ __('admin_profile_desc') }}</p>
    </div>

    {{-- Profile Header Card --}}
    <div class="bg-gradient-to-br from-ink-900 to-ink-800 rounded-3xl p-6 mb-6 relative overflow-hidden">
        <div class="absolute top-0 right-0 w-48 h-48 bg-primary-500/10 rounded-full -translate-y-1/2 translate-x-1/2"></div>
        <div class="relative flex items-center gap-5">
            <div class="relative group">
                @if($admin->avatar)
                    <img src="{{ $admin->avatarUrl }}" class="w-20 h-20 rounded-2xl object-cover shadow-lg">
                @else
                    <div class="w-20 h-20 bg-gradient-to-br from-primary-300 to-primary-600 rounded-2xl flex items-center justify-center text-white font-display text-3xl font-bold shadow-lg">
                        {{ strtoupper(substr($admin->name, 0, 1)) }}
                    </div>
                @endif
            </div>
            <div>
                <h2 class="font-display text-xl font-bold text-white">{{ $admin->name }}</h2>
                <p class="text-ink-400 text-sm"><span>@</span>{{ $admin->username ?? '-' }}</p>
                <div class="flex items-center gap-2 mt-1.5">
                    <span class="px-2 flex w-fit py-0.5 pr-5 rounded-full text-[10px] font-medium bg-primary-500/30 text-primary-300 truncate">
                        {{ __('admin_badge') }}
                    </span>
                    <span class="text-[10px] text-ink-500">{{ __('joined_date') }} {{ $admin->created_at->format('M Y') }}</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Stats --}}
    <div class="grid grid-cols-3 gap-4 mb-6">
        <div class="bg-white rounded-2xl p-4 shadow-sm border border-ink-100 text-center">
            <p class="font-display text-2xl font-bold text-primary-600">{{ $totalBooks }}</p>
            <p class="text-xs text-ink-500 mt-0.5">{{ __('stat_total_books') }}</p>
        </div>
        <div class="bg-white rounded-2xl p-4 shadow-sm border border-ink-100 text-center">
            <p class="font-display text-2xl font-bold text-blue-600">{{ $totalUsers }}</p>
            <p class="text-xs text-ink-500 mt-0.5">{{ __('stat_total_users') }}</p>
        </div>
        <div class="bg-white rounded-2xl p-4 shadow-sm border border-ink-100 text-center">
            <p class="font-display text-2xl font-bold text-emerald-600">{{ $totalLoans }}</p>
            <p class="text-xs text-ink-500 mt-0.5">{{ __('stat_total_loans') }}</p>
        </div>
    </div>

    {{-- Edit Form --}}
    <div class="bg-white rounded-2xl shadow-sm border border-ink-100 overflow-hidden">
        <div class="p-5 border-b border-ink-100">
            <h3 class="font-semibold text-ink-900">{{ __('edit_information') }}</h3>
        </div>
        <form method="POST" action="{{ route('admin.profile.update') }}" enctype="multipart/form-data" class="p-5 space-y-5">
            @csrf @method('PUT')

            {{-- Avatar Upload --}}
            <div x-data="{ preview: null }">
                <label class="block text-xs font-medium text-ink-700 mb-2">{{ __('profile_photo') }}</label>
                <div class="flex items-center gap-4">
                    <div class="w-16 h-16 rounded-xl overflow-hidden bg-ink-100 flex-shrink-0">
                        <img x-show="preview" :src="preview" class="w-full h-full object-cover">
                        @if($admin->avatar)
                            <img x-show="!preview" src="{{ $admin->avatarUrl }}" class="w-full h-full object-cover">
                        @else
                            <div x-show="!preview" class="w-full h-full bg-gradient-to-br from-primary-200 to-primary-400 flex items-center justify-center text-white font-bold text-xl">
                                {{ strtoupper(substr($admin->name,0,1)) }}
                            </div>
                        @endif
                    </div>
                    <div>
                        <label class="cursor-pointer inline-flex items-center gap-2 px-4 py-2 border border-ink-200 text-sm text-ink-700 rounded-xl hover:bg-ink-50/10 transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                            {{ __('upload_photo') }}
                            <input type="file" name="avatar" accept="image/*" class="hidden" @change="const f=$event.target.files[0]; if(f){const r=new FileReader();r.onload=e=>preview=e.target.result;r.readAsDataURL(f)}">
                        </label>
                        <p class="text-xs text-ink-400 mt-1">{{ __('upload_photo_hint') }}</p>
                    </div>
                </div>
            </div>

            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium text-ink-700 mb-1.5">{{ __('full_name') }}</label>
                    <input type="text" name="name" value="{{ old('name', $admin->name) }}" required
                        class="w-full px-4 py-2.5 rounded-xl border border-ink-200 focus:border-primary-400 focus:ring-2 focus:ring-primary-100 outline-none text-sm">
                    @error('name')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
                <div x-data="{ checking: false, status: '', timer: null }">
                    <label class="block text-xs font-medium text-ink-700 mb-1.5">{{ __('username') }}</label>
                    <div class="relative">
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-ink-400 text-sm">@</span>
                        <input type="text" name="username" value="{{ old('username', $admin->username) }}"
                            @input="clearTimeout(timer); status = ''; if($event.target.value && $event.target.value !== '{{ $admin->username }}') { checking = true; timer = setTimeout(() => { fetch('/admin/profile/check-username?username=' + encodeURIComponent($event.target.value)).then(res => res.json()).then(data => { checking = false; status = data.available === 'same' ? 'same' : (data.available ? 'available' : 'taken') }).catch(err => { checking = false; status = 'taken' }) }, 500) }"
                            class="w-full pl-7 pr-4 py-2.5 rounded-xl border text-sm focus:ring-2 focus:ring-primary-100 outline-none
                            @if($errors->has('username')) border-red-400 bg-red-50 @else border-ink-200 @endif"
                            placeholder="{{ __('username_placeholder') }}">
                    </div>
                    <p x-show="checking" class="text-xs text-ink-400 mt-1">{{ __('checking_username') }}</p>
                    <p x-show="status === 'available'" class="text-xs text-emerald-600 mt-1">{{ __('username_available') }}</p>
                    <p x-show="status === 'taken'" class="text-xs text-red-600 mt-1">{{ __('username_taken') }}</p>
                    <p x-show="status === 'same'" class="text-xs text-ink-400 mt-1">{{ __('unchanged') }}</p>
                    @error('username')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
            </div>

            <div>
                <label class="block text-xs font-medium text-ink-700 mb-1.5">{{ __('email') }}</label>
                <input type="email" value="{{ $admin->email }}" disabled class="w-full px-4 py-2.5 rounded-xl border border-ink-200 bg-ink-50 text-sm text-ink-400 cursor-not-allowed">
            </div>

            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium text-ink-700 mb-1.5">{{ __('phone_number') }}</label>
                    <input type="text" name="phone" value="{{ old('phone', $admin->phone) }}"
                        class="w-full px-4 py-2.5 rounded-xl border border-ink-200 focus:border-primary-400 focus:ring-2 focus:ring-primary-100 outline-none text-sm"
                        placeholder="08xx-xxxx-xxxx">
                </div>
                <div>
                    <label class="block text-xs font-medium text-ink-700 mb-1.5">{{ __('address') }}</label>
                    <input type="text" name="address" value="{{ old('address', $admin->address) }}"
                        class="w-full px-4 py-2.5 rounded-xl border border-ink-200 focus:border-primary-400 focus:ring-2 focus:ring-primary-100 outline-none text-sm"
                        placeholder="{{ __('address_placeholder') }}">
                </div>
            </div>

            {{-- Password Change --}}
            <div class="border-t border-ink-100 pt-4">
                <p class="text-xs font-semibold text-ink-600 uppercase tracking-wider mb-3">{{ __('change_password') }}</p>
                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-ink-700 mb-1.5">{{ __('current_password') }}</label>
                        <input type="password" name="old_password"
                            class="w-full px-4 py-2.5 rounded-xl border border-ink-200 focus:border-primary-400 focus:ring-2 focus:ring-primary-100 outline-none text-sm"
                            placeholder="{{ __('current_password_placeholder') }}">
                        @error('old_password')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-ink-700 mb-1.5">{{ __('new_password') }}</label>
                        <input type="password" name="new_password"
                            class="w-full px-4 py-2.5 rounded-xl border border-ink-200 focus:border-primary-400 focus:ring-2 focus:ring-primary-100 outline-none text-sm"
                            placeholder="{{ __('password_leave_blank') }}">
                        @error('new_password')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-3 pt-2">
                <button type="submit" class="px-8 py-3 bg-gradient-to-r from-primary-500 to-primary-700 text-white font-semibold rounded-xl hover:shadow-lg hover:shadow-primary-200 transition-all hover:-translate-y-0.5 text-sm">
                    {{ __('save_changes') }}
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
