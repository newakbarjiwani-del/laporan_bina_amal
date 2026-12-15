@extends('layouts.yayasan')

@section('title', 'Preview Buat Tagihan')
@section('meta_description', 'Preview tagihan dari Excel sebelum dikirim.')

@section('yayasan_content')
<header class="page-hero">
    <p class="page-kicker">Keuangan / Buat Tagihan Excel</p>
    <div class="page-hero-row">
        <h2 class="page-title">Preview Buat Tagihan</h2>
    </div>
    <p class="page-subtitle">
        Sekolah: <span class="font-semibold text-neutral-900 dark:text-neutral-100">{{ $payload['sekolah'] }}</span>
        · Periode: <span class="font-semibold text-neutral-900 dark:text-neutral-100">{{ $payload['periode'] }}</span>
        · Tahun akademik: <span class="font-semibold text-neutral-900 dark:text-neutral-100">{{ $payload['bta'] }}</span>
        · Tagihan: <span class="font-semibold text-neutral-900 dark:text-neutral-100">{{ $payload['tagihan']['tagihan'] }}</span>.
        Periksa data sebelum dikirim.
    </p>
</header>

<article class="panel overflow-hidden">
    <div class="table-toolbar">
        <div>
            <h3 class="section-title">Data siap diperiksa</h3>
            <p class="muted-text mt-0.5">{{ count($payload['rows']) }} baris · {{ $readyCount }} siap dikirim</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <form method="POST" action="{{ \App\Support\Portal::route('buat-tagihan-excel.cancel') }}">
                @csrf
                <button type="submit" class="btn-secondary">Batal</button>
            </form>
            <form method="POST" action="{{ \App\Support\Portal::route('buat-tagihan-excel.confirm') }}">
                @csrf
                <button
                    type="submit"
                    class="btn-primary disabled:cursor-not-allowed disabled:opacity-50"
                    @disabled($readyCount < 1)
                    onclick="return confirm('Kirim tagihan yang berstatus siap ke data tagihan siswa?')"
                >
                    Kirim
                </button>
            </form>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="table-shell min-w-full">
            <thead>
                <tr>
                    <th>Baris</th>
                    <th>NIS</th>
                    <th>Nama Excel</th>
                    <th>Nama Siswa</th>
                    <th class="text-right">Nominal</th>
                    <th class="text-right">Diskon</th>
                    <th class="text-right">Nominal Asli</th>
                    <th>Keterangan</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($payload['rows'] as $row)
                    <tr>
                        <td>{{ $row['row'] }}</td>
                        <td class="font-mono text-[11px]">{{ $row['nis'] }}</td>
                        <td>{{ $row['nama_excel'] }}</td>
                        <td>{{ $row['nama_db'] !== '' ? $row['nama_db'] : '—' }}</td>
                        <td class="text-right font-mono text-[11px]">{{ number_format((int) $row['nominal'], 0, ',', '.') }}</td>
                        <td class="text-right font-mono text-[11px]">{{ number_format((int) $row['diskon'], 0, ',', '.') }}</td>
                        <td class="text-right font-mono text-[11px]">{{ number_format((int) $row['nominal_asli'], 0, ',', '.') }}</td>
                        <td>{{ $row['ket'] !== '' ? $row['ket'] : '—' }}</td>
                        <td class="text-sm {{ $row['ready'] ? 'text-emerald-700 dark:text-emerald-300' : 'text-amber-700 dark:text-amber-300' }}">
                            {{ $row['reason'] }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</article>
@endsection
