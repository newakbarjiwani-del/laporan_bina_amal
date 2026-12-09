<?php

use App\Models\CyberKey;
use App\Models\Scctbill;
use App\Models\Scctcust;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function tagihanSiswaYayasanUser(): CyberKey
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

function tagihanSiswaUnitUser(): CyberKey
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
 * @return array{0: Scctcust, 1: Scctbill}
 */
function seedTagihanSiswa(): array
{
    $siswa = Scctcust::query()->create([
        'NOCUST' => '142425030',
        'NMCUST' => 'YUSYA AZZIKRA',
        'NUM2ND' => 'REG-001',
        'STCUST' => '1',
        'CODE01' => '14',
        'DESC01' => 'TKIT BINA AMAL',
        'CODE02' => 'TK IT BINA AMAL',
        'DESC02' => 'B',
        'DESC04' => '2026/2027',
    ]);

    $bill = Scctbill::query()->create([
        'AA' => 1001,
        'CUSTID' => $siswa->CUSTID,
        'BILLCD' => '2026/i10-1',
        'BILLAC' => '202610',
        'BILLNM' => 'SPP',
        'BILLPAID' => 150000,
        'BILLAM' => 500000,
        'PAYMENTLEFT' => 350000,
        'INSTALLMENT' => '1',
        'isINSTALLABLE' => '1',
        'PAIDST' => '0',
        'PAIDDT' => '2026-10-20 01:56:50',
        'FUrutan' => 2,
        'FTGLTagihan' => '2026-10-11 23:20:38',
        'BTA' => '2026/2027',
        'DISCAM' => 25000,
        'CUTAM_REASON' => 'Potongan prestasi',
        'CUTAM' => 0,
    ]);

    return [$siswa, $bill];
}

test('yayasan can view tagihan siswa with mapped columns', function () {
    seedTagihanSiswa();

    $this->actingAs(tagihanSiswaYayasanUser())
        ->get(route('yayasan.tagihan-siswa.index'))
        ->assertOk()
        ->assertSee('Tagihan Siswa')
        ->assertSee('501214142425030')
        ->assertSee('YUSYA AZZIKRA')
        ->assertSee('SPP')
        ->assertSee('202610')
        ->assertSee('2026/i10-1')
        ->assertSee('REG-001')
        ->assertSee('Potongan prestasi')
        ->assertSee('Ya');
});

test('non yayasan cannot access tagihan siswa', function () {
    $this->actingAs(tagihanSiswaUnitUser())
        ->get(route('yayasan.tagihan-siswa.index'))
        ->assertForbidden();
});

test('yayasan can filter tagihan siswa', function () {
    [$siswa] = seedTagihanSiswa();

    $other = Scctcust::query()->create([
        'NOCUST' => '131234567',
        'NMCUST' => 'ANAK LAIN',
        'NUM2ND' => '-',
        'STCUST' => '1',
        'CODE01' => '13',
        'DESC02' => 'A',
        'DESC04' => '2025/2026',
    ]);

    Scctbill::query()->create([
        'AA' => 1002,
        'CUSTID' => $other->CUSTID,
        'BILLCD' => '2025/i05-1',
        'BILLAC' => '202505',
        'BILLNM' => 'CATERING',
        'BILLPAID' => 0,
        'BILLAM' => 100000,
        'PAYMENTLEFT' => 100000,
        'INSTALLMENT' => '0',
        'isINSTALLABLE' => '0',
        'PAIDST' => '0',
        'FUrutan' => 1,
        'FTGLTagihan' => '2025-05-01 10:00:00',
        'BTA' => '2025/2026',
        'DISCAM' => 0,
        'CUTAM' => 0,
        'CUTAM_REASON' => '',
    ]);

    $this->actingAs(tagihanSiswaYayasanUser())
        ->get(route('yayasan.tagihan-siswa.index', [
            'periode' => '202610',
            'id_keu' => (string) $siswa->CUSTID,
            'kelas' => '14||B',
            'nama' => 'YUSYA',
            'nama_tagihan' => 'SPP',
            'tahun_angkatan' => '2026/2027',
            'jumlah_dibayar' => '150000',
        ]))
        ->assertOk()
        ->assertSee('YUSYA AZZIKRA')
        ->assertSee('501214142425030')
        ->assertSee('2026/i10-1')
        ->assertDontSee('ANAK LAIN')
        ->assertDontSee('2025/i05-1');
});

