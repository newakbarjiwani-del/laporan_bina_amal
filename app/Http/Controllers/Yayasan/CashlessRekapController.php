<?php

namespace App\Http\Controllers\Yayasan;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CashlessRekapController extends Controller
{
    public function index(Request $request): View
    {
        $dariTanggal = trim((string) $request->query('dari_tanggal', ''));
        $sampaiTanggal = trim((string) $request->query('sampai_tanggal', ''));

        $dateExpr = DB::getDriverName() === 'sqlite'
            ? 'date(t.TRXDATE)'
            : 'DATE(t.TRXDATE)';

        $query = DB::table('sccttran_cashless as t')
            ->leftJoin('scctcust as c', 'c.CUSTID', '=', 't.CUSTID')
            ->selectRaw($dateExpr.' as tgl_transaksi')
            ->selectRaw('SUM(t.DEBET) as total_debet')
            ->addSelect('t.MERCHANT as merchant')
            ->selectRaw('MAX(c.CODE01) as unit')
            ->groupBy(DB::raw($dateExpr), 't.MERCHANT')
            ->orderByDesc(DB::raw($dateExpr));

        if ($dariTanggal !== '' && $this->isValidDate($dariTanggal)) {
            $query->whereDate('t.TRXDATE', '>=', $dariTanggal);
        }

        if ($sampaiTanggal !== '' && $this->isValidDate($sampaiTanggal)) {
            $query->whereDate('t.TRXDATE', '<=', $sampaiTanggal);
        }

        $rekaps = $query->paginate(25)->withQueryString();

        return view('yayasan.cashless.rekap.index', [
            'rekaps' => $rekaps,
            'filters' => [
                'dari_tanggal' => $dariTanggal,
                'sampai_tanggal' => $sampaiTanggal,
            ],
        ]);
    }

    private function isValidDate(string $value): bool
    {
        try {
            Carbon::parse($value);

            return true;
        } catch (\Throwable) {
            return false;
        }
    }
}
