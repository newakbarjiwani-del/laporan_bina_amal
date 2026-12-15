<?php

namespace App\Services;

use App\Models\Scctbill;
use App\Models\Scctcust;
use App\Models\Sccttran;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ManualPembayaranService
{
    /**
     * @param  list<string>|null  $codes
     */
    public function findStudent(string $code01, string $idKeu, ?array $codes): ?Scctcust
    {
        $code01 = trim($code01);
        $idKeu = trim($idKeu);

        if ($code01 === '' || $idKeu === '') {
            return null;
        }

        if ($codes !== null && ! in_array($code01, $codes, true)) {
            return null;
        }

        $query = Scctcust::query()->where('CODE01', $code01);

        $byNocust = (clone $query)->where('NOCUST', $idKeu)->first();

        if ($byNocust !== null) {
            return $byNocust;
        }

        if (ctype_digit($idKeu)) {
            return $query->where('CUSTID', (int) $idKeu)->first();
        }

        return null;
    }

    /**
     * @param  list<string>|null  $codes
     * @return Collection<int, Scctcust>
     */
    public function findStudents(string $code01, string $idKeu, string $nama, ?array $codes): Collection
    {
        $code01 = trim($code01);
        $idKeu = trim($idKeu);
        $nama = trim($nama);

        if ($idKeu !== '') {
            $siswa = $this->findStudent($code01, $idKeu, $codes);

            return $siswa !== null ? collect([$siswa]) : collect();
        }

        if ($code01 === '' || $nama === '') {
            return collect();
        }

        if ($codes !== null && ! in_array($code01, $codes, true)) {
            return collect();
        }

        return Scctcust::query()
            ->where('CODE01', $code01)
            ->where('NMCUST', 'like', '%'.$nama.'%')
            ->orderBy('NMCUST')
            ->orderBy('NOCUST')
            ->limit(50)
            ->get();
    }

    /**
     * @return Collection<int, Scctbill>
     */
    public function unpaidBills(int $custId): Collection
    {
        return Scctbill::query()
            ->with('customer')
            ->where('CUSTID', $custId)
            ->where('FSTSBolehBayar', 1)
            ->where('PAIDST', '0')
            ->orderBy('BILLAC')
            ->orderBy('FUrutan')
            ->orderBy('AA')
            ->get();
    }

    public function saldoSpp(int $custId): int
    {
        return (int) Sccttran::query()
            ->where('CUSTID', $custId)
            ->selectRaw('COALESCE(SUM(KREDIT - DEBET), 0) as saldo')
            ->value('saldo');
    }

    /**
     * @return array{updated: int, total: int, channel: string}
     */
    public function pay(Scctcust $siswa, int $payment, bool $isBmt): array
    {
        if ($payment <= 0) {
            throw new InvalidArgumentException('Nominal pembayaran tidak valid.');
        }

        $code01 = trim((string) $siswa->CODE01);
        $nocust = trim((string) $siswa->NOCUST);

        if ($code01 === '' || $nocust === '') {
            throw new InvalidArgumentException('Nomor VA siswa tidak lengkap.');
        }

        if (trim((string) $siswa->STCUST) !== '1') {
            throw new InvalidArgumentException('Siswa tidak aktif.');
        }

        $channel = $isBmt ? 'LOKET_BMT' : 'LOKET_UNIT';
        $statement = $isBmt
            ? 'CALL BankBayarExeByBuilder_bmt(?, ?, ?)'
            : 'CALL BankBayarExeByBuilder_unit(?, ?, ?)';

        return DB::transaction(function () use ($siswa, $payment, $isBmt, $code01, $nocust, $channel, $statement): array {
            $invoiceBefore = Sccttran::query()
                ->where('CUSTID', $siswa->CUSTID)
                ->where('METODE', 'FROM INVOICE')
                ->count();

            if (DB::connection()->getDriverName() === 'mysql') {
                DB::statement($statement, [$code01, $nocust, $payment]);
            } else {
                $this->executeBankBayar($siswa, $payment, $isBmt);
            }

            $updated = Sccttran::query()
                ->where('CUSTID', $siswa->CUSTID)
                ->where('METODE', 'FROM INVOICE')
                ->count() - $invoiceBefore;

            return [
                'updated' => max(0, $updated),
                'total' => $payment,
                'channel' => $channel,
            ];
        });
    }

    private function executeBankBayar(Scctcust $siswa, int $payment, bool $isBmt): void
    {
        $channel = $isBmt ? 'LOKET_BMT' : 'LOKET_UNIT';
        $fidBank = $isBmt ? '69' : '70';
        $reffBank = substr(trim((string) $siswa->CODE01), 0, 2);
        $now = now();
        $custId = (int) $siswa->CUSTID;

        $transNo = $this->nextTransNo();

        $this->insertTran([
            'CUSTID' => $custId,
            'NOREFF' => $channel,
            'TRXDATE' => $now,
            'KDCHANNEL' => $channel,
            'DEBET' => 0,
            'KREDIT' => $payment,
            'REFFBANK' => $reffBank,
            'TRANSNO' => $transNo,
            'METODE' => 'TOP UP',
            'FIDBANK' => $fidBank,
        ]);

        $bills = Scctbill::query()
            ->leftJoin('mst_tagihan', function ($join) use ($siswa): void {
                $join->on('mst_tagihan.tagihan', '=', 'scctbill.BILLNM')
                    ->where('mst_tagihan.CODE01', '=', trim((string) $siswa->CODE01));
            })
            ->where('scctbill.CUSTID', $custId)
            ->where('scctbill.FSTSBolehBayar', 1)
            ->where('scctbill.PAIDST', '0')
            ->orderBy('scctbill.BILLAC')
            ->orderByRaw('COALESCE(mst_tagihan.Priority, 0)')
            ->orderBy('scctbill.FUrutan')
            ->orderBy('scctbill.AA')
            ->select('scctbill.*')
            ->lockForUpdate()
            ->get();

        foreach ($bills as $bill) {
            $saldo = $this->saldoSpp($custId);

            if ($saldo <= 0) {
                break;
            }

            $billId = (int) $bill->AA;
            $billAm = (int) ($bill->BILLAM ?? 0);
            $billPaid = (int) ($bill->BILLPAID ?? 0);
            $remaining = $billAm - $billPaid;
            $installment = (int) $bill->INSTALLMENT;
            $isInstallable = (int) $bill->isINSTALLABLE !== 0;
            $billPeriod = (string) $bill->BILLAC;

            if ($remaining <= 0) {
                continue;
            }

            if (! $isInstallable && $saldo < $remaining) {
                break;
            }

            $applied = $saldo >= $remaining ? $remaining : $saldo;

            Scctbill::query()
                ->where('CUSTID', $custId)
                ->where('FSTSBolehBayar', 1)
                ->where('PAIDST', '0')
                ->where('AA', $billId)
                ->update([
                    'BILLPAID' => $billPaid + $applied,
                ]);

            $newPaid = $billPaid + $applied;
            $isLunas = $billAm === $newPaid;

            Scctbill::query()
                ->where('CUSTID', $custId)
                ->where('AA', $billId)
                ->update([
                    'INSTALLMENT' => (string) ($installment + 1),
                    'PAYMENTLEFT' => $billAm - $newPaid,
                    'PAIDST' => $isLunas ? '1' : '0',
                    'PAIDDT' => $isLunas ? $now : null,
                    'FIDBANK' => $isLunas ? $channel : null,
                    'NOREFF' => $isLunas ? $channel : null,
                ]);

            $this->insertTran([
                'CUSTID' => $custId,
                'NOREFF' => $channel,
                'TRXDATE' => $now,
                'KDCHANNEL' => $channel,
                'DEBET' => $applied,
                'KREDIT' => 0,
                'REFFBANK' => $reffBank,
                'TRANSNO' => $transNo,
                'METODE' => 'FROM INVOICE',
                'BILLID' => (string) $billId,
                'BILLTARGET' => (string) $bill->BILLNM,
                'INSTALLMENT' => (string) ($installment + 1),
                'FIDBANK' => $fidBank,
                'BILLPERIOD' => $billPeriod,
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function insertTran(array $attributes): void
    {
        $attributes['urut'] = ((int) Sccttran::query()->max('urut')) + 1;
        $attributes['ISREVERSAL'] = $attributes['ISREVERSAL'] ?? '0';

        Sccttran::query()->create($attributes);
    }

    private function nextTransNo(): string
    {
        $date = now()->format('ymd');
        $max = (int) Sccttran::query()
            ->whereRaw('substr(TRANSNO, 4, 6) = ?', [$date])
            ->selectRaw('MAX(CAST(substr(TRANSNO, -6) as integer)) as seq')
            ->value('seq');

        return 'BMI'.$date.str_pad((string) ($max + 1), 6, '0', STR_PAD_LEFT);
    }
}
