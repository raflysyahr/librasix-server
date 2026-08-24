@php
    $mode = env('ASSET_MODE', 'online');
@endphp

@if($mode === 'offline')
    {{-- Local fonts: variable woff2 sudah di-download --}}
    <link href="{{ asset('build/assets/fonts/dmsans-playfair.css') }}" rel="stylesheet">
@else
    {{-- Google Fonts CDN --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700;900&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
@endif
