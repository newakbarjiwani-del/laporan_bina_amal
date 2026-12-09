<?php

use App\Models\CyberKey;
use App\Models\MstSekolah;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function masterYayasanUser(): CyberKey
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

test('yayasan can view master sekolah list', function () {
    MstSekolah::query()->create([
        'id' => 1,
        'CODE01' => '12',
        'DESC01' => 'TPA BINA AMAL',
        'Rek' => '1234567890',
    ]);

    $this->actingAs(masterYayasanUser())
        ->get(route('yayasan.master.sekolah.index'))
        ->assertOk()
        ->assertSee('Master Sekolah')
        ->assertSee('TPA BINA AMAL')
        ->assertSee('12')
        ->assertSee('1234567890');
});

test('yayasan can open create sekolah form', function () {
    $this->actingAs(masterYayasanUser())
        ->get(route('yayasan.master.sekolah.create'))
        ->assertOk()
        ->assertSee('Tambah Sekolah');
});

test('yayasan can store a new sekolah', function () {
    MstSekolah::query()->create([
        'id' => 1,
        'CODE01' => '12',
        'DESC01' => 'TPA BINA AMAL',
    ]);

    $this->actingAs(masterYayasanUser())
        ->post(route('yayasan.master.sekolah.store'), [
            'CODE01' => '25',
            'DESC01' => 'SDIT BINA AMAL 05',
            'Rek' => '99887766',
        ])
        ->assertRedirect(route('yayasan.master.sekolah.index'))
        ->assertSessionHas('status');

    $this->assertDatabaseHas('mst_sekolah', [
        'id' => 2,
        'CODE01' => '25',
        'DESC01' => 'SDIT BINA AMAL 05',
        'Rek' => '99887766',
    ]);
});

test('store sekolah validates unique kode unit', function () {
    MstSekolah::query()->create([
        'id' => 1,
        'CODE01' => '12',
        'DESC01' => 'TPA BINA AMAL',
    ]);

    $this->actingAs(masterYayasanUser())
        ->from(route('yayasan.master.sekolah.create'))
        ->post(route('yayasan.master.sekolah.store'), [
            'CODE01' => '12',
            'DESC01' => 'Duplikat',
        ])
        ->assertRedirect(route('yayasan.master.sekolah.create'))
        ->assertSessionHasErrors('CODE01');
});

test('non yayasan cannot store sekolah', function () {
    $user = CyberKey::query()->create([
        'urut' => 5,
        'users' => 'admin',
        'kunci' => 'kltg',
        'fid' => '',
        'ket' => 'Super Admin',
        'kel' => 'admin',
        'password' => null,
    ]);

    $this->actingAs($user)
        ->post(route('yayasan.master.sekolah.store'), [
            'CODE01' => '25',
            'DESC01' => 'SDIT BINA AMAL 05',
        ])
        ->assertForbidden();
});
