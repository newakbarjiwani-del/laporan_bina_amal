<?php

use App\Models\CyberKey;
use App\Models\MstSekolah;
use App\Models\Scctcust;
use App\Models\SccttranCashless;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function kantinPortalUser(string $users = 'kantintpa', string $code = '13'): CyberKey
{
    MstSekolah::query()->firstOrCreate(
        ['CODE01' => $code],
        [
            'id' => ((int) MstSekolah::query()->max('id')) + 1,
            'DESC01' => 'UNIT '.$code,
        ]
    );

    return CyberKey::query()->create([
        'urut' => ((int) CyberKey::query()->max('urut')) + 1,
        'users' => $users,
        'kunci' => 'kltg',
        'fid' => $code,
        'ket' => 'Kantin TPA',
        'kel' => 'kantin',
        'password' => '123',
        'unit_id' => $code,
    ]);
}

test('kantin login lands on tap belanja', function () {
    $user = kantinPortalUser();

    expect($user->homeRoute())->toBe('kantin.tap.index');

    $this->post(route('login.store'), [
        'username' => 'kantintpa',
        'password' => '123',
    ])->assertRedirect(route('kantin.tap.index'));
});

test('kantin can open portal pages', function () {
    $user = kantinPortalUser();

    $this->actingAs($user)
        ->get(route('kantin.tap.index'))
        ->assertOk()
        ->assertSee('TAP Belanja')
        ->assertSee('Pengeluaran Transaksi Kantin');

    $this->actingAs($user)
        ->get(route('kantin.setting-akun.edit'))
        ->assertOk()
        ->assertSee('User Akses')
        ->assertSee('kantintpa');

    $this->actingAs($user)
        ->get(route('kantin.transaksi.index'))
        ->assertOk()
        ->assertSee('Data Transaksi')
        ->assertSee('kantintpa');
});

test('kantin can change password without current password', function () {
    $user = kantinPortalUser();

    $this->actingAs($user)
        ->put(route('kantin.setting-akun.update'), [
            'password' => 'baru123',
            'password_confirmation' => 'baru123',
        ])
        ->assertRedirect(route('kantin.setting-akun.edit'))
        ->assertSessionHas('status');

    expect($user->fresh()->passwordMatches('baru123'))->toBeTrue();
});

test('kantin transaksi only shows own merchant rows', function () {
    $user = kantinPortalUser();

    $siswa = Scctcust::query()->create([
        'NOCUST' => '131234570',
        'NMCUST' => 'GARIN',
        'STCUST' => '1',
        'CODE01' => '13',
        'DESC02' => 'A',
        'DESC03' => 'MUHAMMAD',
    ]);

    SccttranCashless::query()->create([
        'urut' => 2101,
        'CUSTID' => $siswa->CUSTID,
        'METODE' => 'TAP',
        'TRXDATE' => '2026-12-06 10:00:00',
        'DEBET' => 5000,
        'KREDIT' => 0,
        'MERCHANT' => 'kantintpa',
        'REFFBANK' => '13',
    ]);

    SccttranCashless::query()->create([
        'urut' => 2102,
        'CUSTID' => $siswa->CUSTID,
        'METODE' => 'TAP',
        'TRXDATE' => '2026-12-06 11:00:00',
        'DEBET' => 7000,
        'KREDIT' => 0,
        'MERCHANT' => 'kantinsd1',
        'REFFBANK' => '13',
    ]);

    $this->actingAs($user)
        ->get(route('kantin.transaksi.index'))
        ->assertOk()
        ->assertSee('GARIN')
        ->assertSee('5.000')
        ->assertDontSee('7.000');
});

test('yayasan and admfak cannot open kantin portal', function () {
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

    $admfak = CyberKey::query()->create([
        'urut' => ((int) CyberKey::query()->max('urut')) + 1,
        'users' => 'kbit',
        'kunci' => 'kltg',
        'fid' => '13',
        'ket' => 'kbit',
        'kel' => 'admfak',
        'password' => null,
        'unit_id' => '13',
    ]);

    $this->actingAs($yayasan)
        ->get(route('kantin.tap.index'))
        ->assertForbidden();

    $this->actingAs($admfak)
        ->get(route('kantin.transaksi.index'))
        ->assertForbidden();
});
