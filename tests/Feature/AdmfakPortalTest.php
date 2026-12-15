<?php

use App\Models\CyberKey;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function admfakPortalUser(): CyberKey
{
    return CyberKey::query()->create([
        'urut' => ((int) CyberKey::query()->max('urut')) + 1,
        'users' => 'sekolah01',
        'kunci' => 'kltg',
        'fid' => '14',
        'ket' => 'ADMIN SEKOLAH',
        'kel' => 'admfak',
        'password' => null,
        'unit_id' => '14',
    ]);
}

function admfakYayasanUser(): CyberKey
{
    return CyberKey::query()->create([
        'urut' => ((int) CyberKey::query()->max('urut')) + 1,
        'users' => 'yayasan',
        'kunci' => 'kltg',
        'fid' => '',
        'ket' => 'YAYASAN',
        'kel' => 'admyys',
        'password' => null,
        'unit_id' => null,
    ]);
}

test('admfak login lands on admfak dashboard with school menu', function () {
    $user = admfakPortalUser();

    $this->actingAs($user)
        ->get(route('admfak.dashboard'))
        ->assertOk()
        ->assertSee('Ringkasan Sekolah')
        ->assertSee('Laporan')
        ->assertSee('Periode Pembayaran')
        ->assertSee('Master Data')
        ->assertSee('Setting Akun')
        ->assertSee('Master Kelas')
        ->assertSee('Master Tagihan')
        ->assertSee('Expor Impor Data')
        ->assertSee('Data Siswa')
        ->assertSee('Pindah Kelas')
        ->assertSee('Update WA Walsan')
        ->assertSee('Keuangan')
        ->assertSee('Tagihan Siswa')
        ->assertSee('Buat Tagihan Excel')
        ->assertSee('Manual Pembayaran')
        ->assertSee('Cek Tagihan & Pembayaran')
        ->assertSee('Data Tagihan Lunas')
        ->assertSee('Data Pembayaran')
        ->assertSee('Data Transfer VA')
        ->assertSee('Saldo VA SPP DLL')
        ->assertSee('Saldo VA Saku')
        ->assertSee('Cashless Saku Kartu')
        ->assertSee('Setting Batasan')
        ->assertSee('Setting Kartu')
        ->assertSee('Blokir Kartu')
        ->assertSee('Data Transaksi')
        ->assertDontSee('Master Sekolah')
        ->assertDontSee('Kelola ID Kantin')
        ->assertDontSee('Data Rekap Transaksi');
});

test('admfak can open enabled menu pages and cannot open yayasan-only pages', function () {
    $user = admfakPortalUser();

    $this->actingAs($user)
        ->get(route('admfak.tagihan-siswa.index'))
        ->assertOk();

    $this->actingAs($user)
        ->get(route('admfak.buat-tagihan-excel.index'))
        ->assertOk();

    $this->actingAs($user)
        ->get(route('admfak.cashless.setting-batasan.index'))
        ->assertOk();

    $this->actingAs($user)
        ->get(route('admfak.pindah-kelas.index'))
        ->assertOk();

    $this->actingAs($user)
        ->get(route('admfak.update-wa-walsan.index'))
        ->assertOk();

    $this->actingAs($user)
        ->get(route('admfak.manual-pembayaran.index'))
        ->assertOk();

    $this->actingAs($user)
        ->get(route('admfak.cek-tagihan-pembayaran.index'))
        ->assertOk();

    $this->actingAs($user)
        ->get(route('admfak.cashless.setting-kartu.index'))
        ->assertOk();

    $this->actingAs($user)
        ->get(route('admfak.cashless.blokir-kartu.index'))
        ->assertOk();

    $this->actingAs($user)
        ->get(route('yayasan.dashboard'))
        ->assertForbidden();

    $this->actingAs($user)
        ->get(route('yayasan.master.sekolah.index'))
        ->assertForbidden();
});

test('yayasan cannot open admfak portal', function () {
    $this->actingAs(admfakYayasanUser())
        ->get(route('admfak.dashboard'))
        ->assertForbidden();
});

test('admfak home route points to admfak dashboard', function () {
    expect(admfakPortalUser()->homeRoute())->toBe('admfak.dashboard');
});
