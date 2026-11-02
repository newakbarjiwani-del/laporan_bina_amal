@extends('layouts.dashboard')

@section('title', 'Laporan Pembayaran')
@section('meta_description', 'Laporan periode pembayaran Yayasan Bina Amal.')

@section('dashboard_content')
<header class="animate-rise flex flex-col gap-4 print:hidden sm:flex-row sm:items-end sm:justify-between">
    <div>
        <p class="text-sm font-medium text-leaf">Laporan</p>
        <h2 class="font-display mt-1 text-3xl font-bold text-forest-deep sm:text-4xl">Periode Pembayaran</h2>
    </div>
    @if ($report)
        <button
            type="button"
            onclick="window.print()"
            class="border border-forest bg-forest px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-forest-deep"
        >
            Cetak Laporan
        </button>
    @endif
</header>

<section class="panel mt-6 p-5 print:hidden sm:p-6">
    <form method="GET" action="{{ route('laporan.index') }}" class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        <div>
            <label for="start_date" class="mb-2 block text-sm font-medium text-forest">Tanggal Mulai</label>
            <input
                id="start_date"
                name="start_date"
                type="date"
                value="{{ old('start_date', $startDate) }}"
                required
                class="w-full border border-mist bg-fog px-3 py-2.5 text-forest-deep outline-none focus:border-leaf focus:ring-2 focus:ring-leaf/25"
            >
            @error('start_date')
                <p class="mt-1 text-sm text-coral">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="end_date" class="mb-2 block text-sm font-medium text-forest">Tanggal Selesai</label>
            <input
                id="end_date"
                name="end_date"
                type="date"
                value="{{ old('end_date', $endDate) }}"
                required
                class="w-full border border-mist bg-fog px-3 py-2.5 text-forest-deep outline-none focus:border-leaf focus:ring-2 focus:ring-leaf/25"
            >
            @error('end_date')
                <p class="mt-1 text-sm text-coral">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="unit_id" class="mb-2 block text-sm font-medium text-forest">Unit</label>
            @if ($showUnitSelect)
                <select
                    id="unit_id"
                    name="unit_id"
                    required
                    class="w-full border border-mist bg-fog px-3 py-2.5 text-forest-deep outline-none focus:border-leaf focus:ring-2 focus:ring-leaf/25"
                >
                    <option value="">Pilih unit</option>
                    @foreach ($schools as $school)
                        <option value="{{ $school->id }}" @selected((string) old('unit_id', $selectedUnitId) === (string) $school->id)>
                            {{ $school->DESC01 }}
                        </option>
                    @endforeach
                </select>
            @else
                @php $only = $schools->first(); @endphp
                <input type="hidden" name="unit_id" value="{{ $only?->id }}">
                <div class="border border-mist bg-fog px-3 py-2.5 text-forest-deep">
                    {{ $only?->DESC01 ?? 'Tidak ada unit' }}
                </div>
            @endif
            @error('unit_id')
                <p class="mt-1 text-sm text-coral">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex items-end">
            <button
                type="submit"
                class="w-full bg-forest px-4 py-2.5 font-semibold text-white transition hover:bg-forest-deep"
            >
                Tampilkan Laporan
            </button>
        </div>
    </form>
</section>

@if ($report)
    <section class="report-sheet panel mt-6 p-6 text-ink sm:p-8 print:mt-0 print:border-0 print:p-0">
        <div class="border-b border-ink pb-3">
            <h3 class="font-display text-2xl font-bold uppercase tracking-tight text-forest-deep">
                {{ $report['school']->DESC01 }}
            </h3>
            <p class="mt-2 text-sm font-medium">
                Laporan Periode Pembayaran tanggal
                {{ $report['start_date']->format('d/m/Y') }}
                s.d
                {{ $report['end_date']->format('d/m/Y') }}
            </p>
        </div>

        @forelse ($report['classes'] as $class)
            <div class="mt-8">
                <p class="border-b border-ink pb-1 font-semibold">Kelas : {{ $class['label'] }}</p>

                @foreach ($class['students'] as $studentIndex => $student)
                    <div class="mt-5">
                        <p class="font-semibold">
                            {{ $studentIndex + 1 }}. {{ $student['nocust'] }} {{ $student['nmcust'] }}
                        </p>

                        <div class="mt-2 overflow-x-auto">
                            <table class="min-w-full border-collapse text-sm">
                                <thead>
                                    <tr class="border-b border-ink/40 text-left">
                                        <th class="py-1.5 pr-3 font-semibold">No</th>
                                        <th class="py-1.5 pr-3 font-semibold">Tgl Trn</th>
                                        <th class="py-1.5 pr-3 font-semibold">Uraian</th>
                                        <th class="py-1.5 pr-3 font-semibold">T.A</th>
                                        <th class="py-1.5 pr-3 font-semibold">Bln</th>
                                        <th class="py-1.5 pr-3 text-right font-semibold">Nominal</th>
                                        <th class="py-1.5 font-semibold">Melalui</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($student['rows'] as $rowIndex => $row)
                                        <tr class="border-b border-mist/80 align-top">
                                            <td class="py-1.5 pr-3">{{ $rowIndex + 1 }}</td>
                                            <td class="py-1.5 pr-3 whitespace-nowrap">{{ $row['trxdate'] }}</td>
                                            <td class="py-1.5 pr-3">{{ $row['uraian'] }}</td>
                                            <td class="py-1.5 pr-3 whitespace-nowrap">{{ $row['ta'] }}</td>
                                            <td class="py-1.5 pr-3 whitespace-nowrap">{{ $row['bln'] }}</td>
                                            <td class="py-1.5 pr-3 text-right whitespace-nowrap">{{ number_format($row['nominal'], 2) }}</td>
                                            <td class="py-1.5">{{ $row['melalui'] }}</td>
                                        </tr>
                                    @endforeach
                                    <tr>
                                        <td colspan="5" class="py-2 pr-3 text-right font-bold">Jumlah</td>
                                        <td class="py-2 pr-3 text-right font-bold whitespace-nowrap">{{ number_format($student['total'], 2) }}</td>
                                        <td></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endforeach
            </div>
        @empty
            <p class="mt-8 text-sm text-ink-soft">Tidak ada transaksi FROM INVOICE pada periode dan unit ini.</p>
        @endforelse
    </section>
@elseif ($startDate || $endDate)
    <p class="mt-6 text-sm text-ink-soft print:hidden">Lengkapi tanggal dan unit, lalu tampilkan laporan.</p>
@endif
@endsection
