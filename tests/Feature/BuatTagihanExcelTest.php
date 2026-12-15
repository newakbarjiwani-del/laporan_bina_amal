<?php

use App\Models\CyberKey;
use App\Models\MstSekolah;
use App\Models\MstTagihan;
use App\Models\MstThnAka;
use App\Models\Scctbill;
use App\Models\Scctcust;
use App\Support\SimpleXlsx;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;

uses(RefreshDatabase::class);

function tagihanExcelAdmfakUser(): CyberKey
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

function tagihanExcelYayasanUser(): CyberKey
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
 * @return array{siswa: Scctcust, tagihan: MstTagihan}
 */
function seedBuatTagihanExcel(): array
{
    MstSekolah::query()->create([
        'id' => 24,
        'CODE01' => '24',
        'DESC01' => 'SDIT BINA AMAL 04',
    ]);

    MstSekolah::query()->create([
        'id' => 14,
        'CODE01' => '14',
        'DESC01' => 'TKIT BINA AMAL',
    ]);

    MstThnAka::query()->create([
        'urut' => 1,
        'thn_aka' => '2026/2027',
    ]);

    $tagihan = MstTagihan::query()->create([
        'urut' => 10,
        'tagihan' => 'BPI',
        'kode' => 'BPI01',
        'isINSTALLMENT' => '1',
        'CODE01' => '24',
        'Priority' => 2,
    ]);

    MstTagihan::query()->create([
        'urut' => 11,
        'tagihan' => 'SPP TK',
        'kode' => 'SPPTK',
        'isINSTALLMENT' => '0',
        'CODE01' => '14',
        'Priority' => 1,
    ]);

    $siswa = Scctcust::query()->create([
        'NOCUST' => '11111115',
        'NMCUST' => 'ICT TEST 5',
        'STCUST' => '1',
        'CODE01' => '24',
        'DESC01' => 'SDIT BINA AMAL 04',
        'DESC02' => 'KELAS 1',
        'DESC03' => 'ADAM',
    ]);

    Scctcust::query()->create([
        'NOCUST' => '1401001',
        'NMCUST' => 'ANAK TKIT',
        'STCUST' => '1',
        'CODE01' => '14',
        'DESC01' => 'TKIT BINA AMAL',
    ]);

    return compact('siswa', 'tagihan');
}

