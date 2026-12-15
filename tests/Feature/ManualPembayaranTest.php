<?php

use App\Models\CyberKey;
use App\Models\MstSekolah;
use App\Models\Scctbill;
use App\Models\Scctcust;
use App\Models\Sccttran;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function manualAdmfakUser(): CyberKey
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

function manualBprsUser(): CyberKey
{
    return CyberKey::query()->create([
        'urut' => ((int) CyberKey::query()->max('urut')) + 1,
        'users' => 'bmtanda',
        'kunci' => 'kltg',
        'fid' => '',
        'ket' => 'BMT ANDA',
        'kel' => 'bmt',
        'password' => null,
        'unit_id' => null,
    ]);
}

function manualYayasanUser(): CyberKey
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

/**
 * @return array{siswa: Scctcust, bill: Scctbill}
 */
function seedManualPembayaran(): array
{
    MstSekolah::query()->create([
        'id' => 13,
        'CODE01' => '24',
        'DESC01' => 'SDIT BINA AMAL 04',
    ]);

    MstSekolah::query()->create([
        'id' => 14,
        'CODE01' => '14',
        'DESC01' => 'TKIT BINA AMAL',
    ]);

    $siswa = Scctcust::query()->create([
        'NOCUST' => '240326003',
        'NMCUST' => 'ALMASYIFA HAFIZ SHAQUEENA',
        'NUM2ND' => '-',
        'STCUST' => '1',
        'CODE01' => '24',
        'DESC01' => 'SDIT BINA AMAL 04',
        'CODE02' => 'SDIT BINA AMAL 04',
        'DESC02' => 'KELAS 1',
        'CODE03' => '11',
        'DESC03' => 'ADAM',
        'DESC04' => '2026/2027',
    ]);

    Scctcust::query()->create([
        'NOCUST' => '1401001',
        'NMCUST' => 'ANAK TKIT',
        'STCUST' => '1',
        'CODE01' => '14',
        'DESC01' => 'TKIT BINA AMAL',
        'DESC02' => 'A',
        'DESC03' => 'MUHAMMAD',
    ]);

    $bill = Scctbill::query()->create([
        'AA' => 501,
        'CUSTID' => $siswa->CUSTID,
        'BILLCD' => 'BPI01',
        'BILLAC' => '202607',
        'BILLNM' => 'BPI',
        'BILLPAID' => 0,
        'BILLAM' => 531250,
        'PAYMENTLEFT' => 531250,
        'FLPART' => '0',
        'INSTALLMENT' => '0',
        'isINSTALLABLE' => '1',
        'PAIDST' => '0',
        'FSTSBolehBayar' => 1,
        'FUrutan' => 0,
        'FTGLTagihan' => '2026-10-01 12:06:00',
        'BTA' => '2026/2027',
        'DISCAM' => 0,
    ]);

    Scctbill::query()->create([
        'AA' => 502,
        'CUSTID' => $siswa->CUSTID,
        'BILLCD' => 'SAR01',
        'BILLAC' => '202607',
        'BILLNM' => 'BIAYA SARANA PENDIDIKAN',
        'BILLPAID' => 0,
        'BILLAM' => 1050000,
        'PAYMENTLEFT' => 1050000,
        'INSTALLMENT' => '0',
        'isINSTALLABLE' => '1',
        'PAIDST' => '0',
        'FSTSBolehBayar' => 1,
        'FUrutan' => 2,
        'FTGLTagihan' => '2026-10-01 12:08:00',
        'DISCAM' => 0,
    ]);

    Sccttran::query()->create([
        'urut' => 1,
        'CUSTID' => $siswa->CUSTID,
        'METODE' => 'TOP UP',
        'TRXDATE' => '2026-10-01 08:00:00',
        'KDCHANNEL' => 'ATM',
        'DEBET' => 0,
        'KREDIT' => 100000,
        'ISREVERSAL' => '0',
    ]);

    return compact('siswa', 'bill');
}

