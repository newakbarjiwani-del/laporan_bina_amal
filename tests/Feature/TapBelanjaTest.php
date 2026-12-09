<?php

use App\Models\CyberKey;
use App\Models\MstSekolah;
use App\Models\Scctcust;
use App\Models\SccttranCashless;
use App\Models\SmBatasan;
use App\Models\SmPin;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * @return array{0: CyberKey, 1: Scctcust, 2: SmPin}
 */
function seedTapBelanja(): array
{
    MstSekolah::query()->create([
        'id' => 99,
        'CODE01' => '13',
        'DESC01' => 'KBIT BINA AMAL',
    ]);

    MstSekolah::query()->create([
        'id' => 24,
        'CODE01' => '24',
        'DESC01' => 'SDIT BINA AMAL 04',
    ]);

    $kantin = CyberKey::query()->create([
        'urut' => ((int) CyberKey::query()->max('urut')) + 1,
        'users' => 'kantintpa',
        'kunci' => 'kltg',
        'fid' => '13',
        'ket' => 'Kantin TPA',
        'kel' => 'kantin',
        'password' => '123',
        'unit_id' => '13',
    ]);

    $siswa = Scctcust::query()->create([
        'NOCUST' => '131234570',
        'NMCUST' => 'GARIN',
        'STCUST' => '1',
        'CODE01' => '13',
        'DESC02' => 'A',
        'DESC03' => 'MUHAMMAD',
    ]);

    Scctcust::query()->create([
        'NOCUST' => '240326003',
        'NMCUST' => 'ANAK SDIT',
        'STCUST' => '1',
        'CODE01' => '24',
        'DESC02' => '1',
        'DESC03' => 'ADAM',
    ]);

    $card = SmPin::query()->create([
        'urut' => ((int) SmPin::query()->max('urut')) + 1,
        'CUSTID' => $siswa->CUSTID,
        'PID' => 'RFID001',
        'PIN' => '1234',
        'BLOKIR' => null,
        'CODE01' => '13',
    ]);

    SccttranCashless::query()->create([
        'urut' => 3001,
        'CUSTID' => $siswa->CUSTID,
        'METODE' => 'TOPUP',
        'TRXDATE' => '2026-12-01 09:00:00',
        'DEBET' => 0,
        'KREDIT' => 50000,
        'MERCHANT' => null,
        'REFFBANK' => '13',
    ]);

    return [$kantin, $siswa, $card];
}

test('kantin can lookup tap id and charge belanja', function () {
    [$kantin, $siswa, $card] = seedTapBelanja();

    $this->actingAs($kantin)
        ->get(route('kantin.tap.index', ['tap_id' => 'RFID001']))
        ->assertOk()
        ->assertSee('GARIN')
        ->assertSee('50.000');

    $this->actingAs($kantin)
        ->post(route('kantin.tap.store'), [
            'tap_id' => 'RFID001',
            'pin' => '1234',
            'belanja' => 7500,
        ])
        ->assertRedirect(route('kantin.tap.index'))
        ->assertSessionHas('status');

    $this->assertDatabaseHas('sccttran_cashless', [
        'CUSTID' => $siswa->CUSTID,
        'METODE' => 'TAP',
        'DEBET' => 7500,
        'KREDIT' => 0,
        'MERCHANT' => 'kantintpa',
        'REFFBANK' => '13',
    ]);

    expect(SmPin::query()->where('urut', $card->urut)->exists())->toBeTrue();
});

test('tap belanja rejects wrong pin blocked card and other unit', function () {
    [$kantin, $siswa, $card] = seedTapBelanja();

    $this->actingAs($kantin)
        ->from(route('kantin.tap.index', ['tap_id' => 'RFID001']))
        ->post(route('kantin.tap.store'), [
            'tap_id' => 'RFID001',
            'pin' => '0000',
            'belanja' => 1000,
        ])
        ->assertRedirect(route('kantin.tap.index', ['tap_id' => 'RFID001']))
        ->assertSessionHasErrors('pin');

    $card->forceFill(['BLOKIR' => '1'])->save();

    $this->actingAs($kantin)
        ->get(route('kantin.tap.index', ['tap_id' => 'RFID001']))
        ->assertOk()
        ->assertSee('Kartu sedang diblokir');

    $foreign = Scctcust::query()->where('NOCUST', '240326003')->firstOrFail();

    SmPin::query()->create([
        'urut' => ((int) SmPin::query()->max('urut')) + 1,
        'CUSTID' => $foreign->CUSTID,
        'PID' => 'SDIT99',
        'PIN' => '1111',
        'BLOKIR' => null,
        'CODE01' => '24',
    ]);

    $this->actingAs($kantin)
        ->get(route('kantin.tap.index', ['tap_id' => 'SDIT99']))
        ->assertOk()
        ->assertSee('Kartu tidak ditemukan');
});

test('tap belanja enforces saldo and daily batas', function () {
    [$kantin, $siswa] = seedTapBelanja();

    $this->actingAs($kantin)
        ->post(route('kantin.tap.store'), [
            'tap_id' => 'RFID001',
            'pin' => '1234',
            'belanja' => 60000,
        ])
        ->assertRedirect()
        ->assertSessionHasErrors('belanja');

    SmBatasan::query()->create([
        'urut' => ((int) SmBatasan::query()->max('urut')) + 1,
        'batas_belanja_hari' => 10000,
        'aktif' => '1',
        'CODE01' => '13',
    ]);

    SccttranCashless::query()->create([
        'urut' => 3002,
        'CUSTID' => $siswa->CUSTID,
        'METODE' => 'TAP',
        'TRXDATE' => now()->format('Y-m-d H:i:s'),
        'DEBET' => 9000,
        'KREDIT' => 0,
        'MERCHANT' => 'kantintpa',
        'REFFBANK' => '13',
    ]);

    $this->actingAs($kantin)
        ->post(route('kantin.tap.store'), [
            'tap_id' => 'RFID001',
            'pin' => '1234',
            'belanja' => 2000,
        ])
        ->assertRedirect()
        ->assertSessionHasErrors('belanja');
});
