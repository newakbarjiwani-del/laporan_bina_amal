<?php

use App\Models\CyberKey;
use App\Models\MstSekolah;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('guests are redirected to login', function () {
    $this->get(route('dashboard'))
        ->assertRedirect(route('login'));
});

test('authenticated users can view the operational beranda', function () {
    MstSekolah::query()->create([
        'id' => 13,
        'CODE01' => '24',
        'DESC01' => 'SDIT BINA AMAL 04',
    ]);

    $user = CyberKey::query()->create([
        'urut' => 5,
        'users' => 'admin',
        'kunci' => 'kltg',
        'fid' => '',
        'ket' => 'Super Admin',
        'kel' => 'admin',
        'password' => null,
        'unit_id' => null,
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Beranda')
        ->assertSee('Buat Laporan')
        ->assertSee('SDIT BINA AMAL 04')
        ->assertSee('Super Admin')
        ->assertDontSee('SEO Dashboard')
        ->assertDontSee('Organic Sessions');
});
