<?php

use App\Models\CyberKey;
use App\Models\MstSekolah;
use App\Models\Scctcust;
use App\Models\Sccttran;
use App\Models\SccttranCashless;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function saldoVaYayasanUser(): CyberKey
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

function saldoVaUnitUser(): CyberKey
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

test('yayasan can view saldo va spp with saldo and transactions', function () {
    $siswa = Scctcust::query()->create([
        'NOCUST' => '141526099',
        'NMCUST' => 'SALDO SPP ANAK',
        'STCUST' => '1',
        'CODE01' => '14',
        'DESC01' => 'SDIT 14',
        'DESC02' => 'B',
        'DESC03' => 'B1',
        'CODE04' => 'L',
        'DESC04' => '2026/2027',
    ]);

    Sccttran::query()->create([
        'urut' => 9701,
        'CUSTID' => $siswa->CUSTID,
        'METODE' => 'TOP UP',
        'TRXDATE' => '2026-10-20 08:51:39',
        'NOREFF' => '29390810200851390011',
        'DEBET' => 0,
        'KREDIT' => 10000,
        'ISREVERSAL' => '0',
    ]);

    Sccttran::query()->create([
        'urut' => 9702,
        'CUSTID' => $siswa->CUSTID,
        'METODE' => 'FROM INVOICE',
        'TRXDATE' => '2026-10-20 09:00:00',
        'NOREFF' => '29390810200851390011',
        'DEBET' => 2500,
        'KREDIT' => 0,
        'HELPDESK' => 'Bayar SPP',
        'ISREVERSAL' => '0',
    ]);

    $user = saldoVaYayasanUser();

    $this->actingAs($user)
        ->get(route('yayasan.saldo-va-spp.index', ['view' => 'saldo']))
        ->assertOk()
        ->assertSee('Saldo VA SPP DLL')
        ->assertSee('DATA SALDO VIRTUAL ACCOUNT SISWA')
        ->assertSee('SALDO SPP ANAK')
        ->assertSee('7.500')
        ->assertSee('Saldo VA Saku');

    $this->actingAs($user)
        ->get(route('yayasan.saldo-va-spp.index', [
            'view' => 'cari',
            'custid' => $siswa->CUSTID,
        ]))
        ->assertOk()
        ->assertSee('IDKEU')
        ->assertSee('UNIT')
        ->assertSee('NO VA SPP')
        ->assertSee('Nama')
        ->assertSee('SALDO')
        ->assertSee('Kelas')
        ->assertSee('Gender')
        ->assertSee('Kelompok')
        ->assertSee('501214141526099')
        ->assertSee('10.000')
        ->assertSee('2.500')
        ->assertSee('Bayar SPP')
        ->assertSee('7.500');
});

