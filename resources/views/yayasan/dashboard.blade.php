@extends('layouts.yayasan')

@section('title', 'Dashboard')
@section('meta_description', 'Dashboard yayasan Bina Amal.')

@section('yayasan_content')
@php
    $readyPercent = $menuTotalCount > 0 ? (int) round(($menuReadyCount / $menuTotalCount) * 100) : 0;
    $rekPercent = $schoolCount > 0 ? (int) round(($schoolsWithRek / $schoolCount) * 100) : 0;
@endphp

<header class="page-hero dash-hero">
    <div class="dash-hero__panel">
        <div class="page-hero-row">
            <div>
                <p class="page-kicker">Dashboard / Ringkasan</p>
                <h2 class="page-title">Ringkasan Yayasan</h2>
                <p class="page-subtitle">Pantau unit sekolah, rekening, akun, dan kesiapan menu dari satu tempat.</p>
            </div>
            <div class="dash-hero__actions">
                <a href="{{ route('yayasan.laporan.index') }}" class="btn-secondary shrink-0">Periode Pembayaran</a>
                <a href="{{ route('yayasan.master.sekolah.index') }}" class="btn-primary shrink-0">Kelola Master Sekolah</a>
            </div>
        </div>
    </div>
</header>

@if ($schoolsWithoutRek > 0)
    <div class="dash-alert">
        <div>
            <p class="dash-alert__title">Rekening belum lengkap</p>
            <p class="dash-alert__text">{{ number_format($schoolsWithoutRek) }} unit belum punya rekening. Lengkapi data ini sebelum operasional keuangan.</p>
        </div>
        <a href="{{ route('yayasan.master.sekolah.index') }}" class="btn-secondary shrink-0">Lengkapi rekening</a>
    </div>
@endif

<section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
    <article class="stat-card stat-card-blue">
        <div class="stat-card__icon" aria-hidden="true">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none"><path d="M4 20V10l8-5 8 5v10M9 20v-6h6v6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </div>
        <div class="stat-card__body">
            <p class="stat-card__label">Sekolah</p>
            <p class="stat-card__value">{{ number_format($schoolCount) }}</p>
            <p class="dash-stat-hint">Unit terdaftar di master sekolah</p>
        </div>
    </article>
    <article class="stat-card stat-card-green">
        <div class="stat-card__icon" aria-hidden="true">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none"><path d="M16 19v-1.2A3.8 3.8 0 0 0 12.2 14H7.8A3.8 3.8 0 0 0 4 17.8V19M18 8.5a2.5 2.5 0 1 1-5 0 2.5 2.5 0 0 1 5 0ZM10 8.5a2.5 2.5 0 1 1-5 0 2.5 2.5 0 0 1 5 0Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
        </div>
        <div class="stat-card__body">
            <p class="stat-card__label">Akun sistem</p>
            <p class="stat-card__value">{{ number_format($accountCount) }}</p>
            <p class="dash-stat-hint">Akun yayasan dan unit</p>
        </div>
    </article>
    <article class="stat-card {{ $schoolsWithoutRek > 0 ? 'stat-card-amber' : 'stat-card-green' }}">
        <div class="stat-card__icon" aria-hidden="true">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none"><rect x="3.5" y="6" width="17" height="12" rx="1.6" stroke="currentColor" stroke-width="1.8"/><path d="M3.5 10h17M8 14.5h3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
        </div>
        <div class="stat-card__body">
            <p class="stat-card__label">Rekening terisi</p>
            <p class="stat-card__value">{{ number_format($schoolsWithRek) }}/{{ number_format($schoolCount) }}</p>
            <p class="dash-stat-hint">{{ $schoolsWithoutRek }} unit belum punya rekening</p>
        </div>
    </article>
    <article class="stat-card {{ $readyPercent < 50 ? 'stat-card-danger' : 'stat-card-purple' }}">
        <div class="stat-card__icon" aria-hidden="true">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none"><path d="M5 7h14M5 12h10M5 17h7" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="M16.5 15.5 18 17l3-3.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </div>
        <div class="stat-card__body">
            <p class="stat-card__label">Menu aktif</p>
            <p class="stat-card__value">{{ number_format($menuReadyCount) }}/{{ number_format($menuTotalCount) }}</p>
            <p class="dash-stat-hint">{{ $readyPercent }}% fitur portal siap</p>
        </div>
    </article>
</section>

