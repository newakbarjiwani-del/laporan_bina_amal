@extends('layouts.yayasan')

@section('title', 'Tambah Tagihan')
@section('meta_description', 'Tambah data tagihan Yayasan Bina Amal.')

@section('yayasan_content')
<header class="mb-5">
    <h2 class="page-title">Tambah Tagihan</h2>
    <p class="page-subtitle">
        Urut berikutnya: <span class="font-semibold text-neutral-900 dark:text-neutral-100">{{ $nextUrut }}</span>. Sekolah diambil dari master sekolah.
    </p>
</header>

<article class="panel max-w-xl p-5">
    <form method="POST" action="{{ \App\Support\Portal::route('master.tagihan.store') }}" class="space-y-4">
        @csrf
        <div>
            <label for="CODE01" class="form-label">Sekolah</label>
            <x-yayasan.select id="CODE01" name="CODE01" required autofocus>
                <option value="">Pilih sekolah</option>
                @foreach ($schools as $school)
                    <option value="{{ $school->CODE01 }}" @selected(old('CODE01') === $school->CODE01)>
                        {{ $school->DESC01 }} ({{ $school->CODE01 }})
                    </option>
                @endforeach
            </x-yayasan.select>
        </div>
        <div>
            <label for="tagihan" class="form-label">Nama tagihan</label>
            <input id="tagihan" name="tagihan" type="text" value="{{ old('tagihan') }}" maxlength="30" required class="form-input" placeholder="Contoh: BPI">
        </div>
        <div>
            <label for="kode" class="form-label">Kode</label>
            <input id="kode" name="kode" type="text" value="{{ old('kode') }}" maxlength="5" required class="form-input" placeholder="Contoh: BPI01">
        </div>
        <div>
            <label for="isINSTALLMENT" class="form-label">Status cicil</label>
            <x-yayasan.select id="isINSTALLMENT" name="isINSTALLMENT" required>
                <option value="1" @selected(old('isINSTALLMENT', '1') === '1')>Cicil</option>
                <option value="0" @selected(old('isINSTALLMENT') === '0')>Non-cicil</option>
            </x-yayasan.select>
        </div>
        <div>
            <label for="Priority" class="form-label">Prioritas</label>
            <input id="Priority" name="Priority" type="number" min="0" value="{{ old('Priority', 1) }}" required class="form-input" placeholder="1">
        </div>
        <div class="flex flex-col-reverse gap-2 pt-1 sm:flex-row">
            <a href="{{ \App\Support\Portal::route('master.tagihan.index') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">Simpan Tagihan</button>
        </div>
    </form>
</article>
@endsection
