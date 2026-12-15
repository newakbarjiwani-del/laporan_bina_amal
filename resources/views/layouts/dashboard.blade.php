@extends('layouts.app')

@section('body_class', 'bg-dash min-h-screen')

@php
    $user = auth()->user();
    $initials = strtoupper(substr((string) $user->users, 0, 2));
@endphp

@section('content')
<div class="min-h-screen">
    <button type="button" class="sidebar-backdrop print:hidden" data-sidebar-backdrop aria-hidden="true" tabindex="-1"></button>

    <aside id="app-sidebar" class="sidebar-shell sidebar-rail sidebar-rail--unit print:hidden" data-sidebar aria-label="Navigasi unit">
        <div class="sidebar-waves" aria-hidden="true">
            <svg class="sidebar-waves__svg" viewBox="0 0 400 320" preserveAspectRatio="none">
                <path d="M-30 190 C50 120 110 250 180 175 C255 95 300 240 390 155 C430 120 455 110 480 95 L480 340 L-30 340 Z" fill="rgba(37,99,235,0.35)"/>
                <path d="M-30 225 C60 165 125 275 200 205 C275 140 330 265 420 195 L480 340 L-30 340 Z" fill="rgba(59,130,246,0.22)"/>
            </svg>
        </div>
        <div class="border-b soft-divider px-4 py-4">
            <div class="flex items-center justify-between gap-3">
                <div class="flex min-w-0 items-center gap-3">
                    <div class="sidebar-logo-box flex h-10 w-10 shrink-0 items-center justify-center p-1">
                        <img src="{{ asset('logo.png') }}" alt="Logo Bina Amal" class="h-full w-full object-contain" width="40" height="40">
                    </div>
                    <div class="min-w-0">
                        <p class="text-[10px] font-semibold tracking-[0.16em] text-slate-400 uppercase">Unit</p>
                        <h1 class="truncate text-[0.95rem] font-bold text-white">Portal Laporan</h1>
                    </div>
                </div>
                <button type="button" class="topbar-menu-btn border-white/15 bg-white/5 text-white hover:bg-white/10 dark:border-white/15 dark:bg-white/5 dark:text-white dark:hover:bg-white/10" data-sidebar-close aria-label="Tutup menu">
                    <svg viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M4 4l8 8M12 4l-8 8" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                </button>
            </div>
        </div>

        <nav class="flex-1 overflow-y-auto px-3 py-4" aria-label="Menu utama">
            <p class="side-nav-label">Navigasi</p>
            <a href="{{ route('dashboard') }}" @class(['side-link side-link--top mb-1', 'side-link-active' => request()->routeIs('dashboard')])>
                <span class="flex min-w-0 items-center gap-2.5">
                    <x-sidebar-icon name="dashboard" />
                    <span class="truncate">Beranda</span>
                </span>
            </a>
            <a href="{{ route('laporan.index') }}" @class(['side-link side-link--top mb-1', 'side-link-active' => request()->routeIs('laporan.*')])>
                <span class="flex min-w-0 items-center gap-2.5">
                    <x-sidebar-icon name="laporan" />
                    <span class="truncate">Laporan</span>
                </span>
            </a>

            @if (! is_null($schoolCount ?? null) || ! is_null($userCount ?? null))
                <div class="mt-5 rounded-[0.5rem] border border-white/10 bg-white/10 px-3 py-3">
                    <p class="text-[11px] font-semibold tracking-[0.12em] text-slate-400 uppercase">Sistem</p>
                    <dl class="mt-2 space-y-2 text-sm">
                        @if (! is_null($schoolCount ?? null))
                            <div class="flex justify-between gap-3"><dt class="text-slate-400">Unit</dt><dd class="font-semibold text-white">{{ number_format($schoolCount) }}</dd></div>
                        @endif
                        @if (! is_null($userCount ?? null))
                            <div class="flex justify-between gap-3"><dt class="text-slate-400">Akun</dt><dd class="font-semibold text-white">{{ number_format($userCount) }}</dd></div>
                        @endif
                    </dl>
                </div>
            @endif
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

    <div class="sidebar-offset sidebar-offset--unit flex min-h-screen min-w-0 flex-col">
        <header class="topbar-shell sticky top-0 z-10 flex items-center justify-between gap-3 border-b px-4 py-3 print:hidden sm:px-6">
            <div class="flex min-w-0 items-center gap-2.5">
                <button type="button" class="topbar-menu-btn" data-sidebar-open aria-controls="app-sidebar" aria-expanded="false" aria-label="Buka menu">
                    <svg viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M2.5 4h11M2.5 8h11M2.5 12h11" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                </button>
                <div class="min-w-0">
                    <p class="truncate text-xs font-medium text-[#64748b]">Yayasan Bina Amal</p>
                    <p class="truncate text-sm font-semibold text-[#0f172a] dark:text-slate-100">@yield('title', 'Beranda')</p>
                </div>
            </div>
            <button type="button" data-theme-toggle class="btn-secondary px-3 py-2" aria-label="Ubah mode">
                <span data-theme-label class="text-xs font-medium">Terang</span>
            </button>
        </header>

        <main class="min-w-0 flex-1 px-5 py-5 sm:px-6 print:px-0 print:py-0">
            @yield('dashboard_content')
        </main>
    </div>
</div>
@endsection