test('yayasan can sort tagihan siswa by column', function () {
    $siswaA = Scctcust::query()->create([
        'NOCUST' => '140000001',
        'NMCUST' => 'AAA SISWA',
        'STCUST' => '1',
        'CODE01' => '14',
        'DESC02' => 'A',
    ]);

    $siswaZ = Scctcust::query()->create([
        'NOCUST' => '140000002',
        'NMCUST' => 'ZZZ SISWA',
        'STCUST' => '1',
        'CODE01' => '14',
        'DESC02' => 'B',
    ]);

    Scctbill::query()->create([
        'AA' => 3001,
        'CUSTID' => $siswaA->CUSTID,
        'BILLCD' => 'SORT-A',
        'BILLAC' => '202610',
        'BILLNM' => 'SPP',
        'BILLPAID' => 0,
        'BILLAM' => 1000,
        'PAYMENTLEFT' => 1000,
        'INSTALLMENT' => '0',
        'isINSTALLABLE' => '0',
        'PAIDST' => '0',
        'FUrutan' => 1,
        'FTGLTagihan' => '2026-10-01 10:00:00',
        'BTA' => '2026/2027',
        'DISCAM' => 0,
        'CUTAM' => 0,
    ]);

    Scctbill::query()->create([
        'AA' => 3002,
        'CUSTID' => $siswaZ->CUSTID,
        'BILLCD' => 'SORT-Z',
        'BILLAC' => '202610',
        'BILLNM' => 'SPP',
        'BILLPAID' => 0,
        'BILLAM' => 2000,
        'PAYMENTLEFT' => 2000,
        'INSTALLMENT' => '0',
        'isINSTALLABLE' => '0',
        'PAIDST' => '0',
        'FUrutan' => 2,
        'FTGLTagihan' => '2026-10-02 10:00:00',
        'BTA' => '2026/2027',
        'DISCAM' => 0,
        'CUTAM' => 0,
    ]);

    $asc = $this->actingAs(tagihanSiswaYayasanUser())
        ->get(route('yayasan.tagihan-siswa.index', ['sort' => 'nama', 'dir' => 'asc']))
        ->assertOk()
        ->assertSee('sort=nama', false)
        ->assertSee('aria-sort="ascending"', false)
        ->assertSee('data-sort-state="asc"', false);

    $ascContent = $asc->getContent();
    expect(strpos($ascContent, 'AAA SISWA'))->toBeLessThan(strpos($ascContent, 'ZZZ SISWA'));

    $desc = $this->actingAs(tagihanSiswaYayasanUser())
        ->get(route('yayasan.tagihan-siswa.index', ['sort' => 'nama', 'dir' => 'desc']))
        ->assertOk()
        ->assertSee('aria-sort="descending"', false)
        ->assertSee('data-sort-state="desc"', false);

    $descContent = $desc->getContent();
    expect(strpos($descContent, 'ZZZ SISWA'))->toBeLessThan(strpos($descContent, 'AAA SISWA'));
});

test('yayasan tagihan siswa pagination shows jump controls', function () {
    $siswa = Scctcust::query()->create([
        'NOCUST' => '160000001',
        'NMCUST' => 'SISWA PAGINATE',
        'STCUST' => '1',
        'CODE01' => '16',
        'DESC02' => 'A',
    ]);

    foreach (range(1, 30) as $i) {
        Scctbill::query()->create([
            'AA' => 2000 + $i,
            'CUSTID' => $siswa->CUSTID,
            'BILLCD' => '2026/p-'.$i,
            'BILLAC' => '202601',
            'BILLNM' => 'SPP',
            'BILLPAID' => 0,
            'BILLAM' => 1000 * $i,
            'PAYMENTLEFT' => 1000 * $i,
            'INSTALLMENT' => '0',
            'isINSTALLABLE' => '0',
            'PAIDST' => '0',
            'FUrutan' => $i,
            'FTGLTagihan' => '2026-01-01 10:00:00',
            'BTA' => '2026/2027',
            'DISCAM' => 0,
            'CUTAM' => 0,
        ]);
    }

    $this->actingAs(tagihanSiswaYayasanUser())
        ->get(route('yayasan.tagihan-siswa.index', ['page' => 2]))
        ->assertOk()
        ->assertSee('Ke halaman')
        ->assertSee('Go')
        ->assertSee('Menampilkan');
});
