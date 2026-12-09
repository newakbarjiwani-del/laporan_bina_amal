<?php

namespace App\Services;

use App\Models\CyberKey;
use App\Models\Scctcust;
use App\Models\SccttranCashless;
use App\Models\SmBatasan;
use App\Models\SmPin;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TapBelanjaService
{
    /**
     * @return array{
     *     card: SmPin,
     *     siswa: Scctcust,
     *     saldo: int,
     *     spent_today: int,
     *     batas_hari: int|null
     * }
     */
    public function lookup(CyberKey $kantin, string $tapId): array
    {
        $card = $this->resolveCard($kantin, $tapId);
        $siswa = $card->customer;

        if (! $siswa instanceof Scctcust) {
            throw ValidationException::withMessages([
                'tap_id' => 'Data siswa untuk kartu ini tidak ditemukan.',
            ]);
        }

        $this->assertStudentAccessible($kantin, $siswa);
        $this->assertCardUsable($card);

        $saldo = $this->saldoSaku((int) $siswa->CUSTID);
        $spentToday = $this->spentToday((int) $siswa->CUSTID);
        $batas = $this->batasHarian(trim((string) $siswa->CODE01));

        return [
            'card' => $card,
            'siswa' => $siswa,
            'saldo' => $saldo,
            'spent_today' => $spentToday,
            'batas_hari' => $batas,
        ];
    }

    /**
     * @return array{transaction: SccttranCashless, saldo: int}
     */
    public function charge(CyberKey $kantin, string $tapId, string $pin, int $amount): array
    {
        if ($amount <= 0) {
            throw ValidationException::withMessages([
                'belanja' => 'Nominal belanja harus lebih dari 0.',
            ]);
        }

        return DB::transaction(function () use ($kantin, $tapId, $pin, $amount): array {
            $lookup = $this->lookup($kantin, $tapId);
            /** @var SmPin $card */
            $card = $lookup['card'];
            /** @var Scctcust $siswa */
            $siswa = $lookup['siswa'];
            $saldo = $lookup['saldo'];
            $spentToday = $lookup['spent_today'];
            $batas = $lookup['batas_hari'];

            if (trim((string) $card->PIN) !== trim($pin)) {
                throw ValidationException::withMessages([
                    'pin' => 'PIN kartu tidak cocok.',
                ]);
            }

            if ($amount > $saldo) {
                throw ValidationException::withMessages([
                    'belanja' => 'Saldo tidak mencukupi. Saldo: '.number_format($saldo, 0, ',', '.'),
                ]);
            }

            if ($batas !== null && ($spentToday + $amount) > $batas) {
                $sisa = max(0, $batas - $spentToday);

                throw ValidationException::withMessages([
                    'belanja' => 'Melebihi batas belanja harian. Sisa hari ini: '.number_format($sisa, 0, ',', '.'),
                ]);
            }

            $urut = ((int) SccttranCashless::query()->lockForUpdate()->max('urut')) + 1;
            $now = Carbon::now();

            $transaction = SccttranCashless::query()->create([
                'urut' => $urut,
                'CUSTID' => $siswa->CUSTID,
                'METODE' => 'TAP',
                'TRXDATE' => $now->format('Y-m-d H:i:s'),
                'NOREFF' => 'TAP'.$now->format('ymdHis').substr((string) $urut, -3),
                'FIDBANK' => null,
                'KDCHANNEL' => null,
                'DEBET' => $amount,
                'KREDIT' => 0,
                'REFFBANK' => trim((string) $siswa->CODE01),
                'TRANSNO' => null,
                'MERCHANT' => (string) $kantin->users,
                'KET' => 'BELANJA '.$kantin->displayName(),
            ]);

            return [
                'transaction' => $transaction,
                'saldo' => $saldo - $amount,
            ];
        });
    }

    private function resolveCard(CyberKey $kantin, string $tapId): SmPin
    {
        $tapId = trim($tapId);

        if ($tapId === '') {
            throw ValidationException::withMessages([
                'tap_id' => 'TAP ID wajib diisi.',
            ]);
        }

        $codes = $kantin->kantinSchoolCodes();

        $query = SmPin::query()
            ->with('customer')
            ->where('PID', $tapId)
            ->orderByDesc('urut');

        if ($codes->isNotEmpty()) {
            $query->whereIn('CODE01', $codes->all());
        }

        $card = $query->first();

        if ($card === null) {
            throw ValidationException::withMessages([
                'tap_id' => 'Kartu tidak ditemukan di unit kantin Anda.',
            ]);
        }

        return $card;
    }

    private function assertStudentAccessible(CyberKey $kantin, Scctcust $siswa): void
    {
        if (trim((string) $siswa->STCUST) !== '1') {
            throw ValidationException::withMessages([
                'tap_id' => 'Status siswa tidak aktif.',
            ]);
        }

        $codes = $kantin->kantinSchoolCodes();

        if ($codes->isNotEmpty() && ! $codes->contains(trim((string) $siswa->CODE01))) {
            throw ValidationException::withMessages([
                'tap_id' => 'Siswa di luar unit kantin Anda.',
            ]);
        }
    }

    private function assertCardUsable(SmPin $card): void
    {
        if ($card->isBlocked()) {
            throw ValidationException::withMessages([
                'tap_id' => 'Kartu sedang diblokir.',
            ]);
        }
    }

    private function saldoSaku(int $custId): int
    {
        $row = DB::table('sccttran_cashless')
            ->where('CUSTID', $custId)
            ->selectRaw('COALESCE(SUM(KREDIT - DEBET), 0) as saldo')
            ->first();

        return (int) ($row->saldo ?? 0);
    }

    private function spentToday(int $custId): int
    {
        return (int) SccttranCashless::query()
            ->where('CUSTID', $custId)
            ->whereDate('TRXDATE', Carbon::today()->toDateString())
            ->where('DEBET', '>', 0)
            ->sum('DEBET');
    }

    private function batasHarian(string $code01): ?int
    {
        if ($code01 === '') {
            return null;
        }

        $batas = SmBatasan::query()
            ->where('CODE01', $code01)
            ->where(function ($query): void {
                $query->whereNull('aktif')->orWhere('aktif', '1')->orWhere('aktif', 1);
            })
            ->orderByDesc('urut')
            ->value('batas_belanja_hari');

        return $batas !== null ? (int) $batas : null;
    }
}
