<x-inputs.wrapper>
    <x-inputs.label :for="$name" :required="$required ?? false">{{ $label }}</x-inputs.label>
    <select 
        name="{{ $name }}" 
        id="{{ $name }}"
        {{ $attributes->class([
            'w-full px-3 py-2.5 rounded-xl border border-ink-200 focus:border-primary-400 focus:ring-2 focus:ring-primary-100 outline-none text-sm transition-all',
            'border-red-400' => $errors->has($name)
        ]) }}
        {{ $required ?? false ? 'required' : '' }}
        {{ $attributes->except(['class']) }}
    >
        {{ $slot }}
    </select>
    @error($name)
        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
    @enderror
</x-inputs.wrapper>