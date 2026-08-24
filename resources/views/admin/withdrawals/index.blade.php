@extends('layouts.app')

@section('title', __('admin_withdrawal_page_title'))

@section('content')
<div class="max-w-5xl mx-auto px-4 py-8">

    <div class="mb-6">
        <h1 class="text-2xl font-bold text-ink-800 dark:text-ink-200">{{ __('admin_withdrawal_page_title') }}</h1>
        <p class="text-sm text-ink-500 dark:text-ink-400 mt-1">{{ __('admin_withdrawal_page_desc') }}</p>
    </div>

    {{-- Alert --}}
    @if(session('success'))
    <div class="mb-4 flex items-center gap-2 bg-green-50 border border-green-200 text-green-700 rounded-xl px-4 py-3 text-sm">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
        </svg>
        {{ session('success') }}
    </div>
    @endif

    {{-- Stats --}}
    <div class="grid grid-cols-2 gap-4 mb-6">
        @php
            $pending  = $withdrawals->where('status', 'pending')->count();
            $approved = $withdrawals->where('status', 'approved')->count();
            $rejected = $withdrawals->where('status', 'rejected')->count();
        @endphp
        <div class="bg-white relative rounded-xl border border-yellow-100 p-4 flex items-center gap-3">
            <div class="  w-9 h-9 bg-yellow-50 rounded-lg flex items-center justify-center">
                <svg class="w-5 h-5 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <div>
                <p class="text-xs text-ink-400">{{ __('admin_withdrawal_stat_pending') }}</p>
                <p class="text-xl dark:text-ink-200 font-bold text-ink-800">{{ $pending }}</p>
            </div>
        </div>
        <div class="bg-white rounded-xl border border-green-100 p-4 flex items-center gap-3">
            <div class="w-9 h-9 bg-green-50 rounded-lg flex items-center justify-center">
                <svg class="w-5 h-5 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
            </div>
            <div>
                <p class="text-xs text-ink-400">{{ __('admin_withdrawal_stat_approved') }}</p>
                <p class="text-xl dark:text-ink-200 font-bold text-ink-800">{{ $approved }}</p>
            </div>
        </div>
        <div class="bg-white rounded-xl border border-red-100 p-4 flex items-center gap-3">
            <div class="w-9 h-9 bg-red-50 rounded-lg flex items-center justify-center">
                <svg class="w-5 h-5 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </div>
            <div>
                <p class="text-xs text-ink-400">{{ __('admin_withdrawal_stat_rejected') }}</p>
                <p class="text-xl dark:text-ink-200 font-bold text-ink-800">{{ $rejected }}</p>
            </div>
        </div>
    </div>

    {{-- Table --}}
    <div class="bg-white rounded-2xl shadow-sm border border-ink-100 dark:border-ink-50/10 overflow-x-scroll no-scrollbar">
        <table class="w-full text-sm">
            <thead>
                <tr class="bg-ink-100 border-b border-ink-100">
                    <th class="text-left px-5 py-3 text-xs font-semibold text-ink-500 uppercase tracking-wider">{{ __('th_member') }}</th>
                    <th class="text-left px-5 py-3 text-xs font-semibold text-ink-500 uppercase tracking-wider">{{ __('admin_withdrawal_table_nominal') }}</th>
                    <th class="text-left px-5 py-3 text-xs font-semibold text-ink-500 uppercase tracking-wider">{{ __('admin_withdrawal_table_destination') }}</th>
                    <th class="text-left px-5 py-3 text-xs font-semibold text-ink-500 uppercase tracking-wider">{{ __('th_date') }}</th>
                    <th class="text-left px-5 py-3 text-xs font-semibold text-ink-500 uppercase tracking-wider">{{ __('th_status') }}</th>
                    <th class="text-left px-5 py-3 text-xs font-semibold text-ink-500 uppercase tracking-wider">{{ __('th_action') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-ink-50">
                @forelse($withdrawals as $wd)
                <tr class="hover:bg-ink-50/50 transition-colors">
                    <td class="px-5 py-3.5">
                        <p class="font-semibold text-ink-600">{{ $wd->user->name }}</p>
                        <p class="text-xs text-ink-400">{{ $wd->user->email }}</p>
                    </td>
                    <td class="px-5 py-3.5">
                        <span class="font-bold text-ink-600 truncate">
                            Rp {{ number_format($wd->amount, 0, ',', '.') }}
                        </span>
                    </td>
                    <td class="px-5 py-3.5">
                        <p class="font-medium text-ink-600">{{ strtoupper($wd->account_type) }}</p>
                        <p class="text-xs text-ink-400">{{ $wd->account_number }}</p>
                        <p class="text-xs text-ink-400">a.n {{ $wd->account_name }}</p>
                    </td>
                    <td class="px-5 py-3.5 text-xs text-ink-500 truncate">
                        {{ $wd->created_at->format('d M Y') }}<br>
                        {{ $wd->created_at->format('H:i') }}
                    </td>
                    <td class="px-5 py-3.5">
                        @if($wd->status === 'pending')
                            <span class="inline-flex items-center gap-1 bg-yellow-50 text-yellow-700 text-xs font-semibold px-2.5 py-1 rounded-full truncate">
                                <span class="w-1.5 h-1.5 bg-yellow-400 rounded-full"></span> {{ __('pending') }}
                            </span>
                        @elseif($wd->status === 'approved')
                            <span class="inline-flex items-center gap-1 bg-green-50 text-green-700 text-xs font-semibold px-2.5 py-1 rounded-full truncate">
                                <span class="w-1.5 h-1.5 bg-green-400 rounded-full"></span> {{ __('approved') }}
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 bg-red-50 text-red-700 text-xs font-semibold px-2.5 py-1 rounded-full truncate">
                                <span class="w-1.5 h-1.5 bg-red-400 rounded-full"></span> {{ __('rejected') }}
                            </span>
                        @endif
                    </td>
                    <td class="px-5 py-3.5">
                        @if($wd->status === 'pending')
                        <div class="flex gap-2">
                            <button onclick="approveWithdraw({{ $wd->id }})"
                                class="text-xs font-semibold text-white bg-green-500 hover:bg-green-600 px-3 py-1.5 rounded-lg transition-colors">
                                {{ __('admin_withdrawal_btn_approve') }}
                            </button>
                            <button onclick="rejectWithdraw({{ $wd->id }})"
                                class="text-xs font-semibold text-white bg-red-500 hover:bg-red-600 px-3 py-1.5 rounded-lg transition-colors">
                                {{ __('admin_withdrawal_btn_reject') }}
                            </button>
                        </div>
                        @elseif($wd->processed_at)
                        <p class="text-xs truncate text-ink-400">{{ $wd->processed_at->format('d M Y H:i') }}</p>
                        @if($wd->note)
                        <p class="text-xs text-ink-400 italic mt-0.5">{{ $wd->note }}</p>
                        @endif
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="px-5 py-16 text-center text-sm text-ink-400">
                        {{ __('admin_withdrawal_empty') }}
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>

        @if($withdrawals->hasPages())
        <div class="px-5 py-4 border-t border-ink-100">
            {{ $withdrawals->links() }}
        </div>
        @endif
    </div>
</div>

@php
    $approveTitle = __('admin_withdrawal_modal_approve_title');
    $rejectTitle = __('admin_withdrawal_modal_reject_title');
@endphp

{{-- Modal Konfirmasi --}}
<x-confirm-modal id="actionModal"
    title="—"
    confirmText="{{ __('admin_withdrawal_modal_confirm') }}"
    confirmClass="bg-green-500 hover:bg-green-600"
>
    <textarea id="modalNote" rows="3" placeholder="{{ __('admin_withdrawal_modal_note') }}"
        class="w-full text-sm border border-ink-200 rounded-xl p-3 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-400"></textarea>
</x-confirm-modal>

<script>
    let currentId     = null;
    let currentAction = null;

    function approveWithdraw(id) {
        currentId     = id;
        currentAction = 'approve';
        document.getElementById('actionModalTitle').textContent = '{{ $approveTitle }}'.replace(':id', id);
        document.getElementById('actionModalConfirmBtn').className =
            'flex-1 text-sm font-semibold text-white py-2.5 rounded-xl transition-colors bg-green-500 hover:bg-green-600';
        openConfirmModal('actionModal', performWithdrawAction);
    }

    function rejectWithdraw(id) {
        currentId     = id;
        currentAction = 'reject';
        document.getElementById('actionModalTitle').textContent = '{{ $rejectTitle }}'.replace(':id', id);
        document.getElementById('actionModalConfirmBtn').className =
            'flex-1 text-sm font-semibold text-white py-2.5 rounded-xl transition-colors bg-red-500 hover:bg-red-600';
        openConfirmModal('actionModal', performWithdrawAction);
    }

    function closeActionModal() {
        closeConfirmModal('actionModal');
        document.getElementById('modalNote').value = '';
        currentId = null; currentAction = null;
    }

    async function performWithdrawAction() {
        const note = document.getElementById('modalNote').value;
        const url  = `/admin/withdrawals/${currentId}/${currentAction}`;

        try {
            const res = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                },
                body: JSON.stringify({ note }),
            });

            const data = await res.json();
            if (!res.ok) throw new Error(data.message);

            closeActionModal();
            location.reload();
        } catch (err) {
            alert('Error: ' + err.message);
        }
    }
</script>
@endsection

