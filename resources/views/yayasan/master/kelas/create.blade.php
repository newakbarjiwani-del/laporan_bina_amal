@extends('layouts.yayasan')

@section('title', 'Tambah Kelas')
@section('meta_description', 'Tambah data kelas Yayasan Bina Amal.')

@section('yayasan_content')
<header class="mb-5">
    <h2 class="page-title">Tambah Kelas</h2>
    <p class="page-subtitle">
        ID berikutnya: <span class="font-semibold text-neutral-900 dark:text-neutral-100">{{ $nextId }}</span>. Sekolah diambil dari master sekolah.
    </p>
</header>

<article class="panel max-w-xl p-5">
    <form method="POST" action="{{ \App\Support\Portal::route('master.kelas.store') }}" class="space-y-4">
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
            <label for="jenjang" class="form-label">Kelas</label>
            <input id="jenjang" name="jenjang" type="text" value="{{ old('jenjang') }}" maxlength="30" required class="form-input" placeholder="Contoh: KELAS 1">
        </div>
        <div>
            <label for="kelas" class="form-label">Kelompok</label>
            <input id="kelas" name="kelas" type="text" value="{{ old('kelas') }}" maxlength="50" required class="form-input" placeholder="Contoh: ADAM">
        </div>
        <div class="flex flex-col-reverse gap-2 pt-1 sm:flex-row">
            <a href="{{ \App\Support\Portal::route('master.kelas.index') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">Simpan Kelas</button>
        </div>
    </form>
</article>
@endsection
