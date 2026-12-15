@extends('layouts.yayasan')

@section('title', 'Preview Import Siswa')
@section('meta_description', 'Preview data import siswa Yayasan Bina Amal.')

@section('yayasan_content')
<header class="page-hero">
    <p class="page-kicker">Master Data / Export Import Data</p>
    <div class="page-hero-row">
        <h2 class="page-title">Preview Import Siswa</h2>
    </div>
    <p class="page-subtitle">Sekolah: <span class="font-semibold text-neutral-900 dark:text-neutral-100">{{ $sekolah }}</span>. Periksa data sebelum dikirim.</p>
</header>

<article class="panel overflow-hidden">
    <div class="table-toolbar">
        <div>
            <h3 class="section-title">Data siap dikirim</h3>
            <p class="muted-text mt-0.5">{{ count($rows) }} baris</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <form method="POST" action="{{ \App\Support\Portal::route('export-import.cancel') }}">
                @csrf
                <button type="submit" class="btn-secondary">Batal</button>
            </form>
            <form method="POST" action="{{ \App\Support\Portal::route('export-import.confirm') }}">
                @csrf
                <button type="submit" class="btn-primary">Kirim</button>
            </form>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="table-shell min-w-full" data-cols="11">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Id keu</th>
                    <th>Nama</th>
                    <th>Gender</th>
                    <th>Kelas</th>
                    <th>Kelompok</th>
                    <th>Angkatan</th>
                    <th>Alamat</th>
                    <th>Genus</th>
                    <th>No WA Walsan</th>
                    <th>No pendaftaran</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $index => $row)
                    <tr>
                        <td data-row-number>{{ $index + 1 }}</td>
                        <td class="font-medium">{{ $row['id_keu'] }}</td>
                        <td>{{ $row['nama'] }}</td>
                        <td>{{ $row['gender'] }}</td>
                        <td>{{ $row['kelas'] }}</td>
                        <td>{{ $row['kelompok'] }}</td>
                        <td>{{ $row['semester'] }}</td>
                        <td>{{ $row['alamat'] }}</td>
                        <td>{{ $row['genus'] ?? $row['orang_tua'] ?? '—' }}</td>
                        <td>{{ $row['no_wa_walsan'] ?? '—' }}</td>
                        <td>{{ $row['no_pendaftaran'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</article>
@endsection
