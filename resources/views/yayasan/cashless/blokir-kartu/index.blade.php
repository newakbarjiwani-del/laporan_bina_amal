@extends('layouts.yayasan')

@section('title', 'Blokir Kartu')
@section('meta_description', 'Blokir, buka blokir, dan ganti PIN kartu siswa.')

@section('yayasan_content')
<header class="page-hero">
    <p class="page-kicker">Cashless Saku Kartu / Blokir Kartu</p>
    <div class="page-hero-row">
        <h2 class="page-title">Setting Blokir Open Kartu</h2>
    </div>
    <p class="page-subtitle">Cari siswa, pilih kartu, lalu blokir / buka blokir / ganti PIN.</p>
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
        method="GET"
        action="{{ \App\Support\Portal::route('cashless.blokir-kartu.index') }}"
        class="flex flex-wrap items-end gap-2 border-b soft-divider px-4 py-3 sm:px-5"
    >
        <div class="min-w-[12rem] flex-1">
            <label for="id_keu" class="form-label">IDKEU</label>
            <input
                id="id_keu"
                type="text"
                name="id_keu"
                value="{{ $filters['id_keu'] }}"
                required
                placeholder="No induk / CUSTID"
                class="form-input"
            >
        </div>
        <div class="min-w-[14rem] flex-[1.4]">
            <label class="form-label">Nama</label>
            <input type="text" value="{{ $siswa?->NMCUST ?? '' }}" readonly class="form-input bg-[#f8fafc] dark:bg-slate-900/40">
        </div>
        <button type="submit" class="btn-secondary px-4 py-2 text-sm">Lihat</button>
    </form>

    <div class="grid gap-4 px-4 py-4 lg:grid-cols-[minmax(0,1fr)_240px] sm:px-5">
        <div class="overflow-x-auto">
            <table class="table-shell min-w-[480px]">
                <thead>
                    <tr>
                        <th class="w-10"></th>
                        <th>No Kartu</th>
                        <th>PIN</th>
                        <th>Blokir Kartu</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($cards as $card)
                        <tr
                            data-card-row
                            data-urut="{{ $card->urut }}"
                            class="cursor-pointer"
                        >
                            <td>
                                <input
                                    type="radio"
                                    name="selected_card"
                                    value="{{ $card->urut }}"
                                    class="rounded-full border-slate-300"
                                    data-card-radio
                                    aria-label="Pilih kartu {{ $card->PID }}"
                                >
                            </td>
                            <td class="font-mono text-sm">{{ $card->PID ?: '—' }}</td>
                            <td class="font-mono text-sm">{{ $card->PIN ?: '—' }}</td>
                            <td>
                                <span @class([
                                    'inline-flex px-1.5 py-0.5 text-[10px] font-semibold',
                                    'border border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-200' => $card->isBlocked(),
                                    'border border-[#0f6e56]/20 bg-[#ecf8f4] text-[#0c5c48] dark:border-teal-900 dark:bg-teal-950/40 dark:text-teal-200' => ! $card->isBlocked(),
                                ]) style="border-radius:999px">{{ $card->blokirLabel() }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-10 text-center text-sm text-[#78716c]">
                                @if (! $searched)
                                    Isi IDKEU lalu klik Lihat.
                                @elseif (! $siswa)
                                    Siswa tidak ditemukan.
                                @else
                                    Belum ada kartu untuk siswa ini.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <aside class="space-y-3 rounded-md border soft-divider p-3">
            <p class="text-xs font-semibold tracking-wide text-[#b45309] uppercase dark:text-amber-300">
                Klik data yang diinginkan lalu tekan tombol aksi
            </p>

            <form method="POST" action="{{ \App\Support\Portal::route('cashless.blokir-kartu.blokir') }}" class="space-y-2">
                @csrf
                <input type="hidden" name="id_keu" value="{{ $filters['id_keu'] }}">
                <input type="hidden" name="urut" value="" data-selected-urut>
                <input type="hidden" name="aksi" value="buka">
                <button type="submit" class="btn-secondary w-full px-3 py-2 text-sm" data-requires-card>
                    Buka Blokir
                </button>
            </form>

            <form method="POST" action="{{ \App\Support\Portal::route('cashless.blokir-kartu.blokir') }}" class="space-y-2">
                @csrf
                <input type="hidden" name="id_keu" value="{{ $filters['id_keu'] }}">
                <input type="hidden" name="urut" value="" data-selected-urut>
                <input type="hidden" name="aksi" value="blokir">
                <button type="submit" class="btn-primary w-full px-3 py-2 text-sm" data-requires-card>
                    Blokir
                </button>
            </form>

            <form method="POST" action="{{ \App\Support\Portal::route('cashless.blokir-kartu.ganti-pin') }}" class="space-y-2 border-t soft-divider pt-3">
                @csrf
                <input type="hidden" name="id_keu" value="{{ $filters['id_keu'] }}">
                <input type="hidden" name="urut" value="" data-selected-urut>
                <label for="new_pin" class="form-label">New PIN</label>
                <input id="new_pin" type="text" name="new_pin" maxlength="6" class="form-input" placeholder="PIN baru">
                <button type="submit" class="btn-secondary w-full px-3 py-2 text-sm" data-requires-card>
                    Ganti PIN
                </button>
            </form>
        </aside>
    </div>
</article>

@push('scripts')
<script>
(() => {
    const rows = Array.from(document.querySelectorAll('[data-card-row]'));
    const radios = Array.from(document.querySelectorAll('[data-card-radio]'));
    const urutInputs = Array.from(document.querySelectorAll('[data-selected-urut]'));
    const actionButtons = Array.from(document.querySelectorAll('[data-requires-card]'));

    const setSelected = (urut) => {
        urutInputs.forEach((input) => {
            input.value = urut || '';
        });

        actionButtons.forEach((button) => {
            button.disabled = !urut;
        });

        rows.forEach((row) => {
            const active = row.getAttribute('data-urut') === String(urut);
            row.classList.toggle('bg-[#ecf8f4]', active);
            row.classList.toggle('dark:bg-teal-950/30', active);
        });
    };

    setSelected('');

    rows.forEach((row) => {
        row.addEventListener('click', () => {
            const urut = row.getAttribute('data-urut');
            const radio = row.querySelector('[data-card-radio]');

            if (radio) {
                radio.checked = true;
            }

            setSelected(urut);
        });
    });

    radios.forEach((radio) => {
        radio.addEventListener('change', () => {
            if (radio.checked) {
                setSelected(radio.value);
            }
        });
    });
})();
</script>
@endpush
@endsection
