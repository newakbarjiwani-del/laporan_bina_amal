<?php

namespace App\Http\Controllers\Yayasan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Yayasan\MovePindahKelasRequest;
use App\Models\CyberKey;
use App\Models\MstKelas;
use App\Models\Scctcust;
use App\Support\Portal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class PindahKelasController extends Controller
{
    public function index(Request $request): View
    {
        /** @var CyberKey $user */
        $user = auth()->user();
        $codes = $user->schoolAccessCodes();

        $kelasAsal = trim((string) $request->query('kelas_asal', ''));
        $kelasTujuan = trim((string) $request->query('kelas_tujuan', ''));
        $nama = trim((string) $request->query('nama', ''));
        $searched = $request->boolean('cari') || $kelasAsal !== '';

        $kelasOptions = $this->kelasOptions($codes);

        $students = collect();

        if ($searched && $kelasAsal !== '') {
            $students = $this->studentsQuery($codes, $kelasAsal, $nama)
                ->orderBy('NMCUST')
                ->limit(500)
                ->get();
        }

        return view('yayasan.pindah-kelas.index', [
            'kelasOptions' => $kelasOptions,
            'students' => $students,
            'searched' => $searched && $kelasAsal !== '',
            'filters' => [
                'kelas_asal' => $kelasAsal,
                'kelas_tujuan' => $kelasTujuan,
                'nama' => $nama,
            ],
        ]);
    }

    public function move(MovePindahKelasRequest $request): RedirectResponse
    {
        /** @var CyberKey $user */
        $user = $request->user();
        $codes = $user->schoolAccessCodes();
        $validated = $request->validated();

        $asal = $this->findAccessibleKelas((int) $validated['kelas_asal'], $codes);
        $tujuan = $this->findAccessibleKelas((int) $validated['kelas_tujuan'], $codes);

        abort_if($asal === null || $tujuan === null, 403);

        $mode = (string) $validated['mode'];
        $nama = trim((string) ($validated['nama'] ?? ''));

        $query = $this->studentsQuery($codes, (string) $asal->id, $nama);

        if ($mode === 'parsial') {
            $custIds = collect($validated['custids'] ?? [])
                ->map(fn ($id): int => (int) $id)
                ->filter(fn (int $id): bool => $id > 0)
                ->unique()
                ->values()
                ->all();

            abort_if($custIds === [], 422);

            $query->whereIn('CUSTID', $custIds);
        }

        $students = $query->get(['CUSTID', 'NMCUST', 'CODE01']);

        if ($students->isEmpty()) {
            return redirect()
                ->route(Portal::routeName('pindah-kelas.index'), [
                    'kelas_asal' => $asal->id,
                    'kelas_tujuan' => $tujuan->id,
                    'nama' => $nama,
                    'cari' => 1,
                ])
                ->withErrors(['custids' => 'Tidak ada siswa yang dipilih atau cocok untuk dipindahkan.']);
        }

        $updated = Scctcust::query()
            ->whereIn('CUSTID', $students->pluck('CUSTID')->all())
            ->update([
                'CODE02' => (string) $tujuan->unit,
                'DESC02' => (string) $tujuan->jenjang,
                'CODE03' => (string) $tujuan->id,
                'DESC03' => (string) $tujuan->kelas,
                'LastUpdate' => now(),
            ]);

        $labelAsal = $asal->label();
        $labelTujuan = $tujuan->label();
        $modeLabel = $mode === 'jamak' ? 'jamak' : 'parsial';

        return redirect()
            ->route(Portal::routeName('pindah-kelas.index'), [
                'kelas_asal' => $tujuan->id,
                'kelas_tujuan' => $tujuan->id,
                'cari' => 1,
            ])
            ->with('status', "Berhasil pindah {$modeLabel} {$updated} siswa dari {$labelAsal} ke {$labelTujuan}.");
    }

    /**
     * @param  list<string>|null  $codes
     * @return Collection<int, MstKelas>
     */
    private function kelasOptions(?array $codes): Collection
    {
        $query = MstKelas::query()
            ->orderBy('jenjang')
            ->orderBy('kelas');

        if ($codes !== null) {
            $query->whereIn('CODE01', $codes);
        }

        return $query->get();
    }

    /**
     * @param  list<string>|null  $codes
     */
    private function findAccessibleKelas(int $id, ?array $codes): ?MstKelas
    {
        $query = MstKelas::query()->where('id', $id);

        if ($codes !== null) {
            $query->whereIn('CODE01', $codes);
        }

        return $query->first();
    }

    /**
     * @param  list<string>|null  $codes
     * @return Builder<Scctcust>
     */
    private function studentsQuery(?array $codes, string $kelasAsalId, string $nama)
    {
        $query = Scctcust::query()
            ->where('CODE03', $kelasAsalId);

        if ($codes !== null) {
            $query->whereIn('CODE01', $codes);
        }

        if ($nama !== '') {
            $query->where(function ($builder) use ($nama): void {
                $builder
                    ->where('NMCUST', 'like', '%'.$nama.'%')
                    ->orWhere('NOCUST', 'like', '%'.$nama.'%');
            });
        }

        return $query;
    }
}
