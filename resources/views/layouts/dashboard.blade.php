@extends('layouts.app')

@section('body_class', 'bg-dash min-h-screen')

@php
    $user = auth()->user();
    $initials = strtoupper(substr((string) $user->users, 0, 2));
@endphp

@section('content')
<div class="min-h-screen">
    <aside class="sidebar-shell sidebar-rail sidebar-rail--unit border-b print:hidden lg:border-b-0">
        <div class="sidebar-waves" aria-hidden="true">
            <svg class="sidebar-waves__svg" viewBox="0 0 400 320" preserveAspectRatio="none">
                <path d="M-30 190 C50 120 110 250 180 175 C255 95 300 240 390 155 C430 120 455 110 480 95 L480 340 L-30 340 Z" fill="rgba(37,99,235,0.35)"/>
                <path d="M-30 225 C60 165 125 275 200 205 C275 140 330 265 420 195 L480 340 L-30 340 Z" fill="rgba(59,130,246,0.22)"/>
            </svg>
        </div>
        <div class="border-b soft-divider px-4 py-4">
            <div class="flex items-center gap-3">
                <div class="sidebar-logo-box flex h-10 w-10 shrink-0 items-center justify-center p-1">
                    <img src="{{ asset('logo.png') }}" alt="Logo Bina Amal" class="h-full w-full object-contain" width="40" height="40">
                </div>
                <div class="min-w-0">
                    <p class="text-[10px] font-semibold tracking-[0.16em] text-sky-200/80 uppercase">Unit</p>
                    <h1 class="truncate text-[0.95rem] font-bold text-white">Portal Laporan</h1>
                </div>
            </div>
        </div>

        <nav class="flex-1 overflow-y-auto px-3 py-4" aria-label="Menu utama">
            <p class="mb-2 px-2 text-[11px] font-semibold tracking-[0.14em] text-sky-200/70 uppercase">Menu</p>
            <a href="{{ route('dashboard') }}" @class(['side-link mb-1', 'side-link-active' => request()->routeIs('dashboard')])>
                <span class="flex items-center gap-2">
                    <span class="side-folder" style="color:#86efac" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="currentColor"><path d="M10 4H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-8l-2-2z"/></svg>
                    </span>
                    Beranda
                </span>
            </a>
            <a href="{{ route('laporan.index') }}" @class(['side-link mb-1', 'side-link-active' => request()->routeIs('laporan.*')])>
                <span class="flex items-center gap-2">
                    <span class="side-folder" style="color:#93c5fd" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="currentColor"><path d="M10 4H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-8l-2-2z"/></svg>
                    </span>
                    Laporan
                </span>
            </a>

            @if (! is_null($schoolCount ?? null) || ! is_null($userCount ?? null))
                <div class="mt-5 rounded-[0.5rem] border border-white/10 bg-white/10 px-3 py-3">
                    <p class="text-[11px] font-semibold tracking-[0.12em] text-sky-200/80 uppercase">Sistem</p>
                    <dl class="mt-2 space-y-2 text-sm">
                        @if (! is_null($schoolCount ?? null))
                            <div class="flex justify-between gap-3"><dt class="text-sky-100/70">Unit</dt><dd class="font-semibold text-white">{{ number_format($schoolCount) }}</dd></div>
                        @endif
                        @if (! is_null($userCount ?? null))
                            <div class="flex justify-between gap-3"><dt class="text-sky-100/70">Akun</dt><dd class="font-semibold text-white">{{ number_format($userCount) }}</dd></div>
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
                    <p class="text-[11px] text-sky-100/70">{{ $user->users }} · {{ $user->kel }}</p>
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
        <header class="topbar-shell sticky top-0 z-10 flex items-center justify-between gap-4 border-b px-5 py-3 print:hidden sm:px-6">
            <div>
                <p class="text-xs font-medium text-[#64748b]">Yayasan Bina Amal</p>
                <p class="text-sm font-semibold text-[#0f172a] dark:text-slate-100">@yield('title', 'Beranda')</p>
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
