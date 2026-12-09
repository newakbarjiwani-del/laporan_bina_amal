<?php

namespace App\Http\Controllers;

use App\Models\CyberKey;
use App\Services\PaymentPeriodReport;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private PaymentPeriodReport $report) {}

    public function __invoke(Request $request): View|RedirectResponse
    {
        /** @var CyberKey $user */
        $user = $request->user();

        if ($user->isYayasan()) {
            return redirect()->route('yayasan.dashboard');
        }

        if ($user->isAdmfak()) {
            return redirect()->route('admfak.dashboard');
        }

        $schools = $this->report->accessibleSchools($user);
        $code01List = $schools->pluck('CODE01')->filter()->values()->all();

        $start = Carbon::now()->subDays(29)->startOfDay();
        $end = Carbon::now()->endOfDay();

        $invoiceCount = 0;
        $invoiceTotal = 0;
        $payingStudents = 0;
        $userCount = null;

        try {
            $userCount = (int) DB::table('cyber_key')->count();

            if ($code01List !== []) {
                $base = DB::table('sccttran as t')
                    ->join('scctcust as c', 'c.CUSTID', '=', 't.CUSTID')
                    ->where('t.METODE', 'FROM INVOICE')
                    ->whereIn('c.CODE01', $code01List)
                    ->whereDate('t.TRXDATE', '>=', $start->toDateString())
                    ->whereDate('t.TRXDATE', '<=', $end->toDateString());

                $invoiceCount = (int) (clone $base)->count();
                $invoiceTotal = (float) (clone $base)->sum('t.DEBET');
                $payingStudents = (int) (clone $base)
                    ->selectRaw('COUNT(DISTINCT t.CUSTID) as aggregate')
                    ->value('aggregate');
            }
        } catch (\Throwable) {
            // Keep zeros if remote tables are temporarily unavailable.
        }

        return view('dashboard.index', [
            'schools' => $schools,
            'schoolCount' => $schools->count(),
            'userCount' => $userCount,
            'invoiceCount' => $invoiceCount,
            'invoiceTotal' => $invoiceTotal,
            'payingStudents' => $payingStudents,
            'periodLabel' => $start->format('d/m/Y').' – '.$end->format('d/m/Y'),
            'canAccessAllUnits' => $user->canAccessAllUnits(),
        ]);
    }
}
