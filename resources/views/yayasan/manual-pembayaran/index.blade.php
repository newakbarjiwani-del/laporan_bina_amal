@extends('layouts.yayasan')

@section('title', 'Manual Pembayaran')
@section('meta_description', 'Loket input pembayaran manual admin unit.')

@section('yayasan_content')
<header class="page-hero">
    <p class="page-kicker">Keuangan / Manual Pembayaran</p>
    <div class="page-hero-row">
        <h2 class="page-title">Loket Input Pembayaran</h2>
    </div>
    <p class="page-subtitle">Cari siswa per sekolah dengan IDKEU atau nama, isi jumlah dibayar, lalu proses via prosedur loket unit atau BMT.</p>
</header>

@if (session('status'))
    <div class="mb-3 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900/40 dark:bg-emerald-950/40 dark:text-emerald-200">
        {{ session('status') }}
    </div>
@endif

@if ($errors->any())
    <div class="mb-3 rounded-md border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 dark:border-rose-900/40 dark:bg-rose-950/40 dark:text-rose-200">
        <ul class="list-disc space-y-1 pl-4">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<article class="panel overflow-hidden">
    <form
        id="form-cari-manual"
        method="GET"
        action="{{ \App\Support\Portal::route('manual-pembayaran.index') }}"
        class="space-y-3 border-b soft-divider px-4 py-3 sm:px-5"
    >
        <input type="hidden" name="cari" value="1">

        <div class="grid gap-2.5 md:grid-cols-2 xl:grid-cols-5">
            <div class="xl:col-span-2">
                <label for="CODE01" class="form-label">Kode sekolah</label>
                <x-yayasan.select id="CODE01" name="CODE01" required>
                    <option value="">Pilih sekolah</option>
                    @foreach ($schools as $school)
                        <option value="{{ $school->CODE01 }}" @selected($filters['CODE01'] === (string) $school->CODE01)>
                            {{ $school->DESC01 }} {{ $school->CODE01 }}
                        </option>
                    @endforeach
                </x-yayasan.select>
            </div>

            <div>
                <label for="id_keu" class="form-label">IDKEU</label>
                <x-siswa-suggest-input
                    id="id_keu"
                    name="id_keu"
                    :value="$filters['id_keu']"
                    field="id_keu"
                    placeholder="NOCUST / CUSTID"
                    unit-selector="#CODE01"
                />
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
                    unit-selector="#CODE01"
                />
            </div>

            <div>
                <label class="form-label">Jumlah saldo</label>
                <input type="text" value="{{ number_format($saldo, 0, ',', '.') }}" readonly class="form-input bg-[#f8fafc] font-mono dark:bg-slate-900/40">
            </div>
        </div>

        <div class="flex flex-wrap items-end gap-2">
            <button type="submit" class="btn-secondary px-4 py-2 text-sm">Cari</button>
        </div>
    </form>

    <form
        id="form-bayar-manual"
        method="POST"
        action="{{ \App\Support\Portal::route('manual-pembayaran.store') }}"
        class="flex flex-wrap items-end gap-2 border-b soft-divider px-4 py-3 sm:px-5"
    >
        @csrf
        <input type="hidden" name="CODE01" value="{{ $filters['CODE01'] }}">
        <input type="hidden" name="id_keu" value="{{ $siswa?->NOCUST ?: $filters['id_keu'] }}">
        <input type="hidden" name="custid" value="{{ $siswa?->CUSTID }}">

        <div class="min-w-[10rem]">
            <label for="jumlah" class="form-label">Jumlah dibayar</label>
            <input
                id="jumlah"
                type="number"
                name="jumlah"
                min="1"
                step="1"
                value="{{ old('jumlah') }}"
                required
                class="form-input font-mono"
                @disabled(! $siswa)
            >
        </div>

        <button
            id="btn-bayar"
            type="submit"
            class="btn-primary px-5 py-2 text-sm disabled:cursor-not-allowed disabled:opacity-50"
            @disabled(! $siswa)
            onclick="return confirm('Proses pembayaran loket sesuai prosedur bank?')"
        >
            Bayar
        </button>
    </form>

    @if ($searched && $matches->count() > 1)
        <div class="border-b soft-divider px-4 py-3 sm:px-5">
            <p class="mb-2 text-sm text-[#57534e] dark:text-slate-300">Ditemukan {{ $matches->count() }} siswa. Pilih salah satu untuk memuat tagihan.</p>
            <div class="overflow-x-auto">
                <table class="table-shell min-w-[720px]">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>IDKEU</th>
                            <th>Kelas &amp; Kelompok</th>
                            <th>Unit</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($matches as $match)
                            <tr>
                                <td class="font-medium">{{ $match->NMCUST ?: '—' }}</td>
                                <td class="font-mono text-[11px]">{{ $match->NOCUST ?: $match->CUSTID }}</td>
                                <td class="whitespace-nowrap text-sm">{{ $match->kelasDisplay() }}</td>
                                <td class="whitespace-nowrap text-sm">{{ $match->DESC01 ?: ($match->CODE01 ?: '—') }}</td>
                                <td>
                                    <a
                                        class="btn-secondary px-3 py-1 text-xs"
                                        href="{{ \App\Support\Portal::route('manual-pembayaran.index', [
                                            'CODE01' => $filters['CODE01'],
                                            'id_keu' => $match->NOCUST ?: $match->CUSTID,
                                            'cari' => 1,
                                        ]) }}"
                                    >
                                        Pilih
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <div class="overflow-x-auto">
        <table class="table-shell min-w-[1400px]">
            <thead>
                <tr>
                    <th>No VA SPP</th>
                    <th>Nama</th>
                    <th>Kelas &amp; Kelompok</th>
                    <th>BlnThn</th>
                    <th>Nama Tagihan</th>
                    <th class="text-right">Nominal Tagihan</th>
                    <th class="text-right">Total Pembayaran</th>
                    <th class="text-right">Discount</th>
                    <th class="text-right">Sisa Pembayaran</th>
                    <th>Status Pemb</th>
                    <th>Cicilan ke</th>
                    <th>Status Tagihan</th>
                    <th>Urutan</th>
                    <th>Tgl buat Tagihan</th>
                    <th>IDKEU</th>
                    <th>Unit</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($bills as $index => $bill)
                    @php
                        $siswaRow = $bill->customer;
                        $sisa = (int) ($bill->PAYMENTLEFT ?? 0);
                        $terbayar = (int) ($bill->BILLPAID ?? 0);
                    @endphp
                    <tr>
                        <td class="font-mono text-[11px] whitespace-nowrap">{{ $bill->vaSpp() }}</td>
                        <td class="font-medium">
                            @if ($index === 0)
                                {{ $siswaRow?->NMCUST ?: '—' }}
                            @endif
                        </td>
                        <td class="whitespace-nowrap text-sm">{{ $bill->kelasKelompokLabel() }}</td>
                        <td class="font-mono text-[11px]">{{ $bill->BILLAC ?: '—' }}</td>
                        <td class="whitespace-nowrap text-sm font-medium">{{ $bill->BILLNM ?: '—' }}</td>
                        <td class="whitespace-nowrap text-right font-mono text-[11px]">{{ $bill->money($bill->BILLAM !== null ? (int) $bill->BILLAM : null) }}</td>
                        <td class="whitespace-nowrap text-right font-mono text-[11px]">{{ $bill->money($terbayar) }}</td>
                        <td class="whitespace-nowrap text-right font-mono text-[11px]">{{ $bill->money($bill->DISCAM !== null ? (int) $bill->DISCAM : null) }}</td>
                        <td class="whitespace-nowrap text-right font-mono text-[11px]">{{ $bill->money($sisa) }}</td>
                        <td class="whitespace-nowrap text-sm">{{ $bill->statusPembayaranLabel() }}</td>
                        <td class="text-center text-sm">{{ filled($bill->INSTALLMENT) ? $bill->INSTALLMENT : '0' }}</td>
                        <td class="whitespace-nowrap text-sm">{{ $bill->statusTagihanLabel() }}</td>
                        <td class="text-center text-sm">{{ $bill->FUrutan !== null ? $bill->FUrutan : '—' }}</td>
                        <td class="whitespace-nowrap text-[11px]">{{ $bill->FTGLTagihan ? \Illuminate\Support\Carbon::parse($bill->FTGLTagihan)->format('d/m/Y H:i') : '—' }}</td>
                        <td class="font-mono text-[11px]">{{ $siswaRow?->NOCUST ?: ($siswaRow?->CUSTID ?: '—') }}</td>
                        <td class="whitespace-nowrap text-sm">{{ $siswaRow?->DESC01 ?: ($siswaRow?->CODE01 ?: '—') }}</td>
                        <td>
                            <p class="max-w-[10rem] truncate text-[11px]" title="{{ $bill->CUTAM_REASON }}">{{ filled($bill->CUTAM_REASON) ? $bill->CUTAM_REASON : '—' }}</p>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="17" class="px-4 py-10 text-center text-sm text-[#78716c]">
                            @if (! $searched)
                                Pilih sekolah, lalu isi IDKEU atau nama, kemudian klik Cari.
                            @elseif ($matches->count() > 1)
                                Pilih siswa dari daftar di atas.
                            @elseif (! $siswa)
                                Siswa tidak ditemukan.
                            @else
                                Tidak ada tagihan belum lunas untuk siswa ini.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</article>

@endsection
