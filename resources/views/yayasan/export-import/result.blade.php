@extends('layouts.yayasan')

@section('title', 'Hasil Import Siswa')
@section('meta_description', 'Ringkasan hasil import siswa Yayasan Bina Amal.')

@section('yayasan_content')
<header class="page-hero">
    <p class="page-kicker">Master Data / Export Import Data</p>
    <div class="page-hero-row">
        <h2 class="page-title">Hasil Import Siswa</h2>
        <a href="{{ \App\Support\Portal::route('export-import.index') }}" class="btn-primary shrink-0">Import Lagi</a>
    </div>
    <p class="page-subtitle">
        Sekolah: <span class="font-semibold text-neutral-900 dark:text-neutral-100">{{ $result['sekolah'] }}</span>.
        {{ $result['summary'] }}
    </p>
</header>

<div class="mb-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
    <div class="panel p-4">
        <p class="muted-text text-xs uppercase tracking-wide">Ditambah</p>
        <p class="mt-1 text-2xl font-semibold text-[#0f6e56]">{{ count($result['inserted']) }}</p>
    </div>
    <div class="panel p-4">
        <p class="muted-text text-xs uppercase tracking-wide">Diperbarui</p>
        <p class="mt-1 text-2xl font-semibold text-[#175cd3]">{{ count($result['updated']) }}</p>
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
    'inserted' => ['title' => 'Berhasil ditambah', 'empty' => 'Tidak ada data yang ditambah.', 'tone' => 'success'],
    'updated' => ['title' => 'Berhasil diperbarui', 'empty' => 'Tidak ada data yang diperbarui.', 'tone' => 'info'],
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
                        <th>Id keu</th>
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
                            <td>
                                @if (filled($item['reason']))
                                    {{ $item['reason'] }}
                                @elseif ($key === 'inserted')
                                    Berhasil ditambahkan.
                                @elseif ($key === 'updated')
                                    Berhasil diperbarui.
                                @else
                                    —
                                @endif
                            </td>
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
