<?php

namespace App\Http\Controllers;

use App\Http\Requests\Laporan\GenerateLaporanRequest;
use App\Models\CyberKey;
use App\Services\PaymentPeriodReport;
use App\Support\Portal;
use Carbon\Carbon;
use Illuminate\View\View;

class LaporanController extends Controller
{
    public function __construct(private PaymentPeriodReport $report) {}

    public function index(GenerateLaporanRequest $request): View
    {
        /** @var CyberKey $user */
        $user = $request->user();
        $schools = $this->report->accessibleSchools($user);

        $selectedUnitId = $request->filled('unit_id')
            ? $request->integer('unit_id')
            : null;

        if ($selectedUnitId === null && $schools->count() === 1) {
            $selectedUnitId = (int) $schools->first()->id;
        }

        $report = null;

        if ($request->shouldGenerate()) {
            $validated = $request->validated();

            $report = $this->report->generate(
                $user,
                (int) $validated['unit_id'],
                Carbon::parse($validated['start_date'])->startOfDay(),
                Carbon::parse($validated['end_date'])->endOfDay(),
            );

            $selectedUnitId = (int) $validated['unit_id'];
        }

        $isPortal = filled(view()->shared('portal'));

        return view($isPortal ? 'yayasan.laporan.index' : 'laporan.index', [
            'schools' => $schools,
            'selectedUnitId' => $selectedUnitId,
            'startDate' => $request->input('start_date'),
            'endDate' => $request->input('end_date'),
            'report' => $report,
            'showUnitSelect' => $schools->count() !== 1,
            'schoolCount' => null,
            'userCount' => null,
            'formAction' => $isPortal ? Portal::route('laporan.index') : route('laporan.index'),
        ]);
    }
}
