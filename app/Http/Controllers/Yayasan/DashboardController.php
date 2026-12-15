<?php

namespace App\Http\Controllers\Yayasan;

use App\Http\Controllers\Controller;
use App\Models\CyberKey;
use App\Models\MstSekolah;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $schools = MstSekolah::query()->orderBy('id')->get();
        $menuGroups = $this->menuGroups();
        $schoolCount = $schools->count();
        $schoolsWithRek = $schools->filter(fn (MstSekolah $school): bool => filled($school->Rek))->count();
        $menuReadyCount = $menuGroups->sum('ready');
        $menuTotalCount = $menuGroups->sum('total');

        return view('yayasan.dashboard', [
            'schools' => $schools,
            'schoolCount' => $schoolCount,
            'schoolsWithRek' => $schoolsWithRek,
            'schoolsWithoutRek' => max(0, $schoolCount - $schoolsWithRek),
            'accountCount' => CyberKey::query()->count(),
            'menuReadyCount' => $menuReadyCount,
            'menuTotalCount' => $menuTotalCount,
            'menuGroups' => $menuGroups,
        ]);
    }

    /**
     * @return Collection<int, array{label: string, ready: int, total: int}>
     */
    private function menuGroups(): Collection
    {
        return collect(config('yayasan_menu'))
            ->map(function (array $group): array {
                $items = collect($group['items']);

                return [
                    'label' => $group['label'],
                    'ready' => $items->where('enabled', true)->count(),
                    'total' => $items->count(),
                ];
            })
            ->values();
    }
}
