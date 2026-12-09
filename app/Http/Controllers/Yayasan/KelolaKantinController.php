<?php

namespace App\Http\Controllers\Yayasan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Yayasan\StoreKelolaKantinRequest;
use App\Models\CyberKey;
use App\Models\MstSekolah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class KelolaKantinController extends Controller
{
    public function index(Request $request): View
    {
        $nama = trim((string) $request->query('nama_kantin', ''));
        $unit = trim((string) $request->query('CODE01', ''));

        $query = CyberKey::query()->kantin()->orderBy('users');

        if ($nama !== '') {
            $query->where(function ($builder) use ($nama): void {
                $builder
                    ->where('ket', 'like', '%'.$nama.'%')
                    ->orWhere('users', 'like', '%'.$nama.'%');
            });
        }

        if ($unit !== '') {
            $query->where(function ($builder) use ($unit): void {
                $builder
                    ->where('unit_id', $unit)
                    ->orWhere('unit_id', 'like', $unit.',%')
                    ->orWhere('unit_id', 'like', '%,'.$unit)
                    ->orWhere('unit_id', 'like', '%,'.$unit.',%')
                    ->orWhere('fid', $unit);
            });
        }

        $accounts = $query->get();
        $schoolsByCode = $this->schoolsByCode();

        $accounts->each(function (CyberKey $account) use ($schoolsByCode): void {
            $codes = $account->schoolCodes();
            if ($codes->isEmpty() && filled($account->fid)) {
                $codes = collect([trim((string) $account->fid)]);
            }

            $account->setRelation(
                'resolvedSchools',
                $codes
                    ->map(fn (string $code): ?MstSekolah => $schoolsByCode->get($code))
                    ->filter()
                    ->values()
            );
        });

        return view('yayasan.cashless.kelola-kantin.index', [
            'accounts' => $accounts,
            'schools' => MstSekolah::query()->orderBy('CODE01')->get(),
            'filters' => [
                'nama_kantin' => $nama,
                'CODE01' => $unit,
            ],
        ]);
    }

    public function store(StoreKelolaKantinRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $nama = trim((string) $validated['nama_kantin']);
        $code01 = trim((string) $validated['CODE01']);
        $users = trim((string) ($validated['users'] ?? ''));

        if ($users === '') {
            $users = $this->makeUsername($nama);
        }

        if (CyberKey::query()->where('users', $users)->exists()) {
            return redirect()
                ->back()
                ->withInput()
                ->withErrors(['users' => 'Username kantin sudah dipakai. Ubah nama atau isi username unik.']);
        }

        CyberKey::query()->create([
            'urut' => ((int) CyberKey::query()->max('urut')) + 1,
            'users' => $users,
            'ket' => $nama,
            'kel' => 'kantin',
            'fid' => $code01,
            'unit_id' => $code01,
            'kunci' => 'kltg',
            'password' => '123',
        ]);

        return redirect()
            ->route('yayasan.cashless.kelola-kantin.index')
            ->with('status', 'Kantin '.$nama.' ditambahkan. Password default: 123.');
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $urut = (int) $request->input('urut', 0);

        if ($urut <= 0) {
            return redirect()
                ->route('yayasan.cashless.kelola-kantin.index')
                ->withErrors(['urut' => 'Pilih kantin pada tabel terlebih dahulu.']);
        }

        $account = CyberKey::query()->kantin()->where('urut', $urut)->firstOrFail();

        $account->forceFill([
            'password' => '123',
        ])->save();

        return redirect()
            ->route('yayasan.cashless.kelola-kantin.index')
            ->with('status', 'Password '.$account->users.' direset ke 123.');
    }

    private function makeUsername(string $nama): string
    {
        $slug = strtolower((string) preg_replace('/[^a-zA-Z0-9]/', '', $nama));
        $slug = substr($slug !== '' ? $slug : 'kantin', 0, 10);

        $candidate = $slug;
        $i = 1;

        while (CyberKey::query()->where('users', $candidate)->exists()) {
            $suffix = (string) $i;
            $candidate = substr($slug, 0, max(1, 10 - strlen($suffix))).$suffix;
            $i++;
        }

        return $candidate;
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
