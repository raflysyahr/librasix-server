<x-inputs.wrapper>
    <x-inputs.label :for="$name" :required="$required ?? false">{{ $label }}</x-inputs.label>
    <input type="file" name="{{ $name }}" id="{{ $name }}" accept="{{ $accept ?? '' }}"
        class="w-full text-sm text-ink-600 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-primary-50 file:text-primary-700 hover:file:bg-primary-100 transition-colors border border-ink-200 rounded-lg px-3 py-2 focus:ring-2 focus:ring-primary-400 focus:border-primary-400 outline-none">
</x-inputs.wrapper>