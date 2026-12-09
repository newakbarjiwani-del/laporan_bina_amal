<?php

use App\Models\CyberKey;
use App\Models\Scctcust;
use App\Models\Sccttran;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function dataTransferVaYayasanUser(): CyberKey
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

function dataTransferVaUnitUser(): CyberKey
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

test('yayasan can view only top up with numeric va noreff', function () {
    $siswa = Scctcust::query()->create([
        'NOCUST' => '142425030',
        'NMCUST' => 'YUSYA TRANSFER',
        'STCUST' => '1',
        'CODE01' => '14',
        'DESC02' => 'B',
        'DESC03' => 'B1',
    ]);

    Sccttran::query()->create([
        'urut' => 9501,
        'CUSTID' => $siswa->CUSTID,
        'METODE' => 'TOP UP',
        'TRXDATE' => '2026-10-20 08:51:39',
        'NOREFF' => '29390810200851390004',
        'KDCHANNEL' => 'MBANK',
        'DEBET' => 0,
        'KREDIT' => 6500,
        'ISREVERSAL' => '0',
    ]);

    Sccttran::query()->create([
        'urut' => 9502,
        'CUSTID' => $siswa->CUSTID,
        'METODE' => 'TOP UP',
        'TRXDATE' => '2026-10-21 09:00:00',
        'NOREFF' => 'LOKET_UNIT',
        'KDCHANNEL' => 'LOKET_UNIT',
        'DEBET' => 0,
        'KREDIT' => 200000,
        'ISREVERSAL' => '0',
    ]);

    Sccttran::query()->create([
        'urut' => 9503,
        'CUSTID' => $siswa->CUSTID,
        'METODE' => 'FROM INVOICE',
        'TRXDATE' => '2026-10-20 08:51:39',
        'NOREFF' => '29390810200851390004',
        'KDCHANNEL' => 'MBANK',
        'DEBET' => 5000,
        'KREDIT' => 0,
        'BILLTARGET' => 'CATERING',
        'BILLPERIOD' => '202605',
        'ISREVERSAL' => '0',
    ]);

    $this->actingAs(dataTransferVaYayasanUser())
        ->get(route('yayasan.data-transfer-va.index'))
        ->assertOk()
        ->assertSee('Data Transfer VA')
        ->assertSee('YUSYA TRANSFER')
        ->assertSee('29390810200851390004')
        ->assertSee('6.500')
        ->assertDontSee('LOKET_UNIT')
        ->assertDontSee('CATERING');
});

test('non yayasan cannot access data transfer va', function () {
    $this->actingAs(dataTransferVaUnitUser())
        ->get(route('yayasan.data-transfer-va.index'))
        ->assertForbidden();
});

test('loket top up still appears on pembayaran invoice path only', function () {
    $siswa = Scctcust::query()->create([
        'NOCUST' => '131234567',
        'NMCUST' => 'ANAK LOKET',
        'STCUST' => '1',
        'CODE01' => '13',
        'DESC02' => 'A',
        'DESC03' => 'A1',
    ]);

    Sccttran::query()->create([
        'urut' => 9601,
        'CUSTID' => $siswa->CUSTID,
        'METODE' => 'FROM INVOICE',
        'TRXDATE' => '2026-10-22 10:00:00',
        'NOREFF' => 'LOKET_BMT',
        'KDCHANNEL' => 'LOKET_BMT',
        'DEBET' => 3000,
        'KREDIT' => 0,
        'BILLTARGET' => 'BUKU',
        'BILLPERIOD' => '202501',
        'ISREVERSAL' => '0',
    ]);

    $user = dataTransferVaYayasanUser();

    $this->actingAs($user)
        ->get(route('yayasan.data-pembayaran.index'))
        ->assertOk()
        ->assertSee('ANAK LOKET')
        ->assertSee('BUKU');

    $this->actingAs($user)
        ->get(route('yayasan.data-transfer-va.index'))
        ->assertOk()
        ->assertDontSee('ANAK LOKET')
        ->assertDontSee('BUKU');
});
