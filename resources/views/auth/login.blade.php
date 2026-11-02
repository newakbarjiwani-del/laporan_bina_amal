@extends('layouts.app')

@section('title', 'Login')
@section('meta_description', 'Login sistem laporan Yayasan Bina Amal.')
@section('body_class', 'min-h-screen bg-mesh')

@php
    $turnstile = app(\App\Services\CloudflareTurnstile::class);
@endphp

@section('content')
<div class="relative min-h-screen overflow-hidden">
    <div class="pointer-events-none absolute inset-0 bg-grid-fade opacity-60"></div>
    <div class="pointer-events-none absolute -left-20 top-16 h-80 w-80 bg-leaf-bright/20 blur-3xl animate-float"></div>
    <div class="pointer-events-none absolute -right-24 bottom-0 h-96 w-96 bg-forest/50 blur-3xl"></div>

    <div class="relative mx-auto flex min-h-screen max-w-6xl items-center px-6 py-12 lg:px-10">
        <div class="grid w-full items-stretch gap-0 overflow-hidden border border-white/15 bg-white/95 shadow-[0_40px_100px_-40px_rgba(10,20,60,0.7)] lg:grid-cols-[1.05fr_0.95fr]">
            <aside class="relative hidden overflow-hidden bg-forest-deep px-10 py-12 text-white lg:flex lg:flex-col lg:justify-between">
                <div class="pointer-events-none absolute inset-0 bg-grid-fade opacity-40"></div>
                <div class="pointer-events-none absolute -right-10 top-10 h-48 w-48 bg-leaf-bright/25 blur-3xl"></div>

                <div class="relative">
                    <img src="{{ asset('logo.png') }}" alt="Logo Bina Amal" class="h-20 w-auto object-contain" width="80" height="100">
                    <p class="mt-8 font-display text-xs font-semibold tracking-[0.28em] text-sun-soft uppercase">Yayasan Bina Amal</p>
                    <h1 class="font-display mt-4 max-w-sm text-4xl font-bold leading-tight tracking-tight">
                        Sistem Laporan Pembayaran
                    </h1>
                    <p class="mt-4 max-w-sm text-sm leading-relaxed text-white/70">
                        Pantau transaksi invoice per unit, kelas, dan siswa dalam satu ruang kerja yang rapi dan aman.
                    </p>
                </div>

                <dl class="relative mt-12 grid grid-cols-2 gap-6 border-t border-white/15 pt-8">
                    <div>
                        <dt class="text-[11px] tracking-[0.16em] text-white/45 uppercase">Keamanan</dt>
                        <dd class="mt-2 font-display text-lg font-semibold">Cloudflare Turnstile</dd>
                    </div>
                    <div>
                        <dt class="text-[11px] tracking-[0.16em] text-white/45 uppercase">Akses</dt>
                        <dd class="mt-2 font-display text-lg font-semibold">Per Unit Sekolah</dd>
                    </div>
                </dl>
            </aside>

            <section class="relative flex flex-col justify-center bg-white px-6 py-10 sm:px-10 lg:px-12">
                <div class="mb-8 flex items-center gap-3 lg:hidden">
                    <img src="{{ asset('logo.png') }}" alt="Logo Bina Amal" class="h-14 w-auto object-contain" width="56" height="70">
                    <div>
                        <p class="font-display text-xs font-semibold tracking-[0.2em] text-leaf uppercase">Bina Amal</p>
                        <p class="text-sm text-ink-soft">Laporan Pembayaran</p>
                    </div>
                </div>

                <h2 class="font-display text-2xl font-bold tracking-tight text-forest-deep sm:text-3xl">Login Bina Amal</h2>
                <p class="mt-2 text-sm text-ink-soft">Masuk dengan akun sistem untuk membuka laporan.</p>

                @if ($errors->any())
                    <div class="mt-6 border border-coral/30 bg-coral/10 px-4 py-3 text-sm text-coral" role="alert">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('login.store') }}" class="mt-8 space-y-5">
                    @csrf

                    <div>
                        <label for="username" class="mb-2 block text-sm font-medium text-forest">Username</label>
                        <input
                            id="username"
                            name="username"
                            type="text"
                            value="{{ old('username') }}"
                            maxlength="10"
                            required
                            autofocus
                            autocomplete="username"
                            class="login-input w-full border border-mist bg-fog px-4 py-3 text-forest-deep outline-none transition placeholder:text-ink-soft/70 focus:border-leaf focus:ring-2 focus:ring-leaf/20"
                            placeholder="Username"
                        >
                    </div>

                    <div>
                        <div class="mb-2 flex items-center justify-between gap-3">
                            <label for="password" class="block text-sm font-medium text-forest">Password</label>
                            <span class="text-xs text-ink-soft">Opsional jika belum di-set</span>
                        </div>
                        <input
                            id="password"
                            name="password"
                            type="password"
                            autocomplete="current-password"
                            class="login-input w-full border border-mist bg-fog px-4 py-3 text-forest-deep outline-none transition placeholder:text-ink-soft/70 focus:border-leaf focus:ring-2 focus:ring-leaf/20"
                            placeholder="Password"
                        >
                    </div>

                    @if ($turnstile->enabled())
                        <div>
                            <div
                                class="cf-turnstile"
                                data-sitekey="{{ $turnstile->siteKey() }}"
                                data-theme="light"
                                data-size="flexible"
                            ></div>
                            @error('cf-turnstile-response')
                                <p class="mt-2 text-sm text-coral">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif

                    <button
                        type="submit"
                        class="group flex w-full items-center justify-center gap-2 bg-forest px-4 py-3.5 font-semibold text-white transition hover:bg-forest-deep focus:outline-none focus:ring-2 focus:ring-leaf/30"
                    >
                        Masuk
                        <svg class="h-4 w-4 transition group-hover:translate-x-0.5" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                            <path d="M3 8h10M9 4l4 4-4 4" stroke="currentColor" stroke-width="1.8" stroke-linecap="square" stroke-linejoin="miter"/>
                        </svg>
                    </button>
                </form>

                <p class="mt-8 text-center text-xs text-ink-soft">
                    Dilindungi Cloudflare Turnstile · Yayasan Bina Amal Semarang
                </p>
            </section>
        </div>
    </div>
</div>

@if ($turnstile->enabled())
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
@endif
@endsection
