@props([
    'id' => 'confirmModal',
    'title' => __('modal_confirm_title'),
    'confirmText' => __('modal_confirm'),
    'confirmClass' => 'bg-red-500 hover:bg-red-600',
    'cancelText' => __('cancel'),
])

<div id="{{ $id }}" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-sm mx-4 p-6">
        <h3 id="{{ $id }}Title" class="text-base font-bold text-ink-800 dark:text-ink-200 mb-2">{{ $title }}</h3>
        <div class="text-sm text-ink-500 mb-6">
            {{ $slot }}
        </div>
        <div class="flex gap-3">
            <button type="button" onclick="closeConfirmModal('{{ $id }}')"
                class="flex-1 text-sm font-semibold text-ink-600 bg-ink-100 hover:bg-ink-200 py-2.5 rounded-xl transition-colors">
                {{ $cancelText }}
            </button>
            <button type="button" id="{{ $id }}ConfirmBtn" onclick="executeConfirm('{{ $id }}')"
                class="flex-1 text-sm font-semibold text-white py-2.5 rounded-xl transition-colors {{ $confirmClass }}">
                {{ $confirmText }}
            </button>
        </div>
    </div>
</div>
