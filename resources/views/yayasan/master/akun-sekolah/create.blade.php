@extends('layouts.yayasan')

@section('title', 'Tambah Akun Sekolah')
@section('meta_description', 'Tambah akun sekolah admfak Yayasan Bina Amal.')

@section('yayasan_content')
<header class="mb-5">
    <h2 class="page-title">Tambah Akun Sekolah</h2>
    <p class="page-subtitle">Akun baru akan disimpan dengan kel admfak. Pilih satu atau lebih sekolah; kode disimpan di unit_id (dipisah koma).</p>
</header>

<article class="panel max-w-xl p-5">
    <form method="POST" action="{{ route('yayasan.master.akun-sekolah.store') }}" class="space-y-4">
        @csrf
        <div>
            <label for="users" class="form-label">Username</label>
            <input id="users" name="users" type="text" value="{{ old('users') }}" maxlength="10" required autofocus class="form-input" placeholder="Contoh: tkit05">
        </div>
        <div>
            <label for="password" class="form-label">Password</label>
            <input id="password" name="password" type="password" required minlength="6" class="form-input" placeholder="Minimal 6 karakter">
        </div>
        <div>
            <label for="password_confirmation" class="form-label">Konfirmasi password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required minlength="6" class="form-input">
        </div>
        <div>
            <p class="form-label">Sekolah</p>
            <div class="max-h-64 space-y-2 overflow-y-auto border border-[#94a3b8] p-3 dark:border-slate-700">
                @forelse ($schools as $school)
                    <label class="flex cursor-pointer items-start gap-3 text-sm text-[#314158] dark:text-slate-200">
                        <input
                            type="checkbox"
                            name="school_codes[]"
                            value="{{ $school->CODE01 }}"
                            class="mt-0.5"
                            @checked(collect(old('school_codes', []))->contains($school->CODE01))
                        >
                        <span>
                            <span class="font-medium">{{ $school->DESC01 }}</span>
                            <span class="ml-1 font-mono text-xs text-[#6b7785]">{{ $school->CODE01 }}</span>
                        </span>
                    </label>
                @empty
                    <p class="text-sm text-[#8b95a5]">Belum ada data sekolah. Tambah dulu di Master Sekolah.</p>
                @endforelse
            </div>
            @error('school_codes')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>
        <div class="flex flex-col-reverse gap-2 pt-1 sm:flex-row">
            <a href="{{ route('yayasan.master.akun-sekolah.index') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">Simpan Akun</button>
        </div>
    </form>
</article>
@endsection
