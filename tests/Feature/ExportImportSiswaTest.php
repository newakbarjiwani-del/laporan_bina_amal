<?php

use App\Models\CyberKey;
use App\Models\MstKelas;
use App\Models\MstSekolah;
use App\Models\MstThnAka;
use App\Support\SimpleXlsx;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

function importYayasanUser(): CyberKey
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

function importUnitUser(): CyberKey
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

function seedImportPrerequisites(): void
{
    MstSekolah::query()->create([
        'id' => 1,
        'CODE01' => '12',
        'DESC01' => 'SDIT BINA AMAL 01',
    ]);

    MstKelas::query()->create([
        'id' => 7,
        'kelas' => 'ADAM',
        'jenjang' => 'KELAS 1',
        'unit' => 'SDIT BINA AMAL 01',
        'CODE01' => '12',
    ]);

    MstThnAka::query()->create([
        'urut' => 1,
        'thn_aka' => '2025/2026 - GANJIL',
    ]);
}

function makeImportXlsx(): UploadedFile
{
    $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'import-siswa-'.uniqid('', true).'.xlsx';

    SimpleXlsx::write($path, [
        ['NIS', 'NAMA', 'GENDER', 'KELAS', 'KELOMPOK', 'ANGKATAN', 'ALAMAT', 'GENUS', 'NO WA WALSAN'],
        ['001234567', 'BUDI SANTOSO', 'L', 'KELAS 1', 'ADAM', '2025/2026 - GANJIL', 'Jl. Melati 1', 'SITI', '08123456789'],
        ['001234568', 'SITI AMINAH', 'P', 'KELAS 1', 'HAWA', '2025/2026 - GANJIL', 'Jl. Mawar 2', 'AHMAD', '08129876543'],
    ]);

    return new UploadedFile($path, 'import-siswa.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
}

test('yayasan can open export import page and download template', function () {
    $this->actingAs(importYayasanUser())
        ->get(route('yayasan.export-import.index'))
        ->assertOk()
        ->assertSee('Export Import Data')
        ->assertSee('Download Template')
        ->assertSee('Unit')
        ->assertSee('NO WA WALSAN');

    $response = $this->actingAs(importYayasanUser())
        ->get(route('yayasan.export-import.template'))
        ->assertOk()
        ->assertHeader('content-disposition');

    $temp = tempnam(sys_get_temp_dir(), 'tpl').'.xlsx';
    file_put_contents($temp, $response->streamedContent());
    $rows = SimpleXlsx::read($temp);
    @unlink($temp);

    expect($rows[0] ?? [])->toBe(['NIS', 'NAMA', 'GENDER', 'KELAS', 'KELOMPOK', 'ANGKATAN', 'ALAMAT', 'GENUS', 'NO WA WALSAN'])
        ->and($rows[0] ?? [])->not->toContain('UNIT')
        ->and($rows[0] ?? [])->not->toContain('NO WA')
        ->and($rows[1][1] ?? null)->toBe('ICT TEST 5')
        ->and($rows[1][7] ?? null)->toBe('Niko')
        ->and($rows[1][8] ?? null)->toBe('081234567890');
});

test('non yayasan cannot access export import', function () {
    $this->actingAs(importUnitUser())
        ->get(route('yayasan.export-import.index'))
        ->assertForbidden();
});

test('yayasan can upload excel and see preview', function () {
    seedImportPrerequisites();

    $this->actingAs(importYayasanUser())
        ->post(route('yayasan.export-import.upload'), [
            'CODE01' => '12',
            'file' => makeImportXlsx(),
        ])
        ->assertRedirect(route('yayasan.export-import.preview'));

    $this->actingAs(importYayasanUser())
        ->get(route('yayasan.export-import.preview'))
        ->assertOk()
        ->assertSee('1234567')
        ->assertSee('BUDI SANTOSO')
        ->assertSee('SITI AMINAH')
        ->assertSee('SDIT BINA AMAL 01')
        ->assertSee('KELAS 1')
        ->assertSee('ADAM')
        ->assertSee('HAWA')
        ->assertSee('2025/2026 - GANJIL')
        ->assertSee('Jl. Melati 1')
        ->assertSee('SITI')
        ->assertSee('08123456789')
        ->assertSee('No WA Walsan')
        ->assertSee('2 baris');
});

test('yayasan can confirm import and persist siswa', function () {
    seedImportPrerequisites();

    $this->actingAs(importYayasanUser())
        ->post(route('yayasan.export-import.upload'), [
            'CODE01' => '12',
            'file' => makeImportXlsx(),
        ])
        ->assertRedirect(route('yayasan.export-import.preview'));

    $this->actingAs(importYayasanUser())
        ->post(route('yayasan.export-import.confirm'))
        ->assertRedirect(route('yayasan.export-import.result'));

    $this->actingAs(importYayasanUser())
        ->get(route('yayasan.export-import.result'))
        ->assertOk()
        ->assertSee('Hasil Import Siswa')
        ->assertSee('Berhasil ditambah')
        ->assertSee('BUDI SANTOSO');

    $this->assertDatabaseHas('scctcust', [
        'NOCUST' => '1234567',
        'NMCUST' => 'BUDI SANTOSO',
        'CODE01' => '12',
        'DESC02' => 'KELAS 1',
        'DESC03' => 'ADAM',
        'DESC04' => '2025/2026 - GANJIL',
        'CODE04' => 'L',
        'GENUS' => 'SITI',
        'NO_WA' => '08123456789',
        'CODE03' => '7',
    ]);

    $this->assertDatabaseHas('sm_user', [
        'userlogin' => '1234567',
        'CODE01' => '12',
    ]);
});

test('confirm result page explains skipped rows when class is missing', function () {
    MstSekolah::query()->create([
        'id' => 1,
        'CODE01' => '12',
        'DESC01' => 'SDIT BINA AMAL 01',
    ]);

    MstThnAka::query()->create([
        'urut' => 1,
        'thn_aka' => '2025/2026 - GANJIL',
    ]);

    $this->actingAs(importYayasanUser())
        ->post(route('yayasan.export-import.upload'), [
            'CODE01' => '12',
            'file' => makeImportXlsx(),
        ]);

    $this->actingAs(importYayasanUser())
        ->post(route('yayasan.export-import.confirm'))
        ->assertRedirect(route('yayasan.export-import.result'));

    $this->actingAs(importYayasanUser())
        ->get(route('yayasan.export-import.result'))
        ->assertOk()
        ->assertSee('Dilewati')
        ->assertSee('kelas tidak ditemukan');
});

test('confirm updates existing siswa for same angkatan', function () {
    seedImportPrerequisites();

    DB::table('scctcust')->insert([
        'NOCUST' => '1234567',
        'NMCUST' => 'BUDI LAMA',
        'NUM2ND' => '-',
        'CODE01' => '12',
        'DESC01' => 'SDIT BINA AMAL 01',
        'CODE02' => 'SDIT BINA AMAL 01',
        'DESC02' => 'KELAS 1',
        'CODE03' => '7',
        'DESC03' => 'ADAM',
        'CODE04' => 'L',
        'DESC04' => '2025/2026 - GANJIL',
        'CODE05' => '',
        'DESC05' => 'Alamat lama',
        'GENUS' => 'ORTU LAMA',
        'NO_WA' => '080000',
    ]);

    $this->actingAs(importYayasanUser())
        ->post(route('yayasan.export-import.upload'), [
            'CODE01' => '12',
            'file' => makeImportXlsx(),
        ]);

    $this->actingAs(importYayasanUser())
        ->post(route('yayasan.export-import.confirm'))
        ->assertRedirect(route('yayasan.export-import.result'));

    $this->assertDatabaseHas('scctcust', [
        'NOCUST' => '1234567',
        'NMCUST' => 'BUDI LAMA',
        'DESC05' => 'Jl. Melati 1',
        'GENUS' => 'SITI',
        'NO_WA' => '08123456789',
    ]);
});
