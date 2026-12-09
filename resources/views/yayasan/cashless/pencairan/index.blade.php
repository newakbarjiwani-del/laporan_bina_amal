@extends('layouts.yayasan')

@section('title', 'Data Pencairan')
@section('meta_description', 'Data pencairan cashless merchant BPRS/BMT.')

@section('yayasan_content')
<header class="page-hero">
    <p class="page-kicker">Cashless Saku Kartu / Data Pencairan</p>
    <div class="page-hero-row">
        <h2 class="page-title">Data Pencairan</h2>
    </div>
    <p class="page-subtitle">Catat dan lihat pencairan merchant cashless.</p>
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
    <div class="grid gap-4 px-4 py-4 lg:grid-cols-[minmax(280px,340px)_minmax(0,1fr)] sm:px-5">
        <div class="overflow-hidden rounded-md border soft-divider">
            <div class="grid grid-cols-[8.5rem_minmax(0,1fr)] border-b soft-divider">
                <div class="bg-[#0f766e] px-3 py-2.5 text-sm font-semibold text-white">Nama Penerima</div>
                <div class="px-2 py-1.5">
                    <input id="nama_penerima" type="text" form="lihat-pencairan" name="nama_penerima" value="{{ old('nama_penerima', $filters['nama_penerima']) }}" class="form-input border-0 bg-transparent shadow-none focus:ring-0" maxlength="30">
                </div>
            </div>
            <div class="grid grid-cols-[8.5rem_minmax(0,1fr)] border-b soft-divider">
                <div class="bg-[#0f766e] px-3 py-2.5 text-sm font-semibold text-white">Nominal</div>
                <div class="px-2 py-1.5">
                    <input id="nominal" type="number" form="simpan-pencairan" name="nominal" value="{{ old('nominal', $filters['nominal'] !== '' ? $filters['nominal'] : '0') }}" min="0" class="form-input border-0 bg-transparent shadow-none focus:ring-0">
                </div>
            </div>
            <div class="grid grid-cols-[8.5rem_minmax(0,1fr)] border-b soft-divider">
                <div class="bg-[#0f766e] px-3 py-2.5 text-sm font-semibold text-white">No Terima</div>
                <div class="px-2 py-1.5">
                    <input id="no_terima" type="text" form="lihat-pencairan" name="no_terima" value="{{ old('no_terima', $filters['no_terima']) }}" class="form-input border-0 bg-transparent shadow-none focus:ring-0" maxlength="16">
                </div>
            </div>
            <div class="flex flex-wrap gap-2 px-3 py-3">
                <form id="lihat-pencairan" method="GET" action="{{ \App\Support\Portal::route('cashless.pencairan.index') }}">
                    <input type="hidden" name="lihat" value="1">
                    <button type="submit" class="btn-secondary px-3 py-2 text-sm">Lihat Pencairan</button>
                </form>
                <form id="simpan-pencairan" method="POST" action="{{ \App\Support\Portal::route('cashless.pencairan.store') }}">
                    @csrf
                    <input type="hidden" name="nama_penerima" id="simpan_nama_penerima" value="{{ old('nama_penerima', $filters['nama_penerima']) }}">
                    <input type="hidden" name="no_terima" id="simpan_no_terima" value="{{ old('no_terima', $filters['no_terima']) }}">
                    <button type="submit" class="btn-primary px-3 py-2 text-sm">Simpan</button>
                </form>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="table-shell min-w-[520px]">
                <thead>
                    <tr>
                        <th>Tgl Terima</th>
                        <th>Nama Penerima</th>
                        <th class="text-right">Nominal</th>
                        <th>No Terima</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr>
                            <td class="whitespace-nowrap text-[11px]">{{ $row->TglTerima ? \Illuminate\Support\Carbon::parse($row->TglTerima)->format('d/m/Y H:i') : '—' }}</td>
                            <td class="text-sm font-semibold">{{ $row->NamaPenerima ?: '—' }}</td>
                            <td class="whitespace-nowrap text-right font-mono text-[11px] tabular-nums">{{ $row->money() }}</td>
                            <td class="font-mono text-[11px]">{{ $row->NoTerima ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-10 text-center text-sm text-[#78716c]">Belum ada data pencairan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            @if ($rows->hasPages())
                <div class="border-t soft-divider px-2 py-3">
                    {{ $rows->links() }}
                </div>
            @endif
        </div>
    </div>
</article>

@push('scripts')
<script>
(() => {
    const nama = document.getElementById('nama_penerima');
    const noTerima = document.getElementById('no_terima');
    const simpanNama = document.getElementById('simpan_nama_penerima');
    const simpanNo = document.getElementById('simpan_no_terima');
    const simpanForm = document.getElementById('simpan-pencairan');

    const sync = () => {
        if (simpanNama && nama) simpanNama.value = nama.value;
        if (simpanNo && noTerima) simpanNo.value = noTerima.value;
    };

    [nama, noTerima].forEach((el) => {
        if (!el) return;
        el.addEventListener('input', sync);
        el.addEventListener('change', sync);
    });

    simpanForm?.addEventListener('submit', sync);
})();
</script>
@endpush
@endsection
