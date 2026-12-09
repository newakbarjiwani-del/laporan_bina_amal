<?php

use App\Models\CyberKey;
use App\Models\Scctbill;
use App\Models\Scctcust;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function tagihanLunasYayasanUser(): CyberKey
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

function tagihanLunasUnitUser(): CyberKey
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

test('yayasan can view only paid tagihan lunas', function () {
    $siswa = Scctcust::query()->create([
        'NOCUST' => '142425030',
        'NMCUST' => 'YUSYA LUNAS',
        'NUM2ND' => 'REG-001',
        'STCUST' => '1',
        'CODE01' => '14',
        'DESC02' => 'B',
    ]);

    Scctbill::query()->create([
        'AA' => 4001,
        'CUSTID' => $siswa->CUSTID,
        'BILLCD' => 'LUNAS-1',
        'BILLAC' => '202610',
        'BILLNM' => 'SPP',
        'BILLPAID' => 500000,
        'BILLAM' => 500000,
        'PAYMENTLEFT' => 0,
        'INSTALLMENT' => '0',
        'isINSTALLABLE' => '0',
        'PAIDST' => '1',
        'PAIDDT' => '2026-10-20 01:56:50',
        'FUrutan' => 1,
        'FTGLTagihan' => '2026-10-01 10:00:00',
        'BTA' => '2026/2027',
        'DISCAM' => 0,
        'CUTAM' => 0,
    ]);

    Scctbill::query()->create([
        'AA' => 4002,
        'CUSTID' => $siswa->CUSTID,
        'BILLCD' => 'BELUM-1',
        'BILLAC' => '202610',
        'BILLNM' => 'CATERING',
        'BILLPAID' => 0,
        'BILLAM' => 100000,
        'PAYMENTLEFT' => 100000,
        'INSTALLMENT' => '0',
        'isINSTALLABLE' => '0',
        'PAIDST' => '0',
        'PAIDDT' => null,
        'FUrutan' => 2,
        'FTGLTagihan' => '2026-10-02 10:00:00',
        'BTA' => '2026/2027',
        'DISCAM' => 0,
        'CUTAM' => 0,
    ]);

    $this->actingAs(tagihanLunasYayasanUser())
        ->get(route('yayasan.tagihan-lunas.index'))
        ->assertOk()
        ->assertSee('Data Tagihan Lunas')
        ->assertSee('YUSYA LUNAS')
        ->assertSee('LUNAS-1')
        ->assertSee('Dari tanggal')
        ->assertSee('Bank')
        ->assertSee('Reversal Pembayaran')
        ->assertSee('Hati-hati, penghapusan data')
        ->assertSee('Teller Manual')
        ->assertDontSee('BELUM-1')
        ->assertDontSee('CATERING');
});

test('tagihan lunas can filter by paid date range', function () {
    $siswa = Scctcust::query()->create([
        'NOCUST' => '142425031',
        'NMCUST' => 'YUSYA RANGE',
        'STCUST' => '1',
        'CODE01' => '14',
        'DESC02' => 'B',
        'GENUS' => 'ORTU RANGE',
    ]);

    Scctbill::query()->create([
        'AA' => 4011,
        'CUSTID' => $siswa->CUSTID,
        'BILLCD' => 'IN-RANGE',
        'BILLAC' => '202610',
        'BILLNM' => 'SPP',
        'BILLPAID' => 100000,
        'BILLAM' => 100000,
        'PAYMENTLEFT' => 0,
        'PAIDST' => '1',
        'PAIDDT' => '2026-10-15 10:00:00',
        'FIDBANK' => 'BCA',
        'BTA' => '2026/2027',
    ]);

    Scctbill::query()->create([
        'AA' => 4012,
        'CUSTID' => $siswa->CUSTID,
        'BILLCD' => 'OUT-RANGE',
        'BILLAC' => '202609',
        'BILLNM' => 'SPP',
        'BILLPAID' => 100000,
        'BILLAM' => 100000,
        'PAYMENTLEFT' => 0,
        'PAIDST' => '1',
        'PAIDDT' => '2026-09-01 10:00:00',
        'FIDBANK' => 'MDR',
        'BTA' => '2026/2027',
    ]);

    $this->actingAs(tagihanLunasYayasanUser())
        ->get(route('yayasan.tagihan-lunas.index', [
            'dari_tanggal' => '2026-10-01',
            'sampai_tanggal' => '2026-10-31',
            'bank' => 'BCA',
        ]))
        ->assertOk()
        ->assertSee('IN-RANGE')
        ->assertSee('ORTU RANGE')
        ->assertDontSee('OUT-RANGE');
});

test('non yayasan cannot access tagihan lunas', function () {
    $this->actingAs(tagihanLunasUnitUser())
        ->get(route('yayasan.tagihan-lunas.index'))
        ->assertForbidden();
});

test('unpaid bill still appears on tagihan siswa but not lunas', function () {
    $siswa = Scctcust::query()->create([
        'NOCUST' => '131234567',
        'NMCUST' => 'ANAK BELUM',
        'STCUST' => '1',
        'CODE01' => '13',
        'DESC02' => 'A',
    ]);

    Scctbill::query()->create([
        'AA' => 4010,
        'CUSTID' => $siswa->CUSTID,
        'BILLCD' => 'OPEN-1',
        'BILLAC' => '202605',
        'BILLNM' => 'BUKU',
        'BILLPAID' => 0,
        'BILLAM' => 7000,
        'PAYMENTLEFT' => 7000,
        'INSTALLMENT' => '0',
        'isINSTALLABLE' => '1',
        'PAIDST' => '0',
        'FUrutan' => 1,
        'FTGLTagihan' => '2026-05-01 10:00:00',
        'BTA' => '2025/2026',
        'DISCAM' => 0,
        'CUTAM' => 0,
    ]);

    $user = tagihanLunasYayasanUser();

    $this->actingAs($user)
        ->get(route('yayasan.tagihan-siswa.index'))
        ->assertOk()
        ->assertSee('OPEN-1')
        ->assertSee('ANAK BELUM');

    $this->actingAs($user)
        ->get(route('yayasan.tagihan-lunas.index'))
        ->assertOk()
        ->assertDontSee('OPEN-1')
        ->assertDontSee('ANAK BELUM');
});
