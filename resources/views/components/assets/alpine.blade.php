@php
    $mode = env('ASSET_MODE', 'online');
@endphp

@if($mode === 'offline')
    <script defer src="{{ asset('build/assets/alpinejs.min.js') }}"></script>
@else
    <script
        defer
        src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"
        integrity="sha384-X9kJyAubVxnP0hcA+AMMs21U445qsnqhnUF8EBlEpP3a42Kh/JwWjlv2ZcvGfphb"
        crossorigin="anonymous">
    </script>
@endif
