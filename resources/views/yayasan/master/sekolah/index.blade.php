@extends('layouts.yayasan')

@section('title', 'Master Sekolah')
@section('meta_description', 'Master data sekolah Yayasan Bina Amal.')

@section('yayasan_content')
@php
    $withRek = $schools->filter(fn ($s) => filled($s->Rek))->count();
    $withoutRek = $schools->count() - $withRek;
@endphp

<header class="page-hero">
    <p class="page-kicker">Master Data / Master Sekolah</p>
    <div class="page-hero-row">
        <h2 class="page-title">Master Sekolah</h2>
        <a href="{{ route('yayasan.master.sekolah.create') }}" class="btn-primary shrink-0">+ Tambah Sekolah</a>
    </div>
    <p class="page-subtitle">Kelola nama sekolah, kode unit, dan rekening dari mst_sekolah.</p>
</header>

<section class="mb-3 grid gap-2.5 sm:grid-cols-3">
    <article class="stat-card stat-card-blue">
        <div class="stat-card__waves" aria-hidden="true">
            <svg viewBox="0 0 400 220" preserveAspectRatio="none">
                <path d="M-30 90 C60 40 120 150 200 85 C280 25 340 140 450 70 L450 240 L-30 240 Z" fill="rgba(37,99,235,0.18)"/>
                <path d="M-30 130 C70 80 140 170 230 115 C310 70 370 160 450 110 L450 240 L-30 240 Z" fill="rgba(59,130,246,0.14)"/>
            </svg>
        </div>
        <div class="stat-card__icon">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 20V10l8-5 8 5v10M9 20v-6h6v6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </div>
        <div class="stat-card__body">
            <p class="stat-card__label">Total unit</p>
            <p class="stat-card__value">{{ number_format($schools->count()) }}</p>
        </div>
    </article>

    <article class="stat-card stat-card-green">
        <div class="stat-card__waves" aria-hidden="true">
            <svg viewBox="0 0 400 220" preserveAspectRatio="none">
                <path d="M-30 90 C60 40 120 150 200 85 C280 25 340 140 450 70 L450 240 L-30 240 Z" fill="rgba(16,185,129,0.18)"/>
                <path d="M-30 130 C70 80 140 170 230 115 C310 70 370 160 450 110 L450 240 L-30 240 Z" fill="rgba(52,211,153,0.14)"/>
            </svg>
        </div>
        <div class="stat-card__icon">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 7h16v3H4V7Zm0 7h10v3H4v-3Zm12 0h4v3h-4v-3Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg>
        </div>
        <div class="stat-card__body">
            <p class="stat-card__label">Punya rekening</p>
            <p class="stat-card__value">{{ number_format($withRek) }}</p>
        </div>
    </article>

    <article class="stat-card {{ $withoutRek > 0 ? 'stat-card-danger' : 'stat-card-purple' }}">
        <div class="stat-card__waves" aria-hidden="true">
            <svg viewBox="0 0 400 220" preserveAspectRatio="none">
                <path d="M-30 90 C60 40 120 150 200 85 C280 25 340 140 450 70 L450 240 L-30 240 Z" fill="rgba(100,116,139,0.16)"/>
                <path d="M-30 130 C70 80 140 170 230 115 C310 70 370 160 450 110 L450 240 L-30 240 Z" fill="rgba(148,163,184,0.12)"/>
            </svg>
        </div>
        <div class="stat-card__icon">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 4v16M7 9h10M7 15h10" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
        </div>
        <div class="stat-card__body">
            <p class="stat-card__label">Tanpa rekening</p>
            <p class="stat-card__value">{{ number_format($withoutRek) }}</p>
        </div>
    </article>
</section>

<article class="panel overflow-hidden">
    <div class="table-toolbar">
        <div>
            <h3 class="section-title">Daftar Sekolah</h3>
            <p class="muted-text mt-0.5">Semua unit terdaftar</p>
        </div>
        <div class="flex w-full flex-col gap-2 sm:w-auto sm:flex-row sm:items-center">
            <x-yayasan.group-by id="group-by-sekolah" class="sm:w-auto">
                <option value="rekening" selected>Group: Rekening</option>
                <option value="kode">Group: Kode unit</option>
                <option value="none">Tanpa group</option>
            </x-yayasan.group-by>
            <div class="search-shell w-full sm:max-w-xs">
                <svg class="h-4 w-4 shrink-0" viewBox="0 0 16 16" fill="none" aria-hidden="true"><circle cx="7" cy="7" r="4.5" stroke="currentColor" stroke-width="1.5"/><path d="M11 11l3 3" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
                <input type="search" data-table-filter placeholder="Filter sekolah…" class="w-full bg-transparent text-[#0f172a] outline-none placeholder:text-[#94a3b8] dark:text-slate-200">
            </div>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="table-shell min-w-full" data-filter-table data-group-table data-cols="5">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Sekolah</th>
                    <th>Kode Unit</th>
                    <th>Rekening</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody data-flat-body>
                @forelse ($schools as $index => $school)
                    <tr
                        data-filter-row
                        data-filter-text="{{ $school->DESC01 }} {{ $school->CODE01 }} {{ $school->Rek }}"
                        data-group-rekening="{{ filled($school->Rek) ? 'Punya rekening' : 'Tanpa rekening' }}"
                        data-group-kode="{{ $school->CODE01 }}"
                    >
                        <td data-row-number>{{ $index + 1 }}</td>
                        <td class="font-medium">{{ $school->DESC01 }}</td>
                        <td><span class="code-chip">{{ $school->CODE01 }}</span></td>
                        <td>{{ filled($school->Rek) ? $school->Rek : '—' }}</td>
                        <td>
                            <span class="badge-success">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-600"></span>
                                Aktif
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr data-filter-empty>
                        <td colspan="5" class="px-4 py-8 text-center text-sm text-[#64748b]">Belum ada data sekolah.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</article>
@endsection
