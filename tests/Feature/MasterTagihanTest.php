<?php

use App\Models\CyberKey;
use App\Models\MstSekolah;
use App\Models\MstTagihan;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function tagihanYayasanUser(): CyberKey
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

function tagihanUnitUser(): CyberKey
{
    return CyberKey::query()->create([
        'urut' => 22,
        'users' => 'unit01',
        'kunci' => 'kltg',
        'fid' => '',
        'ket' => 'UNIT',
        'kel' => 'admfak',
        'password' => null,
        'unit_id' => '12',
    ]);
}

test('yayasan can view master tagihan list with mapped columns', function () {
    MstSekolah::query()->create([
        'id' => 1,
        'CODE01' => '12',
        'DESC01' => 'SDIT BINA AMAL 01',
    ]);

    MstTagihan::query()->create([
        'urut' => 1,
        'tagihan' => 'BPI',
        'kode' => 'BPI01',
        'isINSTALLMENT' => '1',
        'CODE01' => '12',
        'Priority' => 1,
    ]);

    $this->actingAs(tagihanYayasanUser())
        ->get(route('yayasan.master.tagihan.index'))
        ->assertOk()
        ->assertSee('Master Tagihan')
        ->assertSee('BPI')
        ->assertSee('SDIT BINA AMAL 01')
        ->assertSee('Cicil');
});

test('non yayasan cannot access master tagihan', function () {
    $this->actingAs(tagihanUnitUser())
        ->get(route('yayasan.master.tagihan.index'))
        ->assertForbidden();
});

test('yayasan can open create tagihan form', function () {
    MstSekolah::query()->create([
        'id' => 1,
        'CODE01' => '12',
        'DESC01' => 'SDIT BINA AMAL 01',
    ]);

    $this->actingAs(tagihanYayasanUser())
        ->get(route('yayasan.master.tagihan.create'))
        ->assertOk()
        ->assertSee('Tambah Tagihan')
        ->assertSee('SDIT BINA AMAL 01');
});

test('yayasan can store a new tagihan', function () {
    MstSekolah::query()->create([
        'id' => 1,
        'CODE01' => '12',
        'DESC01' => 'SDIT BINA AMAL 01',
    ]);

    MstTagihan::query()->create([
        'urut' => 1,
        'tagihan' => 'SPP',
        'kode' => 'SPP01',
        'isINSTALLMENT' => '0',
        'CODE01' => '12',
        'Priority' => 2,
    ]);

    $this->actingAs(tagihanYayasanUser())
        ->post(route('yayasan.master.tagihan.store'), [
            'CODE01' => '12',
            'tagihan' => 'BPI',
            'kode' => 'BPI01',
            'isINSTALLMENT' => '1',
            'Priority' => 1,
        ])
        ->assertRedirect(route('yayasan.master.tagihan.index'))
        ->assertSessionHas('status');

    $this->assertDatabaseHas('mst_tagihan', [
        'urut' => 2,
        'tagihan' => 'BPI',
        'kode' => 'BPI01',
        'isINSTALLMENT' => '1',
        'CODE01' => '12',
        'Priority' => 1,
    ]);
});

test('store tagihan rejects unknown sekolah', function () {
    $this->actingAs(tagihanYayasanUser())
        ->from(route('yayasan.master.tagihan.create'))
        ->post(route('yayasan.master.tagihan.store'), [
            'CODE01' => '99',
            'tagihan' => 'BPI',
            'kode' => 'BPI01',
            'isINSTALLMENT' => '1',
            'Priority' => 1,
        ])
        ->assertRedirect(route('yayasan.master.tagihan.create'))
        ->assertSessionHasErrors('CODE01');
});

test('yayasan can update cicil status and priority', function () {
    MstTagihan::query()->create([
        'urut' => 1,
        'tagihan' => 'BPI',
        'kode' => 'BPI01',
        'isINSTALLMENT' => '1',
        'CODE01' => '12',
        'Priority' => 1,
    ]);

    $this->actingAs(tagihanYayasanUser())
        ->from(route('yayasan.master.tagihan.index'))
        ->patch(route('yayasan.master.tagihan.update', 1), [
            'isINSTALLMENT' => '0',
            'Priority' => 5,
        ])
        ->assertRedirect(route('yayasan.master.tagihan.index'))
        ->assertSessionHas('status');

    $this->assertDatabaseHas('mst_tagihan', [
        'urut' => 1,
        'isINSTALLMENT' => '0',
        'Priority' => 5,
        'tagihan' => 'BPI',
    ]);
});

test('update tagihan rejects invalid installment value', function () {
    MstTagihan::query()->create([
        'urut' => 1,
        'tagihan' => 'BPI',
        'kode' => 'BPI01',
        'isINSTALLMENT' => '1',
        'CODE01' => '12',
        'Priority' => 1,
    ]);

    $this->actingAs(tagihanYayasanUser())
        ->from(route('yayasan.master.tagihan.index'))
        ->patch(route('yayasan.master.tagihan.update', 1), [
            'isINSTALLMENT' => '2',
            'Priority' => 1,
        ])
        ->assertRedirect(route('yayasan.master.tagihan.index'))
        ->assertSessionHasErrors('isINSTALLMENT');
});
