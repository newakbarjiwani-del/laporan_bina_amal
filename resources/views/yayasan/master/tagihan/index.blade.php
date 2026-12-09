@extends('layouts.yayasan')

@section('title', 'Master Tagihan')
@section('meta_description', 'Master data tagihan Yayasan Bina Amal.')

@section('yayasan_content')
<header class="page-hero">
    <p class="page-kicker">Master Data / Master Tagihan</p>
    <div class="page-hero-row">
        <h2 class="page-title">Master Tagihan</h2>
        <a href="{{ \App\Support\Portal::route('master.tagihan.create') }}" class="btn-primary shrink-0">+ Tambah Tagihan</a>
    </div>
    <p class="page-subtitle">Kelola nama tagihan, status cicil, dan urutan prioritas.</p>
</header>

<article class="panel overflow-hidden">
    <div class="table-toolbar">
        <div>
            <h3 class="section-title">Daftar Tagihan</h3>
            <p class="muted-text mt-0.5">Semua jenis tagihan terdaftar</p>
        </div>
        <div class="flex w-full flex-col gap-2 sm:w-auto sm:flex-row sm:items-center">
            <x-yayasan.group-by id="group-by-tagihan" class="sm:w-auto">
                <option value="sekolah" selected>Group: Sekolah</option>
                <option value="cicil">Group: Status cicil</option>
                <option value="none">Tanpa group</option>
            </x-yayasan.group-by>
            <div class="search-shell w-full sm:max-w-xs">
                <svg class="h-4 w-4 shrink-0" viewBox="0 0 16 16" fill="none" aria-hidden="true"><circle cx="7" cy="7" r="4.5" stroke="currentColor" stroke-width="1.5"/><path d="M11 11l3 3" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
                <input type="search" data-table-filter placeholder="Filter tagihan…" class="w-full bg-transparent text-[#0f172a] outline-none placeholder:text-[#94a3b8] dark:text-slate-200">
            </div>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="table-shell min-w-full" data-filter-table data-group-table data-cols="5">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama tagihan</th>
                    <th>Sekolah</th>
                    <th>Status cicil / Prioritas</th>
                    <th></th>
                </tr>
            </thead>
            <tbody data-flat-body>
                @forelse ($tagihans as $index => $tagihan)
                    @php
                        $schoolCode = trim((string) $tagihan->CODE01);
                        $schoolName = $schoolNames->get($schoolCode, $schoolCode !== '' ? $schoolCode : '—');
                        $cicilLabel = $tagihan->isInstallment() ? 'Cicil' : 'Non-cicil';
                    @endphp
                    <tr
                        data-filter-row
                        data-filter-text="{{ $tagihan->tagihan }} {{ $schoolName }} {{ $cicilLabel }} {{ $tagihan->Priority }}"
                        data-group-sekolah="{{ $schoolName }}"
                        data-group-cicil="{{ $cicilLabel }}"
                    >
                        <td data-row-number>{{ $index + 1 }}</td>
                        <td class="font-medium">{{ $tagihan->tagihan ?: '—' }}</td>
                        <td>{{ $schoolName }}</td>
                        <td>
                            <form id="tagihan-form-{{ $tagihan->urut }}" method="POST" action="{{ \App\Support\Portal::route('master.tagihan.update', $tagihan) }}" class="flex flex-wrap items-center gap-2">
                                @csrf
                                @method('PATCH')
                                <label class="sr-only" for="isINSTALLMENT-{{ $tagihan->urut }}">Status cicil</label>
                                <x-yayasan.select
                                    id="isINSTALLMENT-{{ $tagihan->urut }}"
                                    name="isINSTALLMENT"
                                    class="w-auto min-w-[7.5rem] py-1.5"
                                    required
                                >
                                    <option value="1" @selected((string) $tagihan->isINSTALLMENT === '1')>Cicil</option>
                                    <option value="0" @selected((string) $tagihan->isINSTALLMENT !== '1')>Non-cicil</option>
                                </x-yayasan.select>
                                <label class="sr-only" for="Priority-{{ $tagihan->urut }}">Prioritas</label>
                                <input
                                    id="Priority-{{ $tagihan->urut }}"
                                    name="Priority"
                                    type="number"
                                    min="0"
                                    value="{{ $tagihan->Priority }}"
                                    required
                                    class="form-input w-20 py-1.5 text-sm"
                                >
                            </form>
                        </td>
                        <td>
                            <button type="submit" form="tagihan-form-{{ $tagihan->urut }}" class="btn-secondary px-3 py-1.5 text-sm">Simpan</button>
                        </td>
                    </tr>
                @empty
                    <tr data-filter-empty>
                        <td colspan="5" class="px-4 py-8 text-center text-sm text-[#64748b]">Belum ada data tagihan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</article>
@endsection
