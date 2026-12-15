<?php

use App\Models\CyberKey;
use App\Models\MstSekolah;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function yayasanUser(): CyberKey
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

function unitUser(): CyberKey
{
    return CyberKey::query()->create([
        'urut' => 5,
        'users' => 'admin',
        'kunci' => 'kltg',
        'fid' => '',
        'ket' => 'Super Admin',
        'kel' => 'admin',
        'password' => null,
        'unit_id' => null,
    ]);
}

test('admyys login redirects to yayasan dashboard', function () {
    yayasanUser();

    $this->post(route('login.store'), [
        'username' => 'yayasan',
    ])->assertRedirect(route('yayasan.dashboard'));

    $this->assertAuthenticated();
});

test('admyys can view yayasan dashboard', function () {
    MstSekolah::query()->create([
        'id' => 1,
        'CODE01' => '12',
        'DESC01' => 'TPA BINA AMAL',
    ]);

    $this->actingAs(yayasanUser())
        ->get(route('yayasan.dashboard'))
        ->assertOk()
        ->assertSee('Ringkasan Yayasan')
        ->assertSee('Master Sekolah')
        ->assertSee('Keuangan')
        ->assertSee('Cashless Saku Kartu')
        ->assertSee('TPA BINA AMAL')
        ->assertSee('Tanpa rekening')
        ->assertSee('Kesiapan menu')
        ->assertDontSee('Unit Summary');
});

test('admyys visiting unit dashboard is redirected to yayasan', function () {
    $this->actingAs(yayasanUser())
        ->get(route('dashboard'))
        ->assertRedirect(route('yayasan.dashboard'));
});

test('non yayasan user cannot access yayasan dashboard', function () {
    $this->actingAs(unitUser())
        ->get(route('yayasan.dashboard'))
        ->assertForbidden();
});
