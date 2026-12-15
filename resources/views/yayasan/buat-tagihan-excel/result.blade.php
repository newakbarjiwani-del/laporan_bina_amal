@extends('layouts.yayasan')

@section('title', 'Hasil Buat Tagihan')
@section('meta_description', 'Ringkasan hasil pembuatan tagihan dari Excel.')

@section('yayasan_content')
<header class="page-hero">
    <p class="page-kicker">Keuangan / Buat Tagihan Excel</p>
    <div class="page-hero-row">
        <h2 class="page-title">Hasil Buat Tagihan</h2>
        <a href="{{ \App\Support\Portal::route('buat-tagihan-excel.index') }}" class="btn-primary shrink-0">Buat Lagi</a>
    </div>
    <p class="page-subtitle">
        Sekolah: <span class="font-semibold text-neutral-900 dark:text-neutral-100">{{ $result['sekolah'] }}</span>
        · Periode: <span class="font-semibold text-neutral-900 dark:text-neutral-100">{{ $result['periode'] }}</span>
        · Tahun akademik: <span class="font-semibold text-neutral-900 dark:text-neutral-100">{{ $result['bta'] }}</span>
        · Tagihan: <span class="font-semibold text-neutral-900 dark:text-neutral-100">{{ $result['tagihan'] }}</span>.
        {{ $result['summary'] }}
    </p>
</header>

<div class="mb-4 grid gap-3 sm:grid-cols-3">
    <div class="panel p-4">
        <p class="muted-text text-xs uppercase tracking-wide">Dibuat</p>
        <p class="mt-1 text-2xl font-semibold text-[#0f6e56]">{{ count($result['inserted']) }}</p>
    </div>
    <div class="panel p-4">
        <p class="muted-text text-xs uppercase tracking-wide">Dilewati</p>
        <p class="mt-1 text-2xl font-semibold text-[#b54708]">{{ count($result['skipped']) }}</p>
    </div>
    <div class="panel p-4">
        <p class="muted-text text-xs uppercase tracking-wide">Gagal</p>
        <p class="mt-1 text-2xl font-semibold text-[#b42318]">{{ count($result['failed']) }}</p>
    </div>
</div>

@foreach ([
    'inserted' => ['title' => 'Berhasil dibuat', 'empty' => 'Tidak ada tagihan yang dibuat.', 'tone' => 'success'],
    'skipped' => ['title' => 'Dilewati', 'empty' => 'Tidak ada data yang dilewati.', 'tone' => 'warning'],
    'failed' => ['title' => 'Gagal', 'empty' => 'Tidak ada data yang gagal.', 'tone' => 'danger'],
] as $key => $meta)
    <article class="panel mb-4 overflow-hidden">
        <div class="table-toolbar">
            <div>
                <h3 class="section-title">{{ $meta['title'] }}</h3>
                <p class="muted-text mt-0.5">{{ count($result[$key]) }} baris</p>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="table-shell min-w-full">
                <thead>
                    <tr>
                        <th>Baris</th>
                        <th>NIS</th>
                        <th>Nama</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($result[$key] as $item)
                        <tr>
                            <td>{{ $item['row'] }}</td>
                            <td class="font-medium">{{ $item['id_keu'] }}</td>
                            <td>{{ $item['nama'] }}</td>
                            <td>{{ $item['reason'] ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-6 text-center text-sm text-[#64748b]">{{ $meta['empty'] }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </article>
@endforeach
@endsection
