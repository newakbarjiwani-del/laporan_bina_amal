<?php

use App\Models\CyberKey;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function yayasanSidebarUser(): CyberKey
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

test('keuangan sidebar stays open and highlights active page', function () {
    $this->actingAs(yayasanSidebarUser())
        ->get(route('yayasan.tagihan-lunas.index'))
        ->assertOk()
        ->assertSee('data-side-group-key="keuangan"', false)
        ->assertSee('side-group mb-1 is-open has-active', false)
        ->assertSee('side-group-toggle-active', false)
        ->assertSee('side-link-active', false)
        ->assertSee('data-sidebar-open', false)
        ->assertSee('Data Tagihan Lunas');
});

test('master data sidebar stays open on nested master page', function () {
    $this->actingAs(yayasanSidebarUser())
        ->get(route('yayasan.master.kelas.index'))
        ->assertOk()
        ->assertSee('data-side-group-key="master"', false)
        ->assertSee('side-group mb-1 is-open has-active', false)
        ->assertSee('Master Kelas');
});

test('yayasan layout exposes mobile drawer controls', function () {
    $this->actingAs(yayasanSidebarUser())
        ->get(route('yayasan.dashboard'))
        ->assertOk()
        ->assertSee('data-sidebar', false)
        ->assertSee('data-sidebar-open', false)
        ->assertSee('data-sidebar-close', false)
        ->assertSee('data-sidebar-backdrop', false)
        ->assertSee('Buka menu')
        ->assertSee('Tutup menu');
});

test('sidebar favors clear hierarchy without readiness fractions', function () {
    $this->actingAs(yayasanSidebarUser())
        ->get(route('yayasan.master.kelas.index'))
        ->assertOk()
        ->assertSee('side-link--child', false)
        ->assertSee('side-submenu-inner', false)
        ->assertSee('Navigasi')
        ->assertDontSee('>10/10<', false)
        ->assertDontSee('>8/9<', false)
        ->assertSee('title="1 menu belum aktif"', false);
});
