<?php

namespace App\Http\Controllers\Yayasan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Yayasan\StoreMasterTahunAkademikRequest;
use App\Models\MstThnAka;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class MasterTahunAkademikController extends Controller
{
    public function index(): View
    {
        $years = MstThnAka::query()
            ->orderByDesc('urut')
            ->get();

        return view('yayasan.master.tahun-akademik.index', [
            'years' => $years,
        ]);
    }

    public function create(): View
    {
        return view('yayasan.master.tahun-akademik.create', [
            'nextUrut' => ((int) MstThnAka::query()->max('urut')) + 1,
        ]);
    }

    public function store(StoreMasterTahunAkademikRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $nextUrut = ((int) MstThnAka::query()->max('urut')) + 1;

        MstThnAka::query()->create([
            'urut' => $nextUrut,
            'thn_aka' => $validated['thn_aka'],
        ]);

        return redirect()
            ->route('yayasan.master.tahun-akademik.index')
            ->with('status', 'Tahun akademik berhasil ditambahkan.');
    }
}
