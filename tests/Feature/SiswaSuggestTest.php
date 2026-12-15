<?php

use App\Models\CyberKey;
use App\Models\MstSekolah;
use App\Models\Scctcust;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function siswaSuggestYayasanUser(): CyberKey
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

function siswaSuggestAdmfakUser(): CyberKey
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

test('guest cannot fetch siswa suggestions', function () {
    $this->get(route('siswa.suggest', ['q' => 'ICT']))
        ->assertRedirect(route('login'));
});

test('yayasan can suggest siswa by id keu after three characters', function () {
    Scctcust::query()->create([
        'NOCUST' => '999999901',
        'NMCUST' => 'ICT TEST 14des26',
        'STCUST' => '1',
        'CODE01' => '14',
        'DESC01' => 'TKIT BINA AMAL',
        'DESC02' => 'ICT',
    ]);

    $this->actingAs(siswaSuggestYayasanUser())
        ->getJson(route('siswa.suggest', ['q' => '999', 'field' => 'id_keu']))
        ->assertOk()
        ->assertJsonPath('data.0.id_keu', '999999901')
        ->assertJsonPath('data.0.nama', 'ICT TEST 14des26')
        ->assertJsonPath('data.0.unit', '14');
});

test('yayasan can suggest siswa by nama after three characters', function () {
    Scctcust::query()->create([
        'NOCUST' => '141526001',
        'NMCUST' => 'ICT TEST 14des26',
        'STCUST' => '1',
        'CODE01' => '14',
        'DESC01' => 'TKIT BINA AMAL',
        'DESC02' => 'ICT',
    ]);

    $this->actingAs(siswaSuggestYayasanUser())
        ->getJson(route('siswa.suggest', ['q' => 'ICT', 'field' => 'nama']))
        ->assertOk()
        ->assertJsonPath('data.0.nama', 'ICT TEST 14des26')
        ->assertJsonPath('data.0.id_keu', '141526001');
});

test('siswa suggest rejects queries shorter than three characters', function () {
    $this->actingAs(siswaSuggestYayasanUser())
        ->getJson(route('siswa.suggest', ['q' => 'IC']))
        ->assertUnprocessable();
});

test('siswa suggest uses prefix match from the start of the value', function () {
    Scctcust::query()->create([
        'NOCUST' => '999999901',
        'NMCUST' => 'ICT TEST 14des26',
        'STCUST' => '1',
        'CODE01' => '14',
        'DESC02' => 'ICT',
    ]);

    Scctcust::query()->create([
        'NOCUST' => '141526001',
        'NMCUST' => 'BUKAN PREFIX',
        'STCUST' => '1',
        'CODE01' => '14',
        'DESC02' => 'A',
    ]);

    $this->actingAs(siswaSuggestYayasanUser())
        ->getJson(route('siswa.suggest', ['q' => '999', 'field' => 'id_keu']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id_keu', '999999901');
});

test('admfak suggestions stay inside own unit', function () {
    MstSekolah::query()->create([
        'id' => 12,
        'CODE01' => '12',
        'DESC01' => 'SDIT 12',
    ]);

    MstSekolah::query()->create([
        'id' => 14,
        'CODE01' => '14',
        'DESC01' => 'TKIT BINA AMAL',
    ]);

    Scctcust::query()->create([
        'NOCUST' => '121526001',
        'NMCUST' => 'SISWA UNIT SENDIRI',
        'STCUST' => '1',
        'CODE01' => '12',
        'DESC02' => 'B',
    ]);

    Scctcust::query()->create([
        'NOCUST' => '141526001',
        'NMCUST' => 'SISWA UNIT LAIN',
        'STCUST' => '1',
        'CODE01' => '14',
        'DESC02' => 'A',
    ]);

    $this->actingAs(siswaSuggestAdmfakUser())
        ->getJson(route('siswa.suggest', ['q' => 'SIS', 'field' => 'nama']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.nama', 'SISWA UNIT SENDIRI')
        ->assertJsonMissing(['nama' => 'SISWA UNIT LAIN']);
});
