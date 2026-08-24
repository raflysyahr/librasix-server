{{-- resources/views/admin/publishers/index.blade.php --}}
@extends('layouts.app')
@section('title', __('publishers_page_title'))

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="flex items-center justify-between mb-6">
        <h1 class="font-display text-2xl font-bold text-ink-900">{{ __('publishers_page_title') }}</h1>
        <a href="{{ route('admin.publishers.create') }}" class="flex items-center gap-2 px-4 py-2.5 bg-gradient-to-r from-primary-500 to-primary-700 text-white text-sm font-semibold rounded-xl hover:shadow-lg hover:shadow-primary-200 transition-all">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            {{ __('add_publisher') }}
        </a>
    </div>
    <div class="bg-white rounded-2xl shadow-sm border border-ink-100 overflow-x-scroll">
        <table class="w-full text-sm">
            <thead>
                <tr class="bg-ink-50 text-left">
                    <th class="px-5 py-3 text-xs font-semibold text-ink-500 uppercase">{{ __('th_name') }}</th>
                    <th class="px-5 py-3 text-xs font-semibold text-ink-500 uppercase">{{ __('city') }}</th>
                    <th class="px-5 py-3 text-xs font-semibold text-ink-500 uppercase">{{ __('website') }}</th>
                    <th class="px-5 py-3 text-xs font-semibold text-ink-500 uppercase">{{ __('th_books_count') }}</th>
                    <th class="px-5 py-3 text-xs font-semibold text-ink-500 uppercase">{{ __('th_action') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-ink-200">
                @forelse($publishers as $pub)
                <tr class="hover:bg-ink-50/50 transition-colors">
                    <td class="px-5 py-3.5 font-medium text-ink-800 text-xs">{{ $pub->name }}</td>
                    <td class="px-5 py-3.5 text-xs text-ink-500">{{ $pub->city ?? '—' }}</td>
                    <td class="px-5 py-3.5 text-xs">
                        @if($pub->website)
                            <a href="{{ $pub->website }}" target="_blank" class="text-primary-600 hover:underline">{{ Str::limit($pub->website, 30) }}</a>
                        @else
                            <span class="text-ink-400">—</span>
                        @endif
                    </td>
                    <td class="px-5 py-3.5">
                        <a href="{{ route('books.index', ['publisher' => $pub->id]) }}" class="text-xs text-primary-600 font-medium hover:underline">{{ __('publishers_books_count', ['count' => $pub->books_count]) }}</a>
                    </td>
                    <td class="px-5 py-3.5">
                        <div class="flex items-center gap-2">
                            <a href="{{ route('admin.publishers.edit', $pub) }}" class="p-1.5 bg-blue-50 text-blue-600 rounded-lg hover:bg-blue-100 transition-colors">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            </a>
                            <button type="button" onclick="openDeleteModal('{{ route('admin.publishers.destroy', $pub) }}', '{{ addslashes($pub->name) }}')" class="p-1.5 bg-red-50 text-red-600 rounded-lg hover:bg-red-100 transition-colors">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="5" class="px-5 py-8 text-center text-sm text-ink-400">{{ __('no_publishers_yet') }}</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="px-5 py-3 border-t border-ink-100">{{ $publishers->links() }}</div>
    </div>

    <div id="deletePublisherModal" class="fixed inset-0 z-50 flex items-center justify-center" role="dialog" style="display: none;">
        <div class="absolute inset-0 bg-ink-900/50 backdrop-blur-sm" onclick="closeDeleteModal()"></div>
        <div class="relative bg-white rounded-2xl shadow-xl max-w-md w-full mx-4 p-6">
            <div class="text-center">
                <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                </div>
                <h3 class="font-display text-xl font-bold text-ink-900 mb-2">{{ __('delete_publisher') }}</h3>
                <p class="text-ink-600 mb-6">{!! __('confirm_delete_publisher', ['name' => '<span id="modalPublisherName" class="font-semibold text-ink-800"></span>']) !!}</p>
                <div class="flex gap-3">
                    <button type="button" onclick="closeDeleteModal()" class="flex-1 px-4 py-2.5 border border-ink-300 text-ink-700 font-semibold rounded-xl hover:bg-ink-100 transition-colors">
                        {{ __('cancel') }}
                    </button>
                    <form id="deletePublisherForm" method="POST" class="flex-1">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="w-full px-4 py-2.5 bg-red-500 hover:bg-red-600 text-white font-semibold rounded-xl transition-colors">
                            {{ __('yes_delete') }}
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function openDeleteModal(url, name) {
    document.getElementById('deletePublisherModal').style.display = 'flex';
    document.getElementById('modalPublisherName').textContent = name;
    document.getElementById('deletePublisherForm').action = url;
}

function closeDeleteModal() {
    document.getElementById('deletePublisherModal').style.display = 'none';
}
</script>
@endsection
