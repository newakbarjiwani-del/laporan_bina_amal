<?php

use App\Models\CyberKey;
use App\Models\Scctcust;
use App\Models\SmUser;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function dataSiswaYayasanUser(): CyberKey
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

function dataSiswaUnitUser(): CyberKey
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

function seedDataSiswa(): Scctcust
{
    return Scctcust::query()->create([
        'NOCUST' => '142425030',
        'NMCUST' => 'YUSYA AZZIKRA',
        'NUM2ND' => 'REG-001',
        'STCUST' => '1',
        'CODE01' => '14',
        'DESC01' => 'TKIT BINA AMAL',
        'CODE02' => 'TK IT BINA AMAL',
        'DESC02' => 'B',
        'CODE03' => '104',
        'DESC03' => 'B1',
        'CODE04' => 'P',
        'DESC04' => '2026/2027',
        'DESC05' => 'Semarang',
        'GENUS' => 'ORTU YUSYA',
        'NO_WA' => '081234567890',
    ]);
}

test('yayasan can view data siswa with mapped columns and va numbers', function () {
    seedDataSiswa();

    $this->actingAs(dataSiswaYayasanUser())
        ->get(route('yayasan.data-siswa.index'))
        ->assertOk()
        ->assertSee('Data Siswa')
        ->assertSee('142425030')
        ->assertSee('YUSYA AZZIKRA')
        ->assertSee('501214142425030')
        ->assertSee('187614142425030')
        ->assertSee('REG-001')
        ->assertSee('TK IT BINA AMAL')
        ->assertSee('B1')
        ->assertSee('2026/2027')
        ->assertSee('ORTU YUSYA')
        ->assertSee('081234567890')
        ->assertSee('Aktif');
});

test('non yayasan cannot access data siswa', function () {
    $this->actingAs(dataSiswaUnitUser())
        ->get(route('yayasan.data-siswa.index'))
        ->assertForbidden();
});

test('yayasan can open a specific data siswa page', function () {
    foreach (range(1, 30) as $i) {
        Scctcust::query()->create([
            'NOCUST' => '16'.str_pad((string) $i, 7, '0', STR_PAD_LEFT),
            'NMCUST' => 'SISWA '.$i,
            'STCUST' => '1',
            'CODE01' => '16',
            'DESC04' => '2026/2027',
        ]);
    }

    $this->actingAs(dataSiswaYayasanUser())
        ->get(route('yayasan.data-siswa.index', ['page' => 2]))
        ->assertOk()
        ->assertSee('Ke halaman')
        ->assertSee('Go')
        ->assertSee('value="2"', false)
        ->assertSee('Menampilkan');
});

test('yayasan can filter data siswa by angkatan kelas and search', function () {
    seedDataSiswa();

    Scctcust::query()->create([
        'NOCUST' => '131234567',
        'NMCUST' => 'ANAK LAIN',
        'NUM2ND' => '-',
        'STCUST' => '1',
        'CODE01' => '13',
        'DESC01' => 'KBIT BINA AMAL',
        'CODE02' => 'KB IT BINA AMAL',
        'DESC02' => 'A',
        'CODE03' => '100',
        'DESC03' => 'A1',
        'CODE04' => 'L',
        'DESC04' => '2025/2026',
        'DESC05' => 'Semarang',
        'GENUS' => 'ORTU LAIN',
        'NO_WA' => null,
    ]);

    $this->actingAs(dataSiswaYayasanUser())
        ->get(route('yayasan.data-siswa.index', [
            'angkatan' => '2026/2027',
            'kelompok' => 'B1',
            'kelas' => '14||B',
            'q' => 'YUSYA',
        ]))
        ->assertOk()
        ->assertSee('Tahun angkatan')
        ->assertSee('Kelompok')
        ->assertSee('Kelas (unit + kelas)')
        ->assertSee('YUSYA AZZIKRA')
        ->assertDontSee('ANAK LAIN');
});

test('yayasan can reset siswa password in sm_user', function () {
    $siswa = seedDataSiswa();

    SmUser::query()->create([
        'userlogin' => $siswa->NOCUST,
        'kunci' => 'oldhash',
        'ket' => 'Input',
        'CODE01' => '14',
    ]);

    $this->actingAs(dataSiswaYayasanUser())
        ->post(route('yayasan.data-siswa.reset-password', $siswa), [
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])
        ->assertRedirect(route('yayasan.data-siswa.index'))
        ->assertSessionHas('status');

    $this->assertDatabaseHas('sm_user', [
        'userlogin' => '142425030',
        'kunci' => sha1('rahasia123'),
    ]);
});
