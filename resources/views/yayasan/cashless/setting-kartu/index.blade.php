@extends('layouts.yayasan')

@section('title', 'Setting Kartu')
@section('meta_description', 'Setting daftar kartu siswa cashless saku kartu.')

@section('yayasan_content')
<header class="page-hero">
    <p class="page-kicker">Cashless Saku Kartu / Setting Kartu</p>
    <div class="page-hero-row">
        <h2 class="page-title">Setting Daftar Kartu Siswa</h2>
        <a href="{{ \App\Support\Portal::route('cashless.setting-kartu.template') }}" class="btn-secondary shrink-0">Download Template</a>
    </div>
    <p class="page-subtitle">Lihat siswa, simpan nomor kartu &amp; PIN, atau impor massal via Excel.</p>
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
    <div class="border-b soft-divider px-4 py-3 sm:px-5">
        <h3 class="section-title">Input Manual</h3>
        <p class="muted-text mt-0.5">Cari no induk siswa, lalu simpan no kartu dan PIN.</p>
    </div>

    <form
        id="form-lihat-kartu"
        method="GET"
        action="{{ \App\Support\Portal::route('cashless.setting-kartu.index') }}"
        class="hidden"
    ></form>

    <form
        id="form-simpan-kartu"
        method="POST"
        action="{{ \App\Support\Portal::route('cashless.setting-kartu.store') }}"
        class="hidden"
    >
        @csrf
    </form>

    <div class="grid gap-2.5 border-b soft-divider px-4 py-3 sm:grid-cols-2 sm:px-5">
        <div>
            <label for="no_induk" class="form-label">No Induk Siswa</label>
            <input
                id="no_induk"
                form="form-lihat-kartu"
                type="text"
                name="no_induk"
                value="{{ $form['no_induk'] }}"
                required
                class="form-input"
                oninput="document.getElementById('no_induk_store').value = this.value"
            >
            <input id="no_induk_store" form="form-simpan-kartu" type="hidden" name="no_induk" value="{{ $form['no_induk'] }}">
        </div>
        <div>
            <label for="nama" class="form-label">Nama</label>
            <input id="nama" type="text" value="{{ $form['nama'] }}" readonly class="form-input bg-[#f8fafc] dark:bg-slate-900/40">
        </div>
        <div>
            <label for="no_kartu" class="form-label">No Kartu</label>
            <input
                id="no_kartu"
                form="form-simpan-kartu"
                type="text"
                name="no_kartu"
                value="{{ $form['no_kartu'] }}"
                maxlength="16"
                required
                class="form-input"
            >
        </div>
        <div>
            <label for="pin" class="form-label">PIN</label>
            <input
                id="pin"
                form="form-simpan-kartu"
                type="text"
                name="pin"
                value="{{ $form['pin'] }}"
                maxlength="6"
                required
                class="form-input"
            >
        </div>
    </div>

    <div class="flex flex-wrap gap-2 border-b soft-divider px-4 py-3 sm:px-5">
        <button form="form-lihat-kartu" type="submit" class="btn-secondary px-4 py-2 text-sm">Lihat</button>
        <button form="form-simpan-kartu" type="submit" class="btn-primary px-4 py-2 text-sm" @disabled(! $siswa)>Simpan</button>
    </div>

    <div class="overflow-x-auto">
        <table class="table-shell min-w-[520px]">
            <thead>
                <tr>
                    <th>IDKEU</th>
                    <th>Nama</th>
                    <th>No Kartu</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($listRows as $row)
                    <tr>
                        <td class="font-mono text-xs">{{ $row['id_keu'] }}</td>
                        <td class="font-medium">{{ $row['nama'] }}</td>
                        <td class="font-mono text-sm">{{ $row['no_kartu'] !== '' ? $row['no_kartu'] : '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="px-4 py-8 text-center text-sm text-[#78716c]">
                            Isi no induk lalu klik Lihat.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</article>

<article class="panel mt-4 overflow-hidden">
    <div class="border-b soft-divider px-4 py-3 sm:px-5">
        <h3 class="section-title">Import Excel</h3>
        <p class="muted-text mt-0.5">Kolom: IDKEU(NIS), Nama, NO KARTU, PIN.</p>
    </div>

    <div class="flex flex-wrap items-end gap-2 border-b soft-divider px-4 py-3 sm:px-5">
        <form
            method="POST"
            action="{{ \App\Support\Portal::route('cashless.setting-kartu.open') }}"
            enctype="multipart/form-data"
            class="flex min-w-0 flex-1 flex-wrap items-end gap-2"
        >
            @csrf
            <div class="min-w-[14rem] flex-1">
                <label for="file" class="form-label">File open</label>
                <input
                    id="file"
                    name="file"
                    type="file"
                    accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                    required
                    class="form-input"
                >
                @if ($importFileName !== '')
                    <p class="muted-text mt-1 truncate">Terakhir dibuka: {{ $importFileName }}</p>
                @endif
            </div>
            <button type="submit" class="btn-secondary px-4 py-2 text-sm">Open</button>
        </form>

        <form method="POST" action="{{ \App\Support\Portal::route('cashless.setting-kartu.update-import') }}">
            @csrf
            <button
                type="submit"
                class="btn-primary px-4 py-2 text-sm disabled:cursor-not-allowed disabled:opacity-50"
                @disabled(count($importRows) === 0)
                onclick="return confirm('Update kartu dari data preview?')"
            >
                Update
            </button>
        </form>

        @if (count($importRows) > 0)
            <form method="POST" action="{{ \App\Support\Portal::route('cashless.setting-kartu.cancel-import') }}">
                @csrf
                <button type="submit" class="btn-secondary px-4 py-2 text-sm">Batal</button>
            </form>
        @endif
    </div>

    <div class="overflow-x-auto">
        <table class="table-shell min-w-[980px]">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>IDKEU(NIS)</th>
                    <th>Nama</th>
                    <th>Sekolah</th>
                    <th>NO KARTU</th>
                    <th>PIN</th>
                    <th>Kelas</th>
                    <th>Kelompok</th>
                    <th>Angkatan</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($importRows as $row)
                    <tr @class(['bg-rose-50/60 dark:bg-rose-950/20' => ! ($row['matched'] ?? false)])>
                        <td class="text-xs text-[#94a3b8]">{{ $row['id'] ?? '—' }}</td>
                        <td class="font-mono text-xs">{{ $row['id_keu'] ?? '—' }}</td>
                        <td class="font-medium">{{ $row['nama'] ?? '—' }}</td>
                        <td>{{ $row['sekolah'] ?? '—' }}</td>
                        <td class="font-mono text-sm">{{ $row['no_kartu'] !== '' ? $row['no_kartu'] : '—' }}</td>
                        <td class="font-mono text-sm">{{ $row['pin'] ?? '—' }}</td>
                        <td>{{ $row['kelas'] ?? '—' }}</td>
                        <td><span class="code-chip">{{ $row['kelompok'] ?? '—' }}</span></td>
                        <td class="whitespace-nowrap text-sm">{{ $row['angkatan'] ?? '—' }}</td>
                        <td>
                            @if ($row['matched'] ?? false)
                                <span class="inline-flex border border-[#0f6e56]/20 bg-[#ecf8f4] px-1.5 py-0.5 text-[10px] font-semibold text-[#0c5c48] dark:border-teal-900 dark:bg-teal-950/40 dark:text-teal-200" style="border-radius:999px">Cocok</span>
                            @else
                                <span class="inline-flex border border-rose-200 bg-rose-50 px-1.5 py-0.5 text-[10px] font-semibold text-rose-700 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-200" style="border-radius:999px">Tidak ditemukan</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="px-4 py-10 text-center text-sm text-[#78716c]">
                            Belum ada data. Pilih file Excel lalu klik Open.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</article>
@endsection
