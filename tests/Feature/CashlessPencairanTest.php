<?php

use App\Models\CyberKey;
use App\Models\SmMercanCair;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function pencairanBprsUser(): CyberKey
{
    return CyberKey::query()->create([
        'urut' => ((int) CyberKey::query()->max('urut')) + 1,
        'users' => 'bmtanda',
        'kunci' => 'kltg',
        'fid' => '',
        'ket' => 'BMT ANDA',
        'kel' => 'bmt',
        'password' => '123',
        'unit_id' => null,
    ]);
}

test('bprs can open data pencairan', function () {
    $this->actingAs(pencairanBprsUser())
        ->get(route('bprs.cashless.pencairan.index'))
        ->assertOk()
        ->assertSee('Data Pencairan')
        ->assertSee('Nama Penerima')
        ->assertSee('Lihat Pencairan')
        ->assertSee('Simpan');
});

test('bprs can simpan and lihat pencairan', function () {
    $user = pencairanBprsUser();

    $this->actingAs($user)
        ->post(route('bprs.cashless.pencairan.store'), [
            'nama_penerima' => 'Kantin SD 1',
            'nominal' => 250000,
            'no_terima' => 'TRX-001',
        ])
        ->assertRedirect(route('bprs.cashless.pencairan.index', ['lihat' => 1]))
        ->assertSessionHas('status');

    $this->assertDatabaseHas('sm_mercan_cair', [
        'NamaPenerima' => 'Kantin SD 1',
        'Nominal' => 250000,
        'NoTerima' => 'TRX-001',
        'KDMERCAN' => 'BMT',
    ]);

    $this->actingAs($user)
        ->get(route('bprs.cashless.pencairan.index', [
            'nama_penerima' => 'Kantin',
            'lihat' => 1,
        ]))
        ->assertOk()
        ->assertSee('Kantin SD 1')
        ->assertSee('250.000')
        ->assertSee('TRX-001');
});

test('pencairan requires fields and blocks non bprs', function () {
    $this->actingAs(pencairanBprsUser())
        ->from(route('bprs.cashless.pencairan.index'))
        ->post(route('bprs.cashless.pencairan.store'), [
            'nama_penerima' => '',
            'nominal' => 0,
            'no_terima' => '',
        ])
        ->assertRedirect(route('bprs.cashless.pencairan.index'))
        ->assertSessionHasErrors(['nama_penerima', 'nominal', 'no_terima']);

    $kasir = CyberKey::query()->create([
        'urut' => ((int) CyberKey::query()->max('urut')) + 1,
        'users' => 'kasirtpa',
        'kunci' => 'kltg',
        'fid' => '14',
        'ket' => 'KASIR TPA',
        'kel' => 'kasir',
        'password' => '123',
        'unit_id' => '14',
    ]);

    $this->actingAs($kasir)
        ->get(route('bprs.cashless.pencairan.index'))
        ->assertForbidden();

    expect(SmMercanCair::query()->count())->toBe(0);
});
