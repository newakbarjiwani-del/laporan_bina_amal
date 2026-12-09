@extends('layouts.yayasan')

@section('title', 'Manual Pembayaran')
@section('meta_description', 'Loket input pembayaran manual admin unit.')

@section('yayasan_content')
<header class="page-hero">
    <p class="page-kicker">Keuangan / Manual Pembayaran</p>
    <div class="page-hero-row">
        <h2 class="page-title">Loket Input Pembayaran</h2>
    </div>
    <p class="page-subtitle">Cari siswa per sekolah, isi nominal bayar per tagihan, lalu proses via loket unit.</p>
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
                <input
                    id="id_keu"
                    type="text"
                    name="id_keu"
                    value="{{ $filters['id_keu'] }}"
                    required
                    placeholder="NOCUST / CUSTID"
                    class="form-input"
                >
            </div>

            <div>
                <label class="form-label">Nama</label>
                <input type="text" value="{{ $siswa?->NMCUST ?? '' }}" readonly class="form-input bg-[#f8fafc] dark:bg-slate-900/40">
            </div>

            <div>
                <label class="form-label">Jumlah saldo</label>
                <input type="text" value="{{ number_format($saldo, 0, ',', '.') }}" readonly class="form-input bg-[#f8fafc] font-mono dark:bg-slate-900/40">
            </div>
        </div>

        <div class="flex flex-wrap items-end gap-2">
            <div class="min-w-[10rem]">
                <label class="form-label">Jumlah dibayar</label>
                <input id="jumlah-dibayar-display" type="text" value="0" readonly class="form-input bg-[#f8fafc] font-mono dark:bg-slate-900/40">
            </div>
            <button type="submit" class="btn-secondary px-4 py-2 text-sm">Cari</button>
        </div>
    </form>

    <form
        id="form-bayar-manual"
        method="POST"
        action="{{ \App\Support\Portal::route('manual-pembayaran.store') }}"
        class="border-b soft-divider px-4 py-3 sm:px-5"
    >
        @csrf
        <input type="hidden" name="CODE01" value="{{ $filters['CODE01'] }}">
        <input type="hidden" name="id_keu" value="{{ $filters['id_keu'] }}">
        <input type="hidden" name="custid" value="{{ $siswa?->CUSTID }}">

        <button
            id="btn-bayar"
            type="submit"
            class="btn-primary px-5 py-2 text-sm disabled:cursor-not-allowed disabled:opacity-50"
            @disabled(! $siswa || $bills->isEmpty())
            onclick="return confirm('Proses pembayaran loket untuk tagihan terisi?')"
        >
            Bayar
        </button>
    </form>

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
                    <th class="text-right">Nominal Bayar</th>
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
                        <td class="whitespace-nowrap">
                            <input
                                form="form-bayar-manual"
                                type="number"
                                name="bayar[{{ $bill->AA }}]"
                                min="0"
                                max="{{ $sisa }}"
                                step="1"
                                value="0"
                                data-pay-input
                                data-sisa="{{ $sisa }}"
                                class="form-input w-28 py-1 text-right font-mono text-xs"
                                aria-label="Nominal bayar {{ $bill->BILLNM }}"
                            >
                        </td>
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
                        <td colspan="18" class="px-4 py-10 text-center text-sm text-[#78716c]">
                            @if (! $searched)
                                Pilih sekolah dan IDKEU lalu klik Cari.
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

@push('scripts')
<script>
(() => {
    const inputs = Array.from(document.querySelectorAll('[data-pay-input]'));
    const display = document.getElementById('jumlah-dibayar-display');
    const button = document.getElementById('btn-bayar');

    if (!display || !button) {
        return;
    }

    const formatId = (value) => new Intl.NumberFormat('id-ID').format(value);

    const refresh = () => {
        let total = 0;

        inputs.forEach((input) => {
            const sisa = Number(input.dataset.sisa || 0);
            let value = Number(input.value || 0);

            if (value < 0) {
                value = 0;
            }

            if (value > sisa) {
                value = sisa;
                input.value = String(sisa);
            }

            total += value;
        });

        display.value = formatId(total);
        button.disabled = total <= 0 || inputs.length === 0;
    };

    inputs.forEach((input) => {
        input.addEventListener('input', refresh);
        input.addEventListener('change', refresh);
    });

    refresh();
})();
</script>
@endpush
@endsection
