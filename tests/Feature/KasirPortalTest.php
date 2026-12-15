<?php

use App\Models\CyberKey;
use App\Models\MstSekolah;
use App\Models\Scctbill;
use App\Models\Scctcust;
use App\Models\Sccttran;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function kasirPortalUser(string $users = 'kasirtpa', string $code = '14'): CyberKey
{
    MstSekolah::query()->firstOrCreate(
        ['CODE01' => $code],
        [
            'id' => ((int) MstSekolah::query()->max('id')) + 1,
            'DESC01' => 'UNIT '.$code,
        ]
    );

    MstSekolah::query()->firstOrCreate(
        ['CODE01' => '24'],
        [
            'id' => ((int) MstSekolah::query()->max('id')) + 1,
            'DESC01' => 'SDIT',
        ]
    );

    return CyberKey::query()->create([
        'urut' => ((int) CyberKey::query()->max('urut')) + 1,
        'users' => $users,
        'kunci' => 'kltg',
        'fid' => $code,
        'ket' => 'KASIR TPA',
        'kel' => 'kasir',
        'password' => '123',
        'unit_id' => $code,
    ]);
}

/**
 * @return array{0: Scctcust, 1: Scctcust}
 */
function seedKasirBilling(): array
{
    $own = Scctcust::query()->create([
        'NOCUST' => '142425030',
        'NMCUST' => 'YUSYA AZZIKRA',
        'STCUST' => '1',
        'CODE01' => '14',
        'DESC01' => 'TKIT BINA AMAL',
        'DESC02' => 'B',
        'DESC03' => 'KELOMPOK A',
        'BTA' => '2026/2027',
    ]);

    $other = Scctcust::query()->create([
        'NOCUST' => '240326003',
        'NMCUST' => 'ANAK SDIT',
        'STCUST' => '1',
        'CODE01' => '24',
        'DESC01' => 'SDIT',
        'DESC02' => '1',
        'DESC03' => 'ADAM',
    ]);

    Scctbill::query()->create([
        'AA' => 5001,
        'CUSTID' => $own->CUSTID,
        'BILLCD' => '2026/k14-1',
        'BILLAC' => '202610',
        'BILLNM' => 'BPI',
        'BILLPAID' => 0,
        'BILLAM' => 100000,
        'PAYMENTLEFT' => 100000,
        'PAIDST' => '0',
        'FSTSBolehBayar' => 1,
        'isINSTALLABLE' => '1',
        'INSTALLMENT' => '0',
        'BTA' => '2026/2027',
    ]);

    Scctbill::query()->create([
        'AA' => 5002,
        'CUSTID' => $other->CUSTID,
        'BILLCD' => '2026/k24-1',
        'BILLAC' => '202610',
        'BILLNM' => 'SPP',
        'BILLPAID' => 0,
        'BILLAM' => 200000,
        'PAYMENTLEFT' => 200000,
        'PAIDST' => '0',
        'BTA' => '2026/2027',
    ]);

    Scctbill::query()->create([
        'AA' => 5003,
        'CUSTID' => $own->CUSTID,
        'BILLCD' => '2026/k14-2',
        'BILLAC' => '202609',
        'BILLNM' => 'SPP',
        'BILLPAID' => 150000,
        'BILLAM' => 150000,
        'PAYMENTLEFT' => 0,
        'PAIDST' => '1',
        'PAIDDT' => '2026-09-20 10:00:00',
        'BTA' => '2026/2027',
    ]);

    Sccttran::query()->create([
        'urut' => 6000,
        'CUSTID' => $own->CUSTID,
        'METODE' => 'TOP UP',
        'TRXDATE' => '2026-09-20 09:00:00',
        'NOREFF' => 'LOKET_UNIT',
        'KDCHANNEL' => 'LOKET_UNIT',
        'DEBET' => 0,
        'KREDIT' => 150000,
        'ISREVERSAL' => '0',
    ]);

    Sccttran::query()->create([
        'urut' => 6001,
        'CUSTID' => $own->CUSTID,
        'METODE' => 'FROM INVOICE',
        'TRXDATE' => '2026-09-20 10:00:00',
        'NOREFF' => 'LOKET_UNIT',
        'KDCHANNEL' => 'LOKET_UNIT',
        'DEBET' => 150000,
        'KREDIT' => 0,
        'BILLTARGET' => 'SPP',
        'ISREVERSAL' => '0',
    ]);

    Sccttran::query()->create([
        'urut' => 6002,
        'CUSTID' => $other->CUSTID,
        'METODE' => 'FROM INVOICE',
        'TRXDATE' => '2026-09-21 10:00:00',
        'NOREFF' => 'LOKET_UNIT',
        'KDCHANNEL' => 'LOKET_UNIT',
        'DEBET' => 99000,
        'KREDIT' => 0,
        'BILLTARGET' => 'SPP',
        'ISREVERSAL' => '0',
    ]);

    return [$own, $other];
}

