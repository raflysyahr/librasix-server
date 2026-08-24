{{-- resources/views/user/notifications.blade.php --}}
@extends('layouts.app')
@section('title', __('notifications_page_title'))

@section('content')
<div class="max-w-2xl mx-auto px-4 sm:px-6 py-8">
    <h1 class="font-display text-2xl font-bold text-ink-900 mb-6">{{ __('notifications_page_title') }}</h1>
    
    <div class="bg-white rounded-2xl shadow-sm border border-ink-100 overflow-hidden">
        @forelse($notifications as $notif)
            <a href="{{ $notif->action_url ? $notif->action_url : '#' }}" 
               onclick="event.preventDefault(); markAsRead({{ $notif->id }}, this.href)"
               class="flex items-start gap-3 p-4 hover:bg-primary-50/50 transition-colors border-b border-ink-200 {{ !$notif->is_read ? 'bg-primary-50/30' : '' }}">
                <div class="w-2 h-2 rounded-full mt-2 flex-shrink-0 {{ !$notif->is_read ? 'bg-primary-500' : 'bg-ink-200' }}"></div>
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-medium text-ink-800">{{ $notif->title }}</p>
                    <p class="text-xs text-ink-500 mt-0.5">{{ $notif->message }}</p>
                    <p class="text-xs text-ink-400 mt-1">{{ $notif->created_at->diffForHumans() }}</p>
                </div>
                @if($notif->action_url)
                    <svg class="w-4 h-4 text-ink-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                @endif
            </a>
        @empty
            <div class="p-8 text-center text-ink-400">{{ __('notifications_empty') }}</div>
        @endforelse
        
        @if($notifications->hasPages())
            <div class="p-4 border-t border-ink-100">
                {{ $notifications->links() }}
            </div>
        @endif
    </div>
</div>
@endsection