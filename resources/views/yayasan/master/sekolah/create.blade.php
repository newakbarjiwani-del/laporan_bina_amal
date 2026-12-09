@extends('layouts.yayasan')

@section('title', 'Tambah Sekolah')
@section('meta_description', 'Tambah data sekolah Yayasan Bina Amal.')

@section('yayasan_content')
<header class="mb-5">
    <h2 class="page-title">Tambah Sekolah</h2>
    <p class="page-subtitle">
        ID berikutnya: <span class="font-semibold text-neutral-900 dark:text-neutral-100">{{ $nextId }}</span>. Kode unit harus unik.
    </p>
</header>

<article class="panel max-w-xl p-5">
    <form method="POST" action="{{ route('yayasan.master.sekolah.store') }}" class="space-y-4">
        @csrf
        <div>
            <label for="DESC01" class="form-label">Nama sekolah</label>
            <input id="DESC01" name="DESC01" type="text" value="{{ old('DESC01') }}" maxlength="50" required autofocus class="form-input" placeholder="Contoh: SDIT BINA AMAL 05">
        </div>
        <div>
            <label for="CODE01" class="form-label">Kode unit</label>
            <input id="CODE01" name="CODE01" type="text" value="{{ old('CODE01') }}" maxlength="3" required class="form-input" placeholder="Contoh: 25">
            <p class="mt-1 text-xs text-neutral-500">Maksimal 3 karakter, harus unik.</p>
        </div>
        <div>
            <label for="Rek" class="form-label">Rekening</label>
            <input id="Rek" name="Rek" type="text" value="{{ old('Rek') }}" maxlength="50" class="form-input" placeholder="Opsional">
        </div>
        <div class="flex flex-col-reverse gap-2 pt-1 sm:flex-row">
            <a href="{{ route('yayasan.master.sekolah.index') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">Simpan Sekolah</button>
        </div>
    </form>
</article>
@endsection
