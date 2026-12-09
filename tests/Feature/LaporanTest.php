<?php

use App\Models\CyberKey;
use App\Models\MstKelas;
use App\Models\MstSekolah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

function seedLaporanFixtures(): void
{
    MstSekolah::query()->create([
        'id' => 13,
        'CODE01' => '24',
        'DESC01' => 'SDIT BINA AMAL 04',
    ]);

    MstSekolah::query()->create([
        'id' => 11,
        'CODE01' => '22',
        'DESC01' => 'TKIT BINA AMAL 03',
    ]);

    MstKelas::query()->create([
        'id' => 11,
        'kelas' => 'ADAM',
        'jenjang' => 'KELAS 1',
        'unit' => 'SDIT BINA AMAL 04',
        'CODE01' => '24',
    ]);

    DB::table('scctcust')->insert([
        'CUSTID' => 100,
        'NOCUST' => '140326001',
        'NMCUST' => 'ABID DANIAL MANENDRA',
        'CODE01' => '24',
        'DESC01' => 'SDIT BINA AMAL 04',
        'CODE03' => '11',
        'DESC03' => 'ADAM',
    ]);

    DB::table('scctcust')->insert([
        'CUSTID' => 101,
        'NOCUST' => '220326001',
        'NMCUST' => 'ANAK TKIT',
        'CODE01' => '22',
        'DESC01' => 'TKIT BINA AMAL 03',
        'CODE03' => '11',
        'DESC03' => 'ADAM',
    ]);

    DB::table('scctbill')->insert([
        'AA' => 265,
        'BTA' => '202607',
        'CUSTID' => 100,
    ]);

    DB::table('sccttran')->insert([
        [
            'urut' => 1,
            'CUSTID' => 100,
            'METODE' => 'FROM INVOICE',
            'TRXDATE' => '2026-10-13 08:00:00',
            'KDCHANNEL' => 'MBANK',
            'DEBET' => 374000,
            'BILLID' => '265',
            'BILLTARGET' => 'Uang SPP',
            'BILLPERIOD' => '10',
            'ISREVERSAL' => '0',
        ],
        [
            'urut' => 2,
            'CUSTID' => 100,
            'METODE' => 'FROM INVOICE',
            'TRXDATE' => '2026-10-14 09:00:00',
            'KDCHANNEL' => 'LOKET_UNIT',
            'DEBET' => 100000,
            'BILLID' => '265',
            'BILLTARGET' => 'BPI',
            'BILLPERIOD' => '09',
            'ISREVERSAL' => '0',
        ],
        [
            'urut' => 3,
            'CUSTID' => 100,
            'METODE' => 'TOP UP',
            'TRXDATE' => '2026-10-13 10:00:00',
            'KDCHANNEL' => 'ATM',
            'DEBET' => 50000,
            'BILLID' => '265',
            'BILLTARGET' => 'TOPUP',
            'BILLPERIOD' => '10',
            'ISREVERSAL' => '0',
        ],
        [
            'urut' => 4,
            'CUSTID' => 101,
            'METODE' => 'FROM INVOICE',
            'TRXDATE' => '2026-10-13 11:00:00',
            'KDCHANNEL' => 'ATM',
            'DEBET' => 200000,
            'BILLID' => '265',
            'BILLTARGET' => 'SPP TK',
            'BILLPERIOD' => '10',
            'ISREVERSAL' => '0',
        ],
    ]);
}

function makeUser(?string $unitId = null): CyberKey
{
    return CyberKey::query()->create([
        'urut' => 99,
        'users' => 'admrep',
        'kunci' => 'kltg',
        'fid' => '',
        'ket' => 'Admin Laporan',
        'kel' => 'admin',
        'password' => null,
        'unit_id' => $unitId,
    ]);
}

beforeEach(function () {
    seedLaporanFixtures();
});

test('guests cannot view laporan', function () {
    $this->get(route('laporan.index'))->assertRedirect(route('login'));
});

test('user with empty unit_id can access all units and generate report', function () {
    $user = makeUser(null);

    $this->actingAs($user)
        ->get(route('laporan.index', [
            'start_date' => '2026-10-01',
            'end_date' => '2026-10-15',
            'unit_id' => 13,
        ]))
        ->assertOk()
        ->assertSee('SDIT BINA AMAL 04')
        ->assertSee('ABID DANIAL MANENDRA')
        ->assertSee('140326001')
        ->assertSee('Uang SPP')
        ->assertSee('202607')
        ->assertSee('online')
        ->assertSee('cash')
        ->assertSee('474,000.00')
        ->assertDontSee('TOPUP')
        ->assertDontSee('ANAK TKIT');
});

