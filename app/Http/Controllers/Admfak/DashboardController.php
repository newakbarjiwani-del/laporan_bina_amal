<?php

namespace App\Http\Controllers\Admfak;

use App\Http\Controllers\Controller;
use App\Models\CyberKey;
use App\Models\MstSekolah;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        /** @var CyberKey $user */
        $user = auth()->user();
        $codes = $user->schoolAccessCodes() ?? [];

        $schoolsQuery = MstSekolah::query()->orderBy('CODE01');
        if ($codes !== []) {
            $schoolsQuery->whereIn('CODE01', $codes);
        } else {
            $schoolsQuery->whereRaw('1 = 0');
        }

        $schools = $schoolsQuery->get();
        $menuItems = collect(config('admfak_menu'))
            ->flatMap(fn (array $group): array => $group['items']);

        return view('admfak.dashboard', [
            'schools' => $schools,
            'schoolCount' => $schools->count(),
            'menuReadyCount' => $menuItems->where('enabled', true)->count(),
            'menuTotalCount' => $menuItems->count(),
            'unitCodes' => collect($codes),
        ]);
    }
}