function makeTagihanXlsx(?string $ket = 'diskon 450.000', ?string $nis = '11111115', ?string $nama = 'ICT TEST 5'): UploadedFile
{
    $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'buat-tagihan-'.uniqid('', true).'.xlsx';

    SimpleXlsx::write($path, [
        ['NIS', 'NAMA', 'NOMINAL', 'DISKON', 'NOMINALASLI', 'KET'],
        [$nis, $nama, 550000, 450000, 1000000, $ket],
    ]);

    return new UploadedFile($path, 'buat-tagihan.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
}

test('admfak can open buat tagihan excel and download template', function () {
    seedBuatTagihanExcel();

    $this->actingAs(tagihanExcelAdmfakUser())
        ->get(route('admfak.buat-tagihan-excel.index'))
        ->assertOk()
        ->assertSee('Buat Tagihan Excel')
        ->assertSee('Download Template')
        ->assertSee('BPI')
        ->assertDontSee('SPP TK');

    $response = $this->actingAs(tagihanExcelAdmfakUser())
        ->get(route('admfak.buat-tagihan-excel.template'))
        ->assertOk()
        ->assertHeader('content-disposition');

    $temp = tempnam(sys_get_temp_dir(), 'tpl').'.xlsx';
    file_put_contents($temp, $response->streamedContent());
    $rows = SimpleXlsx::read($temp);
    @unlink($temp);

    expect($rows[0] ?? [])->toBe(['NIS', 'NAMA', 'NOMINAL', 'DISKON', 'NOMINALASLI', 'KET'])
        ->and($rows[1][1] ?? null)->toBe('ICT TEST 5');
});

test('yayasan cannot open admfak buat tagihan excel', function () {
    $this->actingAs(tagihanExcelYayasanUser())
        ->get(route('admfak.buat-tagihan-excel.index'))
        ->assertForbidden();
});

test('periode must be six-digit year month', function () {
    seedBuatTagihanExcel();

    $this->actingAs(tagihanExcelAdmfakUser())
        ->from(route('admfak.buat-tagihan-excel.index'))
        ->post(route('admfak.buat-tagihan-excel.upload'), [
            'CODE01' => '24',
            'periode' => '202613',
            'thn_aka' => '2026/2027',
            'tagihan_urut' => 10,
            'file' => makeTagihanXlsx(),
        ])
        ->assertRedirect()
        ->assertSessionHasErrors('periode');
});

test('admfak can upload excel and see preview', function () {
    seedBuatTagihanExcel();

    $this->actingAs(tagihanExcelAdmfakUser())
        ->post(route('admfak.buat-tagihan-excel.upload'), [
            'CODE01' => '24',
            'periode' => '202612',
            'thn_aka' => '2026/2027',
            'tagihan_urut' => 10,
            'file' => makeTagihanXlsx(),
        ])
        ->assertRedirect(route('admfak.buat-tagihan-excel.preview'));

    $this->actingAs(tagihanExcelAdmfakUser())
        ->get(route('admfak.buat-tagihan-excel.preview'))
        ->assertOk()
        ->assertSee('Preview Buat Tagihan')
        ->assertSee('11111115')
        ->assertSee('ICT TEST 5')
        ->assertSee('550.000')
        ->assertSee('450.000')
        ->assertSee('1.000.000')
        ->assertSee('diskon 450.000')
        ->assertSee('202612')
        ->assertSee('2026/2027')
        ->assertSee('BPI')
        ->assertSee('Siap dibuat');
});

test('admfak can confirm preview and create scctbill', function () {
    ['siswa' => $siswa] = seedBuatTagihanExcel();

    $this->freezeTime();

    $this->actingAs(tagihanExcelAdmfakUser())
        ->post(route('admfak.buat-tagihan-excel.upload'), [
            'CODE01' => '24',
            'periode' => '202612',
            'thn_aka' => '2026/2027',
            'tagihan_urut' => 10,
            'file' => makeTagihanXlsx(),
        ]);

    $this->actingAs(tagihanExcelAdmfakUser())
        ->post(route('admfak.buat-tagihan-excel.confirm'))
        ->assertRedirect(route('admfak.buat-tagihan-excel.result'));

    $this->actingAs(tagihanExcelAdmfakUser())
        ->get(route('admfak.buat-tagihan-excel.result'))
        ->assertOk()
        ->assertSee('Hasil Buat Tagihan')
        ->assertSee('Berhasil dibuat')
        ->assertSee('ICT TEST 5');

    $this->assertDatabaseHas('scctbill', [
        'CUSTID' => $siswa->CUSTID,
        'BILLCD' => 'BPI01',
        'BILLAC' => '202612',
        'BILLNM' => 'BPI',
        'BILLAM' => 1000000,
        'PAYMENTLEFT' => 550000,
        'DISCAM' => 450000,
        'PAIDST' => '0',
        'FSTSBolehBayar' => 1,
        'FUrutan' => 2,
        'isINSTALLABLE' => '1',
        'BTA' => '2026/2027',
        'CUTAM_REASON' => 'diskon 450.000',
    ]);
});

test('unknown nis is skipped on preview and not inserted', function () {
    seedBuatTagihanExcel();

    $this->actingAs(tagihanExcelAdmfakUser())
        ->post(route('admfak.buat-tagihan-excel.upload'), [
            'CODE01' => '24',
            'periode' => '202612',
            'thn_aka' => '2026/2027',
            'tagihan_urut' => 10,
            'file' => makeTagihanXlsx('ket', '99999999', 'TIDAK ADA'),
        ])
        ->assertRedirect(route('admfak.buat-tagihan-excel.preview'));

    $this->actingAs(tagihanExcelAdmfakUser())
        ->get(route('admfak.buat-tagihan-excel.preview'))
        ->assertOk()
        ->assertSee('Siswa tidak ditemukan di sekolah ini.');

    $this->actingAs(tagihanExcelAdmfakUser())
        ->post(route('admfak.buat-tagihan-excel.confirm'))
        ->assertRedirect(route('admfak.buat-tagihan-excel.result'));

    expect(Scctbill::query()->count())->toBe(0);
});

test('admfak cannot create bill for student of another school', function () {
    seedBuatTagihanExcel();

    $this->actingAs(tagihanExcelAdmfakUser())
        ->post(route('admfak.buat-tagihan-excel.upload'), [
            'CODE01' => '24',
            'periode' => '202612',
            'thn_aka' => '2026/2027',
            'tagihan_urut' => 10,
            'file' => makeTagihanXlsx('ket', '1401001', 'ANAK TKIT'),
        ]);

    $this->actingAs(tagihanExcelAdmfakUser())
        ->get(route('admfak.buat-tagihan-excel.preview'))
        ->assertOk()
        ->assertSee('Siswa tidak ditemukan di sekolah ini.');
});

test('admfak cannot use master tagihan of another school', function () {
    seedBuatTagihanExcel();

    $this->actingAs(tagihanExcelAdmfakUser())
        ->from(route('admfak.buat-tagihan-excel.index'))
        ->post(route('admfak.buat-tagihan-excel.upload'), [
            'CODE01' => '24',
            'periode' => '202612',
            'thn_aka' => '2026/2027',
            'tagihan_urut' => 11,
            'file' => makeTagihanXlsx(),
        ])
        ->assertRedirect()
        ->assertSessionHasErrors('tagihan_urut');
});

test('existing bill for same period is skipped', function () {
    ['siswa' => $siswa] = seedBuatTagihanExcel();

    Scctbill::query()->create([
        'AA' => 900,
        'CUSTID' => $siswa->CUSTID,
        'BILLCD' => 'BPI01',
        'BILLAC' => '202612',
        'BILLNM' => 'BPI',
        'BILLAM' => 1000000,
        'PAYMENTLEFT' => 1000000,
        'PAIDST' => '0',
        'FSTSBolehBayar' => 1,
        'BTA' => '2026/2027',
    ]);

    $this->actingAs(tagihanExcelAdmfakUser())
        ->post(route('admfak.buat-tagihan-excel.upload'), [
            'CODE01' => '24',
            'periode' => '202612',
            'thn_aka' => '2026/2027',
            'tagihan_urut' => 10,
            'file' => makeTagihanXlsx(),
        ]);

    $this->actingAs(tagihanExcelAdmfakUser())
        ->get(route('admfak.buat-tagihan-excel.preview'))
        ->assertOk()
        ->assertSee('Tagihan periode ini sudah ada.');
});

test('keterangan in preview is escaped', function () {
    seedBuatTagihanExcel();

    $this->actingAs(tagihanExcelAdmfakUser())
        ->post(route('admfak.buat-tagihan-excel.upload'), [
            'CODE01' => '24',
            'periode' => '202612',
            'thn_aka' => '2026/2027',
            'tagihan_urut' => 10,
            'file' => makeTagihanXlsx("<script>alert('xss')</script>"),
        ]);

    $this->actingAs(tagihanExcelAdmfakUser())
        ->get(route('admfak.buat-tagihan-excel.preview'))
        ->assertOk()
        ->assertDontSee("<script>alert('xss')</script>", false)
        ->assertSee('&lt;script&gt;', false);
});
