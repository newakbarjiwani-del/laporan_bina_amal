@extends('layouts.yayasan')

@section('title', 'Pindah Kelas')
@section('meta_description', 'Pindah siswa antar kelas dari kelas asal ke kelas tujuan.')

@section('yayasan_content')
<header class="page-hero">
    <p class="page-kicker">Master Data / Pindah Kelas</p>
    <div class="page-hero-row">
        <h2 class="page-title">Pindah Kelas</h2>
    </div>
    <p class="page-subtitle">Cari siswa di kelas asal, lalu pindahkan parsial atau jamak ke kelas tujuan.</p>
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
        id="form-cari-pindah-kelas"
        method="GET"
        action="{{ \App\Support\Portal::route('pindah-kelas.index') }}"
        class="space-y-3 border-b soft-divider px-4 py-3 sm:px-5"
    >
        <input type="hidden" name="cari" value="1">

        <div class="flex flex-wrap items-end justify-between gap-2">
            <div>
                <h3 class="section-title">Menu Pindah Kelas</h3>
                <p class="muted-text mt-0.5">
                    @if ($searched)
                        {{ number_format($students->count()) }} siswa ditemukan
                    @else
                        Pilih kelas asal lalu cari
                    @endif
                </p>
            </div>
        </div>

        <div class="grid gap-2.5 md:grid-cols-2 xl:grid-cols-4">
            <div>
                <label for="kelas_asal" class="form-label">Kelas asal</label>
                <x-yayasan.select id="kelas_asal" name="kelas_asal" required>
                    <option value="">Pilih kelas asal</option>
                    @foreach ($kelasOptions as $kelas)
                        <option value="{{ $kelas->id }}" @selected((string) $filters['kelas_asal'] === (string) $kelas->id)>
                            {{ $kelas->jenjang ?: '—' }} · {{ $kelas->kelas ?: '—' }}
                            @if (filled($kelas->unit)) ({{ $kelas->unit }}) @endif
                        </option>
                    @endforeach
                </x-yayasan.select>
            </div>

            <div>
                <label for="kelas_tujuan_filter" class="form-label">Kelas tujuan</label>
                <x-yayasan.select
                    id="kelas_tujuan_filter"
                    name="kelas_tujuan"
                    onchange="document.getElementById('kelas_tujuan_move').value = this.value"
                >
                    <option value="">Pilih kelas tujuan</option>
                    @foreach ($kelasOptions as $kelas)
                        <option value="{{ $kelas->id }}" @selected((string) $filters['kelas_tujuan'] === (string) $kelas->id)>
                            {{ $kelas->jenjang ?: '—' }} · {{ $kelas->kelas ?: '—' }}
                            @if (filled($kelas->unit)) ({{ $kelas->unit }}) @endif
                        </option>
                    @endforeach
                </x-yayasan.select>
            </div>

            <div class="md:col-span-2 xl:col-span-1">
                <label for="nama" class="form-label">Cari nama / NIS</label>
                <div class="search-shell">
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 16 16" fill="none" aria-hidden="true"><circle cx="7" cy="7" r="4.5" stroke="currentColor" stroke-width="1.5"/><path d="M11 11l3 3" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
                    <div
                        class="relative min-w-0 flex-1"
                        data-siswa-suggest
                        data-siswa-suggest-url="{{ route('siswa.suggest') }}"
                        data-siswa-suggest-field="all"
                    >
                        <input
                            id="nama"
                            type="search"
                            name="nama"
                            value="{{ $filters['nama'] }}"
                            placeholder="Nama atau NIS"
                            autocomplete="off"
                            class="w-full bg-transparent text-[#0f172a] outline-none placeholder:text-[#94a3b8] dark:text-slate-200"
                            data-siswa-suggest-input
                            role="combobox"
                            aria-autocomplete="list"
                            aria-expanded="false"
                        >
                        <ul
                            class="siswa-suggest-list hidden"
                            data-siswa-suggest-list
                            role="listbox"
                            hidden
                        ></ul>
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-end gap-2 xl:col-span-1">
                <button type="submit" class="btn-primary px-4 py-2 text-sm">Cari</button>
            </div>
        </div>
    </form>

    <form
        id="form-pindah-kelas"
        method="POST"
        action="{{ \App\Support\Portal::route('pindah-kelas.move') }}"
        class="border-b soft-divider px-4 py-3 sm:px-5"
    >
        @csrf
        <input type="hidden" name="kelas_asal" value="{{ $filters['kelas_asal'] }}">
        <input id="kelas_tujuan_move" type="hidden" name="kelas_tujuan" value="{{ $filters['kelas_tujuan'] }}">
        <input type="hidden" name="nama" value="{{ $filters['nama'] }}">

        <div class="flex flex-wrap gap-2">
            <button
                type="submit"
                name="mode"
                value="parsial"
                @disabled(! $searched || $students->isEmpty() || $filters['kelas_tujuan'] === '')
                class="btn-secondary px-4 py-2 text-sm disabled:cursor-not-allowed disabled:opacity-50"
            >
                Pindah Parsial
            </button>
            <button
                type="submit"
                name="mode"
                value="jamak"
                @disabled(! $searched || $students->isEmpty() || $filters['kelas_tujuan'] === '')
                class="btn-primary px-4 py-2 text-sm disabled:cursor-not-allowed disabled:opacity-50"
                onclick="return confirm('Pindahkan semua siswa hasil pencarian ke kelas tujuan?')"
            >
                Pindah Jamak
            </button>
        </div>
    </form>

    <div class="overflow-x-auto">
        <table class="table-shell min-w-[960px]">
            <thead>
                <tr>
                    <th class="w-12">
                        <input
                            id="check-all-siswa"
                            type="checkbox"
                            form="form-pindah-kelas"
                            class="rounded border-slate-300"
                            @disabled(! $searched || $students->isEmpty())
                            onclick="document.querySelectorAll('input[name=\'custids[]\']').forEach((el) => { el.checked = this.checked })"
                            aria-label="Pilih semua"
                        >
                    </th>
                    <th>IDKEU</th>
                    <th>Nama</th>
                    <th>No Pendaftaran</th>
                    <th>Status</th>
                    <th>Jenjang</th>
                    <th>Kelas</th>
                    <th>Kelompok</th>
                    <th>Tahun Masuk</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($students as $siswa)
                    <tr>
                        <td>
                            <input
                                type="checkbox"
                                form="form-pindah-kelas"
                                name="custids[]"
                                value="{{ $siswa->CUSTID }}"
                                class="rounded border-slate-300"
                            >
                        </td>
                        <td class="font-mono text-xs">{{ $siswa->CUSTID }}</td>
                        <td class="font-medium">{{ $siswa->NMCUST ?: '—' }}</td>
                        <td class="font-mono text-xs">{{ $siswa->NOCUST ?: '—' }}</td>
                        <td>
                            <span @class([
                                'inline-flex px-1.5 py-0.5 text-[10px] font-semibold',
                                'border border-[#0f6e56]/20 bg-[#ecf8f4] text-[#0c5c48] dark:border-teal-900 dark:bg-teal-950/40 dark:text-teal-200' => trim((string) $siswa->STCUST) === '1',
                                'border border-[#d6d3cd] bg-[#f5f5f4] text-[#57534e] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-300' => trim((string) $siswa->STCUST) !== '1',
                            ]) style="border-radius:999px">{{ $siswa->statusLabel() }}</span>
                        </td>
                        <td>{{ $siswa->CODE02 ?: '—' }}</td>
                        <td>{{ $siswa->DESC02 ?: '—' }}</td>
                        <td><span class="code-chip">{{ $siswa->DESC03 ?: '—' }}</span></td>
                        <td class="whitespace-nowrap text-sm">{{ $siswa->DESC04 ?: '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="px-4 py-10 text-center text-sm text-[#78716c]">
                            @if ($searched)
                                Tidak ada siswa pada kelas asal tersebut.
                            @else
                                Pilih kelas asal lalu klik Cari untuk menampilkan siswa.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</article>
@endsection
