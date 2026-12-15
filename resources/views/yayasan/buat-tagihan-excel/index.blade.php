@extends('layouts.yayasan')

@section('title', 'Buat Tagihan Excel')
@section('meta_description', 'Buat tagihan siswa dari Excel untuk unit sekolah.')

@section('yayasan_content')
<header class="page-hero">
    <p class="page-kicker">Keuangan / Buat Tagihan Excel</p>
    <div class="page-hero-row">
        <h2 class="page-title">Buat Tagihan Excel</h2>
        <a href="{{ \App\Support\Portal::route('buat-tagihan-excel.template') }}" class="btn-secondary shrink-0">Download Template</a>
    </div>
    <p class="page-subtitle">Unggah Excel (NIS, NAMA, NOMINAL, DISKON, NOMINALASLI, KET), pilih periode dan tagihan, preview dulu, lalu kirim ke tagihan siswa.</p>
</header>

<article class="panel max-w-2xl p-5">
    <form method="POST" action="{{ \App\Support\Portal::route('buat-tagihan-excel.upload') }}" enctype="multipart/form-data" class="grid gap-4 sm:grid-cols-2">
        @csrf
        <div class="sm:col-span-2">
            <label for="CODE01" class="form-label">Sekolah</label>
            <x-yayasan.select id="CODE01" name="CODE01" required autofocus>
                <option value="">Pilih sekolah</option>
                @foreach ($schools as $school)
                    <option value="{{ $school->CODE01 }}" @selected(old('CODE01', $schools->count() === 1 ? $schools->first()->CODE01 : '') === (string) $school->CODE01)>
                        {{ $school->DESC01 }} ({{ $school->CODE01 }})
                    </option>
                @endforeach
            </x-yayasan.select>
        </div>
        <div class="sm:col-span-2">
            <label for="periode" class="form-label">Periode</label>
            <input
                id="periode"
                name="periode"
                type="text"
                inputmode="numeric"
                maxlength="6"
                pattern="\d{4}(0[1-9]|1[0-2])"
                value="{{ old('periode', $defaultPeriode) }}"
                required
                placeholder="202609"
                class="form-input font-mono"
            >
            <p class="muted-text mt-1">Isi 6 digit tahunbulan, contoh 202609 atau 202608.</p>
        </div>
        <div class="sm:col-span-2">
            <label for="thn_aka" class="form-label">Tahun akademik</label>
            <x-yayasan.select id="thn_aka" name="thn_aka" required>
                <option value="">Pilih tahun akademik</option>
                @foreach ($tahunAkademik as $item)
                    <option value="{{ $item->thn_aka }}" @selected(old('thn_aka') === $item->thn_aka)>{{ $item->thn_aka }}</option>
                @endforeach
            </x-yayasan.select>
        </div>
        <div class="sm:col-span-2">
            <label for="tagihan_urut" class="form-label">Nama tagihan</label>
            <x-yayasan.select id="tagihan_urut" name="tagihan_urut" required>
                <option value="">Pilih nama tagihan</option>
                @foreach ($tagihans as $tagihan)
                    <option
                        value="{{ $tagihan->urut }}"
                        data-code01="{{ $tagihan->CODE01 }}"
                        @selected((string) old('tagihan_urut') === (string) $tagihan->urut)
                    >
                        {{ $tagihan->tagihan }} ({{ $tagihan->kode }})
                    </option>
                @endforeach
            </x-yayasan.select>
        </div>
        <div class="sm:col-span-2">
            <label for="file" class="form-label">File Excel (.xlsx)</label>
            <input id="file" name="file" type="file" accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required class="form-input">
        </div>
        <div class="sm:col-span-2 pt-1">
            <button type="submit" class="btn-primary">Upload &amp; Preview</button>
        </div>
    </form>
</article>

@push('scripts')
<script>
(() => {
    const school = document.getElementById('CODE01');
    const tagihan = document.getElementById('tagihan_urut');

    if (!school || !tagihan) {
        return;
    }

    const filterTagihan = () => {
        const code = school.value;
        Array.from(tagihan.options).forEach((option) => {
            if (option.value === '') {
                option.hidden = false;
                return;
            }

            const match = !code || option.dataset.code01 === code;
            option.hidden = !match;

            if (!match && option.selected) {
                tagihan.value = '';
            }
        });
    };

    school.addEventListener('change', filterTagihan);
    filterTagihan();
})();
</script>
@endpush
@endsection
