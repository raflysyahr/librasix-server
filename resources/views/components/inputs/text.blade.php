<x-inputs.wrapper>
    <x-inputs.label :for="$name" :required="$required ?? false">{{ $label }}</x-inputs.label>
    <input 
        type="{{ $type ?? 'text' }}"
        name="{{ $name }}"
        id="{{ $name }}"
        value="{{ old($name, $value ?? null) }}"
        {{ $attributes->class([
            'w-full px-4 py-2.5 rounded-xl border border-ink-200 focus:border-primary-400 focus:ring-2 focus:ring-primary-100 outline-none text-sm transition-all',
            'border-red-400 bg-red-50' => $errors->has($name),
            'disabled:opacity-50' => $disabled ?? false
        ]) }}
        {{ $required ?? false ? 'required' : '' }}
        {{ $disabled ?? false ? 'disabled' : '' }}
        {{ $attributes->except(['class']) }}
    >
    @error($name)
        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
    @enderror
</x-inputs.wrapper>