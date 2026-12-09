<?php

namespace App\Http\Controllers\Yayasan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Yayasan\StoreSettingBatasanRequest;
use App\Models\CyberKey;
use App\Models\MstSekolah;
use App\Models\SmBatasan;
use App\Support\Portal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingBatasanController extends Controller
{
    public function index(Request $request): View
    {
        /** @var CyberKey $user */
        $user = auth()->user();
        $codes = $user->schoolAccessCodes();

        $unit = trim((string) $request->query('unit', ''));

        $query = SmBatasan::query()->orderBy('CODE01')->orderByDesc('urut');

        if ($codes !== null) {
            $query->whereIn('CODE01', $codes);
        }

        if ($unit !== '' && ($codes === null || in_array($unit, $codes, true))) {
            $query->where('CODE01', $unit);
        }

        $schoolsQuery = MstSekolah::query()->orderBy('CODE01');

        if ($codes !== null) {
            $schoolsQuery->whereIn('CODE01', $codes);
        }

        return view('yayasan.cashless.setting-batasan.index', [
            'batasans' => $query->get(),
            'schools' => $schoolsQuery->get(),
            'filters' => [
                'unit' => $unit,
                'batas_belanja_hari' => trim((string) $request->query('batas_belanja_hari', '')),
            ],
        ]);
    }

    public function store(StoreSettingBatasanRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $code01 = trim((string) $validated['CODE01']);
        $batas = (int) $validated['batas_belanja_hari'];

        $existing = SmBatasan::query()
            ->where('CODE01', $code01)
            ->where('aktif', '1')
            ->orderByDesc('urut')
            ->first();

        if ($existing !== null) {
            $existing->forceFill([
                'batas_belanja_hari' => $batas,
                'periode' => now()->format('Y').'-0',
                'aktif' => '1',
            ])->save();
        } else {
            SmBatasan::query()->create([
                'urut' => ((int) SmBatasan::query()->max('urut')) + 1,
                'periode' => now()->format('Y').'-0',
                'batas_belanja_hari' => $batas,
                'batas_cash' => 0,
                'aktif' => '1',
                'kelompok_kantin' => null,
                'CODE01' => $code01,
            ]);
        }

        return redirect()
            ->route(Portal::routeName('cashless.setting-batasan.index'), ['unit' => $code01])
            ->with('status', 'Batasan transaksi harian unit '.$code01.' berhasil disimpan.');
    }
}
