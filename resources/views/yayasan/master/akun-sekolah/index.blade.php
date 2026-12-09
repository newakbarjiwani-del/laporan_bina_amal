@extends('layouts.yayasan')

@section('title', 'Master Akun Sekolah')
@section('meta_description', 'Kelola akun sekolah (admfak) Yayasan Bina Amal.')

@section('yayasan_content')
@php
    $withSchool = $accounts->filter(fn ($a) => $a->resolvedSchools->isNotEmpty())->count();
@endphp

<header class="page-hero">
    <p class="page-kicker">Master Data / Master Akun Sekolah</p>
    <div class="page-hero-row">
        <h2 class="page-title">Master Akun Sekolah</h2>
        <a href="{{ route('yayasan.master.akun-sekolah.create') }}" class="btn-primary shrink-0">+ Tambah Akun</a>
    </div>
    <p class="page-subtitle">Kelola akun admfak dan mapping sekolah dari unit_id.</p>
</header>

<section class="mb-3 grid gap-2.5 sm:grid-cols-2">
    <article class="stat-card stat-card-blue">
        <div class="stat-card__waves" aria-hidden="true">
            <svg viewBox="0 0 400 220" preserveAspectRatio="none">
                <path d="M-30 90 C60 40 120 150 200 85 C280 25 340 140 450 70 L450 240 L-30 240 Z" fill="rgba(37,99,235,0.22)"/>
                <path d="M-30 130 C70 80 140 170 230 115 C310 70 370 160 450 110 L450 240 L-30 240 Z" fill="rgba(59,130,246,0.16)"/>
            </svg>
        </div>
        <div class="stat-card__icon">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 12a4 4 0 1 0-4-4 4 4 0 0 0 4 4Zm0 2c-4 0-7 2-7 4v1h14v-1c0-2-3-4-7-4Z" stroke="currentColor" stroke-width="1.8"/></svg>
        </div>
        <div class="stat-card__body">
            <p class="stat-card__label">Total Akun</p>
            <p class="stat-card__value">{{ number_format($accounts->count()) }}</p>
        </div>
    </article>

    <article class="stat-card stat-card-green">
        <div class="stat-card__waves" aria-hidden="true">
            <svg viewBox="0 0 400 220" preserveAspectRatio="none">
                <path d="M-30 90 C60 40 120 150 200 85 C280 25 340 140 450 70 L450 240 L-30 240 Z" fill="rgba(16,185,129,0.22)"/>
                <path d="M-30 130 C70 80 140 170 230 115 C310 70 370 160 450 110 L450 240 L-30 240 Z" fill="rgba(52,211,153,0.16)"/>
            </svg>
        </div>
        <div class="stat-card__icon">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 20V10l8-5 8 5v10M9 20v-6h6v6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </div>
        <div class="stat-card__body">
            <p class="stat-card__label">Jumlah Sekolah</p>
            <p class="stat-card__value">{{ number_format($withSchool) }}</p>
        </div>
    </article>
</section>

<article class="panel overflow-hidden">
    <div class="table-toolbar">
        <div>
            <h3 class="section-title">Daftar Akun Sekolah</h3>
            <p class="muted-text mt-0.5">Username, nama sekolah, dan kode sekolah</p>
        </div>
        <div class="flex w-full flex-col gap-2 sm:w-auto sm:flex-row sm:items-center">
            <x-yayasan.group-by id="group-by-akun" class="sm:w-auto">
                <option value="sekolah" selected>Group: Sekolah</option>
                <option value="kode">Group: Kode sekolah</option>
                <option value="none">Tanpa group</option>
            </x-yayasan.group-by>
            <div class="search-shell w-full sm:max-w-xs">
                <svg class="h-4 w-4 shrink-0" viewBox="0 0 16 16" fill="none" aria-hidden="true"><circle cx="7" cy="7" r="4.5" stroke="currentColor" stroke-width="1.5"/><path d="M11 11l3 3" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
                <input type="search" data-table-filter placeholder="Filter akun…" class="w-full bg-transparent text-[#0f172a] outline-none placeholder:text-[#94a3b8] dark:text-slate-200">
            </div>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="table-shell min-w-full" data-filter-table data-group-table data-cols="5">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Username</th>
                    <th>Nama Sekolah</th>
                    <th>Kode Sekolah</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody data-flat-body>
                @forelse ($accounts as $index => $account)
                    @php
                        $schoolLabel = $account->resolvedSchools->pluck('DESC01')->filter()->implode(', ');
                        $codeLabel = $account->schoolCodes()->implode(', ');
                    @endphp
                    <tr
                        data-filter-row
                        data-filter-text="{{ $account->users }} {{ $schoolLabel }} {{ $codeLabel }}"
                        data-group-sekolah="{{ $schoolLabel !== '' ? $schoolLabel : 'Tanpa sekolah' }}"
                        data-group-kode="{{ $codeLabel !== '' ? $codeLabel : 'Tanpa kode' }}"
                    >
                        <td data-row-number>{{ $index + 1 }}</td>
                        <td class="font-medium">{{ $account->users }}</td>
                        <td>
                            @if ($account->resolvedSchools->isEmpty())
                                <span class="muted-text">—</span>
                            @else
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach ($account->resolvedSchools as $school)
                                        <span class="inline-flex border border-[#dbe3ef] bg-[#f8fafc] px-2 py-0.5 text-xs font-medium text-[#334155] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200" style="border-radius:0.35rem">
                                            {{ $school->DESC01 }}
                                        </span>
                                    @endforeach
                                </div>
                            @endif
                        </td>
                        <td>
                            @if ($account->schoolCodes()->isEmpty())
                                <span class="muted-text">—</span>
                            @else
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach ($account->schoolCodes() as $code)
                                        <span class="code-chip">{{ $code }}</span>
                                    @endforeach
                                </div>
                            @endif
                        </td>
                        <td>
                            <details class="relative">
                                <summary class="btn-secondary cursor-pointer list-none px-3 py-1.5 text-xs">Reset Password</summary>
                                <div class="absolute right-0 z-20 mt-2 w-72 border border-[#e2e8f0] bg-white p-3 dark:border-slate-700 dark:bg-[#1a2230]" style="border-radius:0.5rem;box-shadow:0 10px 24px rgb(15 23 42 / 0.12)">
                                    <form method="POST" action="{{ route('yayasan.master.akun-sekolah.reset-password', $account) }}" class="space-y-3">
                                        @csrf
                                        <div>
                                            <label class="form-label" for="password-{{ $account->urut }}">Password baru</label>
                                            <input id="password-{{ $account->urut }}" name="password" type="password" required minlength="6" class="form-input">
                                        </div>
                                        <div>
                                            <label class="form-label" for="password-confirmation-{{ $account->urut }}">Konfirmasi</label>
                                            <input id="password-confirmation-{{ $account->urut }}" name="password_confirmation" type="password" required minlength="6" class="form-input">
                                        </div>
                                        <button type="submit" class="btn-primary w-full py-2 text-xs">Simpan</button>
                                    </form>
                                </div>
                            </details>
                        </td>
                    </tr>
                @empty
                    <tr data-filter-empty>
                        <td colspan="5" class="px-4 py-8 text-center text-sm text-[#64748b]">Belum ada akun sekolah.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</article>
@endsection
