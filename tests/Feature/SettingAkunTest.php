<?php

use App\Models\CyberKey;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

function settingAkunYayasan(string $password = 'lama123'): CyberKey
{
    return CyberKey::query()->create([
        'urut' => 16,
        'users' => 'yayasan',
        'kunci' => 'kltg',
        'fid' => '',
        'ket' => 'YAYASAN',
        'kel' => 'admyys',
        'password' => Hash::make($password),
        'unit_id' => null,
    ]);
}

function settingAkunUnit(): CyberKey
{
    return CyberKey::query()->create([
        'urut' => 5,
        'users' => 'admin',
        'kunci' => 'kltg',
        'fid' => '',
        'ket' => 'Super Admin',
        'kel' => 'admin',
        'password' => Hash::make('unit123'),
        'unit_id' => null,
    ]);
}

test('yayasan can view setting akun page with readonly username', function () {
    $user = settingAkunYayasan();

    $this->actingAs($user)
        ->get(route('yayasan.setting-akun.edit'))
        ->assertOk()
        ->assertSee('Setting Akun')
        ->assertSee('yayasan')
        ->assertSee('Password lama')
        ->assertSee('Password baru')
        ->assertSee('Konfirmasi password');
});

test('non yayasan cannot access setting akun', function () {
    $this->actingAs(settingAkunUnit())
        ->get(route('yayasan.setting-akun.edit'))
        ->assertForbidden();
});

test('wrong current password is rejected', function () {
    $user = settingAkunYayasan('lama123');

    $this->actingAs($user)
        ->put(route('yayasan.setting-akun.update'), [
            'current_password' => 'salah',
            'password' => 'baru123',
            'password_confirmation' => 'baru123',
        ])
        ->assertSessionHasErrors('current_password');

    expect($user->fresh()->passwordMatches('lama123'))->toBeTrue();
});

test('mismatched confirmation is rejected', function () {
    $user = settingAkunYayasan('lama123');

    $this->actingAs($user)
        ->put(route('yayasan.setting-akun.update'), [
            'current_password' => 'lama123',
            'password' => 'baru123',
            'password_confirmation' => 'beda123',
        ])
        ->assertSessionHasErrors('password');
});

test('yayasan can update own password and login with new password', function () {
    $user = settingAkunYayasan('lama123');

    $this->actingAs($user)
        ->put(route('yayasan.setting-akun.update'), [
            'current_password' => 'lama123',
            'password' => 'baru123',
            'password_confirmation' => 'baru123',
        ])
        ->assertRedirect(route('yayasan.setting-akun.edit'))
        ->assertSessionHas('status');

    expect($user->fresh()->passwordMatches('baru123'))->toBeTrue();
    expect($user->fresh()->passwordMatches('lama123'))->toBeFalse();

    auth()->logout();

    $this->post(route('login.store'), [
        'username' => 'yayasan',
        'password' => 'baru123',
    ])->assertRedirect(route('yayasan.dashboard'));
});
