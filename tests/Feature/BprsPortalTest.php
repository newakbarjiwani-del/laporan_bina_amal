<?php

use App\Models\CyberKey;
use App\Models\Scctcust;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function bprsPortalUser(string $kel = 'bmt'): CyberKey
{
    return CyberKey::query()->create([
        'urut' => ((int) CyberKey::query()->max('urut')) + 1,
        'users' => 'bmtanda',
        'kunci' => 'kltg',
        'fid' => '',
        'ket' => 'BMT ANDA',
        'kel' => $kel,
        'password' => '123',
        'unit_id' => null,
    ]);
}

test('bprs login lands on data siswa for kel bmt and bprs', function () {
    $bmt = bprsPortalUser('bmt');
    expect($bmt->isBprs())->toBeTrue();
    expect($bmt->homeRoute())->toBe('bprs.data-siswa.index');

    $this->post(route('login.store'), [
        'username' => 'bmtanda',
        'password' => '123',
    ])->assertRedirect(route('bprs.data-siswa.index'));

    $bprs = CyberKey::query()->create([
        'urut' => ((int) CyberKey::query()->max('urut')) + 1,
        'users' => 'bprs01',
        'kunci' => 'kltg',
        'fid' => '',
        'ket' => 'BPRS',
        'kel' => 'bprs',
        'password' => '123',
        'unit_id' => null,
    ]);

    expect($bprs->isBprs())->toBeTrue();
    expect($bprs->homeRoute())->toBe('bprs.data-siswa.index');
});

test('bprs can open menu pages', function () {
    $user = bprsPortalUser();

    Scctcust::query()->create([
        'NOCUST' => '142425030',
        'NMCUST' => 'YUSYA AZZIKRA',
        'STCUST' => '1',
        'CODE01' => '14',
        'DESC02' => 'B',
        'DESC03' => 'KELOMPOK A',
        'DESC04' => '2026/2027',
        'GENUS' => 'ORTU YUSYA',
    ]);

    $this->actingAs($user)
        ->get(route('bprs.data-siswa.index'))
        ->assertOk()
        ->assertSee('Data Siswa')
        ->assertSee('YUSYA AZZIKRA')
        ->assertSee('Data Tagihan')
        ->assertSee('Manual Pembayaran')
        ->assertSee('Data Transfer VA')
        ->assertSee('Data Transaksi')
        ->assertSee('Data Rekap Transaksi')
        ->assertSee('Data Pencairan');

    $this->actingAs($user)
        ->get(route('bprs.tagihan-siswa.index'))
        ->assertOk();

    $this->actingAs($user)
        ->get(route('bprs.manual-pembayaran.index'))
        ->assertOk()
        ->assertSee('Loket Input Pembayaran');

    $this->actingAs($user)
        ->get(route('bprs.tagihan-lunas.index'))
        ->assertOk();

    $this->actingAs($user)
        ->get(route('bprs.data-pembayaran.index'))
        ->assertOk();

    $this->actingAs($user)
        ->get(route('bprs.data-transfer-va.index'))
        ->assertOk();

    $this->actingAs($user)
        ->get(route('bprs.saldo-va-spp.index'))
        ->assertOk();

    $this->actingAs($user)
        ->get(route('bprs.saldo-va-saku.index'))
        ->assertOk();

    $this->actingAs($user)
        ->get(route('bprs.cashless.transaksi.index'))
        ->assertOk();

    $this->actingAs($user)
        ->get(route('bprs.cashless.rekap.index'))
        ->assertOk();

    $this->actingAs($user)
        ->get(route('bprs.cashless.pencairan.index'))
        ->assertOk()
        ->assertSee('Data Pencairan');
});

test('bprs cannot open other portals', function () {
    $user = bprsPortalUser();

    $this->actingAs($user)
        ->get(route('yayasan.dashboard'))
        ->assertForbidden();

    $this->actingAs($user)
        ->get(route('kasir.tagihan-siswa.index'))
        ->assertForbidden();

    $this->actingAs($user)
        ->get(route('kantin.tap.index'))
        ->assertForbidden();
});

test('yayasan cannot open bprs portal', function () {
    $yayasan = CyberKey::query()->create([
        'urut' => ((int) CyberKey::query()->max('urut')) + 1,
        'users' => 'yayasan',
        'kunci' => 'kltg',
        'fid' => '',
        'ket' => 'YAYASAN',
        'kel' => 'admyys',
        'password' => null,
        'unit_id' => null,
    ]);

    $this->actingAs($yayasan)
        ->get(route('bprs.data-siswa.index'))
        ->assertForbidden();
});
