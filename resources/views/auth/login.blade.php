@extends('layouts.app')

@section('title', 'Login')
@section('meta_description', 'Login sistem Yayasan Bina Amal.')
@section('body_class', 'login-body min-h-screen')

@php
    $turnstile = app(\App\Services\CloudflareTurnstile::class);
@endphp

@section('content')
<div class="login-shell">
    <aside class="login-brand" aria-label="Branding Yayasan Bina Amal">
        <div class="login-brand__glow" aria-hidden="true"></div>
        <div class="login-brand__waves" aria-hidden="true">
            <svg viewBox="0 0 800 520" preserveAspectRatio="none">
                <path d="M-40 280 C120 160 220 360 380 240 C540 120 640 320 860 180 L860 540 L-40 540 Z" fill="rgba(15,110,86,0.42)"/>
                <path d="M-40 340 C140 230 250 400 420 300 C590 200 700 370 860 260 L860 540 L-40 540 Z" fill="rgba(20,150,122,0.22)"/>
                <path d="M-40 400 C160 320 280 450 460 370 C640 290 740 430 860 340 L860 540 L-40 540 Z" fill="rgba(15,23,42,0.35)"/>
            </svg>
        </div>

        <div class="login-brand__top">
            <div class="login-logo-mark">
                <img src="{{ asset('logo.png') }}" alt="Logo Bina Amal" width="56" height="56">
            </div>
            <button type="button" data-theme-toggle class="login-theme-btn" aria-label="Ubah mode tampilan">
                <span data-theme-label>Terang</span>
            </button>
        </div>

        <div class="login-brand__copy">
            <p class="login-brand__eyebrow">Yayasan</p>
            <h1 class="login-brand__title">Bina Amal</h1>
            <p class="login-brand__lead">Portal operasional yayasan dan laporan unit — satu pintu masuk sesuai wewenang akun Anda.</p>
        </div>

        <p class="login-brand__foot">Mode gelap &amp; terang tersedia</p>
    </aside>

    <section class="login-panel">
        <div class="login-panel__inner">
            <div class="login-mobile-brand lg:hidden">
                <div class="flex min-w-0 items-center gap-3">
                    <img src="{{ asset('logo.png') }}" alt="Logo Bina Amal" width="40" height="40">
                    <div>
                        <p class="font-semibold text-[#1c1917] dark:text-[#f5f4f1]">Bina Amal</p>
                        <p class="text-xs text-[#78716c] dark:text-[#a8a29e]">Portal Sistem</p>
                    </div>
                </div>
                <button type="button" data-theme-toggle class="btn-secondary px-3 py-1.5 text-xs" aria-label="Ubah mode tampilan">
                    <span data-theme-label>Terang</span>
                </button>
            </div>

            <p class="login-panel__kicker">Akses akun</p>
            <h2 class="login-panel__title">Login Bina Amal</h2>
            <p class="login-panel__subtitle">Masukkan username akun sistem untuk melanjutkan.</p>

            <form method="POST" action="{{ route('login.store') }}" class="login-form">
                @csrf
                <div>
                    <label for="username" class="form-label">Username</label>
                    <input
                        id="username"
                        name="username"
                        type="text"
                        value="{{ old('username') }}"
                        maxlength="10"
                        required
                        autofocus
                        autocomplete="username"
                        class="login-input form-input"
                        placeholder="Contoh: yayasan"
                    >
                </div>
                <div>
                    <label for="password" class="form-label">Password</label>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        autocomplete="current-password"
                        class="login-input form-input"
                        placeholder="Kosongkan jika tidak wajib"
                    >
                </div>
                @if ($turnstile->enabled())
                    <div class="cf-turnstile" data-sitekey="{{ $turnstile->siteKey() }}" data-theme="auto"></div>
                @endif
                <button type="submit" class="btn-primary login-submit">Masuk</button>
            </form>
        </div>
    </section>
</div>

@if ($turnstile->enabled())
    @push('scripts')
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @endpush
@endif
@endsection
