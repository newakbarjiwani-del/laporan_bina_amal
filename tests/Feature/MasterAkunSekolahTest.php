<?php

use App\Models\CyberKey;
use App\Models\MstSekolah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

function akunYayasanUser(): CyberKey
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

function seedSekolahPair(): void
{
    MstSekolah::query()->create([
        'id' => 3,
        'CODE01' => '14',
        'DESC01' => 'TKIT BINA AMAL',
    ]);

    MstSekolah::query()->create([
        'id' => 4,
        'CODE01' => '15',
        'DESC01' => 'TKIT BINA AMAL 02',
    ]);
}

test('yayasan can view master akun sekolah list with multi school labels', function () {
    seedSekolahPair();

    CyberKey::query()->create([
        'urut' => 79,
        'users' => 'tkit',
        'kunci' => 'secret',
        'fid' => '14',
        'ket' => 'tkit',
        'kel' => 'admfak',
        'password' => null,
        'unit_id' => '14,15',
    ]);

    CyberKey::query()->create([
        'urut' => 4,
        'users' => 'admkeu',
        'kunci' => 'secret',
        'fid' => '',
        'ket' => 'Admin Keuangan',
        'kel' => 'admin',
        'password' => null,
        'unit_id' => null,
    ]);

    $this->actingAs(akunYayasanUser())
        ->get(route('yayasan.master.akun-sekolah.index'))
        ->assertOk()
        ->assertSee('Master Akun Sekolah')
        ->assertSee('tkit')
        ->assertSee('TKIT BINA AMAL')
        ->assertSee('14')
        ->assertSee('TKIT BINA AMAL 02')
        ->assertSee('15')
        ->assertDontSee('admkeu');
});

test('yayasan can open create akun sekolah form', function () {
    seedSekolahPair();

    $this->actingAs(akunYayasanUser())
        ->get(route('yayasan.master.akun-sekolah.create'))
        ->assertOk()
        ->assertSee('Tambah Akun Sekolah')
        ->assertSee('TKIT BINA AMAL');
});

test('yayasan can store akun sekolah with multiple unit codes', function () {
    seedSekolahPair();

    $this->actingAs(akunYayasanUser())
        ->post(route('yayasan.master.akun-sekolah.store'), [
            'users' => 'tkitmulti',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'school_codes' => ['14', '15'],
        ])
        ->assertRedirect(route('yayasan.master.akun-sekolah.index'))
        ->assertSessionHas('status');

    $account = CyberKey::query()->where('users', 'tkitmulti')->first();

    expect($account)->not->toBeNull()
        ->and($account->kel)->toBe('admfak')
        ->and($account->unit_id)->toBe('14,15')
        ->and($account->ket)->toBe('tkitmulti')
        ->and(Hash::check('rahasia123', $account->getAttributes()['password']))->toBeTrue();
});

test('store akun sekolah validates required fields and unique username', function () {
    seedSekolahPair();

    CyberKey::query()->create([
        'urut' => 79,
        'users' => 'tkit',
        'kunci' => 'secret',
        'fid' => '14',
        'ket' => 'tkit',
        'kel' => 'admfak',
        'password' => null,
        'unit_id' => '14',
    ]);

    $this->actingAs(akunYayasanUser())
        ->from(route('yayasan.master.akun-sekolah.create'))
        ->post(route('yayasan.master.akun-sekolah.store'), [
            'users' => 'tkit',
            'password' => 'rahasia123',
            'password_confirmation' => 'beda',
            'school_codes' => [],
        ])
        ->assertRedirect(route('yayasan.master.akun-sekolah.create'))
        ->assertSessionHasErrors(['users', 'password', 'school_codes']);
});

test('yayasan can reset password for admfak account', function () {
    $account = CyberKey::query()->create([
        'urut' => 79,
        'users' => 'tkit',
        'kunci' => 'secret',
        'fid' => '14',
        'ket' => 'tkit',
        'kel' => 'admfak',
        'password' => Hash::make('lama12345'),
        'unit_id' => '14',
    ]);

    $this->actingAs(akunYayasanUser())
        ->post(route('yayasan.master.akun-sekolah.reset-password', $account), [
            'password' => 'baru12345',
            'password_confirmation' => 'baru12345',
        ])
        ->assertRedirect(route('yayasan.master.akun-sekolah.index'))
        ->assertSessionHas('status');

    $account->refresh();

    expect(Hash::check('baru12345', $account->getAttributes()['password']))->toBeTrue();
});

test('cannot reset password for non admfak account', function () {
    $account = CyberKey::query()->create([
        'urut' => 4,
        'users' => 'admkeu',
        'kunci' => 'secret',
        'fid' => '',
        'ket' => 'Admin Keuangan',
        'kel' => 'admin',
        'password' => Hash::make('lama12345'),
        'unit_id' => null,
    ]);

    $this->actingAs(akunYayasanUser())
        ->post(route('yayasan.master.akun-sekolah.reset-password', $account), [
            'password' => 'baru12345',
            'password_confirmation' => 'baru12345',
        ])
        ->assertNotFound();
});

test('non yayasan cannot access master akun sekolah', function () {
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
        ->get(route('yayasan.master.akun-sekolah.index'))
        ->assertForbidden();
});
