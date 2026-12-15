@extends('layouts.yayasan')

@section('title', 'Data Transaksi')
@section('meta_description', 'Data transaksi belanja kantin.')

@section('yayasan_content')
<header class="page-hero">
    <p class="page-kicker">Kantin / Data Transaksi</p>
    <div class="page-hero-row">
        <h2 class="page-title">Data Transaksi</h2>
    </div>
    <p class="page-subtitle">Transaksi belanja untuk merchant {{ $kantinName }}.</p>
</header>

<article class="panel overflow-hidden">
    <div class="border-b soft-divider px-4 py-3 sm:px-5">
        <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
            <p class="rounded-md bg-[#0f766e] px-3 py-1 text-xs font-semibold text-white">{{ $kantinName }}</p>
            <div class="flex items-center gap-2">
                <p class="muted-text text-xs">{{ number_format($transactions->total()) }} data</p>
                @if (collect($filters)->filter(fn ($value) => $value !== '')->isNotEmpty())
                    <a href="{{ route('kantin.transaksi.index') }}" class="btn-secondary px-3 py-1.5 text-xs">Reset</a>
                @endif
            </div>
        </div>

        <form method="GET" action="{{ route('kantin.transaksi.index') }}" class="flex flex-wrap items-end gap-2">
            <div class="min-w-[7rem] flex-1">
                <label for="id_keu" class="form-label">IDKEU</label>
                <x-siswa-suggest-input
                    id="id_keu"
                    name="id_keu"
                    :value="$filters['id_keu']"
                    field="id_keu"
                />
            </div>
            <div class="min-w-[9rem] flex-[1.2]">
                <label for="nama" class="form-label">Nama</label>
                <x-siswa-suggest-input
                    id="nama"
                    name="nama"
                    :value="$filters['nama']"
                    field="nama"
                />
            </div>
            <div class="min-w-[11rem] flex-[1.4]">
                <label for="kelas" class="form-label">Kelas</label>
                <x-yayasan.select id="kelas" name="kelas">
                    <option value="">Semua kelas</option>
                    @foreach ($kelasOptions as $option)
                        <option value="{{ $option['value'] }}" @selected($filters['kelas'] === $option['value'])>{{ $option['label'] }}</option>
                    @endforeach
                </x-yayasan.select>
            </div>
            <div class="min-w-[8.5rem]">
                <label for="dari_tanggal" class="form-label">Dari Tanggal</label>
                <input id="dari_tanggal" type="date" name="dari_tanggal" value="{{ $filters['dari_tanggal'] }}" class="form-input">
            </div>
            <div class="min-w-[8.5rem]">
                <label for="sampai_tanggal" class="form-label">Sampai Tanggal</label>
                <input id="sampai_tanggal" type="date" name="sampai_tanggal" value="{{ $filters['sampai_tanggal'] }}" class="form-input">
            </div>
            <button type="submit" class="btn-primary shrink-0 px-4 py-2 text-sm">Cari</button>
        </form>
    </div>

    <div class="overflow-x-auto">
        <table class="table-shell min-w-[980px]">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>TGL TRANSAKSI</th>
                    <th class="text-right">DEBET</th>
                    <th>Merchan</th>
                    <th>Kantin</th>
                    <th>Kelas</th>
                    <th>Kelompok</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($transactions as $trx)
                    @php $siswa = $trx->customer; @endphp
                    <tr>
                        <td>
                            <p class="max-w-[12rem] truncate text-sm font-semibold" title="{{ $siswa?->NMCUST }}">{{ $siswa?->NMCUST ?: '—' }}</p>
                        </td>
                        <td class="whitespace-nowrap text-[11px]">{{ $trx->TRXDATE ? \Illuminate\Support\Carbon::parse($trx->TRXDATE)->format('d/m/Y H:i') : '—' }}</td>
                        <td class="whitespace-nowrap text-right font-mono text-[11px] tabular-nums">{{ $trx->money($trx->amountValue('DEBET')) }}</td>
                        <td class="whitespace-nowrap text-sm">{{ $trx->MERCHANT ?: '—' }}</td>
                        <td class="whitespace-nowrap text-sm">{{ $trx->MERCHANT ?: ($trx->KET ?: '—') }}</td>
                        <td class="whitespace-nowrap text-sm">{{ $siswa?->DESC02 ?: '—' }}</td>
                        <td class="whitespace-nowrap text-sm">{{ $siswa?->DESC03 ?: '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-10 text-center text-sm text-[#78716c]">Belum ada transaksi untuk filter ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($transactions->hasPages())
        <div class="border-t soft-divider px-4 py-3">
            {{ $transactions->links() }}
        </div>
    @endif
</article>
@endsection
