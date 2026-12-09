@extends('layouts.yayasan')

@section('title', 'Dashboard')
@section('meta_description', 'Dashboard yayasan Bina Amal.')

@section('yayasan_content')
@php
    $readyPercent = $menuTotalCount > 0 ? (int) round(($menuReadyCount / $menuTotalCount) * 100) : 0;
    $schoolCap = max($schoolCount, 13);
    $schoolPercent = (int) round(($schoolCount / $schoolCap) * 100);
    $accountPercent = min(100, (int) round(($accountCount / max($accountCount, 30)) * 100));
@endphp

<header class="page-hero">
    <p class="page-kicker">Dashboard / Ringkasan</p>
    <div class="page-hero-row">
        <h2 class="page-title">Ringkasan Yayasan</h2>
        <a href="{{ route('yayasan.master.sekolah.index') }}" class="btn-primary shrink-0">Kelola Master Sekolah</a>
    </div>
    <p class="page-subtitle">Monitor master data, kesiapan menu, dan unit sekolah.</p>
</header>

<section class="grid gap-3 xl:grid-cols-[1.4fr_0.8fr]">
    <article class="panel p-4 sm:p-5">
        <div class="mb-4 flex items-center justify-between gap-3">
            <div>
                <h3 class="section-title">Unit Summary</h3>
                <p class="mt-0.5 text-sm text-neutral-500 dark:text-neutral-400">Gambaran data sekolah</p>
            </div>
            <span class="border border-neutral-300 bg-neutral-50 px-2.5 py-1 text-xs font-medium text-neutral-600 dark:border-neutral-700 dark:bg-neutral-950 dark:text-neutral-300">
                Semua unit
            </span>
        </div>
        <div class="relative h-52 w-full">
            <svg viewBox="0 0 640 220" class="h-full w-full" role="img" aria-label="Grafik ringkasan unit">
                <defs>
                    <linearGradient id="unitStroke" x1="0" y1="0" x2="1" y2="0">
                        <stop offset="0%" stop-color="#2563eb"/>
                        <stop offset="100%" stop-color="#1d4ed8"/>
                    </linearGradient>
                    <linearGradient id="unitFill" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="#2563eb" stop-opacity="0.16"/>
                        <stop offset="100%" stop-color="#2563eb" stop-opacity="0"/>
                    </linearGradient>
                </defs>
                @foreach ([40, 80, 120, 160] as $y)
                    <line x1="40" y1="{{ $y }}" x2="620" y2="{{ $y }}" stroke="currentColor" class="text-neutral-200 dark:text-neutral-800" stroke-width="1"/>
                @endforeach
                <path d="M40 170 C120 150, 180 145, 240 120 S360 70, 420 85 S540 120, 620 55" fill="none" stroke="url(#unitStroke)" stroke-width="2.5" class="chart-line"/>
                <path d="M40 170 C120 150, 180 145, 240 120 S360 70, 420 85 S540 120, 620 55 V200 H40 Z" fill="url(#unitFill)"/>
                <circle cx="420" cy="85" r="4" fill="#fff" stroke="#2563eb" stroke-width="2"/>
                <text x="40" y="215" class="fill-neutral-400 text-[11px]">Jan</text>
                <text x="140" y="215" class="fill-neutral-400 text-[11px]">Mar</text>
                <text x="260" y="215" class="fill-neutral-400 text-[11px]">Mei</text>
                <text x="380" y="215" class="fill-neutral-400 text-[11px]">Jul</text>
                <text x="500" y="215" class="fill-neutral-400 text-[11px]">Sep</text>
                <text x="590" y="215" class="fill-neutral-400 text-[11px]">Nov</text>
            </svg>
        </div>
    </article>

    <article class="panel p-4 sm:p-5">
        <h3 class="section-title">Aktivitas cepat</h3>
        <p class="mt-0.5 text-sm text-neutral-500 dark:text-neutral-400">Prioritas operasional</p>
        <ul class="mt-4 space-y-3">
            <li class="flex gap-3 border border-neutral-200 px-3 py-2.5 dark:border-neutral-800">
                <span class="flex h-7 w-7 shrink-0 items-center justify-center border border-neutral-300 bg-neutral-50 text-xs font-semibold text-neutral-700 dark:border-neutral-700 dark:bg-neutral-950 dark:text-neutral-200">1</span>
                <div>
                    <p class="text-sm font-semibold text-neutral-900 dark:text-neutral-100">Master Sekolah siap</p>
                    <p class="text-xs text-neutral-500 dark:text-neutral-400">Tambah unit, kode, dan rekening.</p>
                </div>
            </li>
            <li class="flex gap-3 border border-neutral-200 px-3 py-2.5 dark:border-neutral-800">
                <span class="flex h-7 w-7 shrink-0 items-center justify-center border border-neutral-300 bg-neutral-50 text-xs font-semibold text-neutral-700 dark:border-neutral-700 dark:bg-neutral-950 dark:text-neutral-200">2</span>
                <div>
                    <p class="text-sm font-semibold text-neutral-900 dark:text-neutral-100">Menu keuangan menyusul</p>
                    <p class="text-xs text-neutral-500 dark:text-neutral-400">Tagihan, VA, dan pembayaran.</p>
                </div>
            </li>
            <li class="flex gap-3 border border-neutral-200 px-3 py-2.5 dark:border-neutral-800">
                <span class="flex h-7 w-7 shrink-0 items-center justify-center border border-neutral-300 bg-neutral-50 text-xs font-semibold text-neutral-700 dark:border-neutral-700 dark:bg-neutral-950 dark:text-neutral-200">3</span>
                <div>
                    <p class="text-sm font-semibold text-neutral-900 dark:text-neutral-100">Cashless Saku Kartu</p>
                    <p class="text-xs text-neutral-500 dark:text-neutral-400">Batasan, kantin, dan rekap.</p>
                </div>
            </li>
        </ul>
    </article>