test('admfak can open manual pembayaran and search unpaid bills', function () {
    seedManualPembayaran();

    $this->actingAs(manualAdmfakUser())
        ->get(route('admfak.manual-pembayaran.index'))
        ->assertOk()
        ->assertSee('Loket Input Pembayaran')
        ->assertSee('SDIT BINA AMAL 04')
        ->assertDontSee('TKIT BINA AMAL');

    $this->actingAs(manualAdmfakUser())
        ->get(route('admfak.manual-pembayaran.index', [
            'CODE01' => '24',
            'id_keu' => '240326003',
            'cari' => 1,
        ]))
        ->assertOk()
        ->assertSee('ALMASYIFA HAFIZ SHAQUEENA')
        ->assertSee('BPI')
        ->assertSee('BIAYA SARANA PENDIDIKAN')
        ->assertSee('531.250')
        ->assertSee('1.050.000')
        ->assertSee('Belum Lunas')
        ->assertSee('BISA DICICIL')
        ->assertSee('Total Pembayaran')
        ->assertSee('Jumlah dibayar')
        ->assertSee('100.000')
        ->assertSee('501224240326003');
});

test('admfak can pay via loket unit procedure', function () {
    ['siswa' => $siswa] = seedManualPembayaran();

    $this->freezeTime();

    $this->actingAs(manualAdmfakUser())
        ->post(route('admfak.manual-pembayaran.store'), [
            'CODE01' => '24',
            'id_keu' => '240326003',
            'custid' => $siswa->CUSTID,
            'jumlah' => 200000,
        ])
        ->assertRedirect(route('admfak.manual-pembayaran.index', [
            'CODE01' => '24',
            'id_keu' => '240326003',
            'cari' => 1,
        ]))
        ->assertSessionHas('status');

    $this->assertDatabaseHas('scctbill', [
        'AA' => 501,
        'BILLPAID' => 300000,
        'PAYMENTLEFT' => 231250,
        'PAIDST' => '0',
        'INSTALLMENT' => '1',
    ]);

    $this->assertDatabaseHas('sccttran', [
        'CUSTID' => $siswa->CUSTID,
        'METODE' => 'TOP UP',
        'KDCHANNEL' => 'LOKET_UNIT',
        'NOREFF' => 'LOKET_UNIT',
        'KREDIT' => 200000,
        'FIDBANK' => '70',
    ]);

    $this->assertDatabaseHas('sccttran', [
        'CUSTID' => $siswa->CUSTID,
        'METODE' => 'FROM INVOICE',
        'KDCHANNEL' => 'LOKET_UNIT',
        'DEBET' => 300000,
        'BILLID' => '501',
        'BILLTARGET' => 'BPI',
        'FIDBANK' => '70',
        'ISREVERSAL' => '0',
    ]);
});

test('admfak can fully pay a bill via loket unit procedure', function () {
    ['siswa' => $siswa] = seedManualPembayaran();

    $this->actingAs(manualAdmfakUser())
        ->post(route('admfak.manual-pembayaran.store'), [
            'CODE01' => '24',
            'id_keu' => '240326003',
            'custid' => $siswa->CUSTID,
            'jumlah' => 431250,
        ])
        ->assertRedirect()
        ->assertSessionHas('status');

    $this->assertDatabaseHas('scctbill', [
        'AA' => 501,
        'BILLPAID' => 531250,
        'PAYMENTLEFT' => 0,
        'PAIDST' => '1',
        'NOREFF' => 'LOKET_UNIT',
    ]);

    $this->assertDatabaseHas('scctbill', [
        'AA' => 502,
        'BILLPAID' => 0,
        'PAIDST' => '0',
    ]);
});

test('payment rejects empty amount', function () {
    ['siswa' => $siswa] = seedManualPembayaran();

    $this->actingAs(manualAdmfakUser())
        ->from(route('admfak.manual-pembayaran.index', [
            'CODE01' => '24',
            'id_keu' => '240326003',
            'cari' => 1,
        ]))
        ->post(route('admfak.manual-pembayaran.store'), [
            'CODE01' => '24',
            'id_keu' => '240326003',
            'custid' => $siswa->CUSTID,
            'jumlah' => 0,
        ])
        ->assertRedirect()
        ->assertSessionHasErrors('jumlah');
});

