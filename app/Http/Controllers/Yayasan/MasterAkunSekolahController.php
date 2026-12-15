<?php

namespace App\Http\Controllers\Yayasan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Yayasan\ResetMasterAkunSekolahPasswordRequest;
use App\Http\Requests\Yayasan\StoreMasterAkunSekolahRequest;
use App\Models\CyberKey;
use App\Models\MstSekolah;
use App\Support\YayasanLookups;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class MasterAkunSekolahController extends Controller
{
    public function index(): View
    {
        $accounts = CyberKey::query()
            ->admfak()
            ->orderBy('users')
            ->get();

        $schoolsByCode = $this->schoolsByCode();

        $accounts->each(function (CyberKey $account) use ($schoolsByCode): void {
            $account->setRelation(
                'resolvedSchools',
                $account->schoolCodes()
                    ->map(fn (string $code): ?MstSekolah => $schoolsByCode->get($code))
                    ->filter()
                    ->values()
            );
        });

        return view('yayasan.master.akun-sekolah.index', [
            'accounts' => $accounts,
        ]);
    }

    public function create(): View
    {
        $schools = MstSekolah::query()
            ->orderBy('CODE01')
            ->get();

        return view('yayasan.master.akun-sekolah.create', [
            'schools' => $schools,
        ]);
    }

    public function store(StoreMasterAkunSekolahRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        /** @var list<string> $schoolCodes */
        $schoolCodes = array_values(array_unique($validated['school_codes']));
        $unitId = implode(',', $schoolCodes);

        $nextUrut = ((int) CyberKey::query()->max('urut')) + 1;

        $account = CyberKey::query()->create([
            'urut' => $nextUrut,
            'users' => $validated['users'],
            'ket' => $validated['users'],
            'kel' => 'admfak',
            'fid' => $schoolCodes[0] ?? '',
            'unit_id' => $unitId,
            'kunci' => '',
            'password' => $validated['password'],
        ]);

        YayasanLookups::forgetAll();
        $account->forgetSchoolAccessCache();

        return redirect()
            ->route('yayasan.master.akun-sekolah.index')
            ->with('status', 'Akun sekolah berhasil ditambahkan.');
    }

    public function resetPassword(ResetMasterAkunSekolahPasswordRequest $request, CyberKey $cyberKey): RedirectResponse
    {
        abort_unless($cyberKey->isAdmfak(), 404);

        $cyberKey->forceFill([
            'password' => $request->validated('password'),
        ])->save();

        return redirect()
            ->route('yayasan.master.akun-sekolah.index')
            ->with('status', 'Password akun '.$cyberKey->users.' berhasil direset.');
    }

    /**
     * @return Collection<string, MstSekolah>
     */
    private function schoolsByCode(): Collection
    {
        return MstSekolah::query()
            ->orderBy('CODE01')
            ->get()
            ->keyBy(fn (MstSekolah $school): string => trim((string) $school->CODE01));
    }
}
