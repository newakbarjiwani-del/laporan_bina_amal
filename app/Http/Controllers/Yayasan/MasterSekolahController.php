<?php

namespace App\Http\Controllers\Yayasan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Yayasan\StoreMasterSekolahRequest;
use App\Models\MstSekolah;
use App\Support\YayasanLookups;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class MasterSekolahController extends Controller
{
    public function index(): View
    {
        $schools = MstSekolah::query()
            ->orderBy('id')
            ->get();

        return view('yayasan.master.sekolah.index', [
            'schools' => $schools,
        ]);
    }

    public function create(): View
    {
        $nextId = ((int) MstSekolah::query()->max('id')) + 1;

        return view('yayasan.master.sekolah.create', [
            'nextId' => $nextId,
        ]);
    }

    public function store(StoreMasterSekolahRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $nextId = ((int) MstSekolah::query()->max('id')) + 1;

        MstSekolah::query()->create([
            'id' => $nextId,
            'CODE01' => $validated['CODE01'],
            'DESC01' => $validated['DESC01'],
            'Rek' => $validated['Rek'] ?? null,
        ]);

        YayasanLookups::forgetAll();

        return redirect()
            ->route('yayasan.master.sekolah.index')
            ->with('status', 'Sekolah berhasil ditambahkan.');
    }
}
