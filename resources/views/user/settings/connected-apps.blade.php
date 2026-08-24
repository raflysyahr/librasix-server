{{-- resources/views/user/settings/connected-apps.blade.php --}}
@extends('layouts.app')
@section('title', __('connected_apps_title'))

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

    <div class="mb-6">
        <h1 class="font-display text-2xl font-bold text-ink-900">{{ __('connected_apps_title') }}</h1>
        <p class="text-ink-500 text-sm mt-0.5">{{ __('connected_apps_description') }}</p>
    </div>

    {{-- Banner penjelas — halaman ini untuk device mobile via OAuth, bukan sesi web --}}
    <div class="mb-6 px-4 py-3 bg-sky-50 border border-sky-200 rounded-xl text-sm text-sky-800 flex items-start gap-2">
        <svg class="w-4 h-4 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <span>{{ __('connected_apps_banner') }}</span>
    </div>

    @if(session('success'))
        <div class="mb-6 px-4 py-3 bg-emerald-50 border border-emerald-200 rounded-xl text-sm text-emerald-700">
            {{ session('success') }}
        </div>
    @endif

    @if($devices->isEmpty())
        <div class="glass-card rounded-2xl shadow-xl p-10 text-center">
            <div class="w-14 h-14 bg-ink-100 rounded-2xl flex items-center justify-center mx-auto mb-4">
                <svg class="w-7 h-7 text-ink-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
            </div>
            <p class="text-ink-500 text-sm">{{ __('connected_apps_empty') }}</p>
        </div>
    @else
        {{-- Total device --}}
        <div class="mb-6 flex items-center justify-between">
            <p class="text-sm text-ink-600">
                {{ __('connected_apps_count', ['count' => $devices->count()]) }}
                <span class="text-ink-400">· {{ __('connected_apps_total_tokens', ['count' => $totalTokens]) }}</span>
            </p>
            <form method="POST" action="{{ route('user.settings.connected-apps.revoke-all') }}" onsubmit="return confirm('{{ __('connected_apps_revoke_all_confirm') }}')">
                @csrf
                <button type="submit" class="px-3 py-1.5 text-xs font-bold text-red-600 hover:text-red-700 hover:bg-red-50 rounded-lg transition-colors">
                    {{ __('connected_apps_revoke_all') }}
                </button>
            </form>
        </div>

        {{-- List device --}}
        <div class="space-y-3">
            @foreach($devices as $device)
                <div class="glass-card rounded-2xl shadow-sm p-5 flex items-center justify-between gap-4">
                    <div class="flex items-start gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-xl bg-primary-100 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                        </div>
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-ink-900 break-all">{{ $device->device_info ? \Illuminate\Support\Str::limit($device->device_info, 80) : __('connected_apps_unknown_device') }}</p>
                            <p class="text-xs text-ink-500 mt-1">
                                {{ __('connected_apps_connected_at') }}: {{ \Carbon\Carbon::parse($device->created_at)->diffForHumans() }}
                                @if($device->last_active)
                                    · {{ __('connected_apps_last_active') }}: {{ \Carbon\Carbon::parse($device->last_active)->diffForHumans() }}
                                @endif
                            </p>
                            <p class="text-xs text-ink-400 mt-0.5">{{ $device->token_count }} token aktif</p>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('user.settings.connected-apps.revoke', $device->family_id) }}" onsubmit="return confirm('{{ __('connected_apps_revoke_confirm') }}')">
                        @csrf
                        <button type="submit" class="px-3 py-1.5 text-xs font-bold text-red-600 hover:text-red-700 hover:bg-red-50 rounded-lg transition-colors shrink-0">
                            {{ __('connected_apps_revoke') }}
                        </button>
                    </form>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
