<?php

namespace App\Http\Controllers\Yayasan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Yayasan\StoreMasterKelasRequest;
use App\Models\CyberKey;
use App\Models\MstKelas;
use App\Models\MstSekolah;
use App\Support\Portal;
use App\Support\YayasanLookups;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MasterKelasController extends Controller
{
    public function index(): View
    {
        /** @var CyberKey $user */
        $user = auth()->user();

        $query = MstKelas::query()->orderBy('id');
        $codes = $user->schoolAccessCodes();

        if ($codes !== null) {
            $query->whereIn('CODE01', $codes);
        }

        return view('yayasan.master.kelas.index', [
            'classes' => $query->get(),
        ]);
    }

    public function create(): View
    {
        /** @var CyberKey $user */
        $user = auth()->user();

        $schoolsQuery = MstSekolah::query()->orderBy('DESC01');
        $codes = $user->schoolAccessCodes();

        if ($codes !== null) {
            $schoolsQuery->whereIn('CODE01', $codes);
        }

        return view('yayasan.master.kelas.create', [
            'schools' => $schoolsQuery->get(['CODE01', 'DESC01']),
            'nextId' => ((int) MstKelas::query()->max('id')) + 1,
        ]);
    }

    public function store(StoreMasterKelasRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $school = MstSekolah::query()
            ->where('CODE01', $validated['CODE01'])
            ->firstOrFail();

        $nextId = ((int) MstKelas::query()->max('id')) + 1;

        MstKelas::query()->create([
            'id' => $nextId,
            'kelas' => $validated['kelas'],
            'jenjang' => $validated['jenjang'],
            'unit' => Str::limit((string) $school->DESC01, 30, ''),
            'kelompok' => null,
            'CODE01' => $school->CODE01,
        ]);

        YayasanLookups::forgetAll();

        return redirect()
            ->route(Portal::routeName('master.kelas.index'))
            ->with('status', 'Kelas berhasil ditambahkan.');
    }
}
