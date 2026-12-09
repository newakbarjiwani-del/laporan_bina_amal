<?php

namespace App\Http\Controllers\Yayasan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Yayasan\StoreMasterTagihanRequest;
use App\Http\Requests\Yayasan\UpdateMasterTagihanRequest;
use App\Models\CyberKey;
use App\Models\MstSekolah;
use App\Models\MstTagihan;
use App\Support\Portal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class MasterTagihanController extends Controller
{
    public function index(): View
    {
        /** @var CyberKey $user */
        $user = auth()->user();

        $query = MstTagihan::query()
            ->orderBy('Priority')
            ->orderBy('urut');

        $codes = $user->schoolAccessCodes();

        if ($codes !== null) {
            $query->whereIn('CODE01', $codes);
        }

        return view('yayasan.master.tagihan.index', [
            'tagihans' => $query->get(),
            'schoolNames' => $this->schoolNamesByCode($codes),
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

        return view('yayasan.master.tagihan.create', [
            'schools' => $schoolsQuery->get(['CODE01', 'DESC01']),
            'nextUrut' => ((int) MstTagihan::query()->max('urut')) + 1,
        ]);
    }

    public function store(StoreMasterTagihanRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $nextUrut = ((int) MstTagihan::query()->max('urut')) + 1;

        MstTagihan::query()->create([
            'urut' => $nextUrut,
            'tagihan' => $validated['tagihan'],
            'kode' => $validated['kode'],
            'isINSTALLMENT' => (string) $validated['isINSTALLMENT'],
            'CODE01' => $validated['CODE01'],
            'Priority' => (int) $validated['Priority'],
        ]);

        return redirect()
            ->route(Portal::routeName('master.tagihan.index'))
            ->with('status', 'Tagihan berhasil ditambahkan.');
    }

    public function update(UpdateMasterTagihanRequest $request, MstTagihan $tagihan): RedirectResponse
    {
        /** @var CyberKey $user */
        $user = $request->user();
        abort_unless($user->canAccessSchoolCode((string) $tagihan->CODE01), 403);

        $validated = $request->validated();

        $tagihan->update([
            'isINSTALLMENT' => (string) $validated['isINSTALLMENT'],
            'Priority' => (int) $validated['Priority'],
        ]);

        return redirect()
            ->route(Portal::routeName('master.tagihan.index'))
            ->with('status', 'Status cicil dan prioritas berhasil diperbarui.');
    }

    /**
     * @param  list<string>|null  $codes
     * @return Collection<string, string>
     */
    private function schoolNamesByCode(?array $codes): Collection
    {
        $query = MstSekolah::query()->orderBy('CODE01');

        if ($codes !== null) {
            $query->whereIn('CODE01', $codes);
        }

        return $query
            ->get(['CODE01', 'DESC01'])
            ->keyBy(fn (MstSekolah $school): string => trim((string) $school->CODE01))
            ->map(fn (MstSekolah $school): string => trim((string) $school->DESC01));
    }
}
