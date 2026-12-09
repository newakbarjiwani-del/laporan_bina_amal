<?php

use App\Models\CyberKey;
use App\Models\Scctcust;
use App\Models\Sccttran;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function dataPembayaranYayasanUser(): CyberKey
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

function dataPembayaranUnitUser(): CyberKey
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

/**
 * @return array{0: Scctcust, 1: Sccttran}
 */
function seedDataPembayaran(): array
{
    $siswa = Scctcust::query()->create([
        'NOCUST' => '142425030',
        'NMCUST' => 'YUSYA BAYAR',
        'NUM2ND' => 'REG-001',
        'STCUST' => '1',
        'CODE01' => '14',
        'DESC02' => 'B',
        'DESC03' => 'B1',
    ]);

    $payment = Sccttran::query()->create([
        'urut' => 9001,
        'CUSTID' => $siswa->CUSTID,
        'METODE' => 'FROM INVOICE',
        'TRXDATE' => '2026-10-20 08:51:39',
        'NOREFF' => '29390810200851390004',
        'KDCHANNEL' => 'MBANK',
        'DEBET' => 5000,
        'KREDIT' => 0,
        'BILLID' => '265',
        'BILLTARGET' => 'CATERING',
        'BILLPERIOD' => '202605',
        'ISREVERSAL' => '0',
        'HELPDESK' => null,
    ]);

    Sccttran::query()->create([
        'urut' => 9000,
        'CUSTID' => $siswa->CUSTID,
        'METODE' => 'TOP UP',
        'TRXDATE' => '2026-10-20 08:51:39',
        'NOREFF' => '29390810200851390004',
        'KDCHANNEL' => 'MBANK',
        'DEBET' => 0,
        'KREDIT' => 6500,
        'BILLID' => null,
        'BILLTARGET' => null,
        'BILLPERIOD' => null,
        'ISREVERSAL' => '0',
    ]);

    return [$siswa, $payment];
}

test('yayasan can view data pembayaran from invoice only', function () {
    seedDataPembayaran();

    $this->actingAs(dataPembayaranYayasanUser())
        ->get(route('yayasan.data-pembayaran.index'))
        ->assertOk()
        ->assertSee('Data Pembayaran')
        ->assertSee('YUSYA BAYAR')
        ->assertSee('501214142425030')
        ->assertSee('CATERING')
        ->assertSee('202605')
        ->assertSee('MBANK')
        ->assertSee('29390810200851390004')
        ->assertSee('FROM INVOICE')
        ->assertDontSee('TOP UP');
});

test('non yayasan cannot access data pembayaran', function () {
    $this->actingAs(dataPembayaranUnitUser())
        ->get(route('yayasan.data-pembayaran.index'))
        ->assertForbidden();
});

test('yayasan can filter data pembayaran', function () {
    seedDataPembayaran();

    $other = Scctcust::query()->create([
        'NOCUST' => '131234567',
        'NMCUST' => 'ANAK LAIN',
        'STCUST' => '1',
        'CODE01' => '13',
        'DESC02' => 'A',
        'DESC03' => 'A1',
    ]);

    Sccttran::query()->create([
        'urut' => 9100,
        'CUSTID' => $other->CUSTID,
        'METODE' => 'FROM INVOICE',
        'TRXDATE' => '2026-09-01 10:00:00',
        'NOREFF' => '111',
        'KDCHANNEL' => 'ATM',
        'DEBET' => 1000,
        'KREDIT' => 0,
        'BILLTARGET' => 'BUKU',
        'BILLPERIOD' => '202501',
        'ISREVERSAL' => '0',
    ]);

    $this->actingAs(dataPembayaranYayasanUser())
        ->get(route('yayasan.data-pembayaran.index', [
            'dari_tanggal' => '2026-10-01',
            'sampai_tanggal' => '2026-10-31',
            'kelas' => '14||B',
            'kelompok' => 'B1',
            'metode' => 'MBANK',
            'unit' => '14',
            'nama_tagihan' => 'CATERING',
        ]))
        ->assertOk()
        ->assertSee('YUSYA BAYAR')
        ->assertSee('CATERING')
        ->assertSee('202605')
        ->assertDontSee('ANAK LAIN')
        ->assertDontSee('202501');
});
