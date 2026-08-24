<x-inputs.wrapper>
    <x-inputs.label :for="$name" :required="$required ?? false">{{ $label }}</x-inputs.label>
    <textarea 
        name="{{ $name }}" 
        id="{{ $name }}"
        rows="{{ $rows ?? 4 }}"
        {{ $attributes->class([
            'w-full px-4 py-2.5 rounded-xl border border-ink-200 focus:border-primary-400 focus:ring-2 focus:ring-primary-100 outline-none text-sm transition-all resize-none',
            'border-red-400 bg-red-50' => $errors->has($name)
        ]) }}
        {{ $required ?? false ? 'required' : '' }}
    >{{ old($name, $value ?? null) }}</textarea>
    @error($name)
        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
    @enderror
</x-inputs.wrapper>