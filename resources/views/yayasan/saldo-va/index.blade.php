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
    <form method="GET" action="{{ route($routeName) }}" data-saldo-va-form>
        <div class="border-b soft-divider px-4 py-3 sm:px-5">
            <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                <p class="muted-text text-xs">{{ number_format($students->total()) }} siswa aktif</p>
                @if (collect($filters)->except(['view', 'custid'])->filter(fn ($value) => $value !== '')->isNotEmpty() || $selectedCustid > 0)
                    <a href="{{ route($routeName) }}" class="btn-secondary px-3 py-1.5 text-xs">Reset</a>
                @endif
            </div>

            <div class="flex flex-wrap items-end gap-2">
                <div class="min-w-[8rem] flex-1">
                    <label for="unit" class="form-label">Unit</label>
                    <x-yayasan.select id="unit" name="unit">
                        @if ($canSelectAllUnits)
                            <option value="">Semua / YAYASAN</option>
                        @endif
                        @foreach ($units as $item)
                            <option value="{{ $item['value'] }}" @selected($filters['unit'] === $item['value'])>{{ $item['label'] }}</option>
                        @endforeach
                    </x-yayasan.select>
                </div>
                <div class="min-w-[7rem] flex-1">
                    <label for="id_keu" class="form-label">IDKEU</label>
                    <x-siswa-suggest-input
                        id="id_keu"
                        name="id_keu"
                        :value="$filters['id_keu']"
                        field="id_keu"
                        placeholder="NOCUST"
                        unit-selector="#unit"
                    />
                </div>
                <div class="min-w-[8rem] flex-[1.2]">
                    <label for="nama" class="form-label">Nama</label>
                    <x-siswa-suggest-input
                        id="nama"
                        name="nama"
                        :value="$filters['nama']"
                        field="nama"
                        placeholder="Nama siswa"
                        unit-selector="#unit"
                    />
                </div>
                <div class="min-w-[10rem] flex-[1.3]">
                    <label for="kelas" class="form-label">Kelas</label>
                    <x-yayasan.select id="kelas" name="kelas">
                        <option value="">Semua kelas</option>
                        @foreach ($kelasOptions as $option)
                            <option value="{{ $option['value'] }}" @selected($filters['kelas'] === $option['value'])>{{ $option['label'] }}</option>
                        @endforeach
                    </x-yayasan.select>
                </div>
                <div class="min-w-[8rem] flex-1">
                    <label for="tahun_angkatan" class="form-label">Thn Angkatan</label>
                    <x-yayasan.select id="tahun_angkatan" name="tahun_angkatan">
                        <option value="">Semua</option>
                        @foreach ($tahunAngkatans as $item)
                            <option value="{{ $item }}" @selected($filters['tahun_angkatan'] === $item)>{{ $item }}</option>
                        @endforeach
                    </x-yayasan.select>
                </div>
                <div class="min-w-[7rem]">
                    <label class="form-label">Saldo terpilih</label>
                    <div class="form-input flex items-center bg-[#f8fafc] font-mono text-sm font-semibold tabular-nums text-[#0f172a] dark:bg-slate-900/60 dark:text-slate-100" aria-live="polite" title="{{ $selectedCustid > 0 ? 'Saldo siswa tabel kanan' : 'Pilih siswa dulu' }}">
                        {{ number_format($selectedSaldo, 0, ',', '.') }}
                    </div>
                </div>
                <div class="flex shrink-0 gap-1.5 pb-0.5">
                    <button type="submit" name="view" value="cari" class="btn-secondary px-3 py-2 text-sm">Cari</button>
                    <button type="submit" name="view" value="saldo" class="btn-primary px-3 py-2 text-sm">Cari Saldo</button>
                    <button type="submit" name="view" value="{{ $viewMode }}" class="btn-secondary px-3 py-2 text-sm">Transaksi</button>
                </div>
            </div>
        </div>

        <div class="grid gap-0 xl:grid-cols-[minmax(0,1.35fr)_minmax(0,1fr)]">
            <div class="min-w-0 border-b soft-divider xl:border-r xl:border-b-0">
                <div class="border-b soft-divider px-4 py-2.5">
                    <h4 class="text-sm font-semibold text-[#0f172a] dark:text-slate-100">Daftar Siswa</h4>
                    <p class="muted-text mt-0.5 text-xs">
                        @if ($viewMode === 'cari')
                            Mode Cari · identitas + VA
                        @else
                            Mode Cari Saldo · identitas + saldo
                        @endif
                    </p>
                </div>
                <div class="overflow-x-auto">
                    <table class="table-shell data-siswa-table min-w-[920px]">
                        <thead>
                            <tr>
                                <th class="w-10"></th>
                                <th>IDKEU</th>
                                <th>UNIT</th>
                                <th>{{ $vaLabel }}</th>
                                <th>Nama</th>
                                <th class="text-right">SALDO</th>
                                <th>Kelas</th>
                                <th>Gender</th>
                                <th>Kelompok</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($students as $siswa)
                                @php
                                    $isSelected = $selectedCustid === (int) $siswa->CUSTID;
                                    $vaNumber = $mode === 'saku' ? $siswa->vaSaku() : $siswa->vaSpp();
                                    $rowQuery = array_filter([
                                        'unit' => $filters['unit'],
                                        'id_keu' => $filters['id_keu'],
                                        'nama' => $filters['nama'],
                                        'kelas' => $filters['kelas'],
                                        'tahun_angkatan' => $filters['tahun_angkatan'],
                                        'view' => $viewMode,
                                        'custid' => $siswa->CUSTID,
                                    ], fn ($value) => $value !== '' && $value !== null);
                                @endphp
                                <tr @class(['bg-sky-50/80 dark:bg-slate-800/40' => $isSelected])>
                                    <td>
                                        <input
                                            type="radio"
                                            name="custid"
                                            value="{{ $siswa->CUSTID }}"
                                            class="accent-sky-600"
                                            @checked($isSelected)
                                            aria-label="Pilih {{ $siswa->NMCUST }}"
                                        >
                                    </td>
                                    <td class="font-mono text-[11px] whitespace-nowrap">
                                        <a href="{{ route($routeName, $rowQuery) }}" class="text-sky-700 hover:underline dark:text-sky-300">{{ $siswa->NOCUST ?: '—' }}</a>
                                    </td>
                                    <td class="whitespace-nowrap text-sm">{{ $siswa->DESC01 ?: ($siswa->CODE01 ?: '—') }}</td>
                                    <td class="font-mono text-[11px] whitespace-nowrap">{{ $vaNumber }}</td>
                                    <td>
                                        <a href="{{ route($routeName, $rowQuery) }}" class="max-w-[12rem] truncate text-sm font-semibold text-sky-700 hover:underline dark:text-sky-300" title="{{ $siswa->NMCUST }}">
                                            {{ $siswa->NMCUST ?: '—' }}
                                        </a>
                                    </td>
                                    <td class="whitespace-nowrap text-right font-mono text-[11px] tabular-nums">{{ number_format((int) $siswa->SALDO, 0, ',', '.') }}</td>
                                    <td class="whitespace-nowrap text-sm">{{ $siswa->DESC02 ?: '—' }}</td>
                                    <td class="whitespace-nowrap text-sm">{{ $siswa->genderLabel() }}</td>
                                    <td class="whitespace-nowrap text-sm">{{ $siswa->DESC03 ?: '—' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="px-4 py-10 text-center text-sm text-[#78716c]">
                                        Belum ada data siswa aktif.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($students->hasPages())
                    <div class="border-t soft-divider px-4 py-3">
                        {{ $students->links('vendor.pagination.yayasan') }}
                    </div>
                @endif
            </div>

            <div class="min-w-0">
                <div class="border-b soft-divider px-4 py-2.5">
                    <h4 class="text-sm font-semibold text-[#0f172a] dark:text-slate-100">Transaksi</h4>
                    <p class="muted-text mt-0.5 text-xs">
                        @if ($selectedCustid > 0)
                            CUSTID {{ $selectedCustid }} · {{ $transactions->count() }} baris
                        @else
                            Pilih siswa lalu klik Lihat Transaksi
                        @endif
                    </p>
                </div>
                <div class="overflow-x-auto">
                    <table class="table-shell data-siswa-table min-w-[520px]">
                        <thead>
                            <tr>
                                <th class="text-right">DEBET</th>
                                <th class="text-right">KREDIT</th>
                                <th>TGL TRANSAKSI</th>
                                <th>REMARK</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($transactions as $trx)
                                <tr>
                                    <td class="whitespace-nowrap text-right font-mono text-[11px] tabular-nums">{{ $trx->money($trx->amountValue('DEBET')) }}</td>
                                    <td class="whitespace-nowrap text-right font-mono text-[11px] tabular-nums">{{ $trx->money($trx->amountValue('KREDIT')) }}</td>
                                    <td class="whitespace-nowrap text-[11px]">{{ $trx->TRXDATE ? \Illuminate\Support\Carbon::parse($trx->TRXDATE)->format('d/m/Y H:i') : '—' }}</td>
                                    <td class="whitespace-nowrap text-[11px]">{{ $trx->remarkLabel() }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-4 py-10 text-center text-sm text-[#78716c]">
                                        {{ $selectedCustid > 0 ? 'Belum ada transaksi untuk siswa ini.' : 'Belum ada transaksi ditampilkan.' }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </form>
</article>
@endsection
