<?php

use App\Models\CyberKey;
use App\Models\MstSekolah;
use App\Models\Scctcust;
use App\Models\SccttranCashless;
use App\Models\SmBatasan;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function cashlessYayasanUser(): CyberKey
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

function cashlessUnitUser(): CyberKey
{
    return CyberKey::query()->create([
        'urut' => ((int) CyberKey::query()->max('urut')) + 1,
        'users' => 'unit01',
        'kunci' => 'kltg',
        'fid' => '',
        'ket' => 'UNIT',
        'kel' => 'admfak',
        'password' => null,
        'unit_id' => '12',
    ]);
}

function cashlessSchool(string $code = '14', string $name = 'TKIT BINA AMAL'): MstSekolah
{
    return MstSekolah::query()->create([
        'id' => ((int) MstSekolah::query()->max('id')) + 1,
        'CODE01' => $code,
        'DESC01' => $name,
        'Rek' => '',
    ]);
}

test('yayasan can view and save setting batasan', function () {
    cashlessSchool('14', 'TKIT BINA AMAL');

    $user = cashlessYayasanUser();

    $this->actingAs($user)
        ->get(route('yayasan.cashless.setting-batasan.index'))
        ->assertOk()
        ->assertSee('SETTING BATAS NOMINAL TRANSAKSI')
        ->assertSee('Batasan akan diberlakukan secara harian');

    $this->actingAs($user)
        ->post(route('yayasan.cashless.setting-batasan.store'), [
            'batas_belanja_hari' => 25000,
            'CODE01' => '14',
        ])
        ->assertRedirect();

    expect(SmBatasan::query()->where('CODE01', '14')->value('batas_belanja_hari'))->toBe(25000);

    $this->actingAs($user)
        ->get(route('yayasan.cashless.setting-batasan.index', ['unit' => '14']))
        ->assertOk()
        ->assertSee('25.000')
        ->assertSee('14');
});

test('yayasan can manage kantin accounts and reset password', function () {
    cashlessSchool('16', 'SDIT BINA AMAL');

    $user = cashlessYayasanUser();

    $this->actingAs($user)
        ->post(route('yayasan.cashless.kelola-kantin.store'), [
            'nama_kantin' => 'Kantin SD 1',
            'CODE01' => '16',
        ])
        ->assertRedirect(route('yayasan.cashless.kelola-kantin.index'));

    $account = CyberKey::query()->kantin()->where('ket', 'Kantin SD 1')->first();
    expect($account)->not->toBeNull();
    expect($account->unit_id)->toBe('16');
    expect($account->passwordMatches('123'))->toBeTrue();

    $this->actingAs($user)
        ->get(route('yayasan.cashless.kelola-kantin.index'))
        ->assertOk()
        ->assertSee('Kantin SD 1')
        ->assertSee($account->users);

    $account->forceFill(['password' => 'ubahdulu'])->save();

    $this->actingAs($user)
        ->post(route('yayasan.cashless.kelola-kantin.reset-password'), [
            'urut' => $account->urut,
        ])
        ->assertRedirect(route('yayasan.cashless.kelola-kantin.index'));

    expect($account->fresh()->passwordMatches('123'))->toBeTrue();
});

test('yayasan can view cashless transaksi and rekap', function () {
    $siswa = Scctcust::query()->create([
        'NOCUST' => '161526001',
        'NMCUST' => 'ANAK CASHLESS',
        'STCUST' => '1',
        'CODE01' => '16',
        'DESC02' => '1',
        'DESC03' => 'ADAM',
    ]);

    SccttranCashless::query()->create([
        'urut' => 1101,
        'CUSTID' => $siswa->CUSTID,
        'METODE' => 'FROM SALDO_CLP',
        'TRXDATE' => '2026-10-21 10:00:00',
        'NOREFF' => 'CL001',
        'DEBET' => 3500,
        'KREDIT' => 0,
        'MERCHANT' => 'kantinsd1',
        'REFFBANK' => '16',
    ]);

    SccttranCashless::query()->create([
        'urut' => 1102,
        'CUSTID' => $siswa->CUSTID,
        'METODE' => 'FROM SALDO_CLP',
        'TRXDATE' => '2026-10-21 11:00:00',
        'NOREFF' => 'CL002',
        'DEBET' => 1500,
        'KREDIT' => 0,
        'MERCHANT' => 'kantinsd1',
        'REFFBANK' => '16',
    ]);

    $user = cashlessYayasanUser();

    $this->actingAs($user)
        ->get(route('yayasan.cashless.transaksi.index'))
        ->assertOk()
        ->assertSee('ANAK CASHLESS')
        ->assertSee('kantinsd1')
        ->assertSee('3.500');

    $this->actingAs($user)
        ->get(route('yayasan.cashless.rekap.index', [
            'dari_tanggal' => '2026-10-21',
            'sampai_tanggal' => '2026-10-21',
        ]))
        ->assertOk()
        ->assertSee('kantinsd1')
        ->assertSee('5.000')
        ->assertSee('16');
});

test('non yayasan cannot access cashless pages', function () {
    $user = cashlessUnitUser();

    $this->actingAs($user)
        ->get(route('yayasan.cashless.setting-batasan.index'))
        ->assertForbidden();

    $this->actingAs($user)
        ->get(route('yayasan.cashless.kelola-kantin.index'))
        ->assertForbidden();

    $this->actingAs($user)
        ->get(route('yayasan.cashless.transaksi.index'))
        ->assertForbidden();

    $this->actingAs($user)
        ->get(route('yayasan.cashless.rekap.index'))
        ->assertForbidden();
});
