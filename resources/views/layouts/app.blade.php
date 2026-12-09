<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Beranda') — {{ config('app.name') }}</title>
    <meta name="description" content="@yield('meta_description', 'Sistem laporan pembayaran Yayasan Bina Amal.')">
    <link rel="icon" href="{{ asset('logo.png') }}" type="image/png">
    <script>
        (() => {
            const key = 'bina-amal-theme';
            const saved = localStorage.getItem(key);
            const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            const theme = saved === 'dark' || saved === 'light' ? saved : (prefersDark ? 'dark' : 'light');
            document.documentElement.classList.toggle('dark', theme === 'dark');
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
@php
    $flashToasts = session('toasts');

    if (! is_array($flashToasts)) {
        $flashToasts = [];

        if (session('status')) {
            $flashToasts[] = ['type' => 'success', 'text' => session('status')];
        }

        if (isset($errors) && $errors->any()) {
            foreach ($errors->all() as $message) {
                $flashToasts[] = ['type' => 'error', 'text' => $message];
            }
        }
    }
@endphp
<body class="@yield('body_class', 'bg-dash min-h-screen')" @if ($flashToasts !== []) data-toasts='@json($flashToasts)' @endif>
    <div id="top-loading-bar" class="top-loading-bar" aria-hidden="true">
        <div class="top-loading-bar__peg"></div>
    </div>
    @yield('content')
    @stack('scripts')
</body>
</html>
