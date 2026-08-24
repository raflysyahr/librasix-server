{{-- resources/views/admin/users/index.blade.php --}}
@extends('layouts.app')
@section('title', __('member_list'))

@section('content')
<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="font-display text-2xl font-bold text-ink-900">{{ __('member_list') }}</h1>
            <p class="text-ink-500 text-sm mt-0.5">{{ __('registered_members', ['count' => \App\Modules\User\Models\User::where('role','user')->count()]) }}</p>
        </div>
    </div>

    {{-- Search --}}
    <form method="GET" class="mb-6">
        <div class="relative max-w-sm">
            <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-ink-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="{{ __('search_name_email') }}"
                class="w-full pl-9 pr-4 py-2.5 rounded-xl border border-ink-200 focus:border-primary-400 focus:ring-2 focus:ring-primary-100 outline-none text-sm bg-white">
        </div>
    </form>

    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
        @foreach(\App\Modules\User\Models\User::where('role','user')->when(request('search'), fn($q) => $q->where('name','like','%'.request('search').'%')->orWhere('email','like','%'.request('search').'%'))->withCount(['loans','activeLoans','overdueLoans'])->paginate(12) as $user)
        <div class="bg-white rounded-2xl p-5 shadow-sm border border-ink-100 hover-lift stagger-{{ ($loop->index % 3) + 1 }}">
            <div class="flex items-start gap-3 mb-4">
                <div class="w-12 h-12 bg-gradient-to-br from-primary-200 to-primary-500 rounded-xl flex items-center justify-center text-white font-display text-lg font-bold flex-shrink-0">
                    {{ strtoupper(substr($user->name, 0, 1)) }}
                </div>
                <div class="flex-1 min-w-0">
                    <p class="font-semibold text-ink-900 text-sm truncate">{{ $user->name }}</p>
                    <p class="text-xs text-ink-400 truncate">{{ $user->email }}</p>
                    <p class="text-xs text-ink-400">{{ '@'.$user->username }}</p>
                </div>
                <span class="w-2 h-2 rounded-full mt-1.5 {{ $user->is_active ? 'bg-emerald-400' : 'bg-red-400' }}"></span>
            </div>

            <div class="grid grid-cols-3 gap-2 mb-4">
                <div class="text-center bg-ink-50 rounded-xl p-2">
                    <p class="font-bold text-ink-800 text-sm">{{ $user->loans_count }}</p>
                    <p class="text-xs text-ink-400">{{ __('total') }}</p>
                </div>
                <div class="text-center bg-blue-50 rounded-xl p-2">
                    <p class="font-bold text-blue-700 text-sm">{{ $user->active_loans_count }}</p>
                    <p class="text-xs text-ink-400">{{ __('active_label') }}</p>
                </div>
                <div class="text-center {{ $user->overdue_loans_count > 0 ? 'bg-red-50' : 'bg-ink-50' }} rounded-xl p-2">
                    <p class="font-bold {{ $user->overdue_loans_count > 0 ? 'text-red-600' : 'text-ink-800' }} text-sm">{{ $user->overdue_loans_count }}</p>
                    <p class="text-xs text-ink-400">{{ __('overdue_label') }}</p>
                </div>
            </div>

            @php $totalUnpaid = $user->totalFines(); @endphp
            @if($totalUnpaid > 0)
            <div class="mb-3 px-2.5 py-1.5 bg-red-50 rounded-lg border border-red-100">
                <p class="text-xs text-red-600 font-medium">⚠️ {{ __('fine_amount', ['amount' => number_format($totalUnpaid, 0, ',', '.')]) }}</p>
            </div>
            @endif

            <a href="{{ route('admin.users.stats', $user) }}" class="block w-full text-center py-2 border border-primary-200 text-primary-700 text-xs font-semibold rounded-xl hover:bg-primary-50/10 transition-colors">
                {{ __('view_full_stats') }}
            </a>
        </div>
        @endforeach
    </div>
</div>
@endsection
