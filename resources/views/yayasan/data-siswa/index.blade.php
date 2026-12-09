@extends('layouts.yayasan')

@section('title', 'Data Siswa')
@section('meta_description', 'Data siswa Yayasan Bina Amal dari scctcust.')

@section('yayasan_content')
<header class="page-hero">
    <p class="page-kicker">Master Data / Data Siswa</p>
    <div class="page-hero-row">
        <h2 class="page-title">Data Siswa</h2>
    </div>
    <p class="page-subtitle">Daftar siswa, nomor VA, dan reset password.</p>
</header>

<article class="panel overflow-hidden">
    <div class="space-y-3 border-b soft-divider px-4 py-3 sm:px-5">
        <div class="flex flex-wrap items-end justify-between gap-2">
            <div>
                <h3 class="section-title">Daftar Siswa</h3>
                <p class="muted-text mt-0.5">{{ number_format($students->total()) }} data</p>
            </div>
            @if ($filters['angkatan'] !== '' || $filters['kelompok'] !== '' || $filters['kelas'] !== '' || $filters['q'] !== '')
                <a href="{{ \App\Support\Portal::route('data-siswa.index') }}" class="btn-secondary px-3 py-1.5 text-xs">Reset filter</a>
            @endif
        </div>

        <form method="GET" action="{{ \App\Support\Portal::route('data-siswa.index') }}" class="grid gap-2.5 md:grid-cols-2 xl:grid-cols-5">
            <div>
                <label for="angkatan" class="form-label">Tahun angkatan</label>
                <x-yayasan.select id="angkatan" name="angkatan" onchange="this.form.submit()">
                    <option value="">Semua angkatan</option>
                    @foreach ($angkatans as $tahun)
                        <option value="{{ $tahun }}" @selected($filters['angkatan'] === $tahun)>{{ $tahun }}</option>
                    @endforeach
                </x-yayasan.select>
            </div>
            <div>
                <label for="kelompok" class="form-label">Kelompok</label>
                <x-yayasan.select id="kelompok" name="kelompok" onchange="this.form.submit()">
                    <option value="">Semua kelompok</option>
                    @foreach ($kelompoks as $item)
                        <option value="{{ $item }}" @selected($filters['kelompok'] === $item)>{{ $item }}</option>
                    @endforeach
                </x-yayasan.select>
            </div>
            <div>
                <label for="kelas" class="form-label">Kelas (unit + kelas)</label>
                <x-yayasan.select id="kelas" name="kelas" onchange="this.form.submit()">
                    <option value="">Semua kelas</option>
                    @foreach ($kelasOptions as $option)
                        <option value="{{ $option['value'] }}" @selected($filters['kelas'] === $option['value'])>{{ $option['label'] }}</option>
                    @endforeach
                </x-yayasan.select>
            </div>
            <div class="md:col-span-2 xl:col-span-2">
                <label for="q" class="form-label">Cari nama / NIS</label>
                <div class="flex gap-2">
                    <div class="search-shell min-w-0 flex-1">
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 16 16" fill="none" aria-hidden="true"><circle cx="7" cy="7" r="4.5" stroke="currentColor" stroke-width="1.5"/><path d="M11 11l3 3" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
                        <input id="q" type="search" name="q" value="{{ $filters['q'] }}" placeholder="Contoh: Aatreya / 162425001" class="w-full bg-transparent text-[#0f172a] outline-none placeholder:text-[#94a3b8] dark:text-slate-200">
                    </div>
                    <button type="submit" class="btn-primary shrink-0 px-4 py-2 text-sm">Cari</button>
                </div>
            </div>
        </form>
    </div>

    <div class="overflow-x-auto">
        <table class="table-shell data-siswa-table min-w-[980px]">
            <thead>
                <tr>
                    <th class="w-12">No</th>
                    <th>Siswa</th>
                    <th>Kelompok</th>
                    <th>Kelas</th>
                    <th>Angkatan</th>
                    <th>Nomor VA</th>
                    <th class="w-40 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($students as $index => $siswa)
                    @php
                        $detailId = 'siswa-detail-'.$siswa->CUSTID;
                        $pendaftaran = filled($siswa->NUM2ND) && $siswa->NUM2ND !== '-' ? $siswa->NUM2ND : '—';
                        $isAktif = trim((string) $siswa->STCUST) === '1';
                    @endphp
                    <tr>
                        <td class="text-xs text-[#94a3b8]">{{ $students->firstItem() + $index }}</td>
                        <td>
                            <div class="min-w-[14rem]">
                                <p class="text-sm font-semibold leading-snug text-[#1c1917] dark:text-slate-100">{{ $siswa->NMCUST ?: '—' }}</p>
                                <p class="mt-0.5 font-mono text-[11px] text-[#78716c] dark:text-slate-400">{{ $siswa->NOCUST ?: '—' }}</p>
                                <div class="mt-1 flex flex-wrap items-center gap-1">
                                    <span class="code-chip">{{ $siswa->genderLabel() }}</span>
                                    <span @class([
                                        'inline-flex px-1.5 py-0.5 text-[10px] font-semibold',
                                        'border border-[#0f6e56]/20 bg-[#ecf8f4] text-[#0c5c48] dark:border-teal-900 dark:bg-teal-950/40 dark:text-teal-200' => $isAktif,
                                        'border border-[#d6d3cd] bg-[#f5f5f4] text-[#57534e] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-300' => ! $isAktif,
                                    ]) style="border-radius:999px">{{ $siswa->statusLabel() }}</span>
                                </div>
                            </div>
                        </td>
                        <td class="whitespace-nowrap text-sm font-medium">{{ $siswa->DESC03 ?: '—' }}</td>
                        <td>
                            <p class="whitespace-nowrap text-sm font-medium">{{ $siswa->kelasDisplay() }}</p>
                            <p class="mt-0.5 max-w-[12rem] truncate text-[11px] text-[#78716c] dark:text-slate-400" title="{{ $siswa->CODE02 }}">{{ $siswa->CODE02 ?: '—' }}</p>
                        </td>
                        <td class="whitespace-nowrap text-sm">{{ $siswa->DESC04 ?: '—' }}</td>
                        <td>
                            <div class="space-y-0.5 font-mono text-[11px] leading-5 text-[#44403c] dark:text-slate-300">
                                <p><span class="inline-block w-9 text-[#a8a29e]">SPP</span>{{ $siswa->vaSpp() }}</p>
                                <p><span class="inline-block w-9 text-[#a8a29e]">Saku</span>{{ $siswa->vaSaku() }}</p>
                            </div>
                        </td>
                        <td>
                            <div class="flex justify-end gap-1.5">
                                <button
                                    type="button"
                                    class="btn-secondary px-2.5 py-1 text-[11px]"
                                    data-detail-toggle
                                    data-detail-target="{{ $detailId }}"
                                    aria-expanded="false"
                                >
                                    Detail
                                </button>
                                <details class="relative">
                                    <summary class="btn-secondary cursor-pointer list-none px-2.5 py-1 text-[11px]">Reset</summary>
                                    <div class="absolute right-0 z-20 mt-2 w-72 border border-[#e2e8f0] bg-white p-3 dark:border-slate-700 dark:bg-[#1a2230]" style="border-radius:0.5rem;box-shadow:0 10px 24px rgb(15 23 42 / 0.12)">
                                        <form method="POST" action="{{ \App\Support\Portal::route('data-siswa.reset-password', $siswa) }}" class="space-y-3">
                                            @csrf
                                            @foreach ($filters as $key => $value)
                                                @if ($value !== '')
                                                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                                                @endif
                                            @endforeach
                                            <div>
                                                <label class="form-label" for="password-{{ $siswa->CUSTID }}">Password baru</label>
                                                <input id="password-{{ $siswa->CUSTID }}" name="password" type="password" required minlength="6" class="form-input">
                                            </div>
                                            <div>
                                                <label class="form-label" for="password-confirmation-{{ $siswa->CUSTID }}">Konfirmasi</label>
                                                <input id="password-confirmation-{{ $siswa->CUSTID }}" name="password_confirmation" type="password" required minlength="6" class="form-input">
                                            </div>
                                            <button type="submit" class="btn-primary w-full py-2 text-xs">Simpan</button>
                                        </form>
                                    </div>
                                </details>
                            </div>
                        </td>
                    </tr>
                    <tr id="{{ $detailId }}" class="hidden" data-detail-row>
                        <td colspan="7" class="!px-4 !py-3">
                            <div class="grid gap-3 rounded-md border border-[#e7e5e0] bg-white/70 p-3 sm:grid-cols-2 lg:grid-cols-4 dark:border-[#343a44] dark:bg-[#12161d]">
                                <div>
                                    <p class="text-[10px] font-semibold tracking-[0.12em] text-[#a8a29e] uppercase">No pendaftaran</p>
                                    <p class="mt-1 text-sm">{{ $pendaftaran }}</p>
                                </div>
                                <div>
                                    <p class="text-[10px] font-semibold tracking-[0.12em] text-[#a8a29e] uppercase">Nama orang tua</p>
                                    <p class="mt-1 text-sm">{{ $siswa->GENUS ?: '—' }}</p>
                                </div>
                                <div>
                                    <p class="text-[10px] font-semibold tracking-[0.12em] text-[#a8a29e] uppercase">Alamat</p>
                                    <p class="mt-1 text-sm">{{ $siswa->DESC05 ?: '—' }}</p>
                                </div>
                                <div>
                                    <p class="text-[10px] font-semibold tracking-[0.12em] text-[#a8a29e] uppercase">No WA</p>
                                    <p class="mt-1 text-sm">{{ $siswa->NO_WA ?: '—' }}</p>
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-10 text-center text-sm text-[#78716c]">Belum ada data siswa.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($students->hasPages())
        <div class="border-t soft-divider px-4 py-3 sm:px-5">
            {{ $students->links('vendor.pagination.yayasan') }}
        </div>
    @endif
</article>
@endsection
