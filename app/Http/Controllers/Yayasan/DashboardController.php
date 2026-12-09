<?php

namespace App\Http\Controllers\Yayasan;

use App\Http\Controllers\Controller;
use App\Models\CyberKey;
use App\Models\MstSekolah;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $schools = MstSekolah::query()->orderBy('id')->get();
        $menuItems = collect(config('yayasan_menu'))
            ->flatMap(fn (array $group): array => $group['items']);

        return view('yayasan.dashboard', [
            'schools' => $schools,
            'schoolCount' => $schools->count(),
            'accountCount' => CyberKey::query()->count(),
            'menuReadyCount' => $menuItems->where('enabled', true)->count(),
            'menuTotalCount' => $menuItems->count(),
            'recentSchools' => $schools->take(6),
        ]);
    }
}
