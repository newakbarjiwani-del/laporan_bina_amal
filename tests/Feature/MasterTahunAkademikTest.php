<?php

use App\Models\CyberKey;
use App\Models\MstThnAka;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function tahunYayasanUser(): CyberKey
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

function tahunUnitUser(): CyberKey
{
    return CyberKey::query()->create([
        'urut' => 21,
        'users' => 'unit01',
        'kunci' => 'kltg',
        'fid' => '',
        'ket' => 'UNIT',
        'kel' => 'admfak',
        'password' => null,
        'unit_id' => '12',
    ]);
}

test('yayasan can view tahun akademik list', function () {
    MstThnAka::query()->create([
        'urut' => 1,
        'thn_aka' => '2025/2026 - GANJIL',
    ]);

    $this->actingAs(tahunYayasanUser())
        ->get(route('yayasan.master.tahun-akademik.index'))
        ->assertOk()
        ->assertSee('Tahun Akademik')
        ->assertSee('2025/2026 - GANJIL');
});

test('non yayasan cannot access tahun akademik', function () {
    $this->actingAs(tahunUnitUser())
        ->get(route('yayasan.master.tahun-akademik.index'))
        ->assertForbidden();
});

test('yayasan can open create tahun akademik form', function () {
    $this->actingAs(tahunYayasanUser())
        ->get(route('yayasan.master.tahun-akademik.create'))
        ->assertOk()
        ->assertSee('Tambah Tahun Akademik');
});

test('yayasan can store a new tahun akademik', function () {
    MstThnAka::query()->create([
        'urut' => 1,
        'thn_aka' => '2024/2025',
    ]);

    $this->actingAs(tahunYayasanUser())
        ->post(route('yayasan.master.tahun-akademik.store'), [
            'thn_aka' => '2026/2027 - GENAP',
        ])
        ->assertRedirect(route('yayasan.master.tahun-akademik.index'))
        ->assertSessionHas('status');

    $this->assertDatabaseHas('mst_thn_aka', [
        'urut' => 2,
        'thn_aka' => '2026/2027 - GENAP',
    ]);
});

test('store tahun akademik rejects duplicates', function () {
    MstThnAka::query()->create([
        'urut' => 1,
        'thn_aka' => '2025/2026',
    ]);

    $this->actingAs(tahunYayasanUser())
        ->from(route('yayasan.master.tahun-akademik.create'))
        ->post(route('yayasan.master.tahun-akademik.store'), [
            'thn_aka' => '2025/2026',
        ])
        ->assertRedirect(route('yayasan.master.tahun-akademik.create'))
        ->assertSessionHasErrors('thn_aka');
});
