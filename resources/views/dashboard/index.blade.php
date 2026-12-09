@extends('layouts.dashboard')

@section('title', 'Beranda')
@section('meta_description', 'Beranda laporan pembayaran Yayasan Bina Amal.')

@section('dashboard_content')
<header class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
    <div>
        <h2 class="page-title">Beranda</h2>
        <p class="page-subtitle">Ringkasan 30 hari terakhir untuk unit yang Anda akses.</p>
    </div>
    <a href="{{ route('laporan.index') }}" class="btn-primary">Buat Laporan</a>
</header>

<section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
    @foreach ([
        ['label' => 'Unit diakses', 'value' => number_format($schoolCount), 'hint' => $canAccessAllUnits ? 'Semua unit tersedia' : 'Sesuai unit_id akun'],
        ['label' => 'Transaksi invoice', 'value' => number_format($invoiceCount), 'hint' => $periodLabel],
        ['label' => 'Total nominal', 'value' => number_format($invoiceTotal, 0, ',', '.'), 'hint' => 'FROM INVOICE saja'],
        ['label' => 'Siswa membayar', 'value' => number_format($payingStudents), 'hint' => 'Unique CUSTID'],
    ] as $card)
        <article class="stat-card">
            <p class="text-sm text-neutral-500 dark:text-neutral-400">{{ $card['label'] }}</p>
            <p class="mt-2 text-3xl font-semibold text-neutral-900 dark:text-white">{{ $card['value'] }}</p>
            <p class="mt-1 text-xs text-neutral-500">{{ $card['hint'] }}</p>
        </article>
    @endforeach
</section>

<section class="mt-3 grid gap-3 xl:grid-cols-[1.35fr_0.75fr]">
    <article class="panel overflow-hidden">
        <div class="border-b soft-divider px-4 py-3">
            <h3 class="section-title">Unit Anda</h3>
            <p class="mt-0.5 text-sm text-neutral-500 dark:text-neutral-400">Unit yang bisa dipilih di halaman laporan.</p>
        </div>
        @if ($schools->isEmpty())
            <p class="px-4 py-5 text-sm text-neutral-500 dark:text-neutral-400">Belum ada unit yang bisa diakses.</p>
        @else
            <ul class="divide-y soft-divider">
                @foreach ($schools as $school)
                    <li class="flex items-center justify-between gap-4 px-4 py-3 hover:bg-neutral-50 dark:hover:bg-neutral-800/40">
                        <div class="min-w-0">
                            <p class="truncate font-medium text-neutral-900 dark:text-neutral-100">{{ $school->DESC01 }}</p>
                            <p class="text-xs text-neutral-500">ID {{ $school->id }} · CODE01 {{ $school->CODE01 }}</p>
                        </div>
                        <a href="{{ route('laporan.index', ['unit_id' => $school->id]) }}" class="btn-secondary shrink-0 px-3 py-1.5 text-xs">Laporan</a>
                    </li>
                @endforeach
            </ul>
        @endif
    </article>

    <article class="panel p-4 sm:p-5">
        <h3 class="section-title">Alur kerja</h3>
        <p class="mt-0.5 text-sm text-neutral-500 dark:text-neutral-400">Tiga langkah ke laporan periode.</p>
        <ol class="mt-4 space-y-2 text-sm text-neutral-500 dark:text-neutral-400">
            <li>1. Pilih tanggal mulai dan selesai.</li>
            <li>2. Pilih unit sekolah.</li>
            <li>3. Tampilkan laporan, lalu cetak.</li>
        </ol>
        <a href="{{ route('laporan.index') }}" class="btn-primary mt-5 w-full">Buka Halaman Laporan</a>
    </article>
</section>
@endsection
