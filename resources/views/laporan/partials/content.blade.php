@php
    $formAction = $formAction ?? route('laporan.index');
@endphp

<header class="mb-5 flex flex-col gap-3 print:hidden sm:flex-row sm:items-end sm:justify-between">
    <div>
        <h2 class="page-title">Periode Pembayaran</h2>
        <p class="page-subtitle">Filter periode dan unit sebelum menampilkan laporan.</p>
    </div>
    @if ($report)
        <button type="button" onclick="window.print()" class="btn-primary">Cetak Laporan</button>
    @endif
</header>

<section class="panel overflow-hidden print:hidden">
    <div class="border-b soft-divider px-4 py-3 sm:px-5">
        <h3 class="section-title">Filter laporan</h3>
        <p class="mt-0.5 text-sm text-neutral-500 dark:text-neutral-400">Pilih periode dan unit sebelum menampilkan data.</p>
    </div>
    <form method="GET" action="{{ $formAction }}" class="flex flex-wrap items-end gap-2 p-4 sm:px-5">
        <div class="min-w-[9rem]">
            <label for="start_date" class="form-label">Tanggal Mulai</label>
            <input id="start_date" name="start_date" type="date" value="{{ old('start_date', $startDate) }}" required class="form-input">
            @error('start_date')
                <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="min-w-[9rem]">
            <label for="end_date" class="form-label">Tanggal Selesai</label>
            <input id="end_date" name="end_date" type="date" value="{{ old('end_date', $endDate) }}" required class="form-input">
            @error('end_date')
                <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="min-w-[12rem] flex-1">
            <label for="unit_id" class="form-label">Unit</label>
            @if ($showUnitSelect)
                <select id="unit_id" name="unit_id" required class="form-input">
                    <option value="">Pilih unit</option>
                    @foreach ($schools as $school)
                        <option value="{{ $school->id }}" @selected((string) old('unit_id', $selectedUnitId) === (string) $school->id)>
                            {{ $school->CODE01 }} · {{ $school->DESC01 }}
                        </option>
                    @endforeach
                </select>
            @else
                @php $only = $schools->first(); @endphp
                <input type="hidden" name="unit_id" value="{{ $only?->id }}">
                <div class="form-input bg-slate-50 dark:bg-slate-800">
                    {{ $only ? ($only->CODE01.' · '.$only->DESC01) : 'Tidak ada unit' }}
                </div>
            @endif
            @error('unit_id')
                <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" class="btn-primary shrink-0 px-4 py-2 text-sm">Tampilkan</button>
    </form>
</section>

@if ($report)
    <section class="report-sheet panel mt-6 p-6 text-slate-900 sm:p-8 print:mt-0 print:border-0 print:bg-white print:p-0 print:shadow-none dark:text-slate-100">
        <div class="border-b border-slate-900 pb-3 dark:border-slate-200 print:border-black">
            <h3 class="text-2xl font-bold tracking-tight uppercase">
                {{ $report['school']->DESC01 }}
            </h3>
            <p class="mt-2 text-sm font-medium text-slate-600 dark:text-slate-300 print:text-black">
                Laporan Periode Pembayaran tanggal
                {{ $report['start_date']->format('d/m/Y') }}
                s.d
                {{ $report['end_date']->format('d/m/Y') }}
            </p>
        </div>

        @forelse ($report['classes'] as $class)
            <div class="mt-8">
                <p class="border-b border-slate-900 pb-1 font-semibold dark:border-slate-200 print:border-black">Kelas : {{ $class['label'] }}</p>

                @foreach ($class['students'] as $studentIndex => $student)
                    <div class="mt-5">
                        <p class="font-semibold">
                            {{ $studentIndex + 1 }}. {{ $student['nocust'] }} {{ $student['nmcust'] }}
                        </p>

                        <div class="mt-2 overflow-x-auto">
                            <table class="min-w-full border-collapse text-sm">
                                <thead>
                                    <tr class="border-b border-slate-400 text-left dark:border-slate-600 print:border-black">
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
                                        <tr class="border-b border-slate-200 align-top dark:border-slate-800 print:border-slate-400">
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
            <p class="mt-8 text-sm text-slate-500 dark:text-slate-400">Tidak ada transaksi FROM INVOICE pada periode dan unit ini.</p>
        @endforelse
    </section>
@elseif ($startDate || $endDate)
    <p class="mt-6 text-sm text-slate-500 print:hidden dark:text-slate-400">Lengkapi tanggal dan unit, lalu tampilkan laporan.</p>
@endif
