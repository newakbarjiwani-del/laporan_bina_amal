<?php

namespace App\Http\Controllers\Yayasan;

use App\Http\Controllers\Controller;
use App\Models\CyberKey;
use App\Models\MstSekolah;
use App\Models\Scctbill;
use App\Models\Sccttran;
use App\Services\ManualPembayaranService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class CekTagihanPembayaranController extends Controller
{
    public function __construct(private ManualPembayaranService $manualPembayaran) {}

    public function index(Request $request): View
    {
        /** @var CyberKey $user */
        $user = auth()->user();
        $codes = $user->schoolAccessCodes();

        $schoolsQuery = MstSekolah::query()->orderBy('DESC01');

        if ($codes !== null) {
            $schoolsQuery->whereIn('CODE01', $codes);
        }

        $schools = $schoolsQuery->get(['CODE01', 'DESC01']);

        $code01 = trim((string) $request->query('CODE01', ''));
        $idKeu = trim((string) $request->query('id_keu', ''));

        if ($code01 === '' && $schools->count() === 1) {
            $code01 = (string) $schools->first()->CODE01;
        }

        $siswa = null;
        /** @var Collection<int, Scctbill> $bills */
        $bills = collect();
        /** @var Collection<string, Collection<int, Sccttran>> $paymentsByBill */
        $paymentsByBill = collect();
        $searched = $request->boolean('cari') || ($code01 !== '' && $idKeu !== '');

        if ($searched && $code01 !== '' && $idKeu !== '') {
            $siswa = $this->manualPembayaran->findStudent($code01, $idKeu, $codes);

            if ($siswa !== null) {
                $bills = Scctbill::query()
                    ->with('customer')
                    ->where('CUSTID', $siswa->CUSTID)
                    ->orderBy('FUrutan')
                    ->orderBy('AA')
                    ->get();

                $billIds = $bills
                    ->pluck('AA')
                    ->map(fn ($aa): string => (string) $aa)
                    ->all();

                if ($billIds !== []) {
                    $paymentsByBill = Sccttran::query()
                        ->pembayaran()
                        ->where('CUSTID', $siswa->CUSTID)
                        ->whereIn('BILLID', $billIds)
                        ->where(function ($builder): void {
                            $builder
                                ->whereNull('ISREVERSAL')
                                ->orWhere('ISREVERSAL', '!=', '1');
                        })
                        ->orderByDesc('TRXDATE')
                        ->orderByDesc('urut')
                        ->get()
                        ->groupBy(fn (Sccttran $tran): string => trim((string) $tran->BILLID));
                }
            }
        }

        $totals = [
            'nominal' => (int) $bills->sum(fn (Scctbill $bill): int => (int) ($bill->BILLAM ?? 0)),
            'terbayar' => (int) $bills->sum(fn (Scctbill $bill): int => (int) ($bill->BILLPAID ?? 0)),
            'discount' => (int) $bills->sum(fn (Scctbill $bill): int => (int) ($bill->DISCAM ?? 0)),
            'sisa' => (int) $bills->sum(fn (Scctbill $bill): int => (int) ($bill->PAYMENTLEFT ?? 0)),
        ];

        return view('yayasan.cek-tagihan-pembayaran.index', [
            'schools' => $schools,
            'siswa' => $siswa,
            'bills' => $bills,
            'paymentsByBill' => $paymentsByBill,
            'totals' => $totals,
            'searched' => $searched,
            'filters' => [
                'CODE01' => $code01,
                'id_keu' => $idKeu,
            ],
        ]);
    }
}
