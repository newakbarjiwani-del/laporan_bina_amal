<?php

use App\Models\CyberKey;
use App\Models\MstSekolah;
use App\Models\Scctcust;
use App\Models\SmPin;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function blokirAdmfakUser(): CyberKey
{
    return CyberKey::query()->create([
        'urut' => ((int) CyberKey::query()->max('urut')) + 1,
        'users' => 'kbit',
        'kunci' => 'kltg',
        'fid' => '13',
        'ket' => 'kbit',
        'kel' => 'admfak',
        'password' => null,
        'unit_id' => '13',
    ]);
}

/**
 * @return array{0: Scctcust, 1: SmPin}
 */
function seedBlokirKartu(): array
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

    $siswa = Scctcust::query()->create([
        'NOCUST' => '131234570',
        'NMCUST' => 'GARIN',
        'STCUST' => '1',
        'CODE01' => '13',
        'DESC01' => 'KBIT BINA AMAL',
        'DESC02' => 'A',
        'DESC03' => 'MUHAMMAD',
        'DESC04' => '2024/2025',
    ]);

    Scctcust::query()->create([
        'NOCUST' => '240326003',
        'NMCUST' => 'ANAK SDIT',
        'STCUST' => '1',
        'CODE01' => '24',
        'DESC01' => 'SDIT BINA AMAL 04',
        'DESC02' => 'KELAS 1',
        'DESC03' => 'ADAM',
    ]);

    $card = SmPin::query()->create([
        'urut' => ((int) SmPin::query()->max('urut')) + 1,
        'CUSTID' => $siswa->CUSTID,
        'PID' => 'RFID001',
        'PIN' => '123',
        'BLOKIR' => null,
        'CODE01' => '13',
    ]);

    return [$siswa, $card];
}

test('admfak can open blokir kartu and lihat siswa cards', function () {
    [, $card] = seedBlokirKartu();

    $this->actingAs(blokirAdmfakUser())
        ->get(route('admfak.cashless.blokir-kartu.index'))
        ->assertOk()
        ->assertSee('Setting Blokir Open Kartu')
        ->assertSee('IDKEU');

    $this->actingAs(blokirAdmfakUser())
        ->get(route('admfak.cashless.blokir-kartu.index', ['id_keu' => '131234570']))
        ->assertOk()
        ->assertSee('GARIN')
        ->assertSee('RFID001')
        ->assertSee('123')
        ->assertSee('OPEN')
        ->assertSee((string) $card->urut, false);
});

test('admfak can blokir and buka kartu', function () {
    [, $card] = seedBlokirKartu();

    $this->actingAs(blokirAdmfakUser())
        ->post(route('admfak.cashless.blokir-kartu.blokir'), [
            'urut' => $card->urut,
            'id_keu' => '131234570',
            'aksi' => 'blokir',
        ])
        ->assertRedirect(route('admfak.cashless.blokir-kartu.index', ['id_keu' => '131234570']))
        ->assertSessionHas('status');

    $this->assertDatabaseHas('sm_pin', [
        'urut' => $card->urut,
        'BLOKIR' => '1',
    ]);

    $this->actingAs(blokirAdmfakUser())
        ->get(route('admfak.cashless.blokir-kartu.index', ['id_keu' => '131234570']))
        ->assertOk()
        ->assertSee('BLOKIR');

    $this->actingAs(blokirAdmfakUser())
        ->post(route('admfak.cashless.blokir-kartu.blokir'), [
            'urut' => $card->urut,
            'id_keu' => '131234570',
            'aksi' => 'buka',
        ])
        ->assertRedirect(route('admfak.cashless.blokir-kartu.index', ['id_keu' => '131234570']))
        ->assertSessionHas('status');

    expect(SmPin::query()->where('urut', $card->urut)->value('BLOKIR'))->toBeNull();
});

test('admfak can ganti pin kartu', function () {
    [, $card] = seedBlokirKartu();

    $this->actingAs(blokirAdmfakUser())
        ->post(route('admfak.cashless.blokir-kartu.ganti-pin'), [
            'urut' => $card->urut,
            'id_keu' => '131234570',
            'new_pin' => '654321',
        ])
        ->assertRedirect(route('admfak.cashless.blokir-kartu.index', ['id_keu' => '131234570']))
        ->assertSessionHas('status');

    $this->assertDatabaseHas('sm_pin', [
        'urut' => $card->urut,
        'PIN' => '654321',
    ]);
});

test('admfak cannot blokir kartu outside school', function () {
    seedBlokirKartu();

    $foreign = Scctcust::query()->where('NOCUST', '240326003')->firstOrFail();

    $card = SmPin::query()->create([
        'urut' => ((int) SmPin::query()->max('urut')) + 1,
        'CUSTID' => $foreign->CUSTID,
        'PID' => 'SDIT99',
        'PIN' => '111',
        'BLOKIR' => null,
        'CODE01' => '24',
    ]);

    $this->actingAs(blokirAdmfakUser())
        ->get(route('admfak.cashless.blokir-kartu.index', ['id_keu' => '240326003']))
        ->assertOk()
        ->assertDontSee('ANAK SDIT')
        ->assertDontSee('SDIT99');

    $this->actingAs(blokirAdmfakUser())
        ->post(route('admfak.cashless.blokir-kartu.blokir'), [
            'urut' => $card->urut,
            'id_keu' => '240326003',
            'aksi' => 'blokir',
        ])
        ->assertRedirect()
        ->assertSessionHasErrors('urut');

    $this->assertDatabaseHas('sm_pin', [
        'urut' => $card->urut,
        'BLOKIR' => null,
    ]);
});

test('blokir kartu requires selected card and pin', function () {
    [, $card] = seedBlokirKartu();

    $this->actingAs(blokirAdmfakUser())
        ->from(route('admfak.cashless.blokir-kartu.index', ['id_keu' => '131234570']))
        ->post(route('admfak.cashless.blokir-kartu.blokir'), [
            'id_keu' => '131234570',
            'aksi' => 'blokir',
        ])
        ->assertRedirect(route('admfak.cashless.blokir-kartu.index', ['id_keu' => '131234570']))
        ->assertSessionHasErrors('urut');

    $this->actingAs(blokirAdmfakUser())
        ->from(route('admfak.cashless.blokir-kartu.index', ['id_keu' => '131234570']))
        ->post(route('admfak.cashless.blokir-kartu.ganti-pin'), [
            'urut' => $card->urut,
            'id_keu' => '131234570',
        ])
        ->assertRedirect(route('admfak.cashless.blokir-kartu.index', ['id_keu' => '131234570']))
        ->assertSessionHasErrors('new_pin');
});

test('non portal user cannot access blokir kartu', function () {
    $user = CyberKey::query()->create([
        'urut' => ((int) CyberKey::query()->max('urut')) + 1,
        'users' => 'admin',
        'kunci' => 'kltg',
        'fid' => '',
        'ket' => 'Admin',
        'kel' => 'admin',
        'password' => null,
        'unit_id' => null,
    ]);

    $this->actingAs($user)
        ->get(route('yayasan.cashless.blokir-kartu.index'))
        ->assertForbidden();
});
