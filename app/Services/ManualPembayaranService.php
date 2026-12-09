<?php

namespace App\Services;

use App\Models\CyberKey;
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
     * @return Collection<int, Scctbill>
     */
    public function unpaidBills(int $custId): Collection
    {
        return Scctbill::query()
            ->with('customer')
            ->where('CUSTID', $custId)
            ->where(function ($builder): void {
                $builder
                    ->whereNull('PAIDST')
                    ->orWhere('PAIDST', '!=', '1');
            })
            ->where('PAYMENTLEFT', '>', 0)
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
     * @param  array<int|string, int|string>  $payments  AA => amount
     * @return array{updated: int, total: int}
     */
    public function pay(Scctcust $siswa, array $payments, CyberKey $actor): array
    {
        $normalized = [];

        foreach ($payments as $aa => $amount) {
            $billId = (int) $aa;
            $payAmount = (int) $amount;

            if ($billId <= 0 || $payAmount <= 0) {
                continue;
            }

            $normalized[$billId] = $payAmount;
        }

        if ($normalized === []) {
            throw new InvalidArgumentException('Tidak ada nominal pembayaran yang valid.');
        }

        return DB::transaction(function () use ($siswa, $normalized, $actor): array {
            $updated = 0;
            $total = 0;
            $nextUrut = ((int) Sccttran::query()->max('urut')) + 1;

            foreach ($normalized as $billId => $payAmount) {
                /** @var Scctbill|null $bill */
                $bill = Scctbill::query()
                    ->where('AA', $billId)
                    ->where('CUSTID', $siswa->CUSTID)
                    ->lockForUpdate()
                    ->first();

                if ($bill === null) {
                    throw new InvalidArgumentException("Tagihan #{$billId} tidak ditemukan untuk siswa ini.");
                }

                $left = (int) ($bill->PAYMENTLEFT ?? 0);

                if ($left <= 0 || trim((string) $bill->PAIDST) === '1') {
                    throw new InvalidArgumentException("Tagihan {$bill->BILLNM} sudah lunas.");
                }

                if ($payAmount > $left) {
                    throw new InvalidArgumentException("Nominal bayar untuk {$bill->BILLNM} melebihi sisa tagihan.");
                }

                $newPaid = (int) ($bill->BILLPAID ?? 0) + $payAmount;
                $newLeft = $left - $payAmount;
                $isLunas = $newLeft <= 0;
                $installment = ((int) $bill->INSTALLMENT) + 1;
                $now = now();

                $bill->forceFill([
                    'BILLPAID' => $newPaid,
                    'PAYMENTLEFT' => $isLunas ? 0 : $newLeft,
                    'PAIDST' => $isLunas ? '1' : '0',
                    'PAIDDT' => $isLunas ? $now : $bill->PAIDDT,
                    'PAIDDT_ACTUAL' => $now,
                    'INSTALLMENT' => (string) $installment,
                    'NOREFF' => 'LOKET_UNIT',
                    'FLPART' => $isLunas ? '0' : '1',
                ])->save();

                $billAc = trim((string) $bill->BILLAC);
                $period = strlen($billAc) >= 2 ? substr($billAc, -2) : $billAc;

                Sccttran::query()->create([
                    'urut' => $nextUrut,
                    'CUSTID' => (int) $siswa->CUSTID,
                    'METODE' => 'FROM INVOICE',
                    'TRXDATE' => $now,
                    'NOREFF' => 'LOKET_UNIT',
                    'FIDBANK' => null,
                    'KDCHANNEL' => 'LOKET_UNIT',
                    'DEBET' => $payAmount,
                    'KREDIT' => 0,
                    'REFFBANK' => null,
                    'TRANSNO' => null,
                    'BILLID' => (string) $bill->AA,
                    'BILLTARGET' => (string) $bill->BILLNM,
                    'INSTALLMENT' => (string) $installment,
                    'ISREVERSAL' => '0',
                    'BILLPERIOD' => $period,
                    'HELPDESK' => $actor->displayName(),
                ]);

                $nextUrut++;
                $updated++;
                $total += $payAmount;
            }

            return [
                'updated' => $updated,
                'total' => $total,
            ];
        });
    }
}
