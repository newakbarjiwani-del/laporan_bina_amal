<?php

use App\Models\CyberKey;
use App\Models\MstSekolah;
use App\Models\Scctcust;
use App\Support\SimpleXlsx;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;

uses(RefreshDatabase::class);

function waYayasanUser(): CyberKey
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

function waAdmfakUser(): CyberKey
{
    return CyberKey::query()->create([
        'urut' => ((int) CyberKey::query()->max('urut')) + 1,
        'users' => 'tkit',
        'kunci' => 'kltg',
        'fid' => '14',
        'ket' => 'tkit',
        'kel' => 'admfak',
        'password' => null,
        'unit_id' => '14',
    ]);
}

function seedWaFixtures(): Scctcust
{
    MstSekolah::query()->create([
        'id' => 14,
        'CODE01' => '14',
        'DESC01' => 'TKIT BINA AMAL',
    ]);

    MstSekolah::query()->create([
        'id' => 15,
        'CODE01' => '15',
        'DESC01' => 'KBIT BINA AMAL 03',
    ]);

    $siswa = Scctcust::query()->create([
        'NOCUST' => '1401001',
        'NMCUST' => 'ANAK TKIT SATU',
        'NUM2ND' => '-',
        'STCUST' => '1',
        'CODE01' => '14',
        'DESC01' => 'TKIT BINA AMAL',
        'CODE02' => 'TKIT BINA AMAL',
        'DESC02' => 'A',
        'CODE03' => '101',
        'DESC03' => 'MUHAMMAD',
        'DESC04' => '2024/2025',
        'NO_WA' => '080000000000',
    ]);

    Scctcust::query()->create([
        'NOCUST' => '1501001',
        'NMCUST' => 'ANAK KBIT',
        'NUM2ND' => '-',
        'STCUST' => '1',
        'CODE01' => '15',
        'DESC01' => 'KBIT BINA AMAL 03',
        'CODE02' => 'KBIT BINA AMAL 03',
        'DESC02' => 'ALUMNI',
        'CODE03' => '201',
        'DESC03' => 'ALUMNI',
        'DESC04' => '2023/2024',
        'NO_WA' => '081111111111',
    ]);

    return $siswa;
}

function makeWaXlsx(string $idKeu, string $nama, string $nowa): UploadedFile
{
    $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'update-wa-'.uniqid('', true).'.xlsx';

    SimpleXlsx::write($path, [
        ['IDKEU', 'Nama', 'NOWA'],
        [$idKeu, $nama, $nowa],
    ]);

    return new UploadedFile($path, 'update-wa.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
}

test('admfak can open update wa page and download template', function () {
    $this->actingAs(waAdmfakUser())
        ->get(route('admfak.update-wa-walsan.index'))
        ->assertOk()
        ->assertSee('Setting Nomor WA')
        ->assertSee('Open')
        ->assertSee('Update')
        ->assertSee('NOWA')
        ->assertSee('Tahun Siswa');

    $this->actingAs(waAdmfakUser())
        ->get(route('admfak.update-wa-walsan.template'))
        ->assertOk()
        ->assertHeader('content-disposition');
});

test('admfak can open excel preview matched student in own school', function () {
    $siswa = seedWaFixtures();

    $this->actingAs(waAdmfakUser())
        ->post(route('admfak.update-wa-walsan.open'), [
            'file' => makeWaXlsx((string) $siswa->CUSTID, 'ANAK TKIT SATU', '081234567890'),
        ])
        ->assertRedirect(route('admfak.update-wa-walsan.index'))
        ->assertSessionHas('status');

    $this->actingAs(waAdmfakUser())
        ->get(route('admfak.update-wa-walsan.index'))
        ->assertOk()
        ->assertSee('ANAK TKIT SATU')
        ->assertSee('081234567890')
        ->assertSee('TKIT BINA AMAL')
        ->assertSee('MUHAMMAD')
        ->assertSee('2024/2025')
        ->assertSee('Cocok')
        ->assertDontSee('ANAK KBIT');
});

test('admfak can update nowa from preview session', function () {
    $siswa = seedWaFixtures();

    $this->actingAs(waAdmfakUser())
        ->post(route('admfak.update-wa-walsan.open'), [
            'file' => makeWaXlsx((string) $siswa->CUSTID, 'ANAK TKIT SATU', '081298765432'),
        ])
        ->assertRedirect();

    $this->actingAs(waAdmfakUser())
        ->post(route('admfak.update-wa-walsan.update'))
        ->assertRedirect(route('admfak.update-wa-walsan.index'))
        ->assertSessionHas('status');

    $this->assertDatabaseHas('scctcust', [
        'CUSTID' => $siswa->CUSTID,
        'NO_WA' => '081298765432',
    ]);

    $this->assertDatabaseHas('scctcust', [
        'NOCUST' => '1501001',
        'NO_WA' => '081111111111',
    ]);
});

test('admfak cannot match student from another school', function () {
    seedWaFixtures();

    $this->actingAs(waAdmfakUser())
        ->post(route('admfak.update-wa-walsan.open'), [
            'file' => makeWaXlsx('1501001', 'ANAK KBIT', '089999999999'),
        ])
        ->assertRedirect(route('admfak.update-wa-walsan.index'));

    $this->actingAs(waAdmfakUser())
        ->get(route('admfak.update-wa-walsan.index'))
        ->assertOk()
        ->assertSee('Tidak ditemukan');

    $this->actingAs(waAdmfakUser())
        ->post(route('admfak.update-wa-walsan.update'))
        ->assertRedirect();

    $this->assertDatabaseHas('scctcust', [
        'NOCUST' => '1501001',
        'NO_WA' => '081111111111',
    ]);
});

test('yayasan can match by nocust and update', function () {
    seedWaFixtures();

    $this->actingAs(waYayasanUser())
        ->post(route('yayasan.update-wa-walsan.open'), [
            'file' => makeWaXlsx('1501001', 'ANAK KBIT', '087700001111'),
        ])
        ->assertRedirect();

    $this->actingAs(waYayasanUser())
        ->post(route('yayasan.update-wa-walsan.update'))
        ->assertRedirect()
        ->assertSessionHas('status');

    $this->assertDatabaseHas('scctcust', [
        'NOCUST' => '1501001',
        'NO_WA' => '087700001111',
    ]);
});

test('non portal user cannot access update wa', function () {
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
        ->get(route('yayasan.update-wa-walsan.index'))
        ->assertForbidden();
});
