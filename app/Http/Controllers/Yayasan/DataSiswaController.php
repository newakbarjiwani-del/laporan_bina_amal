<?php

namespace App\Http\Controllers\Yayasan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Yayasan\ResetDataSiswaPasswordRequest;
use App\Models\CyberKey;
use App\Models\Scctcust;
use App\Models\SmUser;
use App\Support\Portal;
use App\Support\YayasanLookups;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DataSiswaController extends Controller
{
    public function index(Request $request): View
    {
        /** @var CyberKey $user */
        $user = auth()->user();
        $codes = $user->schoolAccessCodes();

        $angkatan = trim((string) $request->query('angkatan', ''));
        $kelompok = trim((string) $request->query('kelompok', ''));
        $kelas = trim((string) $request->query('kelas', ''));
        $search = trim((string) $request->query('q', ''));

        $query = Scctcust::query()->orderBy('NMCUST');

        if ($codes !== null) {
            $query->whereIn('CODE01', $codes);
        }

        if ($angkatan !== '') {
            $query->where('DESC04', $angkatan);
        }

        if ($kelompok !== '') {
            $query->where('DESC03', $kelompok);
        }

        if ($kelas !== '' && str_contains($kelas, '||')) {
            [$unitCode, $unitKelas] = explode('||', $kelas, 2);

            if ($codes === null || in_array($unitCode, $codes, true)) {
                $query->where('CODE01', $unitCode)->where('DESC02', $unitKelas);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder
                    ->where('NMCUST', 'like', '%'.$search.'%')
                    ->orWhere('NOCUST', 'like', '%'.$search.'%');
            });
        }

        $students = $query->paginate(25)->withQueryString();
        $kelasOptions = YayasanLookups::kelasOptions();

        if ($codes !== null) {
            $kelasOptions = $kelasOptions
                ->filter(function (array $option) use ($codes): bool {
                    $unitCode = explode('||', $option['value'], 2)[0] ?? '';

                    return in_array($unitCode, $codes, true);
                })
                ->values();
        }

        return view('yayasan.data-siswa.index', [
            'students' => $students,
            'angkatans' => YayasanLookups::angkatans(),
            'kelompoks' => YayasanLookups::kelompoks(),
            'kelasOptions' => $kelasOptions,
            'filters' => [
                'angkatan' => $angkatan,
                'kelompok' => $kelompok,
                'kelas' => $kelas,
                'q' => $search,
            ],
        ]);
    }

    public function resetPassword(ResetDataSiswaPasswordRequest $request, Scctcust $siswa): RedirectResponse
    {
        /** @var CyberKey $user */
        $user = $request->user();
        abort_unless($user->canAccessSchoolCode((string) $siswa->CODE01), 403);

        $nocust = trim((string) $siswa->NOCUST);

        SmUser::query()->updateOrCreate(
            ['userlogin' => $nocust],
            [
                'kunci' => sha1($request->validated('password')),
                'ket' => 'Reset',
                'CODE01' => (string) $siswa->CODE01,
            ],
        );

        return redirect()
            ->route(Portal::routeName('data-siswa.index'), $request->only(['angkatan', 'kelompok', 'kelas', 'q']))
            ->with('status', 'Password siswa '.$siswa->NMCUST.' ('.$nocust.') berhasil direset.');
    }
}
