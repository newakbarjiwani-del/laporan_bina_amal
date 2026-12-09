@extends('layouts.yayasan')

@section('title', 'Master Kelas')
@section('meta_description', 'Master data kelas Yayasan Bina Amal.')

@section('yayasan_content')
<header class="page-hero">
    <p class="page-kicker">Master Data / Master Kelas</p>
    <div class="page-hero-row">
        <h2 class="page-title">Master Kelas</h2>
        <a href="{{ \App\Support\Portal::route('master.kelas.create') }}" class="btn-primary shrink-0">+ Tambah Kelas</a>
    </div>
    <p class="page-subtitle">Kelola sekolah, kelas, dan kelompok dari mst_kelas.</p>
</header>

<article class="panel overflow-hidden">
    <div class="table-toolbar">
        <div>
            <h3 class="section-title">Daftar Kelas</h3>
            <p class="muted-text mt-0.5">Semua kelompok terdaftar</p>
        </div>
        <div class="flex w-full flex-col gap-2 sm:w-auto sm:flex-row sm:items-center">
            <x-yayasan.group-by id="group-by-kelas" class="sm:w-auto">
                <option value="unit" selected>Group: Sekolah</option>
                <option value="jenjang">Group: Kelas</option>
                <option value="kelas">Group: Kelompok</option>
                <option value="none">Tanpa group</option>
            </x-yayasan.group-by>
            <div class="search-shell w-full sm:max-w-xs">
                <svg class="h-4 w-4 shrink-0" viewBox="0 0 16 16" fill="none" aria-hidden="true"><circle cx="7" cy="7" r="4.5" stroke="currentColor" stroke-width="1.5"/><path d="M11 11l3 3" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
                <input type="search" data-table-filter placeholder="Filter kelas…" class="w-full bg-transparent text-[#0f172a] outline-none placeholder:text-[#94a3b8] dark:text-slate-200">
            </div>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="table-shell min-w-full" data-filter-table data-group-table data-cols="4">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Sekolah</th>
                    <th>Kelas</th>
                    <th>Kelompok</th>
                </tr>
            </thead>
            <tbody data-flat-body>
                @forelse ($classes as $index => $class)
                    <tr
                        data-filter-row
                        data-filter-text="{{ $class->unit }} {{ $class->jenjang }} {{ $class->kelas }}"
                        data-group-unit="{{ $class->unit ?: 'Tanpa sekolah' }}"
                        data-group-jenjang="{{ $class->jenjang ?: 'Tanpa kelas' }}"
                        data-group-kelas="{{ $class->kelas ?: 'Tanpa kelompok' }}"
                    >
                        <td data-row-number>{{ $index + 1 }}</td>
                        <td class="font-medium">{{ $class->unit ?: '—' }}</td>
                        <td>{{ $class->jenjang ?: '—' }}</td>
                        <td><span class="code-chip">{{ $class->kelas ?: '—' }}</span></td>
                    </tr>
                @empty
                    <tr data-filter-empty>
                        <td colspan="4" class="px-4 py-8 text-center text-sm text-[#64748b]">Belum ada data kelas.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</article>
@endsection
