@extends('layouts.app')

@section('body_class', 'bg-dash min-h-screen')

@php
    $user = auth()->user();
    $initials = strtoupper(substr((string) $user->users, 0, 2));
    $navItems = [
        [
            'label' => 'Beranda',
            'href' => route('dashboard'),
            'active' => request()->routeIs('dashboard'),
            'icon' => 'overview',
        ],
        [
            'label' => 'Laporan',
            'href' => route('laporan.index'),
            'active' => request()->routeIs('laporan.*'),
            'icon' => 'laporan',
        ],
    ];
@endphp

@section('content')
<div class="min-h-screen lg:flex">
    <aside class="relative z-20 border-b border-white/10 bg-forest-deep text-white print:hidden lg:sticky lg:top-0 lg:flex lg:h-screen lg:w-[272px] lg:shrink-0 lg:flex-col lg:border-b-0 lg:border-r lg:border-white/10">
        <div class="pointer-events-none absolute inset-0 opacity-30" aria-hidden="true">
            <div class="absolute inset-0 bg-[linear-gradient(rgba(255,255,255,0.03)_1px,transparent_1px),linear-gradient(90deg,rgba(255,255,255,0.03)_1px,transparent_1px)] bg-size-[32px_32px]"></div>
        </div>

        <div class="relative flex h-full flex-col">
            <div class="border-b border-white/10 px-5 py-5">
                <div class="flex items-center gap-3">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center border border-white/15 bg-white p-1">
                        <img src="{{ asset('logo.png') }}" alt="Logo Bina Amal" class="h-full w-full object-contain" width="48" height="48">
                    </div>
                    <div class="min-w-0">
                        <p class="font-display text-[10px] font-semibold tracking-[0.22em] text-sun-soft uppercase">Bina Amal</p>
                        <h1 class="font-display truncate text-base font-bold tracking-tight">Portal Laporan</h1>
                    </div>
                </div>
            </div>

            <nav class="flex-1 overflow-y-auto px-3 py-5" aria-label="Menu utama">
                <p class="mb-2 px-3 text-[10px] font-semibold tracking-[0.18em] text-white/35 uppercase">Menu</p>
                <ul class="space-y-1">
                    @foreach ($navItems as $item)
                        <li>
                            <a
                                href="{{ $item['href'] }}"
                                @class([
                                    'group relative flex items-center gap-3 px-3 py-2.5 text-sm transition',
                                    'bg-white/10 font-semibold text-white' => $item['active'],
                                    'text-white/55 hover:bg-white/5 hover:text-white' => ! $item['active'],
                                ])
                            >
                                @if ($item['active'])
                                    <span class="absolute inset-y-0 left-0 w-0.5 bg-leaf-bright"></span>
                                @endif
                                <span @class([
                                    'flex h-8 w-8 shrink-0 items-center justify-center border transition',
                                    'border-leaf-bright/40 bg-leaf-bright/15 text-sun-soft' => $item['active'],
                                    'border-white/10 bg-white/5 text-white/45 group-hover:text-white' => ! $item['active'],
                                ])>
                                    @if ($item['icon'] === 'overview')
                                        <svg class="h-4 w-4" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M2 2h5v5H2V2Zm7 0h5v5H9V2ZM2 9h5v5H2V9Zm7 0h5v5H9V9Z" stroke="currentColor" stroke-width="1.4"/></svg>
                                    @else
                                        <svg class="h-4 w-4" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3 2h10v12H3V2Z" stroke="currentColor" stroke-width="1.4"/><path d="M5 5h6M5 8h6M5 11h4" stroke="currentColor" stroke-width="1.4"/></svg>
                                    @endif
                                </span>
                                <span class="flex-1">{{ $item['label'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>

                @if (! is_null($schoolCount ?? null) || ! is_null($userCount ?? null))
                    <div class="mt-8 mx-1 border border-white/10 bg-white/[0.04] px-4 py-4">
                        <p class="text-[10px] font-semibold tracking-[0.18em] text-white/35 uppercase">Sistem</p>
                        <dl class="mt-3 space-y-2.5 text-sm">
                            @if (! is_null($schoolCount ?? null))
                                <div class="flex items-center justify-between gap-3">
                                    <dt class="text-white/50">Unit</dt>
                                    <dd class="font-display font-semibold text-white">{{ number_format($schoolCount) }}</dd>
                                </div>
                            @endif
                            @if (! is_null($userCount ?? null))
                                <div class="flex items-center justify-between gap-3">
                                    <dt class="text-white/50">Akun</dt>
                                    <dd class="font-display font-semibold text-white">{{ number_format($userCount) }}</dd>
                                </div>
                            @endif
                        </dl>
                    </div>
                @endif
            </nav>

            <div class="mt-auto border-t border-white/10 bg-black/20 px-4 py-4">
                <div class="flex items-center gap-3 px-1 py-1">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center border border-leaf-bright/30 bg-leaf-bright/10 font-display text-sm font-bold text-sun-soft">
                        {{ $initials }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold text-white">{{ $user->displayName() }}</p>
                        <p class="truncate text-xs text-white/45">{{ $user->users }} · {{ $user->kel }}</p>
                    </div>
                </div>
                <form method="POST" action="{{ route('logout') }}" class="mt-3">
                    @csrf
                    <button type="submit" class="flex w-full items-center justify-center gap-2 border border-white/15 bg-white/5 px-3 py-2.5 text-sm text-white/75 transition hover:bg-white/10 hover:text-white">
                        Keluar
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <div class="flex min-w-0 flex-1 flex-col">
        <header class="sticky top-0 z-10 flex items-center justify-between gap-4 border-b border-mist bg-white/90 px-5 py-3.5 backdrop-blur print:hidden sm:px-8 lg:px-10">
            <div>
                <p class="text-[11px] font-semibold tracking-[0.16em] text-ink-soft uppercase">Yayasan Bina Amal</p>
                <p class="font-display text-sm font-semibold text-forest-deep">@yield('title', 'Beranda')</p>
            </div>
            <div class="hidden items-center gap-2 text-xs text-ink-soft sm:flex">
                <span class="h-2 w-2 bg-leaf-bright"></span>
                Sistem aktif
            </div>
        </header>

        <main class="min-w-0 flex-1 px-5 py-7 sm:px-8 lg:px-10 print:px-0 print:py-0">
            @yield('dashboard_content')
        </main>
    </div>
</div>
@endsection
