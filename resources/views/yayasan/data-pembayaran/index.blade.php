@extends('layouts.yayasan')

@section('title', $pageTitle)
@section('meta_description', $pageSubtitle)

@section('yayasan_content')
<header class="page-hero">
    <p class="page-kicker">{{ $pageKicker }}</p>
    <div class="page-hero-row">
        <h2 class="page-title">{{ $pageTitle }}</h2>
    </div>
    <p class="page-subtitle">{{ $pageSubtitle }}</p>
</header>

<article class="panel overflow-hidden">
    <div class="space-y-3 border-b soft-divider px-4 py-3 sm:px-5">
        <div class="flex flex-wrap items-end justify-between gap-2">
            <div>
                <h3 class="section-title">{{ $sectionTitle }}</h3>
                <p class="muted-text mt-0.5">{{ number_format($payments->total()) }} data</p>
            </div>
            @if (collect($filters)->filter(fn ($value) => $value !== '')->isNotEmpty())
                <a href="{{ route($routeName) }}" class="btn-secondary px-3 py-1.5 text-xs">Reset filter</a>
            @endif
        </div>

        <form method="GET" action="{{ route($routeName) }}" class="grid gap-2.5 md:grid-cols-2 xl:grid-cols-4">
            <div>
                <label for="dari_tanggal" class="form-label">Dari tanggal</label>
                <input id="dari_tanggal" type="date" name="dari_tanggal" value="{{ $filters['dari_tanggal'] }}" class="form-input">
            </div>
            <div>
                <label for="sampai_tanggal" class="form-label">Sampai tanggal</label>
                <input id="sampai_tanggal" type="date" name="sampai_tanggal" value="{{ $filters['sampai_tanggal'] }}" class="form-input">
            </div>
            <div>
                <label for="kelas" class="form-label">Kelas (unit + kelas)</label>
                <x-yayasan.select id="kelas" name="kelas" onchange="this.form.submit()">
                    <option value="">Semua kelas</option>
                    @foreach ($kelasOptions as $option)
                        <option value="{{ $option['value'] }}" @selected($filters['kelas'] === $option['value'])>{{ $option['label'] }}</option>
                    @endforeach
                </x-yayasan.select>
            </div>
            <div>
                <label for="kelompok" class="form-label">Kelompok</label>
                <x-yayasan.select id="kelompok" name="kelompok" onchange="this.form.submit()">
                    <option value="">Semua kelompok</option>
                    @foreach ($kelompoks as $item)
                        <option value="{{ $item }}" @selected($filters['kelompok'] === $item)>{{ $item }}</option>
                    @endforeach
                </x-yayasan.select>
            </div>
            <div>
                <label for="metode" class="form-label">Metode</label>
                <x-yayasan.select id="metode" name="metode" onchange="this.form.submit()">
                    <option value="">Semua metode</option>
                    @foreach ($metodes as $item)
                        <option value="{{ $item }}" @selected($filters['metode'] === $item)>{{ $item }}</option>
                    @endforeach
                </x-yayasan.select>
            </div>
            <div>
                <label for="unit" class="form-label">Unit</label>
                <x-yayasan.select id="unit" name="unit" onchange="this.form.submit()">
                    <option value="">Semua unit</option>
                    @foreach ($units as $item)
                        <option value="{{ $item }}" @selected($filters['unit'] === $item)>{{ $item }}</option>
                    @endforeach
                </x-yayasan.select>
            </div>
            <div>
                <label for="nama_tagihan" class="form-label">Nama tagihan</label>
                <x-yayasan.select id="nama_tagihan" name="nama_tagihan" onchange="this.form.submit()">
                    <option value="">Semua tagihan</option>
                    @foreach ($namaTagihans as $item)
                        <option value="{{ $item }}" @selected($filters['nama_tagihan'] === $item)>{{ $item }}</option>
                    @endforeach
                </x-yayasan.select>
            </div>
            <div class="flex items-end">
                <button type="submit" class="btn-primary w-full px-4 py-2 text-sm sm:w-auto">Terapkan</button>
            </div>
        </form>
    </div>

    <div class="overflow-x-auto">
        <table class="table-shell data-siswa-table min-w-[1280px]">
            <thead>
                <tr>
                    <th class="w-12">No</th>
                    <th>Tanggal</th>
                    <th>No VA SPP</th>
                    <th>Nama</th>
                    <th>Kelas</th>
                    <th>Kelompok</th>
                    <th class="text-right">Nominal</th>
                    <th>Bln/Thn</th>
                    <th>Nama tagihan</th>
                    <th>Metode byr</th>
                    <th>Remark</th>
                    <th>No reff</th>
                    <th>ID Keu</th>
                    <th>Unit</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($payments as $index => $payment)
                    @php
                        $siswa = $payment->customer;
                    @endphp
                    <tr>
                        <td class="text-xs text-[#94a3b8]">{{ $payments->firstItem() + $index }}</td>
                        <td class="whitespace-nowrap text-[11px]">{{ $payment->TRXDATE ? \Illuminate\Support\Carbon::parse($payment->TRXDATE)->format('d/m/Y H:i') : '—' }}</td>
                        <td class="font-mono text-[11px] whitespace-nowrap">{{ $payment->vaSpp() }}</td>
                        <td>
                            <p class="max-w-[12rem] truncate text-sm font-semibold" title="{{ $siswa?->NMCUST }}">{{ $siswa?->NMCUST ?: '—' }}</p>
                        </td>
                        <td class="whitespace-nowrap text-sm">{{ $siswa?->DESC02 ?: '—' }}</td>
                        <td class="whitespace-nowrap text-sm">{{ $siswa?->DESC03 ?: '—' }}</td>
                        <td class="whitespace-nowrap text-right font-mono text-[11px]">{{ $payment->money($payment->amountValue($amountField)) }}</td>
                        <td class="font-mono text-[11px]">{{ $payment->BILLPERIOD ?: '—' }}</td>
                        <td class="whitespace-nowrap text-sm font-medium">{{ $payment->BILLTARGET ?: '—' }}</td>
                        <td class="whitespace-nowrap text-sm">{{ $payment->KDCHANNEL ?: '—' }}</td>
                        <td class="whitespace-nowrap text-[11px]">{{ $payment->remarkLabel() }}</td>
                        <td class="font-mono text-[11px] whitespace-nowrap">{{ $payment->NOREFF ?: '—' }}</td>
                        <td class="font-mono text-[11px]">{{ $payment->CUSTID ?: '—' }}</td>
                        <td class="whitespace-nowrap text-sm">{{ $siswa?->CODE01 ?: '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="14" class="px-4 py-10 text-center text-sm text-[#78716c]">{{ $emptyMessage }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($payments->hasPages())
        <div class="border-t soft-divider px-4 py-3 sm:px-5">
            {{ $payments->links('vendor.pagination.yayasan') }}
        </div>
    @endif
</article>
@endsection
