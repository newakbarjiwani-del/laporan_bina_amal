@extends('layouts.yayasan')

@section('title', 'Dashboard Sekolah')
@section('meta_description', 'Dashboard portal sekolah (admfak).')

@section('yayasan_content')
@php
    $readyPercent = $menuTotalCount > 0 ? (int) round(($menuReadyCount / $menuTotalCount) * 100) : 0;
@endphp

<header class="page-hero">
    <p class="page-kicker">Dashboard / Sekolah</p>
    <div class="page-hero-row">
        <h2 class="page-title">Ringkasan Sekolah</h2>
    </div>
    <p class="page-subtitle">Menu Back Office untuk akun admfak sesuai unit yang terdaftar.</p>
</header>

<section class="mb-3 grid gap-2.5 sm:grid-cols-3">
    <article class="stat-card stat-card-blue">
        <div class="stat-card__body">
            <p class="stat-card__label">Unit terikat</p>
            <p class="stat-card__value">{{ number_format($schoolCount) }}</p>
            <p class="mt-1 text-[11px] text-sky-100/80">{{ $unitCodes->isEmpty() ? 'Belum ada unit_id' : $unitCodes->join(', ') }}</p>
        </div>
    </article>
    <article class="stat-card stat-card-green">
        <div class="stat-card__body">
            <p class="stat-card__label">Menu siap</p>
            <p class="stat-card__value">{{ $menuReadyCount }}/{{ $menuTotalCount }}</p>
            <p class="mt-1 text-[11px] text-emerald-100/80">{{ $readyPercent }}% aktif</p>
        </div>
    </article>
    <article class="stat-card stat-card-blue">
        <div class="stat-card__body">
            <p class="stat-card__label">Portal</p>
            <p class="stat-card__value text-lg">admfak</p>
            <p class="mt-1 text-[11px] text-sky-100/80">Admin sekolah / unit</p>
        </div>
    </article>
</section>

<article class="panel overflow-hidden">
    <div class="border-b soft-divider px-4 py-3 sm:px-5">
        <h3 class="section-title">Unit Anda</h3>
        <p class="muted-text mt-0.5">Sekolah dari unit_id akun</p>
    </div>
    <div class="overflow-x-auto">
        <table class="table-shell min-w-full">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Sekolah</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($schools as $school)
                    <tr>
                        <td class="font-mono text-[11px]">{{ $school->CODE01 }}</td>
                        <td class="text-sm font-medium">{{ $school->DESC01 }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="2" class="px-4 py-10 text-center text-sm text-[#78716c]">Belum ada mapping unit untuk akun ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</article>
@endsection