test('bprs pays via loket bmt procedure', function () {
    ['siswa' => $siswa] = seedManualPembayaran();

    $this->actingAs(manualBprsUser())
        ->post(route('bprs.manual-pembayaran.store'), [
            'CODE01' => '24',
            'id_keu' => '240326003',
            'custid' => $siswa->CUSTID,
            'jumlah' => 50000,
        ])
        ->assertRedirect()
        ->assertSessionHas('status');

    $this->assertDatabaseHas('sccttran', [
        'CUSTID' => $siswa->CUSTID,
        'METODE' => 'TOP UP',
        'KDCHANNEL' => 'LOKET_BMT',
        'NOREFF' => 'LOKET_BMT',
        'KREDIT' => 50000,
        'FIDBANK' => '69',
    ]);
});

test('yayasan can search student by name', function () {
    seedManualPembayaran();

    $this->actingAs(manualYayasanUser())
        ->get(route('yayasan.manual-pembayaran.index', [
            'CODE01' => '24',
            'nama' => 'ALMASYIFA',
            'cari' => 1,
        ]))
        ->assertOk()
        ->assertSee('ALMASYIFA HAFIZ SHAQUEENA')
        ->assertSee('BPI')
        ->assertSee('240326003');
});

test('name search lists matching students to pick from', function () {
    seedManualPembayaran();

    Scctcust::query()->create([
        'NOCUST' => '240326099',
        'NMCUST' => 'ALMASYIFA PUTRI',
        'STCUST' => '1',
        'CODE01' => '24',
        'DESC01' => 'SDIT BINA AMAL 04',
        'DESC02' => 'KELAS 2',
        'DESC03' => 'HAWA',
    ]);

    $this->actingAs(manualYayasanUser())
        ->get(route('yayasan.manual-pembayaran.index', [
            'CODE01' => '24',
            'nama' => 'ALMASYIFA',
            'cari' => 1,
        ]))
        ->assertOk()
        ->assertSee('Ditemukan 2 siswa')
        ->assertSee('ALMASYIFA HAFIZ SHAQUEENA')
        ->assertSee('ALMASYIFA PUTRI')
        ->assertSee('240326099')
        ->assertDontSee('BPI');
});

test('admfak cannot search other school student by name', function () {
    seedManualPembayaran();

    $this->actingAs(manualAdmfakUser())
        ->get(route('admfak.manual-pembayaran.index', [
            'CODE01' => '14',
            'nama' => 'ANAK TKIT',
            'cari' => 1,
        ]))
        ->assertOk()
        ->assertSee('Siswa tidak ditemukan')
        ->assertDontSee('Ditemukan');
});

test('student name in search results is escaped', function () {
    seedManualPembayaran();

    Scctcust::query()->where('NOCUST', '240326003')->update([
        'NMCUST' => "<script>alert('xss')</script>",
    ]);

    $this->actingAs(manualYayasanUser())
        ->get(route('yayasan.manual-pembayaran.index', [
            'CODE01' => '24',
            'nama' => 'script',
            'cari' => 1,
        ]))
        ->assertOk()
        ->assertDontSee("<script>alert('xss')</script>", false)
        ->assertSee('&lt;script&gt;', false);
});

test('admfak cannot search other school student', function () {
    seedManualPembayaran();

    $this->actingAs(manualAdmfakUser())
        ->get(route('admfak.manual-pembayaran.index', [
            'CODE01' => '14',
            'id_keu' => '1401001',
            'cari' => 1,
        ]))
        ->assertOk()
        ->assertSee('Siswa tidak ditemukan');
});

test('yayasan can open manual pembayaran for any school', function () {
    seedManualPembayaran();

    $this->actingAs(manualYayasanUser())
        ->get(route('yayasan.manual-pembayaran.index', [
            'CODE01' => '24',
            'id_keu' => '240326003',
            'cari' => 1,
        ]))
        ->assertOk()
        ->assertSee('ALMASYIFA HAFIZ SHAQUEENA');
});

test('non portal user cannot access manual pembayaran', function () {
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
        ->get(route('yayasan.manual-pembayaran.index'))
        ->assertForbidden();
});