</section>

<section class="mt-3 grid gap-3 sm:grid-cols-3">
    <article class="stat-card stat-card-blue">
        <div class="stat-card__body">
            <p class="stat-card__label">Sekolah</p>
            <p class="stat-card__value">{{ number_format($schoolCount) }}</p>
        </div>
    </article>
    <article class="stat-card stat-card-green">
        <div class="stat-card__body">
            <p class="stat-card__label">Akun sistem</p>
            <p class="stat-card__value">{{ number_format($accountCount) }}</p>
        </div>
    </article>
    <article class="stat-card {{ $readyPercent < 50 ? 'stat-card-danger' : 'stat-card-purple' }}">
        <div class="stat-card__body">
            <p class="stat-card__label">Menu aktif</p>
            <p class="stat-card__value">{{ number_format($menuReadyCount) }}/{{ number_format($menuTotalCount) }}</p>
        </div>
    </article>
</section>

<section class="mt-3 grid gap-3 xl:grid-cols-[1.45fr_0.75fr]">
    <article class="panel overflow-hidden">
        <div class="flex items-center justify-between gap-3 border-b soft-divider px-4 py-3">
            <div>
                <h3 class="section-title">Daftar Sekolah</h3>
                <p class="mt-0.5 text-sm text-neutral-500 dark:text-neutral-400">Cuplikan unit terbaru</p>
            </div>
            <a href="{{ route('yayasan.master.sekolah.index') }}" class="text-sm font-semibold text-blue-700 hover:underline dark:text-blue-300">Lihat semua</a>
        </div>
        <div class="overflow-x-auto">
            <table class="table-shell min-w-full">
                <thead>
                    <tr>
                        <th>Sekolah</th>
                        <th>Kode</th>
                        <th>Rekening</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentSchools as $school)
                        <tr>
                            <td class="font-medium">{{ $school->DESC01 }}</td>
                            <td>{{ $school->CODE01 }}</td>
                            <td class="text-neutral-500 dark:text-neutral-400">{{ filled($school->Rek) ? $school->Rek : '—' }}</td>
                            <td><span class="badge-success"><span class="h-1.5 w-1.5 bg-emerald-600"></span>Aktif</span></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-8 text-center text-neutral-400">Belum ada data sekolah.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </article>

    <article class="panel p-4 sm:p-5">
        <h3 class="section-title">Progress Modul</h3>
        <p class="mt-0.5 text-sm text-neutral-500 dark:text-neutral-400">Kesiapan fitur portal</p>
        <div class="mt-5 space-y-4">
            <div>
                <div class="mb-1.5 flex items-center justify-between text-sm">
                    <span class="font-medium text-neutral-700 dark:text-neutral-200">Sekolah</span>
                    <span class="text-neutral-400">{{ $schoolCount }}/{{ $schoolCap }}</span>
                </div>
                <div class="progress-track"><div class="progress-fill bg-neutral-800 dark:bg-neutral-200" style="width: {{ $schoolPercent }}%"></div></div>
            </div>
            <div>
                <div class="mb-1.5 flex items-center justify-between text-sm">
                    <span class="font-medium text-neutral-700 dark:text-neutral-200">Akun</span>
                    <span class="text-neutral-400">{{ $accountCount }}</span>
                </div>
                <div class="progress-track"><div class="progress-fill bg-blue-600" style="width: {{ $accountPercent }}%"></div></div>
            </div>
            <div>
                <div class="mb-1.5 flex items-center justify-between text-sm">
                    <span class="font-medium text-neutral-700 dark:text-neutral-200">Menu siap</span>
                    <span class="text-neutral-400">{{ $menuReadyCount }}/{{ $menuTotalCount }}</span>
                </div>
                <div class="progress-track"><div class="progress-fill bg-amber-700" style="width: {{ $readyPercent }}%"></div></div>
            </div>
        </div>
    </article>
</section>
@endsection
