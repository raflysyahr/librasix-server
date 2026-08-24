<div>
    @if(!isset($label) || $label)
        <label class="block text-xs font-medium text-ink-700 mb-1.5">
            {{ $label ?? $slot }}
            @if(isset($required) && $required)<span class="text-red-500">*</span>@endif
        </label>
    @endif
    {{ $slot }}
    @error($name)
        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
    @enderror
</div>