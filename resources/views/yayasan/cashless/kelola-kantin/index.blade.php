@extends('layouts.yayasan')

@section('title', 'Kelola ID Kantin')
@section('meta_description', 'Kelola akun kantin cashless saku kartu.')

@section('yayasan_content')
@php
    $selectedUnit = old('CODE01', $filters['CODE01']);
    $namaValue = old('nama_kantin', $filters['nama_kantin']);
@endphp

<header class="page-hero">
    <p class="page-kicker">Cashless Saku Kartu / Kelola ID Kantin</p>
    <div class="page-hero-row">
        <h2 class="page-title">Kelola ID Kantin</h2>
    </div>
    <p class="page-subtitle">SETTING KANTIN</p>
</header>

@if (session('status'))
    <div class="mb-3 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900/40 dark:bg-emerald-950/40 dark:text-emerald-200">
        {{ session('status') }}
    </div>
@endif

@error('urut')
    <div class="mb-3 rounded-md border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700 dark:border-rose-900/40 dark:bg-rose-950/40 dark:text-rose-200">
        {{ $message }}
    </div>
@enderror

<form id="form-lihat-kantin" method="GET" action="{{ route('yayasan.cashless.kelola-kantin.index') }}" class="hidden"></form>
<form id="form-tambah-kantin" method="POST" action="{{ route('yayasan.cashless.kelola-kantin.store') }}" class="hidden">
    @csrf
</form>

<article class="panel overflow-hidden">
    <div class="space-y-2 border-b soft-divider px-4 py-3 sm:px-5">
        <div class="flex flex-wrap items-end gap-2">
            <div class="min-w-[10rem] flex-1">
                <label for="nama_kantin" class="form-label">Nama Kantin</label>
                <input
                    id="nama_kantin"
                    form="form-tambah-kantin"
                    type="text"
                    name="nama_kantin"
                    value="{{ $namaValue }}"
                    maxlength="50"
                    required
                    class="form-input @error('nama_kantin') border-rose-400 @enderror"
                    placeholder="Nama kantin"
                >
                <input
                    form="form-lihat-kantin"
                    type="hidden"
                    name="nama_kantin"
                    id="nama_kantin_filter"
                    value="{{ $filters['nama_kantin'] }}"
                >
                @error('nama_kantin')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
                @error('users')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="min-w-[14rem] flex-[1.3]">
                <label for="CODE01_shared" class="form-label">UNIT Kantin</label>
                <x-yayasan.select
                    id="CODE01_shared"
                    form="form-lihat-kantin"
                    name="CODE01"
                    onchange="document.getElementById('CODE01_store').value = this.value; document.getElementById('nama_kantin_filter').value = document.getElementById('nama_kantin').value;"
                >
                    <option value="">Semua / pilih unit</option>
                    @foreach ($schools as $school)
                        <option value="{{ $school->CODE01 }}" @selected($selectedUnit === (string) $school->CODE01)>
                            {{ $school->CODE01 }} · {{ $school->DESC01 }}
                        </option>
                    @endforeach
                </x-yayasan.select>
                <input id="CODE01_store" form="form-tambah-kantin" type="hidden" name="CODE01" value="{{ $selectedUnit }}">
                @error('CODE01')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex shrink-0 gap-2 pb-0.5">
                <button
                    form="form-lihat-kantin"
                    type="submit"
                    class="btn-secondary px-4 py-2 text-sm"
                    onclick="document.getElementById('nama_kantin_filter').value = document.getElementById('nama_kantin').value"
                >
                    Lihat
                </button>
                <button form="form-tambah-kantin" type="submit" class="btn-primary px-4 py-2 text-sm">Tambah Kantin</button>
            </div>
        </div>

        <p class="text-[11px] leading-4 text-amber-700 dark:text-amber-300">
            ID baru password default <strong>123</strong>. Ubah password di menu masing-masing user.
        </p>
    </div>

    <form method="POST" action="{{ route('yayasan.cashless.kelola-kantin.reset-password') }}">
        @csrf
        <div class="overflow-x-auto">
            <table class="table-shell min-w-full">
                <thead>
                    <tr>
                        <th class="w-10"></th>
                        <th>Nama Kantin</th>
                        <th>Username</th>
                        <th>UNIT KANTIN</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($accounts as $account)
                        <tr>
                            <td>
                                <input type="radio" name="urut" value="{{ $account->urut }}" class="accent-sky-600" aria-label="Pilih {{ $account->users }}">
                            </td>
                            <td class="text-sm font-medium">{{ $account->ket ?: '—' }}</td>
                            <td class="font-mono text-[11px]">{{ $account->users }}</td>
                            <td class="whitespace-nowrap text-sm">
                                @if ($account->resolvedSchools->isNotEmpty())
                                    {{ $account->resolvedSchools->map(fn ($s) => $s->CODE01.' · '.$s->DESC01)->join(', ') }}
                                @else
                                    {{ $account->unit_id ?: ($account->fid ?: '—') }}
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-10 text-center text-sm text-[#78716c]">Belum ada akun kantin.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2 border-t soft-divider px-4 py-3 sm:px-5">
            <p class="text-xs text-amber-700 dark:text-amber-300">
                Pilih kantin di tabel, lalu reset password ke 123.
            </p>
            <button type="submit" class="btn-secondary px-4 py-2 text-sm" @disabled($accounts->isEmpty())>
                Reset Password
            </button>
        </div>
    </form>
</article>
@endsection