test('user scoped to one unit only sees that unit data', function () {
    $user = makeUser('13');

    $this->actingAs($user)
        ->get(route('laporan.index', [
            'start_date' => '2026-10-01',
            'end_date' => '2026-10-15',
            'unit_id' => 13,
        ]))
        ->assertOk()
        ->assertSee('ABID DANIAL MANENDRA')
        ->assertDontSee('ANAK TKIT');
});

test('user cannot generate report for unit outside access', function () {
    $user = makeUser('13');

    $this->actingAs($user)
        ->get(route('laporan.index', [
            'start_date' => '2026-10-01',
            'end_date' => '2026-10-15',
            'unit_id' => 11,
        ]))
        ->assertSessionHasErrors('unit_id');
});

test('multi unit user can choose among allowed units', function () {
    $user = makeUser('11,13');

    $this->actingAs($user)
        ->get(route('laporan.index'))
        ->assertOk()
        ->assertSee('TKIT BINA AMAL 03')
        ->assertSee('SDIT BINA AMAL 04');

    $this->actingAs($user)
        ->get(route('laporan.index', [
            'start_date' => '2026-10-01',
            'end_date' => '2026-10-15',
            'unit_id' => 11,
        ]))
        ->assertOk()
        ->assertSee('ANAK TKIT')
        ->assertDontSee('ABID DANIAL MANENDRA');
});

test('sidebar shows beranda and laporan instead of placeholder pages', function () {
    $user = makeUser(null);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Beranda')
        ->assertSee('Laporan')
        ->assertDontSee('Keywords')
        ->assertDontSee('Technical')
        ->assertDontSee('SEO Dashboard');
});

test('yayasan portal can open laporan and see all units', function () {
    $user = CyberKey::query()->create([
        'urut' => 90,
        'users' => 'yayasan',
        'kunci' => 'kltg',
        'fid' => '',
        'ket' => 'YAYASAN',
        'kel' => 'admyys',
        'password' => null,
        'unit_id' => null,
    ]);

    $this->actingAs($user)
        ->get(route('yayasan.laporan.index'))
        ->assertOk()
        ->assertSee('Periode Pembayaran')
        ->assertSee('SDIT BINA AMAL 04')
        ->assertSee('TKIT BINA AMAL 03');
});

test('admfak with fid only sees matching school by CODE01', function () {
    $user = CyberKey::query()->create([
        'urut' => 91,
        'users' => 'admsdit04',
        'kunci' => 'kltg',
        'fid' => '24',
        'ket' => 'Admin SDIT 04',
        'kel' => 'admfak',
        'password' => null,
        'unit_id' => '24',
    ]);

    $this->actingAs($user)
        ->get(route('admfak.laporan.index'))
        ->assertOk()
        ->assertSee('SDIT BINA AMAL 04')
        ->assertDontSee('TKIT BINA AMAL 03');

    $this->actingAs($user)
        ->get(route('admfak.laporan.index', [
            'start_date' => '2026-10-01',
            'end_date' => '2026-10-15',
            'unit_id' => 13,
        ]))
        ->assertOk()
        ->assertSee('ABID DANIAL MANENDRA')
        ->assertDontSee('ANAK TKIT');

    $this->actingAs($user)
        ->get(route('admfak.laporan.index', [
            'start_date' => '2026-10-01',
            'end_date' => '2026-10-15',
            'unit_id' => 11,
        ]))
        ->assertSessionHasErrors('unit_id');
});

test('admfak fid prefers CODE01 and does not also match school id', function () {
    // Fixture already has id=13 CODE01=24 (SDIT). Add CODE01=13 (KBIT) with another id.
    MstSekolah::query()->create([
        'id' => 99,
        'CODE01' => '13',
        'DESC01' => 'KBIT BINA AMAL',
    ]);

    $user = CyberKey::query()->create([
        'urut' => ((int) CyberKey::query()->max('urut')) + 1,
        'users' => 'kbit',
        'kunci' => 'kltg',
        'fid' => '13',
        'ket' => 'kbit',
        'kel' => 'admfak',
        'password' => null,
        'unit_id' => '13',
    ]);

    expect($user->schoolAccessCodes())->toBe(['13'])
        ->and($user->reportSchoolIds())->toBe([99]);

    $this->actingAs($user)
        ->get(route('admfak.cashless.setting-batasan.index'))
        ->assertOk()
        ->assertSee('KBIT BINA AMAL')
        ->assertDontSee('SDIT BINA AMAL 04');
});
