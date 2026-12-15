<?php

use App\Models\CyberKey;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    CyberKey::query()->create([
        'urut' => 5,
        'users' => 'admin',
        'kunci' => 'kltg',
        'fid' => '',
        'ket' => 'Super Admin',
        'kel' => 'admin',
        'password' => null,
    ]);

    CyberKey::query()->create([
        'urut' => 80,
        'users' => 'tkit02',
        'kunci' => 'kltg',
        'fid' => '15',
        'ket' => 'tkit02',
        'kel' => 'admfak',
        'password' => Hash::make('rahasia'),
    ]);
});

test('login page is displayed', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Login Bina Amal')
        ->assertSee('Masuk');
});

test('login requires turnstile when enabled', function () {
    config([
        'services.turnstile.enabled' => true,
        'services.turnstile.key' => '1x00000000000000000000AA',
        'services.turnstile.secret' => '1x0000000000000000000000000000000AA',
    ]);

    Http::fake([
        'challenges.cloudflare.com/*' => Http::response([
            'success' => false,
            'error-codes' => ['invalid-input-response'],
        ]),
    ]);

    $this->from(route('login'))
        ->post(route('login.store'), [
            'username' => 'admin',
            'cf-turnstile-response' => 'bad-token',
        ])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('cf-turnstile-response');

    $this->assertGuest();
});

test('user can login without password when password is null', function () {
    $this->post(route('login.store'), [
        'username' => 'admin',
        'password' => '',
    ])->assertRedirect(route('dashboard'));

    $this->assertAuthenticated();
});

test('user with password must provide the correct password', function () {
    $this->from(route('login'))
        ->post(route('login.store'), [
            'username' => 'tkit02',
            'password' => 'salah',
        ])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('password');

    $this->assertGuest();

    $this->post(route('login.store'), [
        'username' => 'tkit02',
        'password' => 'rahasia',
    ])->assertRedirect(route('admfak.dashboard'));

    $this->assertAuthenticated();
});

test('user can login with legacy md5 password without throwing', function () {
    // Bypass the hashed cast so a raw MD5 value remains in the database.
    DB::table('cyber_key')->where('urut', 80)->update([
        'password' => md5('123'),
    ]);

    $this->post(route('login.store'), [
        'username' => 'tkit02',
        'password' => '123',
    ])->assertRedirect(route('admfak.dashboard'));

    $this->assertAuthenticated();
});

test('unknown username is rejected', function () {
    $this->from(route('login'))
        ->post(route('login.store'), [
            'username' => 'nobody',
        ])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('username');

    $this->assertGuest();
});

test('authenticated user can logout', function () {
    $user = CyberKey::query()->where('users', 'admin')->firstOrFail();

    $this->actingAs($user)
        ->post(route('logout'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});