test('kasir login lands on data tagihan', function () {
    $user = kasirPortalUser();

    expect($user->homeRoute())->toBe('kasir.tagihan-siswa.index');

    $this->post(route('login.store'), [
        'username' => 'kasirtpa',
        'password' => '123',
    ])->assertRedirect(route('kasir.tagihan-siswa.index'));
});

test('kasir can open keuangan pages and sees menu labels', function () {
    seedKasirBilling();
    $user = kasirPortalUser();

    $this->actingAs($user)
        ->get(route('kasir.tagihan-siswa.index'))
        ->assertOk()
        ->assertSee('Data Tagihan')
        ->assertSee('Manual Pembayaran')
        ->assertSee('Data Tagihan Lunas')
        ->assertSee('Data Pembayaran')
        ->assertSee('YUSYA AZZIKRA')
        ->assertSee('BPI')
        ->assertDontSee('ANAK SDIT');

    $this->actingAs($user)
        ->get(route('kasir.manual-pembayaran.index'))
        ->assertOk()
        ->assertSee('Loket Input Pembayaran');

    $this->actingAs($user)
        ->get(route('kasir.tagihan-lunas.index'))
        ->assertOk()
        ->assertSee('Data Tagihan Lunas')
        ->assertSee('YUSYA AZZIKRA')
        ->assertSee('Reversal Pembayaran')
        ->assertSee('Hati-hati, penghapusan data')
        ->assertDontSee('ANAK SDIT');

    $this->actingAs($user)
        ->get(route('kasir.data-pembayaran.index'))
        ->assertOk()
        ->assertSee('Data Pembayaran')
        ->assertSee('Dari tanggal')
        ->assertSee('Metode')
        ->assertSee('150.000')
        ->assertDontSee('99.000');
});

test('kasir can search and pay own unit student', function () {
    [$own] = seedKasirBilling();
    $user = kasirPortalUser();

    $this->actingAs($user)
        ->get(route('kasir.manual-pembayaran.index', [
            'CODE01' => '14',
            'id_keu' => '142425030',
            'cari' => 1,
        ]))
        ->assertOk()
        ->assertSee('YUSYA AZZIKRA')
        ->assertSee('BPI');

    $this->actingAs($user)
        ->post(route('kasir.manual-pembayaran.store'), [
            'CODE01' => '14',
            'id_keu' => '142425030',
            'custid' => $own->CUSTID,
            'jumlah' => 25000,
        ])
        ->assertRedirect()
        ->assertSessionHas('status');

    $this->assertDatabaseHas('scctbill', [
        'AA' => 5001,
        'BILLPAID' => 25000,
        'PAYMENTLEFT' => 75000,
    ]);
});

test('kasir cannot access other portals or other unit students', function () {
    seedKasirBilling();
    $user = kasirPortalUser();

    $this->actingAs($user)
        ->get(route('yayasan.dashboard'))
        ->assertForbidden();

    $this->actingAs($user)
        ->get(route('admfak.dashboard'))
        ->assertForbidden();

    $this->actingAs($user)
        ->get(route('kasir.manual-pembayaran.index', [
            'CODE01' => '24',
            'id_keu' => '240326003',
            'cari' => 1,
        ]))
        ->assertOk()
        ->assertSee('Siswa tidak ditemukan');
});

test('yayasan cannot open kasir portal', function () {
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
        ->get(route('kasir.tagihan-siswa.index'))
        ->assertForbidden();
});
