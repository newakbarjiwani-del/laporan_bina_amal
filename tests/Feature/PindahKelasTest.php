<?php

use App\Models\CyberKey;
use App\Models\MstKelas;
use App\Models\MstSekolah;
use App\Models\Scctcust;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function pindahYayasanUser(): CyberKey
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

function pindahAdmfakUser(): CyberKey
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

function seedPindahKelasFixtures(): void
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

    MstKelas::query()->create([
        'id' => 101,
        'kelas' => 'MUHAMMAD',
        'jenjang' => 'A',
        'unit' => 'TKIT BINA AMAL',
        'kelompok' => null,
        'CODE01' => '14',
    ]);

    MstKelas::query()->create([
        'id' => 102,
        'kelas' => 'ADAM',
        'jenjang' => 'B',
        'unit' => 'TKIT BINA AMAL',
        'kelompok' => null,
        'CODE01' => '14',
    ]);

    MstKelas::query()->create([
        'id' => 201,
        'kelas' => 'ALUMNI',
        'jenjang' => 'ALUMNI',
        'unit' => 'KBIT BINA AMAL 03',
        'kelompok' => null,
        'CODE01' => '15',
    ]);

    Scctcust::query()->create([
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
    ]);

    Scctcust::query()->create([
        'NOCUST' => '1401002',
        'NMCUST' => 'ANAK TKIT DUA',
        'NUM2ND' => '-',
        'STCUST' => '1',
        'CODE01' => '14',
        'DESC01' => 'TKIT BINA AMAL',
        'CODE02' => 'TKIT BINA AMAL',
        'DESC02' => 'A',
        'CODE03' => '101',
        'DESC03' => 'MUHAMMAD',
        'DESC04' => '2025/2026',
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
    ]);
}

test('admfak can open pindah kelas and only sees own school classes and students', function () {
    seedPindahKelasFixtures();

    $this->actingAs(pindahAdmfakUser())
        ->get(route('admfak.pindah-kelas.index'))
        ->assertOk()
        ->assertSee('Pindah Kelas')
        ->assertSee('MUHAMMAD')
        ->assertSee('ADAM')
        ->assertDontSee('ALUMNI');

    $this->actingAs(pindahAdmfakUser())
        ->get(route('admfak.pindah-kelas.index', [
            'kelas_asal' => 101,
            'cari' => 1,
        ]))
        ->assertOk()
        ->assertSee('ANAK TKIT SATU')
        ->assertSee('ANAK TKIT DUA')
        ->assertDontSee('ANAK KBIT')
        ->assertSee('IDKEU')
        ->assertSee('No Pendaftaran')
        ->assertSee('Tahun Masuk')
        ->assertSee('2024/2025')
        ->assertSee('2025/2026');
});

test('admfak can pindah parsial selected students', function () {
    seedPindahKelasFixtures();

    $first = Scctcust::query()->where('NOCUST', '1401001')->firstOrFail();
    $second = Scctcust::query()->where('NOCUST', '1401002')->firstOrFail();

    $this->actingAs(pindahAdmfakUser())
        ->post(route('admfak.pindah-kelas.move'), [
            'mode' => 'parsial',
            'kelas_asal' => 101,
            'kelas_tujuan' => 102,
            'custids' => [$first->CUSTID],
        ])
        ->assertRedirect(route('admfak.pindah-kelas.index', [
            'kelas_asal' => 102,
            'kelas_tujuan' => 102,
            'cari' => 1,
        ]))
        ->assertSessionHas('status');

    $this->assertDatabaseHas('scctcust', [
        'CUSTID' => $first->CUSTID,
        'CODE03' => '102',
        'DESC02' => 'B',
        'DESC03' => 'ADAM',
        'CODE02' => 'TKIT BINA AMAL',
    ]);

    $this->assertDatabaseHas('scctcust', [
        'CUSTID' => $second->CUSTID,
        'CODE03' => '101',
        'DESC03' => 'MUHAMMAD',
    ]);
});

test('admfak can pindah jamak all matched students', function () {
    seedPindahKelasFixtures();

    $this->actingAs(pindahAdmfakUser())
        ->post(route('admfak.pindah-kelas.move'), [
            'mode' => 'jamak',
            'kelas_asal' => 101,
            'kelas_tujuan' => 102,
        ])
        ->assertRedirect()
        ->assertSessionHas('status');

    $this->assertDatabaseHas('scctcust', [
        'NOCUST' => '1401001',
        'CODE03' => '102',
        'DESC03' => 'ADAM',
    ]);

    $this->assertDatabaseHas('scctcust', [
        'NOCUST' => '1401002',
        'CODE03' => '102',
        'DESC03' => 'ADAM',
    ]);
});

test('admfak cannot move students to another school class', function () {
    seedPindahKelasFixtures();

    $this->actingAs(pindahAdmfakUser())
        ->from(route('admfak.pindah-kelas.index', ['kelas_asal' => 101, 'cari' => 1]))
        ->post(route('admfak.pindah-kelas.move'), [
            'mode' => 'jamak',
            'kelas_asal' => 101,
            'kelas_tujuan' => 201,
        ])
        ->assertRedirect()
        ->assertSessionHasErrors('kelas_tujuan');
});

test('pindah parsial requires selected students', function () {
    seedPindahKelasFixtures();

    $this->actingAs(pindahAdmfakUser())
        ->from(route('admfak.pindah-kelas.index', ['kelas_asal' => 101, 'cari' => 1]))
        ->post(route('admfak.pindah-kelas.move'), [
            'mode' => 'parsial',
            'kelas_asal' => 101,
            'kelas_tujuan' => 102,
            'custids' => [],
        ])
        ->assertRedirect()
        ->assertSessionHasErrors('custids');
});

test('yayasan can open pindah kelas for all schools', function () {
    seedPindahKelasFixtures();

    $this->actingAs(pindahYayasanUser())
        ->get(route('yayasan.pindah-kelas.index', [
            'kelas_asal' => 201,
            'cari' => 1,
        ]))
        ->assertOk()
        ->assertSee('ANAK KBIT')
        ->assertSee('ALUMNI');
});

test('non portal user cannot access pindah kelas', function () {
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
        ->get(route('yayasan.pindah-kelas.index'))
        ->assertForbidden();
});
