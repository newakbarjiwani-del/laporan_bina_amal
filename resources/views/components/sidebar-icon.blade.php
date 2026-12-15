@props([
    'name' => 'default',
])

@php
    $paths = [
        'dashboard' => 'M4 10.5 12 4l8 6.5V20a1 1 0 0 1-1 1h-5v-6H10v6H5a1 1 0 0 1-1-1v-9.5Z',
        'laporan' => 'M5 19V9h3v10H5Zm5.5 0V5h3v14h-3ZM16 19v-6h3v6h-3Z',
        'master' => 'M4 7.5 12 3l8 4.5V11l-8 4.5L4 11V7.5Zm0 5.8 8 4.5 8-4.5V17L12 21.5 4 17v-3.7Z',
        'keuangan' => 'M4 7h16v3H4V7Zm0 5h10v3H4v-3Zm0 5h16v3H4v-3Z',
        'cashless' => 'M3.5 7.5A1.5 1.5 0 0 1 5 6h14a1.5 1.5 0 0 1 1.5 1.5v9A1.5 1.5 0 0 1 19 18H5A1.5 1.5 0 0 1 3.5 16.5v-9ZM5 10h14M8 14h4',
        'kantin' => 'M7 4h2v7a2 2 0 0 1-2 2V20H5v-7a2 2 0 0 1-2-2V4h2v5h2V4Zm8.5 0L17 12h1.5L20 4h1.5l-2 16H16l-2-16h1.5Z',
        'default' => 'M10 4H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-8l-2-2z',
    ];
    $path = $paths[$name] ?? $paths['default'];
@endphp

<span {{ $attributes->class(['side-icon']) }} aria-hidden="true">
    <svg viewBox="0 0 24 24" fill="none">
        <path d="{{ $path }}" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
    </svg>
</span>
