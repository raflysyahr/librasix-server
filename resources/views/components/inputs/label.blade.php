@if(!isset($labelHidden) || !$labelHidden)
    <label class="block text-xs font-medium text-ink-700 mb-1.5" for="{{ $for ?? '' }}">
        {{ $slot }}
        @if(isset($required) && $required)<span class="text-red-500">*</span>@endif
    </label>
@endif