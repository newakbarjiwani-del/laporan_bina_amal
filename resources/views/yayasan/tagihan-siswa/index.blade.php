@extends('layouts.yayasan')

@section('title', $pageTitle)
@section('meta_description', $pageSubtitle)

@section('yayasan_content')
@php
    $sortQuery = array_filter($filters, fn ($value) => $value !== '');
    $showLunasExtras = $showLunasExtras ?? false;
@endphp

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
                <p class="muted-text mt-0.5">{{ number_format($bills->total()) }} data</p>
            </div>
            @if (collect($filters)->filter(fn ($value) => $value !== '')->isNotEmpty() || request()->filled('sort'))
                <a href="{{ route($routeName) }}" class="btn-secondary px-3 py-1.5 text-xs">Reset filter</a>
            @endif
        </div>

        <form method="GET" action="{{ route($routeName) }}" class="grid gap-2.5 md:grid-cols-2 xl:grid-cols-4">
            <input type="hidden" name="sort" value="{{ $sort }}">
            <input type="hidden" name="dir" value="{{ $dir }}">
            <div>
                <label for="periode" class="form-label">Periode</label>
                <x-yayasan.select id="periode" name="periode" onchange="this.form.submit()">
                    <option value="">Semua periode</option>
                    @foreach ($periodes as $item)
                        <option value="{{ $item }}" @selected($filters['periode'] === $item)>{{ $item }}</option>
                    @endforeach
                </x-yayasan.select>
            </div>
            <div>
                <label for="id_keu" class="form-label">ID Keu</label>
                <x-siswa-suggest-input
                    id="id_keu"
                    name="id_keu"
                    :value="$filters['id_keu']"
                    field="id_keu"
                    placeholder="Contoh: 1687"
                />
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
                <label for="nama" class="form-label">Nama</label>
                <x-siswa-suggest-input
                    id="nama"
                    name="nama"
                    type="search"
                    :value="$filters['nama']"
                    field="nama"
                    placeholder="Nama siswa"
                />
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
            <div>
                <label for="tahun_angkatan" class="form-label">Tahun angkatan</label>
                <x-yayasan.select id="tahun_angkatan" name="tahun_angkatan" onchange="this.form.submit()">
                    <option value="">Semua angkatan</option>
                    @foreach ($tahunAngkatans as $item)
                        <option value="{{ $item }}" @selected($filters['tahun_angkatan'] === $item)>{{ $item }}</option>
                    @endforeach
                </x-yayasan.select>
            </div>

            @if ($showLunasExtras)
                <div>
                    <label for="dari_tanggal" class="form-label">Dari tanggal</label>
                    <input id="dari_tanggal" type="date" name="dari_tanggal" value="{{ $filters['dari_tanggal'] }}" class="form-input">
                </div>
                <div>
                    <label for="sampai_tanggal" class="form-label">Sampai tanggal</label>
                    <input id="sampai_tanggal" type="date" name="sampai_tanggal" value="{{ $filters['sampai_tanggal'] }}" class="form-input">
                </div>
                <div>
                    <label for="bank" class="form-label">Bank</label>
                    <x-yayasan.select id="bank" name="bank" onchange="this.form.submit()">
                        <option value="">Semua transaksi</option>
                        @foreach ($bankOptions as $item)
                            <option value="{{ $item }}" @selected($filters['bank'] === $item)>{{ $item }}</option>
                        @endforeach
                    </x-yayasan.select>
                </div>
                <div class="flex flex-wrap items-end gap-2">
                    <button type="button" class="btn-secondary cursor-not-allowed px-4 py-2 text-sm opacity-55" disabled title="Segera">
                        Reversal Pembayaran
                    </button>
                    <button type="submit" class="btn-primary px-4 py-2 text-sm">Cari</button>
                </div>
            @else
                <div>
                    <label for="jumlah_dibayar" class="form-label">Jumlah dibayar</label>
                    <input id="jumlah_dibayar" type="text" name="jumlah_dibayar" value="{{ $filters['jumlah_dibayar'] }}" placeholder="Contoh: 150000" class="form-input">
                </div>
                <div class="flex items-end">
                    <button type="submit" class="btn-primary w-full px-4 py-2 text-sm sm:w-auto">Terapkan</button>
                </div>
            @endif
        </form>

        @if ($showLunasExtras)
            <p class="text-sm font-semibold text-rose-700 underline dark:text-rose-300">
                Hati-hati, penghapusan data sesuai dengan baris yang telah dipilih/disorot pada tabel di bawah.
            </p>
        @endif
    </div>

    <div class="overflow-x-auto">
        <table class="table-shell data-siswa-table min-w-[1480px]">
            <thead>
                <tr>
                    <th class="w-12">No</th>
                    <x-yayasan.sort-th column="va_spp" label="No VA SPP" :sort="$sort" :dir="$dir" :route-name="$routeName" :query="$sortQuery" />
                    <x-yayasan.sort-th column="id_keu" label="ID Keu" :sort="$sort" :dir="$dir" :route-name="$routeName" :query="$sortQuery" :numeric="true" />
                    <x-yayasan.sort-th column="nama" label="Nama" :sort="$sort" :dir="$dir" :route-name="$routeName" :query="$sortQuery" />
                    <x-yayasan.sort-th column="kelas" label="Kelas" :sort="$sort" :dir="$dir" :route-name="$routeName" :query="$sortQuery" />
                    <th>Kelompok</th>
                    <x-yayasan.sort-th column="unit" label="Unit" :sort="$sort" :dir="$dir" :route-name="$routeName" :query="$sortQuery" />
                    <x-yayasan.sort-th column="nama_tagihan" label="Nama tagihan" :sort="$sort" :dir="$dir" :route-name="$routeName" :query="$sortQuery" />
                    <x-yayasan.sort-th column="periode" label="Periode" :sort="$sort" :dir="$dir" :route-name="$routeName" :query="$sortQuery" />
                    @unless ($showLunasExtras)
                        <x-yayasan.sort-th column="sisa" label="Sisa" :sort="$sort" :dir="$dir" :route-name="$routeName" :query="$sortQuery" align="right" :numeric="true" />
                    @endunless
                    <x-yayasan.sort-th column="nominal" label="Jumlah tagihan" :sort="$sort" :dir="$dir" :route-name="$routeName" :query="$sortQuery" align="right" :numeric="true" />
                    <x-yayasan.sort-th column="terbayar" label="Jumlah terbayar" :sort="$sort" :dir="$dir" :route-name="$routeName" :query="$sortQuery" align="right" :numeric="true" />
                    <x-yayasan.sort-th column="tgl_bayar" label="Tgl bayar" :sort="$sort" :dir="$dir" :route-name="$routeName" :query="$sortQuery" :numeric="true" />
                    <x-yayasan.sort-th column="cicilan" label="Cicilan" :sort="$sort" :dir="$dir" :route-name="$routeName" :query="$sortQuery" align="center" :numeric="true" />
                    <x-yayasan.sort-th column="urutan" label="Urutan" :sort="$sort" :dir="$dir" :route-name="$routeName" :query="$sortQuery" align="center" :numeric="true" />
                    @unless ($showLunasExtras)
                        <x-yayasan.sort-th column="no_daftar" label="No daftar" :sort="$sort" :dir="$dir" :route-name="$routeName" :query="$sortQuery" />
                    @endunless
                    <x-yayasan.sort-th column="boleh_cicil" label="Boleh cicil" :sort="$sort" :dir="$dir" :route-name="$routeName" :query="$sortQuery" />
                    <x-yayasan.sort-th column="tgl_tagih" label="Tgl tagih" :sort="$sort" :dir="$dir" :route-name="$routeName" :query="$sortQuery" :numeric="true" />
                    <x-yayasan.sort-th column="discount" label="Discount" :sort="$sort" :dir="$dir" :route-name="$routeName" :query="$sortQuery" align="right" :numeric="true" />
                    <x-yayasan.sort-th column="ket" label="Ket" :sort="$sort" :dir="$dir" :route-name="$routeName" :query="$sortQuery" />
                    <x-yayasan.sort-th column="bill_id" label="Bill ID" :sort="$sort" :dir="$dir" :route-name="$routeName" :query="$sortQuery" />
                    @if ($showLunasExtras)
                        <th>Teller Manual</th>
                        <x-yayasan.sort-th column="bank" label="Bank" :sort="$sort" :dir="$dir" :route-name="$routeName" :query="$sortQuery" />
                        <x-yayasan.sort-th column="nama_ortu" label="Nama ortu" :sort="$sort" :dir="$dir" :route-name="$routeName" :query="$sortQuery" />
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse ($bills as $index => $bill)
                    @php
                        $siswa = $bill->customer;
                    @endphp
                    <tr>
                        <td class="text-xs text-[#94a3b8]">{{ $bills->firstItem() + $index }}</td>
                        <td class="font-mono text-[11px] whitespace-nowrap">{{ $bill->vaSpp() }}</td>
                        <td class="font-mono text-[11px]">{{ $bill->CUSTID ?: '—' }}</td>
                        <td>
                            <p class="max-w-[12rem] truncate text-sm font-semibold" title="{{ $siswa?->NMCUST }}">{{ $siswa?->NMCUST ?: '—' }}</p>
                        </td>
                        <td class="whitespace-nowrap text-sm">{{ $siswa?->DESC02 ?: '—' }}</td>
                        <td class="whitespace-nowrap text-sm">{{ $siswa?->DESC03 ?: '—' }}</td>
                        <td class="whitespace-nowrap text-sm">{{ $siswa?->CODE01 ?: '—' }}</td>
                        <td class="whitespace-nowrap text-sm font-medium">{{ $bill->BILLNM ?: '—' }}</td>
                        <td class="font-mono text-[11px]">{{ $bill->BILLAC ?: '—' }}</td>
                        @unless ($showLunasExtras)
                            <td class="whitespace-nowrap text-right font-mono text-[11px]">{{ $bill->money($bill->PAYMENTLEFT !== null ? (int) $bill->PAYMENTLEFT : null) }}</td>
                        @endunless
                        <td class="whitespace-nowrap text-right font-mono text-[11px]">{{ $bill->money($bill->BILLAM !== null ? (int) $bill->BILLAM : null) }}</td>
                        <td class="whitespace-nowrap text-right font-mono text-[11px]">{{ $bill->money($bill->BILLPAID !== null ? (int) $bill->BILLPAID : null) }}</td>
                        <td class="whitespace-nowrap text-[11px]">{{ $bill->PAIDDT ? \Illuminate\Support\Carbon::parse($bill->PAIDDT)->format('d/m/Y H:i') : '—' }}</td>
                        <td class="text-center text-sm">{{ filled($bill->INSTALLMENT) ? $bill->INSTALLMENT : '—' }}</td>
                        <td class="text-center text-sm">{{ $bill->FUrutan !== null ? $bill->FUrutan : '—' }}</td>
                        @unless ($showLunasExtras)
                            <td class="whitespace-nowrap text-[11px]">{{ filled($siswa?->NUM2ND) && $siswa->NUM2ND !== '-' ? $siswa->NUM2ND : '—' }}</td>
                        @endunless
                        <td class="whitespace-nowrap text-sm">{{ $bill->bolehCicilLabel() }}</td>
                        <td class="whitespace-nowrap text-[11px]">{{ $bill->FTGLTagihan ? \Illuminate\Support\Carbon::parse($bill->FTGLTagihan)->format('d/m/Y H:i') : '—' }}</td>
                        <td class="whitespace-nowrap text-right font-mono text-[11px]">{{ $bill->money($bill->DISCAM !== null ? (int) $bill->DISCAM : null) }}</td>
                        <td>
                            <p class="max-w-[10rem] truncate text-[11px]" title="{{ $bill->CUTAM_REASON }}">{{ filled($bill->CUTAM_REASON) ? $bill->CUTAM_REASON : '—' }}</p>
                        </td>
                        <td class="font-mono text-[11px] whitespace-nowrap">{{ $bill->BILLCD ?: '—' }}</td>
                        @if ($showLunasExtras)
                            <td class="whitespace-nowrap text-sm">{{ filled($bill->teller_manual) ? $bill->teller_manual : '—' }}</td>
                            <td class="whitespace-nowrap text-sm">{{ filled($bill->FIDBANK) ? $bill->FIDBANK : '—' }}</td>
                            <td class="whitespace-nowrap text-sm">{{ filled($siswa?->GENUS) ? $siswa->GENUS : '—' }}</td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $showLunasExtras ? 22 : 21 }}" class="px-4 py-10 text-center text-sm text-[#78716c]">Belum ada data tagihan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($bills->hasPages())
        <div class="border-t soft-divider px-4 py-3 sm:px-5">
            {{ $bills->links('vendor.pagination.yayasan') }}
        </div>
    @endif
</article>
@endsection
