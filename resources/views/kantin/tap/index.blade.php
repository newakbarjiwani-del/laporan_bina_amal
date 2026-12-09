@extends('layouts.yayasan')

@section('title', 'TAP Belanja')
@section('meta_description', 'Pengeluaran transaksi kantin TAP belanja.')

@section('yayasan_content')
<header class="page-hero">
    <p class="page-kicker">Kantin / TAP Belanja</p>
    <div class="page-hero-row">
        <h2 class="page-title">Pengeluaran Transaksi Kantin</h2>
    </div>
    <p class="page-subtitle">TAP Belanja sistem VA tunggal (1 VA) — {{ $kantinName }}</p>
</header>

@if (session('status'))
    <div class="mb-3 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900/40 dark:bg-emerald-950/40 dark:text-emerald-200">
        {{ session('status') }}
    </div>
@endif

@if ($errors->any() || $lookupError)
    <div class="mb-3 rounded-md border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 dark:border-rose-900/40 dark:bg-rose-950/40 dark:text-rose-200">
        <ul class="list-disc space-y-1 pl-4">
            @if ($lookupError)
                <li>{{ $lookupError }}</li>
            @endif
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<article class="panel overflow-hidden">
    <form method="GET" action="{{ route('kantin.tap.index') }}" class="border-b soft-divider px-4 py-3 sm:px-5">
        <div class="flex flex-wrap items-end gap-2">
            <div class="min-w-[14rem] flex-1">
                <label for="tap_id_lookup" class="form-label">TAP ID</label>
                <input
                    id="tap_id_lookup"
                    type="text"
                    name="tap_id"
                    value="{{ old('tap_id', $tapId) }}"
                    autofocus
                    autocomplete="off"
                    class="form-input font-mono text-lg"
                    placeholder="Scan / ketik no kartu"
                >
            </div>
            <button type="submit" class="btn-secondary px-4 py-2 text-sm">Lihat</button>
        </div>
    </form>

    <form method="POST" action="{{ route('kantin.tap.store') }}" class="px-4 py-4 sm:px-5">
        @csrf
        <input type="hidden" name="tap_id" value="{{ old('tap_id', $tapId) }}">

        <div class="mx-auto max-w-2xl overflow-hidden rounded-md border soft-divider">
            <div class="grid grid-cols-[9rem_minmax(0,1fr)] border-b soft-divider">
                <div class="bg-[#0f766e] px-3 py-3 text-sm font-semibold text-white">TAP ID</div>
                <div class="bg-slate-50 px-3 py-3 font-mono text-lg dark:bg-slate-900/40">{{ $tapId !== '' ? $tapId : '—' }}</div>
            </div>
            <div class="grid grid-cols-[9rem_minmax(0,1fr)] border-b soft-divider">
                <div class="bg-[#0f766e] px-3 py-3 text-sm font-semibold text-white">Nama</div>
                <div class="bg-slate-50 px-3 py-3 text-lg font-semibold dark:bg-slate-900/40">{{ $lookup['siswa']->NMCUST ?? '—' }}</div>
            </div>
            <div class="grid grid-cols-[9rem_minmax(0,1fr)] border-b soft-divider">
                <div class="bg-[#0f766e] px-3 py-3 text-sm font-semibold text-white">SALDO</div>
                <div class="bg-slate-50 px-3 py-3 text-3xl font-bold tabular-nums text-rose-600 dark:bg-slate-900/40 dark:text-rose-300">
                    {{ isset($lookup) ? number_format($lookup['saldo'], 0, ',', '.') : '0' }}
                </div>
            </div>
            <div class="grid grid-cols-[9rem_minmax(0,1fr)] border-b soft-divider">
                <div class="bg-[#0f766e] px-3 py-3 text-sm font-semibold text-amber-200">BELANJA</div>
                <div class="bg-slate-50 px-3 py-2 dark:bg-slate-900/40">
                    <input
                        id="belanja"
                        type="number"
                        name="belanja"
                        min="1"
                        step="1"
                        value="{{ old('belanja') }}"
                        @disabled(! isset($lookup))
                        class="form-input border-0 bg-transparent text-3xl font-bold tabular-nums text-sky-700 shadow-none focus:ring-0 dark:text-sky-300"
                        placeholder="0"
                    >
                </div>
            </div>
            <div class="grid grid-cols-[9rem_minmax(0,1fr)]">
                <div class="bg-[#0f766e] px-3 py-3 text-sm font-semibold text-white">PIN</div>
                <div class="bg-slate-50 px-3 py-2 dark:bg-slate-900/40">
                    <input
                        id="pin"
                        type="password"
                        name="pin"
                        maxlength="6"
                        value="{{ old('pin') }}"
                        @disabled(! isset($lookup))
                        class="form-input border-0 bg-transparent font-mono text-xl shadow-none focus:ring-0"
                        autocomplete="off"
                    >
                </div>
            </div>
        </div>

        <div class="mx-auto mt-4 flex max-w-2xl flex-wrap items-center justify-between gap-2">
            <p class="text-xs text-[#78716c]">
                @if (isset($lookup) && $lookup['batas_hari'] !== null)
                    Batas harian: {{ number_format($lookup['batas_hari'], 0, ',', '.') }}
                    · Terpakai hari ini: {{ number_format($lookup['spent_today'], 0, ',', '.') }}
                @else
                    Masukkan TAP ID, lalu isi belanja dan PIN.
                @endif
            </p>
            <button type="submit" class="btn-primary px-5 py-2.5 text-sm" @disabled(! isset($lookup))>
                Proses Belanja
            </button>
        </div>
    </form>
</article>
@endsection
