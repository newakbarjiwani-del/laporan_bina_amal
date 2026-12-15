@extends('layouts.yayasan')

@section('title', 'Cek Tagihan & Pembayaran')
@section('meta_description', 'Cek data tagihan dan riwayat pembayaran siswa.')

@section('yayasan_content')
<header class="page-hero">
    <p class="page-kicker">Keuangan / Cek Tagihan &amp; Pembayaran</p>
    <div class="page-hero-row">
        <h2 class="page-title">Cek Data Tagihan dan Pembayaran Siswa</h2>
    </div>
    <p class="page-subtitle">Cari siswa, lihat tagihan, dan buka detail pembayaran di bawah tiap tagihan.</p>
</header>

<article class="panel overflow-hidden">
    <form
        method="GET"
        action="{{ \App\Support\Portal::route('cek-tagihan-pembayaran.index') }}"
        class="space-y-3 border-b soft-divider px-4 py-3 sm:px-5"
    >
        <input type="hidden" name="cari" value="1">

        <div class="grid gap-2.5 md:grid-cols-2 xl:grid-cols-4">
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
                    required
                />
            </div>

            <div>
                <label class="form-label">Nama</label>
                <input id="nama" type="text" value="{{ $siswa?->NMCUST ?? '' }}" readonly class="form-input bg-[#f8fafc] dark:bg-slate-900/40">
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button type="submit" class="btn-primary px-4 py-2 text-sm">Cari</button>
            <button type="button" class="btn-secondary px-4 py-2 text-sm disabled:cursor-not-allowed disabled:opacity-50" disabled title="Fitur cetak kartu belum tersedia">
                Cetak Kartu Siswa
            </button>
        </div>
    </form>

    <div class="overflow-x-auto">
        <table class="table-shell min-w-[1300px]">
            <thead>
                <tr>
                    <th class="w-10"></th>
                    <th>IDKEU</th>
                    <th>Nama Siswa</th>
                    <th>Unit</th>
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
                    <th class="text-right">Nominal Asli</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($bills as $index => $bill)
                    @php
                        $siswaRow = $bill->customer;
                        $billKey = (string) $bill->AA;
                        $payments = $paymentsByBill->get($billKey, collect());
                        $hasPayments = $payments->isNotEmpty();
                        $detailId = 'bill-payments-'.$bill->AA;
                    @endphp
                    <tr>
                        <td>
                            @if ($hasPayments)
                                <button
                                    type="button"
                                    class="inline-flex h-6 w-6 items-center justify-center rounded border border-slate-300 text-xs font-bold text-slate-700 dark:border-slate-600 dark:text-slate-200"
                                    data-expand-payments
                                    data-target="{{ $detailId }}"
                                    aria-expanded="false"
                                    aria-controls="{{ $detailId }}"
                                    title="Lihat pembayaran"
                                >+</button>
                            @else
                                <span class="inline-flex h-6 w-6 items-center justify-center text-xs text-slate-400">·</span>
                            @endif
                        </td>
                        <td class="font-mono text-[11px]">{{ $siswaRow?->NOCUST ?: ($siswaRow?->CUSTID ?: '—') }}</td>
                        <td class="font-medium">
                            @if ($index === 0)
                                {{ $siswaRow?->NMCUST ?: '—' }}
                            @endif
                        </td>
                        <td class="whitespace-nowrap text-sm">{{ $siswaRow?->DESC01 ?: ($siswaRow?->CODE01 ?: '—') }}</td>
                        <td class="whitespace-nowrap text-sm">{{ $bill->kelasKelompokLabel() }}</td>
                        <td class="font-mono text-[11px]">{{ $bill->BILLAC ?: '—' }}</td>
                        <td class="whitespace-nowrap text-sm font-medium">{{ $bill->BILLNM ?: '—' }}</td>
                        <td class="whitespace-nowrap text-right font-mono text-[11px]">{{ $bill->money($bill->BILLAM !== null ? (int) $bill->BILLAM : null) }}</td>
                        <td class="whitespace-nowrap text-right font-mono text-[11px]">{{ $bill->money($bill->BILLPAID !== null ? (int) $bill->BILLPAID : null) }}</td>
                        <td class="whitespace-nowrap text-right font-mono text-[11px]">{{ $bill->money($bill->DISCAM !== null ? (int) $bill->DISCAM : null) }}</td>
                        <td class="whitespace-nowrap text-right font-mono text-[11px]">{{ $bill->money($bill->PAYMENTLEFT !== null ? (int) $bill->PAYMENTLEFT : null) }}</td>
                        <td @class([
                            'whitespace-nowrap text-sm font-semibold',
                            'text-rose-600 dark:text-rose-300' => trim((string) $bill->PAIDST) !== '1',
                            'text-emerald-700 dark:text-emerald-300' => trim((string) $bill->PAIDST) === '1',
                        ])>{{ $bill->statusPembayaranLabel() }}</td>
                        <td class="text-center text-sm">{{ filled($bill->INSTALLMENT) ? $bill->INSTALLMENT : '0' }}</td>
                        <td class="whitespace-nowrap text-sm">{{ $bill->statusTagihanLabel() }}</td>
                        <td class="text-center text-sm">{{ $bill->FUrutan !== null ? $bill->FUrutan : '—' }}</td>
                        <td class="whitespace-nowrap text-[11px]">{{ $bill->FTGLTagihan ? \Illuminate\Support\Carbon::parse($bill->FTGLTagihan)->format('d/m/Y H:i') : '—' }}</td>
                        <td class="whitespace-nowrap text-right font-mono text-[11px]">{{ $bill->money($bill->BILLAM !== null ? (int) $bill->BILLAM : null) }}</td>
                        <td>
                            <p class="max-w-[10rem] truncate text-[11px]" title="{{ $bill->CUTAM_REASON }}">{{ filled($bill->CUTAM_REASON) ? $bill->CUTAM_REASON : '—' }}</p>
                        </td>
                    </tr>

                    @if ($hasPayments)
                        <tr id="{{ $detailId }}" class="hidden" data-payment-detail>
                            <td colspan="18" class="!bg-[#f3f7f5] !px-4 !py-3 dark:!bg-[#151a22]">
                                <div class="rounded-md border border-[#cfe3db] bg-[#ffffff] p-3.5 dark:border-[#2f3b46] dark:bg-[#12181f]">
                                    <p class="mb-3 text-[11px] font-bold tracking-[0.12em] text-[#0f6e56] uppercase dark:text-[#5eead4]">
                                        Pembayaran — {{ $bill->BILLNM }}
                                    </p>
                                    <div class="overflow-x-auto">
                                        <table class="payment-detail-table min-w-[720px]">
                                            <thead>
                                                <tr>
                                                    <th>Tgl Bayar</th>
                                                    <th>Channel</th>
                                                    <th class="text-right">Nominal</th>
                                                    <th class="text-center">Cicilan</th>
                                                    <th>No Ref</th>
                                                    <th>Ket</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($payments as $payment)
                                                    <tr>
                                                        <td class="whitespace-nowrap">{{ $payment->TRXDATE ? \Illuminate\Support\Carbon::parse($payment->TRXDATE)->format('d/m/Y H:i') : '—' }}</td>
                                                        <td class="whitespace-nowrap">
                                                            <span class="code-chip">{{ $payment->KDCHANNEL ?: '—' }}</span>
                                                        </td>
                                                        <td class="text-right font-mono font-semibold tabular-nums">{{ $payment->money($payment->amountValue('DEBET')) }}</td>
                                                        <td class="text-center">{{ filled($payment->INSTALLMENT) ? $payment->INSTALLMENT : '—' }}</td>
                                                        <td class="font-mono text-[11px]">{{ $payment->NOREFF ?: '—' }}</td>
                                                        <td>{{ $payment->remarkLabel() }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endif
                @empty
                    <tr>
                        <td colspan="18" class="px-4 py-10 text-center text-sm text-[#78716c]">
                            @if (! $searched)
                                Pilih sekolah dan IDKEU lalu klik Cari.
                            @elseif (! $siswa)
                                Siswa tidak ditemukan.
                            @else
                                Belum ada tagihan untuk siswa ini.
                            @endif
                        </td>
                    </tr>
                @endforelse

                @if ($bills->isNotEmpty())
                    <tr class="bg-[#ecf8f4]/60 font-semibold dark:bg-teal-950/20">
                        <td colspan="7" class="text-right text-sm">Total</td>
                        <td class="whitespace-nowrap text-right font-mono text-[11px]">{{ number_format($totals['nominal'], 0, ',', '.') }}</td>
                        <td class="whitespace-nowrap text-right font-mono text-[11px]">{{ number_format($totals['terbayar'], 0, ',', '.') }}</td>
                        <td class="whitespace-nowrap text-right font-mono text-[11px]">{{ number_format($totals['discount'], 0, ',', '.') }}</td>
                        <td class="whitespace-nowrap text-right font-mono text-[11px]">{{ number_format($totals['sisa'], 0, ',', '.') }}</td>
                        <td colspan="7"></td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>
</article>

@push('scripts')
<script>
(() => {
    document.querySelectorAll('[data-expand-payments]').forEach((button) => {
        button.addEventListener('click', () => {
            const targetId = button.getAttribute('data-target');
            const row = targetId ? document.getElementById(targetId) : null;

            if (!row) {
                return;
            }

            const isHidden = row.classList.contains('hidden');
            row.classList.toggle('hidden', !isHidden);
            button.textContent = isHidden ? '−' : '+';
            button.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
        });
    });
})();
</script>
@endpush
@endsection
