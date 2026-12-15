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
        <div class="login-brand__mesh" aria-hidden="true"></div>
        <div class="login-brand__waves" aria-hidden="true">
            <svg viewBox="0 0 800 420" preserveAspectRatio="none">
                <path d="M-40 220 C140 120 250 300 420 190 C590 90 700 250 860 140 L860 440 L-40 440 Z" fill="rgba(15,110,86,0.38)"/>
                <path d="M-40 280 C160 190 280 340 470 250 C650 170 740 290 860 210 L860 440 L-40 440 Z" fill="rgba(20,150,122,0.2)"/>
                <path d="M-40 340 C180 280 320 390 520 320 C700 260 780 360 860 300 L860 440 L-40 440 Z" fill="rgba(8,18,28,0.28)"/>
            </svg>
        </div>

        <div class="login-brand__top">
            <div class="login-lockup">
                <div class="login-logo-mark">
                    <img src="{{ asset('logo.png') }}" alt="Logo Bina Amal" width="48" height="48">
                </div>
                <div>
                    <p class="login-lockup__kicker">Yayasan</p>
                    <p class="login-lockup__name">Bina Amal</p>
                </div>
            </div>
            <button type="button" data-theme-toggle class="login-theme-btn" aria-label="Ubah mode tampilan">
                <span class="login-theme-btn__icon" aria-hidden="true"></span>
                <span data-theme-label>Terang</span>
            </button>
        </div>

        <div class="login-brand__copy">
            <p class="login-brand__eyebrow">Portal operasional</p>
            <h1 class="login-brand__title">Satu pintu masuk untuk seluruh unit.</h1>
            <p class="login-brand__lead">Laporan, keuangan, dan cashless tersusun sesuai wewenang akun yayasan, sekolah, kasir, kantin, dan BPRS.</p>
        </div>

        <ul class="login-brand__facts">
            <li>
                <span>01</span>
                Laporan unit
            </li>
            <li>
                <span>02</span>
                Keuangan siswa
            </li>
            <li>
                <span>03</span>
                Cashless saku
            </li>
        </ul>
    </aside>

    <section class="login-panel">
        <div class="login-card">
            <div class="login-mobile-brand lg:hidden">
                <div class="flex min-w-0 items-center gap-3">
                    <img src="{{ asset('logo.png') }}" alt="Logo Bina Amal" width="40" height="40">
                    <div>
                        <p class="font-semibold text-[#1c1917] dark:text-[#f5f4f1]">Bina Amal</p>
                        <p class="text-xs text-[#78716c] dark:text-[#a8a29e]">Portal Sistem</p>
                    </div>
                </div>
                <button type="button" data-theme-toggle class="login-theme-btn login-theme-btn--panel" aria-label="Ubah mode tampilan">
                    <span class="login-theme-btn__icon" aria-hidden="true"></span>
                    <span data-theme-label>Terang</span>
                </button>
            </div>

            <div class="login-card__head">
                <p class="login-panel__kicker">Akses akun</p>
                <h2 class="login-panel__title">Login Bina Amal</h2>
                <p class="login-panel__subtitle">Masukkan username akun sistem untuk melanjutkan.</p>
            </div>

            <form method="POST" action="{{ route('login.store') }}" class="login-form">
                @csrf
                <div>
                    <label for="username" class="form-label">Username</label>
                    <div class="login-field">
                        <span class="login-field__icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none">
                                <circle cx="12" cy="8" r="3.2" stroke="currentColor" stroke-width="1.6"/>
                                <path d="M5.5 18.2c1.4-2.6 3.7-3.9 6.5-3.9s5.1 1.3 6.5 3.9" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
                            </svg>
                        </span>
                        <input
                            id="username"
                            name="username"
                            type="text"
                            value="{{ old('username') }}"
                            maxlength="10"
                            required
                            autofocus
                            autocomplete="username"
                            class="login-input form-input pl-10"
                            placeholder="Contoh: yayasan"
                        >
                    </div>
                </div>
                <div>
                    <label for="password" class="form-label">Password</label>
                    <div class="login-field">
                        <span class="login-field__icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none">
                                <rect x="5.5" y="10.5" width="13" height="8.5" rx="1.5" stroke="currentColor" stroke-width="1.6"/>
                                <path d="M8.2 10.5V8.4a3.8 3.8 0 0 1 7.6 0v2.1" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
                            </svg>
                        </span>
                        <input
                            id="password"
                            name="password"
                            type="password"
                            autocomplete="current-password"
                            class="login-input form-input pl-10 pr-24"
                            placeholder="Kosongkan jika tidak wajib"
                        >
                        <button type="button" class="login-field__toggle" data-password-toggle aria-controls="password" aria-pressed="false">
                            Tampilkan
                        </button>
                    </div>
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
