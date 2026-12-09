@extends('layouts.yayasan')

@section('title', 'Update WA Walsan')
@section('meta_description', 'Update nomor WhatsApp orang tua / wali siswa dari file Excel.')

@section('yayasan_content')
<header class="page-hero">
    <p class="page-kicker">Master Data / Update WA Walsan</p>
    <div class="page-hero-row">
        <h2 class="page-title">Setting Nomor WA</h2>
        <a href="{{ \App\Support\Portal::route('update-wa-walsan.template') }}" class="btn-secondary shrink-0">Download Template</a>
    </div>
    <p class="page-subtitle">Buka file Excel (IDKEU, Nama, NOWA), periksa data, lalu update nomor WA walsan.</p>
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
    <div class="flex flex-wrap items-end gap-2 border-b soft-divider px-4 py-3 sm:px-5">
        <form
            id="form-open-wa"
            method="POST"
            action="{{ \App\Support\Portal::route('update-wa-walsan.open') }}"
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
                    class="form-input @error('file') border-rose-400 @enderror"
                >
                @if ($fileName !== '')
                    <p class="muted-text mt-1 truncate">Terakhir dibuka: {{ $fileName }}</p>
                @endif
            </div>
            <button type="submit" class="btn-secondary px-4 py-2 text-sm">Open</button>
        </form>

        <form id="form-update-wa" method="POST" action="{{ \App\Support\Portal::route('update-wa-walsan.update') }}">
            @csrf
            <button
                type="submit"
                class="btn-primary px-4 py-2 text-sm disabled:cursor-not-allowed disabled:opacity-50"
                @disabled(count($rows) === 0)
                onclick="return confirm('Update nomor WA untuk data yang cocok di tabel?')"
            >
                Update
            </button>
        </form>

        @if (count($rows) > 0)
            <form method="POST" action="{{ \App\Support\Portal::route('update-wa-walsan.cancel') }}">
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
                    <th>IDKEU</th>
                    <th>Nama</th>
                    <th>NOWA</th>
                    <th>Unit</th>
                    <th>Kelas</th>
                    <th>Kelompok</th>
                    <th>Tahun Siswa</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr @class(['bg-rose-50/60 dark:bg-rose-950/20' => ! ($row['matched'] ?? false)])>
                        <td class="text-xs text-[#94a3b8]">{{ $row['id'] ?? '—' }}</td>
                        <td class="font-mono text-xs">{{ $row['id_keu'] ?? '—' }}</td>
                        <td class="font-medium">{{ $row['nama'] ?? '—' }}</td>
                        <td class="font-mono text-sm">{{ $row['nowa'] !== '' ? $row['nowa'] : '—' }}</td>
                        <td>{{ $row['unit'] ?? '—' }}</td>
                        <td>{{ $row['kelas'] ?? '—' }}</td>
                        <td><span class="code-chip">{{ $row['kelompok'] ?? '—' }}</span></td>
                        <td class="whitespace-nowrap text-sm">{{ $row['tahun_siswa'] ?? '—' }}</td>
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
                        <td colspan="9" class="px-4 py-10 text-center text-sm text-[#78716c]">
                            Belum ada data. Pilih file Excel lalu klik Open.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</article>
@endsection
