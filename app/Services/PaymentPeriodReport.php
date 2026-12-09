<?php

namespace App\Services;

use App\Models\CyberKey;
use App\Models\MstSekolah;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PaymentPeriodReport
{
    /**
     * @return Collection<int, MstSekolah>
     */
    public function accessibleSchools(CyberKey $user): Collection
    {
        $query = MstSekolah::query()->orderBy('id');

        $unitIds = $user->reportSchoolIds();

        if ($unitIds !== null) {
            if ($unitIds === []) {
                return collect();
            }

            $query->whereIn('id', $unitIds);
        }

        return $query->get();
    }

    /**
     * @return array{
     *     school: MstSekolah,
     *     start_date: CarbonInterface,
     *     end_date: CarbonInterface,
     *     classes: list<array{
     *         code03: string,
     *         label: string,
     *         students: list<array{
     *             custid: int,
     *             nocust: string,
     *             nmcust: string,
     *             total: int|float,
     *             rows: list<array{
     *                 trxdate: string,
     *                 uraian: string,
     *                 ta: string,
     *                 bln: string,
     *                 nominal: int|float,
     *                 melalui: string
     *             }>
     *         }>
     *     }>
     * }
     */
    public function generate(
        CyberKey $user,
        int $unitId,
        CarbonInterface $startDate,
        CarbonInterface $endDate,
    ): array {
        if (! $user->canAccessUnit($unitId)) {
            abort(403, 'Anda tidak memiliki akses ke unit ini.');
        }

        $school = MstSekolah::query()->where('id', $unitId)->firstOrFail();

        $rows = DB::table('sccttran as t')
            ->join('scctcust as c', 'c.CUSTID', '=', 't.CUSTID')
            ->leftJoin('mst_kelas as k', 'k.id', '=', 'c.CODE03')
            ->leftJoin('scctbill as b', 'b.AA', '=', 't.BILLID')
            ->where('t.METODE', 'FROM INVOICE')
            ->where('c.CODE01', $school->CODE01)
            ->whereDate('t.TRXDATE', '>=', $startDate->toDateString())
            ->whereDate('t.TRXDATE', '<=', $endDate->toDateString())
            ->orderBy('c.CODE03')
            ->orderBy('c.NMCUST')
            ->orderBy('t.TRXDATE')
            ->select([
                't.urut',
                't.TRXDATE',
                't.BILLTARGET',
                't.BILLPERIOD',
                't.DEBET',
                't.KDCHANNEL',
                't.BILLID',
                'c.CUSTID',
                'c.NOCUST',
                'c.NMCUST',
                'c.CODE03',
                'k.kelas',
                'k.jenjang',
                'b.BTA',
            ])
            ->get();

        $classes = [];

        foreach ($rows->groupBy(fn ($row) => (string) ($row->CODE03 ?? '')) as $code03 => $classRows) {
            $first = $classRows->first();
            $kelas = trim((string) ($first->kelas ?? ''));
            $jenjang = trim((string) ($first->jenjang ?? ''));

            if ($kelas !== '' && $jenjang !== '') {
                $label = $kelas.'-'.$jenjang;
            } elseif ($kelas !== '' || $jenjang !== '') {
                $label = $kelas !== '' ? $kelas : $jenjang;
            } else {
                $label = $code03 !== '' ? 'Kelas : '.$code03 : 'Tanpa Kelas';
            }

            $students = [];

            foreach ($classRows->groupBy(fn ($row) => (int) $row->CUSTID) as $custId => $studentRows) {
                $studentFirst = $studentRows->first();
                $transactions = [];
                $total = 0;

                foreach ($studentRows as $row) {
                    $nominal = (float) ($row->DEBET ?? 0);
                    $total += $nominal;
                    $trxDate = $row->TRXDATE
                        ? Carbon::parse($row->TRXDATE)->format('dmY')
                        : '';

                    $transactions[] = [
                        'trxdate' => $trxDate,
                        'uraian' => (string) ($row->BILLTARGET ?? ''),
                        'ta' => (string) ($row->BTA ?? ''),
                        'bln' => (string) ($row->BILLPERIOD ?? ''),
                        'nominal' => $nominal,
                        'melalui' => $this->channelLabel((string) ($row->KDCHANNEL ?? '')),
                    ];
                }

                $students[] = [
                    'custid' => (int) $custId,
                    'nocust' => (string) ($studentFirst->NOCUST ?? ''),
                    'nmcust' => (string) ($studentFirst->NMCUST ?? ''),
                    'total' => $total,
                    'rows' => $transactions,
                ];
            }

            $classes[] = [
                'code03' => (string) $code03,
                'label' => $label,
                'students' => $students,
            ];
        }

        return [
            'school' => $school,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'classes' => $classes,
        ];
    }

    private function channelLabel(string $channel): string
    {
        return $channel === 'LOKET_UNIT' ? 'cash' : 'online';
    }
}
