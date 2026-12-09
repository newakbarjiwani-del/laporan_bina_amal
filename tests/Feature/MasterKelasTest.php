<?php

use App\Models\CyberKey;
use App\Models\MstKelas;
use App\Models\MstSekolah;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function kelasYayasanUser(): CyberKey
{
    return CyberKey::query()->create([
        'urut' => 16,
        'users' => 'yayasan',
        'kunci' => 'kltg',
        'fid' => '',
        'ket' => 'YAYASAN',
        'kel' => 'admyys',
        'password' => null,
        'unit_id' => null,
    ]);
}

function kelasUnitUser(): CyberKey
{
    return CyberKey::query()->create([
        'urut' => 20,
        'users' => 'unit01',
        'kunci' => 'kltg',
        'fid' => '',
        'ket' => 'UNIT',
        'kel' => 'admfak',
        'password' => null,
        'unit_id' => '12',
    ]);
}

test('yayasan can view master kelas list with mapped columns', function () {
    MstKelas::query()->create([
        'id' => 1,
        'kelas' => 'ADAM',
        'jenjang' => 'KELAS 1',
        'unit' => 'SDIT BINA AMAL 04',
        'kelompok' => null,
        'CODE01' => '24',
    ]);

    $this->actingAs(kelasYayasanUser())
        ->get(route('yayasan.master.kelas.index'))
        ->assertOk()
        ->assertSee('Master Kelas')
        ->assertSee('SDIT BINA AMAL 04')
        ->assertSee('KELAS 1')
        ->assertSee('ADAM');
});

test('non yayasan cannot access master kelas', function () {
    $this->actingAs(kelasUnitUser())
        ->get(route('yayasan.master.kelas.index'))
        ->assertForbidden();
});

test('yayasan can open create kelas form', function () {
    MstSekolah::query()->create([
        'id' => 1,
        'CODE01' => '24',
        'DESC01' => 'SDIT BINA AMAL 04',
    ]);

    $this->actingAs(kelasYayasanUser())
        ->get(route('yayasan.master.kelas.create'))
        ->assertOk()
        ->assertSee('Tambah Kelas')
        ->assertSee('SDIT BINA AMAL 04');
});

test('yayasan can store a new kelas from selected sekolah', function () {
    MstSekolah::query()->create([
        'id' => 1,
        'CODE01' => '24',
        'DESC01' => 'SDIT BINA AMAL 04',
    ]);

    $this->actingAs(kelasYayasanUser())
        ->post(route('yayasan.master.kelas.store'), [
            'CODE01' => '24',
            'jenjang' => 'KELAS 2',
            'kelas' => 'MUSA',
        ])
        ->assertRedirect(route('yayasan.master.kelas.index'))
        ->assertSessionHas('status');

    $this->assertDatabaseHas('mst_kelas', [
        'id' => 1,
        'unit' => 'SDIT BINA AMAL 04',
        'jenjang' => 'KELAS 2',
        'kelas' => 'MUSA',
        'CODE01' => '24',
        'kelompok' => null,
    ]);
});

test('store kelas rejects unknown sekolah', function () {
    $this->actingAs(kelasYayasanUser())
        ->from(route('yayasan.master.kelas.create'))
        ->post(route('yayasan.master.kelas.store'), [
            'CODE01' => '99',
            'jenjang' => 'KELAS 1',
            'kelas' => 'ADAM',
        ])
        ->assertRedirect(route('yayasan.master.kelas.create'))
        ->assertSessionHasErrors('CODE01');
});

test('admfak with fid only sees master kelas for matching sekolah', function () {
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
        'id' => 1,
        'kelas' => 'MUHAMMAD',
        'jenjang' => 'A',
        'unit' => 'TKIT BINA AMAL',
        'kelompok' => null,
        'CODE01' => '14',
    ]);

    MstKelas::query()->create([
        'id' => 2,
        'kelas' => 'ALUMNI',
        'jenjang' => 'ALUMNI',
        'unit' => 'KBIT BINA AMAL 03',
        'kelompok' => null,
        'CODE01' => '15',
    ]);

    $user = CyberKey::query()->create([
        'urut' => 30,
        'users' => 'tkit',
        'kunci' => 'kltg',
        'fid' => '14',
        'ket' => 'tkit',
        'kel' => 'admfak',
        'password' => null,
        'unit_id' => '14',
    ]);

    $this->actingAs($user)
        ->get(route('admfak.master.kelas.index'))
        ->assertOk()
        ->assertSee('TKIT BINA AMAL')
        ->assertSee('MUHAMMAD')
        ->assertDontSee('KBIT BINA AMAL 03');

    $this->actingAs($user)
        ->get(route('admfak.master.kelas.create'))
        ->assertOk()
        ->assertSee('TKIT BINA AMAL')
        ->assertDontSee('KBIT BINA AMAL 03');
});

test('admfak can store kelas only for own sekolah', function () {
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

    $user = CyberKey::query()->create([
        'urut' => 31,
        'users' => 'tkit',
        'kunci' => 'kltg',
        'fid' => '14',
        'ket' => 'tkit',
        'kel' => 'admfak',
        'password' => null,
        'unit_id' => '14',
    ]);

    $this->actingAs($user)
        ->post(route('admfak.master.kelas.store'), [
            'CODE01' => '14',
            'jenjang' => 'KELAS 1',
            'kelas' => 'ADAM',
        ])
        ->assertRedirect(route('admfak.master.kelas.index'))
        ->assertSessionHas('status');

    $this->assertDatabaseHas('mst_kelas', [
        'CODE01' => '14',
        'jenjang' => 'KELAS 1',
        'kelas' => 'ADAM',
    ]);

    $this->actingAs($user)
        ->from(route('admfak.master.kelas.create'))
        ->post(route('admfak.master.kelas.store'), [
            'CODE01' => '15',
            'jenjang' => 'KELAS 2',
            'kelas' => 'HAWA',
        ])
        ->assertRedirect(route('admfak.master.kelas.create'))
        ->assertSessionHasErrors('CODE01');
});