<section class="mt-3 grid gap-3 xl:grid-cols-[1.35fr_0.85fr]">
    <article class="panel overflow-hidden">
        <div class="flex items-start justify-between gap-3 border-b soft-divider-content px-4 py-3 sm:px-5">
            <div>
                <h3 class="section-title">Unit Sekolah</h3>
                <p class="mt-0.5 text-sm text-[#78716c] dark:text-[#a8a29e]">Kode unit dan status rekening</p>
            </div>
            <span class="dash-chip">{{ number_format($schoolCount) }} unit</span>
        </div>

        @if ($schools->isEmpty())
            <p class="px-4 py-10 text-center text-sm text-[#78716c]">Belum ada data sekolah.</p>
        @else
            <div class="dash-unit-list">
                @foreach ($schools as $school)
                    @php $hasRek = filled($school->Rek); @endphp
                    <a href="{{ route('yayasan.master.sekolah.index') }}" class="dash-unit-row">
                        <span class="dash-unit-row__code">{{ $school->CODE01 ?: '—' }}</span>
                        <span class="min-w-0">
                            <span class="dash-unit-row__name">{{ $school->DESC01 }}</span>
                            <span class="dash-unit-row__meta">Kode {{ $school->CODE01 ?: '—' }}</span>
                        </span>
                        <span @class(['dash-pill', 'dash-pill--ok' => $hasRek, 'dash-pill--warn' => ! $hasRek])>
                            {{ $hasRek ? 'Punya rekening' : 'Tanpa rekening' }}
                        </span>
                    </a>
                @endforeach
            </div>
        @endif
    </article>

    <div class="grid gap-3">
        <article class="panel p-4 sm:p-5">
            <h3 class="section-title">Akses cepat</h3>
            <p class="mt-0.5 text-sm text-[#78716c] dark:text-[#a8a29e]">Pintasan operasional yayasan</p>
            <div class="mt-4 grid gap-2">
                <a href="{{ route('yayasan.master.sekolah.index') }}" class="dash-action">
                    <span class="dash-action__index">01</span>
                    <span>
                        <span class="dash-action__title">Master Sekolah</span>
                        <span class="dash-action__text">Tambah unit, kode, dan rekening.</span>
                    </span>
                </a>
                <a href="{{ route('yayasan.data-siswa.index') }}" class="dash-action">
                    <span class="dash-action__index">02</span>
                    <span>
                        <span class="dash-action__title">Data Siswa</span>
                        <span class="dash-action__text">Cek siswa aktif per unit.</span>
                    </span>
                </a>
                <a href="{{ route('yayasan.tagihan-siswa.index') }}" class="dash-action">
                    <span class="dash-action__index">03</span>
                    <span>
                        <span class="dash-action__title">Keuangan</span>
                        <span class="dash-action__text">Tagihan, VA, dan pembayaran.</span>
                    </span>
                </a>
                <a href="{{ route('yayasan.cashless.setting-batasan.index') }}" class="dash-action">
                    <span class="dash-action__index">04</span>
                    <span>
                        <span class="dash-action__title">Cashless Saku Kartu</span>
                        <span class="dash-action__text">Batasan, kantin, dan rekap.</span>
                    </span>
                </a>
            </div>
        </article>

        <article class="panel p-4 sm:p-5">
            <h3 class="section-title">Kesiapan menu</h3>
            <p class="mt-0.5 text-sm text-[#78716c] dark:text-[#a8a29e]">Modul portal yang sudah bisa dipakai</p>
            <div class="mt-5 space-y-4">
                @foreach ($menuGroups as $group)
                    @php
                        $groupPercent = $group['total'] > 0 ? (int) round(($group['ready'] / $group['total']) * 100) : 0;
                    @endphp
                    <div>
                        <div class="mb-1.5 flex items-center justify-between gap-3 text-sm">
                            <span class="font-medium text-[#292524] dark:text-[#e7e5e4]">{{ $group['label'] }}</span>
                            <span class="text-[#78716c]">{{ $group['ready'] }}/{{ $group['total'] }}</span>
                        </div>
                        <div class="progress-track"><div class="progress-fill" style="width: {{ $groupPercent }}%"></div></div>
                    </div>
                @endforeach
                <div>
                    <div class="mb-1.5 flex items-center justify-between gap-3 text-sm">
                        <span class="font-medium text-[#292524] dark:text-[#e7e5e4]">Rekening sekolah</span>
                        <span class="text-[#78716c]">{{ $schoolsWithRek }}/{{ $schoolCount }}</span>
                    </div>
                    <div class="progress-track"><div class="progress-fill {{ $rekPercent < 100 ? 'bg-[#a16207]' : '' }}" style="width: {{ $rekPercent }}%"></div></div>
                </div>
            </div>
        </article>
    </div>
</section>

<section class="mt-3">
    <article class="panel overflow-hidden">
        <div class="flex items-center justify-between gap-3 border-b soft-divider-content px-4 py-3 sm:px-5">
            <div>
                <h3 class="section-title">Daftar Sekolah</h3>
                <p class="mt-0.5 text-sm text-[#78716c] dark:text-[#a8a29e]">Nama, kode, dan rekening setiap unit</p>
            </div>
            <a href="{{ route('yayasan.master.sekolah.index') }}" class="text-sm font-semibold text-[#0f6e56] hover:underline dark:text-teal-300">Lihat semua</a>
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
                    @forelse ($schools as $school)
                        @php $hasRek = filled($school->Rek); @endphp
                        <tr>
                            <td class="font-medium">{{ $school->DESC01 }}</td>
                            <td><span class="code-chip">{{ $school->CODE01 }}</span></td>
                            <td class="text-[#57534e] dark:text-[#a8a29e]">{{ $hasRek ? $school->Rek : '—' }}</td>
                            <td>
                                <span @class(['badge-success' => $hasRek, 'badge-warn' => ! $hasRek])>
                                    <span @class(['h-1.5 w-1.5', 'bg-emerald-600' => $hasRek, 'bg-amber-600' => ! $hasRek])></span>
                                    {{ $hasRek ? 'Punya rekening' : 'Tanpa rekening' }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-8 text-center text-[#a8a29e]">Belum ada data sekolah.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </article>
</section>
@endsection
