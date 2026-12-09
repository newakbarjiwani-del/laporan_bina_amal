<?php

use App\Models\CyberKey;
use App\Models\MstSekolah;
use App\Models\Scctcust;
use App\Support\SimpleXlsx;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;

uses(RefreshDatabase::class);

function kartuAdmfakUser(): CyberKey
{
    return CyberKey::query()->create([
        'urut' => ((int) CyberKey::query()->max('urut')) + 1,
        'users' => 'kbit',
        'kunci' => 'kltg',
        'fid' => '13',
        'ket' => 'kbit',
        'kel' => 'admfak',
        'password' => null,
        'unit_id' => '13',
    ]);
}

function seedSettingKartu(): Scctcust
{
    MstSekolah::query()->create([
        'id' => 99,
        'CODE01' => '13',
        'DESC01' => 'KBIT BINA AMAL',
    ]);

    MstSekolah::query()->create([
        'id' => 24,
        'CODE01' => '24',
        'DESC01' => 'SDIT BINA AMAL 04',
    ]);

    $siswa = Scctcust::query()->create([
        'NOCUST' => '131234570',
        'NMCUST' => 'GARIN',
        'STCUST' => '1',
        'CODE01' => '13',
        'DESC01' => 'KBIT BINA AMAL',
        'DESC02' => 'A',
        'DESC03' => 'MUHAMMAD',
        'DESC04' => '2024/2025',
    ]);

    Scctcust::query()->create([
        'NOCUST' => '240326003',
        'NMCUST' => 'ANAK SDIT',
        'STCUST' => '1',
        'CODE01' => '24',
        'DESC01' => 'SDIT BINA AMAL 04',
        'DESC02' => 'KELAS 1',
        'DESC03' => 'ADAM',
    ]);

    return $siswa;
}

function makeKartuXlsx(string $nis, string $nama, string $noKartu, string $pin): UploadedFile
{
    $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'setting-kartu-'.uniqid('', true).'.xlsx';

    SimpleXlsx::write($path, [
        ['IDKEU(NIS)', 'Nama', 'NO KARTU', 'PIN'],
        [$nis, $nama, $noKartu, $pin],
    ]);

    return new UploadedFile($path, 'setting-kartu.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
}

test('admfak can open setting kartu and lihat siswa', function () {
    seedSettingKartu();

    $this->actingAs(kartuAdmfakUser())
        ->get(route('admfak.cashless.setting-kartu.index'))
        ->assertOk()
        ->assertSee('Setting Daftar Kartu Siswa')
        ->assertSee('No Induk Siswa')
        ->assertSee('Import Excel');

    $this->actingAs(kartuAdmfakUser())
        ->get(route('admfak.cashless.setting-kartu.index', ['no_induk' => '131234570']))
        ->assertOk()
        ->assertSee('GARIN')
        ->assertSee('131234570');
});

test('admfak can simpan kartu siswa', function () {
    $siswa = seedSettingKartu();

    $this->actingAs(kartuAdmfakUser())
        ->post(route('admfak.cashless.setting-kartu.store'), [
            'no_induk' => '131234570',
            'no_kartu' => 'RFID001',
            'pin' => '123',
        ])
        ->assertRedirect(route('admfak.cashless.setting-kartu.index', ['no_induk' => '131234570']))
        ->assertSessionHas('status');

    $this->assertDatabaseHas('sm_pin', [
        'CUSTID' => $siswa->CUSTID,
        'PID' => 'RFID001',
        'PIN' => '123',
        'CODE01' => '13',
    ]);
});

test('admfak can import kartu from excel', function () {
    $siswa = seedSettingKartu();

    $this->actingAs(kartuAdmfakUser())
        ->post(route('admfak.cashless.setting-kartu.open'), [
            'file' => makeKartuXlsx('131234570', 'GARIN', 'KARTU99', '321'),
        ])
        ->assertRedirect(route('admfak.cashless.setting-kartu.index'))
        ->assertSessionHas('status');

    $this->actingAs(kartuAdmfakUser())
        ->get(route('admfak.cashless.setting-kartu.index'))
        ->assertOk()
        ->assertSee('GARIN')
        ->assertSee('KARTU99')
        ->assertSee('Cocok');

    $this->actingAs(kartuAdmfakUser())
        ->post(route('admfak.cashless.setting-kartu.update-import'))
        ->assertRedirect()
        ->assertSessionHas('status');

    $this->assertDatabaseHas('sm_pin', [
        'CUSTID' => $siswa->CUSTID,
        'PID' => 'KARTU99',
        'PIN' => '321',
    ]);
});

test('admfak cannot lihat siswa outside school', function () {
    seedSettingKartu();

    $this->actingAs(kartuAdmfakUser())
        ->get(route('admfak.cashless.setting-kartu.index', ['no_induk' => '240326003']))
        ->assertOk()
        ->assertDontSee('ANAK SDIT');
});

test('non portal user cannot access setting kartu', function () {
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
        ->get(route('yayasan.cashless.setting-kartu.index'))
        ->assertForbidden();
});
