@extends('layouts.yayasan')

@section('title', 'Data Rekap Transaksi')
@section('meta_description', 'Rekap transaksi cashless saku kartu.')

@section('yayasan_content')
<header class="page-hero">
    <p class="page-kicker">Cashless Saku Kartu / Data Rekap Transaksi</p>
    <div class="page-hero-row">
        <h2 class="page-title">Data Rekap Transaksi</h2>
    </div>
    <p class="page-subtitle">REKAP TRANSAKSI cashless per tanggal dan merchant.</p>
</header>

<article class="panel overflow-hidden">
    <div class="border-b soft-divider px-4 py-3 sm:px-5">
        <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
            <p class="muted-text text-xs">{{ number_format($rekaps->total()) }} baris</p>
            @if (collect($filters)->filter(fn ($value) => $value !== '')->isNotEmpty())
                <a href="{{ route('yayasan.cashless.rekap.index') }}" class="btn-secondary px-3 py-1.5 text-xs">Reset</a>
            @endif
        </div>

        <form method="GET" action="{{ route('yayasan.cashless.rekap.index') }}" class="flex flex-wrap items-end gap-2">
            <div class="min-w-[9rem]">
                <label for="dari_tanggal" class="form-label">Dari Tanggal</label>
                <input id="dari_tanggal" type="date" name="dari_tanggal" value="{{ $filters['dari_tanggal'] }}" class="form-input">
            </div>
            <div class="min-w-[9rem]">
                <label for="sampai_tanggal" class="form-label">Sampai Tanggal</label>
                <input id="sampai_tanggal" type="date" name="sampai_tanggal" value="{{ $filters['sampai_tanggal'] }}" class="form-input">
            </div>
            <button type="submit" class="btn-primary shrink-0 px-4 py-2 text-sm">Cari</button>
        </form>
    </div>

    <div class="overflow-x-auto">
        <table class="table-shell min-w-full">
            <thead>
                <tr>
                    <th>TGL TRANSAKSI</th>
                    <th class="text-right">DEBET</th>
                    <th>Merchan</th>
                    <th>UNIT</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rekaps as $row)
                    <tr>
                        <td class="whitespace-nowrap text-sm">
                            {{ $row->tgl_transaksi ? \Illuminate\Support\Carbon::parse($row->tgl_transaksi)->format('d/m/Y') : '—' }}
                        </td>
                        <td class="whitespace-nowrap text-right font-mono text-[11px] tabular-nums">
                            {{ number_format((int) $row->total_debet, 0, ',', '.') }}
                        </td>
                        <td class="whitespace-nowrap text-sm">{{ $row->merchant ?: '—' }}</td>
                        <td class="whitespace-nowrap text-sm">{{ $row->unit ?: '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-10 text-center text-sm text-[#78716c]">Belum ada rekap transaksi.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($rekaps->hasPages())
        <div class="border-t soft-divider px-4 py-3 sm:px-5">
            {{ $rekaps->links('vendor.pagination.yayasan') }}
        </div>
    @endif
</article>
@endsection
