@extends('layouts.dashboard')

@section('title', 'Beranda')
@section('meta_description', 'Beranda laporan pembayaran Yayasan Bina Amal.')

@section('dashboard_content')
<header class="animate-rise flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div>
        <p class="text-sm font-medium text-leaf">Ringkasan 30 hari terakhir</p>
        <h2 class="font-display mt-1 text-3xl font-bold tracking-tight text-forest-deep sm:text-4xl">Beranda</h2>
        <p class="mt-2 max-w-2xl text-sm leading-relaxed text-ink-soft">
            Pantau ringkasan pembayaran unit yang Anda akses, lalu buka laporan periode untuk detail per kelas dan siswa.
        </p>
    </div>
    <a
        href="{{ route('laporan.index') }}"
        class="inline-flex items-center justify-center gap-2 bg-forest px-5 py-3 text-sm font-semibold text-white transition hover:bg-forest-deep"
    >
        Buat Laporan
        <svg class="h-4 w-4" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3 8h10M9 4l4 4-4 4" stroke="currentColor" stroke-width="1.6" stroke-linecap="square"/></svg>
    </a>
</header>

<section class="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    @foreach ([
        ['label' => 'Unit diakses', 'value' => number_format($schoolCount), 'hint' => $canAccessAllUnits ? 'Semua unit tersedia' : 'Sesuai unit_id akun', 'delay' => 'animate-rise'],
        ['label' => 'Transaksi invoice', 'value' => number_format($invoiceCount), 'hint' => $periodLabel, 'delay' => 'animate-rise-delay-1'],
        ['label' => 'Total nominal', 'value' => number_format($invoiceTotal, 0, ',', '.'), 'hint' => 'FROM INVOICE saja', 'delay' => 'animate-rise-delay-2'],
        ['label' => 'Siswa membayar', 'value' => number_format($payingStudents), 'hint' => 'Unique CUSTID', 'delay' => 'animate-rise-delay-3'],
    ] as $card)
        <article class="panel {{ $card['delay'] }} p-5">
            <p class="text-sm text-ink-soft">{{ $card['label'] }}</p>
            <p class="font-display mt-3 text-3xl font-bold tracking-tight text-forest-deep">{{ $card['value'] }}</p>
            <p class="mt-2 text-xs text-ink-soft">{{ $card['hint'] }}</p>
        </article>
    @endforeach
</section>

<section class="mt-6 grid gap-6 xl:grid-cols-[1.25fr_0.75fr]">
    <article class="panel animate-rise-delay-1 p-6">
        <h3 class="font-display text-lg font-bold text-forest-deep">Unit Anda</h3>
        <p class="mt-1 text-sm text-ink-soft">Daftar unit yang bisa dipilih di halaman laporan.</p>

        @if ($schools->isEmpty())
            <p class="mt-6 text-sm text-ink-soft">Belum ada unit yang bisa diakses. Isi kolom unit_id di cyber_key atau biarkan kosong untuk semua unit.</p>
        @else
            <ul class="mt-6 divide-y divide-mist">
                @foreach ($schools as $school)
                    <li class="flex items-center justify-between gap-4 py-3.5">
                        <div class="min-w-0">
                            <p class="truncate font-medium text-forest-deep">{{ $school->DESC01 }}</p>
                            <p class="text-xs text-ink-soft">ID {{ $school->id }} · CODE01 {{ $school->CODE01 }}</p>
                        </div>
                        <a href="{{ route('laporan.index', ['unit_id' => $school->id]) }}" class="shrink-0 text-sm font-semibold text-leaf hover:text-forest">
                            Laporan
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </article>

    <article class="panel animate-rise-delay-2 p-6">
        <h3 class="font-display text-lg font-bold text-forest-deep">Alur kerja</h3>
        <p class="mt-1 text-sm text-ink-soft">Langkah membuat laporan periode.</p>
        <ol class="mt-6 space-y-4 text-sm text-ink-soft">
            <li class="flex gap-3">
                <span class="flex h-7 w-7 shrink-0 items-center justify-center border border-forest/15 bg-fog font-display text-xs font-bold text-forest">1</span>
                <span>Pilih tanggal mulai dan selesai.</span>
            </li>
            <li class="flex gap-3">
                <span class="flex h-7 w-7 shrink-0 items-center justify-center border border-forest/15 bg-fog font-display text-xs font-bold text-forest">2</span>
                <span>Pilih unit sekolah (otomatis jika hanya satu akses).</span>
            </li>
            <li class="flex gap-3">
                <span class="flex h-7 w-7 shrink-0 items-center justify-center border border-forest/15 bg-fog font-display text-xs font-bold text-forest">3</span>
                <span>Tampilkan laporan per kelas & siswa, lalu cetak.</span>
            </li>
        </ol>
        <a href="{{ route('laporan.index') }}" class="mt-8 flex w-full items-center justify-center bg-leaf px-4 py-3 font-semibold text-white transition hover:bg-leaf-bright">
            Buka Halaman Laporan
        </a>
    </article>
</section>
@endsection
