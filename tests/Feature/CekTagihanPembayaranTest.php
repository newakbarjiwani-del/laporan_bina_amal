<?php

use App\Models\CyberKey;
use App\Models\MstSekolah;
use App\Models\Scctbill;
use App\Models\Scctcust;
use App\Models\Sccttran;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function cekAdmfakUser(): CyberKey
{
    return CyberKey::query()->create([
        'urut' => ((int) CyberKey::query()->max('urut')) + 1,
        'users' => 'sd04',
        'kunci' => 'kltg',
        'fid' => '24',
        'ket' => 'sd04',
        'kel' => 'admfak',
        'password' => null,
        'unit_id' => '24',
    ]);
}

function cekYayasanUser(): CyberKey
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

function seedCekTagihan(): Scctcust
{
    MstSekolah::query()->create([
        'id' => 13,
        'CODE01' => '24',
        'DESC01' => 'SDIT BINA AMAL 04',
    ]);

    $siswa = Scctcust::query()->create([
        'NOCUST' => '240326003',
        'NMCUST' => 'ALMASYIFA HAFIZ SHAQUEENA',
        'STCUST' => '1',
        'CODE01' => '24',
        'DESC01' => 'SDIT BINA AMAL 04',
        'DESC02' => 'KELAS 1',
        'DESC03' => 'ADAM',
    ]);

    Scctbill::query()->create([
        'AA' => 601,
        'CUSTID' => $siswa->CUSTID,
        'BILLCD' => 'BPI01',
        'BILLAC' => '202607',
        'BILLNM' => 'BPI',
        'BILLPAID' => 200000,
        'BILLAM' => 531250,
        'PAYMENTLEFT' => 331250,
        'DISCAM' => 0,
        'INSTALLMENT' => '1',
        'isINSTALLABLE' => '1',
        'PAIDST' => '0',
        'FUrutan' => 0,
        'FTGLTagihan' => '2026-10-01 12:06:00',
    ]);

    Scctbill::query()->create([
        'AA' => 602,
        'CUSTID' => $siswa->CUSTID,
        'BILLCD' => 'SRG01',
        'BILLAC' => '202607',
        'BILLNM' => 'SERAGAM',
        'BILLPAID' => 0,
        'BILLAM' => 231250,
        'PAYMENTLEFT' => 231250,
        'DISCAM' => 0,
        'INSTALLMENT' => '0',
        'isINSTALLABLE' => '1',
        'PAIDST' => '0',
        'FUrutan' => 1,
        'FTGLTagihan' => '2026-10-01 12:10:00',
    ]);

    Sccttran::query()->create([
        'urut' => 10,
        'CUSTID' => $siswa->CUSTID,
        'METODE' => 'FROM INVOICE',
        'TRXDATE' => '2026-10-02 09:15:00',
        'NOREFF' => 'LOKET_UNIT',
        'KDCHANNEL' => 'LOKET_UNIT',
        'DEBET' => 200000,
        'KREDIT' => 0,
        'BILLID' => '601',
        'BILLTARGET' => 'BPI',
        'INSTALLMENT' => '1',
        'ISREVERSAL' => '0',
        'BILLPERIOD' => '07',
        'HELPDESK' => 'sd04',
    ]);

    return $siswa;
}

test('admfak can open cek tagihan page and see bills with nested payments', function () {
    seedCekTagihan();

    $this->actingAs(cekAdmfakUser())
        ->get(route('admfak.cek-tagihan-pembayaran.index', [
            'CODE01' => '24',
            'id_keu' => '240326003',
            'cari' => 1,
        ]))
        ->assertOk()
        ->assertSee('Cek Data Tagihan dan Pembayaran Siswa')
        ->assertSee('ALMASYIFA HAFIZ SHAQUEENA')
        ->assertSee('BPI')
        ->assertSee('SERAGAM')
        ->assertSee('531.250')
        ->assertSee('200.000')
        ->assertSee('331.250')
        ->assertSee('Belum Lunas')
        ->assertSee('Pembayaran — BPI')
        ->assertSee('LOKET_UNIT')
        ->assertSee('02/10/2026 09:15')
        ->assertSee('Total');
});

test('bill without payment has no payment detail block', function () {
    seedCekTagihan();

    $response = $this->actingAs(cekAdmfakUser())
        ->get(route('admfak.cek-tagihan-pembayaran.index', [
            'CODE01' => '24',
            'id_keu' => '240326003',
            'cari' => 1,
        ]))
        ->assertOk();

    $html = $response->getContent();

    expect($html)->toContain('Pembayaran — BPI')
        ->and($html)->not->toContain('Pembayaran — SERAGAM');
});

test('yayasan can open cek tagihan pembayaran', function () {
    seedCekTagihan();

    $this->actingAs(cekYayasanUser())
        ->get(route('yayasan.cek-tagihan-pembayaran.index', [
            'CODE01' => '24',
            'id_keu' => '240326003',
            'cari' => 1,
        ]))
        ->assertOk()
        ->assertSee('ALMASYIFA HAFIZ SHAQUEENA');
});

test('non portal user cannot access cek tagihan', function () {
    $user = CyberKey::query()->create([
        'urut' => ((int) CyberKey::query()->max('urut')) + 1,
        'users' => 'admin',
        'kunci' => 'kltg',
        'fid' => '',
        'ket' => 'Admin',
        'kel' => 'admin',
        'password' => null,
        'unit_id' => null,
    ]);

    $this->actingAs($user)
        ->get(route('yayasan.cek-tagihan-pembayaran.index'))
        ->assertForbidden();
});
