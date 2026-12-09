@extends('layouts.yayasan')

@section('title', 'Tambah Tahun Akademik')
@section('meta_description', 'Tambah tahun akademik Yayasan Bina Amal.')

@section('yayasan_content')
<header class="mb-5">
    <h2 class="page-title">Tambah Tahun Akademik</h2>
    <p class="page-subtitle">
        Urut berikutnya: <span class="font-semibold text-neutral-900 dark:text-neutral-100">{{ $nextUrut }}</span>. Maksimal 18 karakter.
    </p>
</header>

<article class="panel max-w-xl p-5">
    <form method="POST" action="{{ route('yayasan.master.tahun-akademik.store') }}" class="space-y-4">
        @csrf
        <div>
            <label for="thn_aka" class="form-label">Tahun Akademik</label>
            <input id="thn_aka" name="thn_aka" type="text" value="{{ old('thn_aka') }}" maxlength="18" required autofocus class="form-input" placeholder="Contoh: 2027/2028 - GANJIL">
        </div>
        <div class="flex flex-col-reverse gap-2 pt-1 sm:flex-row">
            <a href="{{ route('yayasan.master.tahun-akademik.index') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">Simpan Tahun</button>
        </div>
    </form>
</article>
@endsection
