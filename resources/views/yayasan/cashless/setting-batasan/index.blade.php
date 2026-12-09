@extends('layouts.yayasan')

@section('title', 'Setting Batasan')
@section('meta_description', 'Setting batas nominal transaksi cashless harian.')

@section('yayasan_content')
@php
    $selectedUnit = old('CODE01', $filters['unit']);
    $batasValue = old('batas_belanja_hari', $filters['batas_belanja_hari'] !== '' ? $filters['batas_belanja_hari'] : '0');
@endphp

<header class="page-hero">
    <p class="page-kicker">Cashless Saku Kartu / Setting Batasan</p>
    <div class="page-hero-row">
        <h2 class="page-title">Setting Batasan</h2>
    </div>
    <p class="page-subtitle">SETTING BATAS NOMINAL TRANSAKSI</p>
</header>

@if (session('status'))
    <div class="mb-3 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900/40 dark:bg-emerald-950/40 dark:text-emerald-200">
        {{ session('status') }}
    </div>
@endif

<form id="form-lihat-batasan" method="GET" action="{{ \App\Support\Portal::route('cashless.setting-batasan.index') }}" class="hidden"></form>
<form id="form-simpan-batasan" method="POST" action="{{ \App\Support\Portal::route('cashless.setting-batasan.store') }}" class="hidden">
    @csrf
</form>

<article class="panel overflow-hidden">
    <div class="flex flex-wrap items-end gap-2 border-b soft-divider px-4 py-3 sm:px-5">
        <div class="min-w-[9rem] flex-1">
            <label for="batas_belanja_hari" class="form-label">Batas Transaksi</label>
            <input
                id="batas_belanja_hari"
                form="form-simpan-batasan"
                type="number"
                name="batas_belanja_hari"
                value="{{ $batasValue }}"
                min="0"
                required
                class="form-input @error('batas_belanja_hari') border-rose-400 @enderror"
            >
            @error('batas_belanja_hari')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="min-w-[14rem] flex-[1.4]">
            <label for="unit" class="form-label">UNIT</label>
            <x-yayasan.select
                id="unit"
                form="form-lihat-batasan"
                name="unit"
                onchange="document.getElementById('CODE01').value = this.value"
            >
                <option value="">Semua unit</option>
                @foreach ($schools as $school)
                    <option value="{{ $school->CODE01 }}" @selected($selectedUnit === (string) $school->CODE01)>
                        {{ $school->CODE01 }} · {{ $school->DESC01 }}
                    </option>
                @endforeach
            </x-yayasan.select>
            <input id="CODE01" form="form-simpan-batasan" type="hidden" name="CODE01" value="{{ $selectedUnit }}">
            @error('CODE01')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex shrink-0 gap-2 pb-0.5">
            <button form="form-lihat-batasan" type="submit" class="btn-secondary px-4 py-2 text-sm">Lihat</button>
            <button form="form-simpan-batasan" type="submit" class="btn-primary px-4 py-2 text-sm">Simpan</button>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="table-shell min-w-full">
            <thead>
                <tr>
                    <th>Batas Cashless</th>
                    <th>UNIT</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($batasans as $batasan)
                    <tr>
                        <td class="font-mono text-sm tabular-nums">{{ $batasan->batasLabel() }}</td>
                        <td class="whitespace-nowrap text-sm">{{ $batasan->CODE01 ?: '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="2" class="px-4 py-10 text-center text-sm text-[#78716c]">Belum ada batasan tersimpan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="border-t soft-divider px-4 py-3 sm:px-5">
        <p class="text-sm font-medium text-amber-700 dark:text-amber-300">Batasan akan diberlakukan secara harian.</p>
    </div>
</article>
@endsection
