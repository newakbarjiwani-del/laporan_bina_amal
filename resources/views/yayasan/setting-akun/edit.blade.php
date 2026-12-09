@extends('layouts.yayasan')

@section('title', 'Setting Akun')
@section('meta_description', 'Ubah password akun login Yayasan Bina Amal.')

@section('yayasan_content')
<header class="page-hero">
    <p class="page-kicker">Master Data / Setting Akun</p>
    <div class="page-hero-row">
        <h2 class="page-title">Setting Akun</h2>
    </div>
    <p class="page-subtitle">Ubah password akun yang sedang digunakan untuk login.</p>
</header>

<article class="panel max-w-xl p-5">
    <form method="POST" action="{{ \App\Support\Portal::route('setting-akun.update') }}" class="space-y-4">
        @csrf
        @method('PUT')

        <div>
            <label for="username" class="form-label">Username</label>
            <input id="username" type="text" value="{{ $account->users }}" readonly class="form-input bg-[#f1f5f9] dark:bg-slate-900">
        </div>

        <div>
            <label for="current_password" class="form-label">Password lama</label>
            <input id="current_password" name="current_password" type="password" required autocomplete="current-password" class="form-input">
        </div>

        <div>
            <label for="password" class="form-label">Password baru</label>
            <input id="password" name="password" type="password" required minlength="6" autocomplete="new-password" class="form-input" placeholder="Minimal 6 karakter">
        </div>

        <div>
            <label for="password_confirmation" class="form-label">Konfirmasi password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required minlength="6" autocomplete="new-password" class="form-input">
        </div>

        <div class="flex flex-col-reverse gap-2 pt-1 sm:flex-row">
            <a href="{{ route(\App\Support\Portal::dashboardRoute()) }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">Simpan Password</button>
        </div>
    </form>
</article>
@endsection
