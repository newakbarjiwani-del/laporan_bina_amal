@extends('layouts.app')

@section('body_class', 'bg-yayasan min-h-screen')

@php
    $user = auth()->user();
    $initials = strtoupper(substr((string) $user->users, 0, 2));
    $displayName = filled($user->ket) ? $user->ket : $user->users;
    $portal = \App\Support\Portal::key();
    $menuGroups = config(\App\Support\Portal::menuConfig(), []);
    $dashboardRoute = \App\Support\Portal::dashboardRoute();
    $brandLabel = \App\Support\Portal::brandLabel();
    $roleLabel = \App\Support\Portal::roleLabel();
    $topbarCounts = \App\Support\YayasanLookups::topbarCounts();
    $topbarSchoolCount = $topbarCounts['schools'];
    $topbarKelasCount = $topbarCounts['kelas'];
    $topbarAkunCount = $topbarCounts['akun'];
    $topbarDate = now()->locale('id')->translatedFormat('l, d F Y');
@endphp

@section('content')
<div class="min-h-screen">
    <button type="button" class="sidebar-backdrop print:hidden" data-sidebar-backdrop aria-hidden="true" tabindex="-1"></button>

    <aside id="app-sidebar" class="sidebar-shell sidebar-rail print:hidden" data-sidebar aria-label="Navigasi {{ $brandLabel }}">
        <div class="sidebar-waves" aria-hidden="true">
            <svg class="sidebar-waves__svg" viewBox="0 0 400 320" preserveAspectRatio="none">
                <path d="M-30 190 C50 120 110 250 180 175 C255 95 300 240 390 155 C430 120 455 110 480 95 L480 340 L-30 340 Z" fill="rgba(37,99,235,0.35)"/>
                <path d="M-30 225 C60 165 125 275 200 205 C275 140 330 265 420 195 L480 340 L-30 340 Z" fill="rgba(59,130,246,0.22)"/>
                <path d="M-30 255 C75 205 140 295 220 240 C300 185 350 290 480 230 L480 340 L-30 340 Z" fill="rgba(15,23,42,0.28)"/>
            </svg>
        </div>

        <div class="border-b soft-divider px-4 py-4">
            <div class="flex items-center justify-between gap-3">
                <div class="flex min-w-0 items-center gap-3">
                    <div class="sidebar-logo-box flex h-10 w-10 shrink-0 items-center justify-center p-1">
                        <img src="{{ asset('logo.png') }}" alt="Logo Bina Amal" class="h-full w-full object-contain" width="40" height="40">
                    </div>
                    <div class="min-w-0">
                        <p class="text-[10px] font-semibold tracking-[0.16em] text-slate-400 uppercase">{{ $brandLabel }}</p>
                        <h1 class="truncate text-[0.95rem] font-bold text-white">Bina Amal</h1>
                    </div>
                </div>
                <button type="button" class="topbar-menu-btn border-white/15 bg-white/5 text-white hover:bg-white/10 dark:border-white/15 dark:bg-white/5 dark:text-white dark:hover:bg-white/10" data-sidebar-close aria-label="Tutup menu">
                    <svg viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M4 4l8 8M12 4l-8 8" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                </button>
            </div>
        </div>

        <nav class="flex-1 overflow-y-auto px-3 py-4" aria-label="Menu {{ $brandLabel }}" data-side-nav>
            <p class="side-nav-label">Navigasi</p>

            <a
                href="{{ route($dashboardRoute) }}"
                @class([
                    'side-link side-link--top mb-1',
                    'side-link-active' => request()->routeIs($dashboardRoute) && ! request()->filled('nav'),
                ])
            >
                <span class="flex min-w-0 items-center gap-2.5">
                    <x-sidebar-icon name="dashboard" />
                    <span class="truncate">Dashboard</span>
                </span>
            </a>

            @foreach ($menuGroups as $group)
                @php
                    $groupActive = collect($group['items'])->contains(function (array $item): bool {
                        return ($item['enabled'] ?? false)
                            && filled($item['active'] ?? null)
                            && request()->routeIs($item['active']);
                    });
                    $pendingCount = collect($group['items'])->reject(fn (array $item): bool => (bool) ($item['enabled'] ?? false))->count();
                    $groupIcon = match ($group['key'] ?? '') {
                        'laporan' => 'laporan',
                        'master' => 'master',
                        'keuangan' => 'keuangan',
                        'cashless' => 'cashless',
                        'kantin' => 'kantin',
                        default => 'default',
                    };
                @endphp
                <div
                    class="side-group mb-1 {{ $groupActive ? 'is-open has-active' : '' }}"
                    data-side-group
                    data-side-group-key="{{ $group['key'] }}"
                >
                    <button
                        type="button"
                        @class([
                            'side-group-toggle',
                            'side-group-toggle-active' => $groupActive,
                        ])
                        data-side-toggle
                        aria-expanded="{{ $groupActive ? 'true' : 'false' }}"
                    >
                        <span class="flex min-w-0 items-center gap-2.5">
                            <x-sidebar-icon :name="$groupIcon" />
                            <span class="truncate">{{ $group['label'] }}</span>
                        </span>
                        <span class="flex shrink-0 items-center gap-1.5">
                            @if ($pendingCount > 0)
                                <span class="side-pending" title="{{ $pendingCount }} menu belum aktif">{{ $pendingCount }}</span>
                            @endif
                            <svg class="chevron h-3.5 w-3.5 shrink-0 opacity-70" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M4 6l4 4 4-4" stroke="currentColor" stroke-width="1.5"/></svg>
                        </span>
                    </button>
                    <div class="side-submenu">
                        <ul class="side-submenu-inner">
                            @foreach ($group['items'] as $item)
                                <li>
                                    @if (($item['enabled'] ?? false) && filled($item['route'] ?? null))
                                        @php
                                            $isActive = filled($item['active'] ?? null) && request()->routeIs($item['active']);
                                        @endphp
                                        <a href="{{ route($item['route']) }}" @class(['side-link side-link--child', 'side-link-active' => $isActive])>
                                            <span class="side-link__dot" aria-hidden="true"></span>
                                            <span class="truncate">{{ $item['label'] }}</span>
                                        </a>
                                    @else
                                        <span class="side-link side-link--child cursor-default opacity-55">
                                            <span class="side-link__dot" aria-hidden="true"></span>
                                            <span class="truncate">{{ $item['label'] }}</span>
                                            <span class="badge-soon">Segera</span>
                                        </span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endforeach
        </nav>

        <div class="mt-auto px-3 pb-4 pt-2">
            <div class="sidebar-profile mb-3 flex items-center gap-3 px-3 py-2.5">
                <div class="avatar-online">{{ $initials }}</div>
                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold text-white">{{ $user->displayName() }}</p>
                    <p class="text-[11px] text-slate-400">{{ $user->users }} · {{ $user->kel }}</p>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn-sidebar">
                    <svg class="h-4 w-4" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M6 3H3.5A1.5 1.5 0 0 0 2 4.5v7A1.5 1.5 0 0 0 3.5 13H6M10 11l3-3-3-3M13 8H6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    Keluar
                </button>
            </form>
        </div>
    </aside>

    <div class="sidebar-offset flex min-h-screen min-w-0 flex-col">
        <header class="topbar-shell sticky top-0 z-10 border-b px-4 py-3 sm:px-6">
            <div class="flex items-center justify-between gap-3">
                <div class="flex min-w-0 items-center gap-2.5">
                    <button type="button" class="topbar-menu-btn" data-sidebar-open aria-controls="app-sidebar" aria-expanded="false" aria-label="Buka menu">
                        <svg viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M2.5 4h11M2.5 8h11M2.5 12h11" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                    </button>
                    <div class="min-w-0">
                        <p class="truncate text-xs font-medium text-[#78716c] dark:text-[#a8a29e]">{{ $topbarDate }}</p>
                        <div class="mt-0.5 flex min-w-0 items-center gap-2">
                            <div class="avatar-online hidden h-8 w-8 shrink-0 sm:flex">{{ $initials }}</div>
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-[#1c1917] dark:text-[#f5f4f1]">{{ $displayName }}</p>
                                <p class="truncate text-xs text-[#57534e] dark:text-[#a8a29e]">{{ $user->users }} · {{ $roleLabel }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex shrink-0 items-center gap-2">
                    <div class="topbar-chip hidden md:inline-flex">
                        <span class="topbar-chip__label">Sekolah</span>
                        <span class="topbar-chip__value">{{ number_format($topbarSchoolCount) }}</span>
                    </div>
                    <div class="topbar-chip hidden md:inline-flex">
                        <span class="topbar-chip__label">Kelas</span>
                        <span class="topbar-chip__value">{{ number_format($topbarKelasCount) }}</span>
                    </div>
                    <div class="topbar-chip hidden lg:inline-flex">
                        <span class="topbar-chip__label">Akun unit</span>
                        <span class="topbar-chip__value">{{ number_format($topbarAkunCount) }}</span>
                    </div>
                    <button type="button" data-theme-toggle class="btn-secondary px-3 py-2" aria-label="Ubah mode">
                        <span data-theme-label class="text-xs font-medium">Terang</span>
                    </button>
                </div>
            </div>
        </header>

        <main class="min-w-0 flex-1 px-4 py-4 sm:px-5">
            @yield('yayasan_content')
        </main>
    </div>
</div>
@endsection