test('saldo va saku reads cashless table not sccttran', function () {
    $siswa = Scctcust::query()->create([
        'NOCUST' => '131526088',
        'NMCUST' => 'SALDO SAKU ANAK',
        'STCUST' => '1',
        'CODE01' => '13',
        'DESC01' => 'SDIT 13',
        'DESC02' => 'A',
        'DESC03' => 'A1',
        'CODE04' => 'P',
        'DESC04' => '2025/2026',
    ]);

    Sccttran::query()->create([
        'urut' => 9801,
        'CUSTID' => $siswa->CUSTID,
        'METODE' => 'TOP UP',
        'TRXDATE' => '2026-10-20 08:51:39',
        'NOREFF' => '111',
        'DEBET' => 0,
        'KREDIT' => 99999,
        'ISREVERSAL' => '0',
    ]);

    SccttranCashless::query()->create([
        'urut' => 9802,
        'CUSTID' => $siswa->CUSTID,
        'METODE' => 'TOP UP',
        'TRXDATE' => '2026-10-21 10:00:00',
        'NOREFF' => 'CASH001',
        'DEBET' => 0,
        'KREDIT' => 5000,
        'KET' => 'Isi saku',
    ]);

    SccttranCashless::query()->create([
        'urut' => 9803,
        'CUSTID' => $siswa->CUSTID,
        'METODE' => 'TAP',
        'TRXDATE' => '2026-10-21 11:00:00',
        'NOREFF' => 'CASH002',
        'DEBET' => 1500,
        'KREDIT' => 0,
        'MERCHANT' => 'Kantin A',
    ]);

    $user = saldoVaYayasanUser();

    $this->actingAs($user)
        ->get(route('yayasan.saldo-va-saku.index', [
            'view' => 'saldo',
            'custid' => $siswa->CUSTID,
        ]))
        ->assertOk()
        ->assertSee('DATA SALDO VIRTUAL ACCOUNT SAKU SISWA')
        ->assertSee('SALDO SAKU ANAK')
        ->assertSee('3.500')
        ->assertDontSee('99.999')
        ->assertSee('Isi saku')
        ->assertSee('1.500')
        ->assertSee('5.000');

    $this->actingAs($user)
        ->get(route('yayasan.saldo-va-saku.index', ['view' => 'cari']))
        ->assertOk()
        ->assertSee('NO VA SAKU')
        ->assertSee('187613131526088');
});

test('non yayasan cannot access saldo va pages', function () {
    $user = saldoVaUnitUser();

    $this->actingAs($user)
        ->get(route('yayasan.saldo-va-spp.index'))
        ->assertForbidden();

    $this->actingAs($user)
        ->get(route('yayasan.saldo-va-saku.index'))
        ->assertForbidden();
});

test('admfak only sees own unit on saldo va saku', function () {
    MstSekolah::query()->create([
        'id' => 12,
        'CODE01' => '12',
        'DESC01' => 'SDIT 12',
    ]);

    MstSekolah::query()->create([
        'id' => 14,
        'CODE01' => '14',
        'DESC01' => 'TKIT',
    ]);

    Scctcust::query()->create([
        'NOCUST' => '121526001',
        'NMCUST' => 'SISWA UNIT SENDIRI',
        'STCUST' => '1',
        'CODE01' => '12',
        'DESC02' => 'B',
    ]);

    Scctcust::query()->create([
        'NOCUST' => '141526001',
        'NMCUST' => 'SISWA UNIT LAIN',
        'STCUST' => '1',
        'CODE01' => '14',
        'DESC02' => 'A',
    ]);

    $this->actingAs(saldoVaUnitUser())
        ->get(route('admfak.saldo-va-saku.index'))
        ->assertOk()
        ->assertSee('SISWA UNIT SENDIRI')
        ->assertDontSee('SISWA UNIT LAIN')
        ->assertDontSee('Semua / YAYASAN')
        ->assertSee('SDIT 12 (12)')
        ->assertDontSee('TKIT (14)');

    $this->actingAs(saldoVaUnitUser())
        ->get(route('admfak.saldo-va-saku.index', ['unit' => '14']))
        ->assertOk()
        ->assertSee('SISWA UNIT SENDIRI')
        ->assertDontSee('SISWA UNIT LAIN');
});

test('inactive students are hidden from saldo va list', function () {
    Scctcust::query()->create([
        'NOCUST' => '121526077',
        'NMCUST' => 'SISWA NONAKTIF',
        'STCUST' => '0',
        'CODE01' => '12',
        'DESC02' => 'C',
    ]);

    Scctcust::query()->create([
        'NOCUST' => '121526078',
        'NMCUST' => 'SISWA AKTIF SALDO',
        'STCUST' => '1',
        'CODE01' => '12',
        'DESC02' => 'C',
    ]);

    $this->actingAs(saldoVaYayasanUser())
        ->get(route('yayasan.saldo-va-spp.index'))
        ->assertOk()
        ->assertSee('SISWA AKTIF SALDO')
        ->assertDontSee('SISWA NONAKTIF');
});
