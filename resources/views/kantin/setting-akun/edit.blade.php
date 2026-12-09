@extends('layouts.yayasan')

@section('title', 'Setting Akun')
@section('meta_description', 'Ganti password akun kantin.')

@section('yayasan_content')
<header class="page-hero">
    <p class="page-kicker">Kantin / Setting Akun</p>
    <div class="page-hero-row">
        <h2 class="page-title">User Akses</h2>
    </div>
    <p class="page-subtitle">Ganti password akun kantin yang sedang login.</p>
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

<article class="panel max-w-xl overflow-hidden">
    <form method="POST" action="{{ route('kantin.setting-akun.update') }}" class="space-y-0">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-[9rem_minmax(0,1fr)] border-b soft-divider">
            <div class="bg-[#0f766e] px-3 py-3 text-sm font-semibold text-white">User Exist</div>
            <div class="px-3 py-2">
                <input type="text" value="{{ $account->users }}" readonly class="form-input border-0 bg-transparent shadow-none focus:ring-0">
            </div>
        </div>
        <div class="grid grid-cols-[9rem_minmax(0,1fr)] border-b soft-divider">
            <div class="bg-[#0f766e] px-3 py-3 text-sm font-semibold text-white">Password Baru</div>
            <div class="px-3 py-2">
                <input id="password" name="password" type="password" required minlength="3" autocomplete="new-password" class="form-input border-0 bg-transparent shadow-none focus:ring-0">
            </div>
        </div>
        <div class="grid grid-cols-[9rem_minmax(0,1fr)] border-b soft-divider">
            <div class="bg-[#0f766e] px-3 py-3 text-sm font-semibold text-white">Konfirm Password</div>
            <div class="px-3 py-2">
                <input id="password_confirmation" name="password_confirmation" type="password" required minlength="3" autocomplete="new-password" class="form-input border-0 bg-transparent shadow-none focus:ring-0">
            </div>
        </div>

        <div class="flex justify-end px-4 py-3">
            <button type="submit" class="btn-primary px-5 py-2 text-sm">Ganti</button>
        </div>
    </form>
</article>
@endsection
