<?php

namespace App\Http\Controllers\Yayasan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Yayasan\UploadUpdateWaWalsanRequest;
use App\Models\CyberKey;
use App\Models\Scctcust;
use App\Support\Portal;
use App\Support\SimpleXlsx;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class UpdateWaWalsanController extends Controller
{
    private const SESSION_KEY = 'yayasan.update_wa_walsan';

    public function index(Request $request): View
    {
        $payload = $request->session()->get(self::SESSION_KEY);
        $rows = is_array($payload) && is_array($payload['rows'] ?? null)
            ? $payload['rows']
            : [];

        return view('yayasan.update-wa-walsan.index', [
            'rows' => $rows,
            'fileName' => is_array($payload) ? (string) ($payload['file_name'] ?? '') : '',
        ]);
    }

    public function template(): BinaryFileResponse
    {
        $path = storage_path('app/templates/template-update-wa-walsan.xlsx');

        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }

        SimpleXlsx::write($path, [
            ['IDKEU', 'Nama', 'NOWA'],
            ['12345', 'Anak Testing 1', '081234567890'],
            ['12346', 'Anak Testing 2', '081298765432'],
        ]);

        return response()->download(
            $path,
            'template-update-wa-walsan.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }

    public function open(UploadUpdateWaWalsanRequest $request): RedirectResponse
    {
        /** @var CyberKey $user */
        $user = $request->user();
        $codes = $user->schoolAccessCodes();

        $rows = SimpleXlsx::read($request->file('file')->getRealPath());
        $dataRows = array_slice($rows, 1);
        $preview = [];

        foreach ($dataRows as $index => $row) {
            if ($this->rowIsEmpty($row)) {
                continue;
            }

            $idKeu = trim((string) ($row[0] ?? ''));
            $namaFile = trim((string) ($row[1] ?? ''));
            $noWa = trim((string) ($row[2] ?? ''));

            $siswa = $this->findStudent($idKeu, $codes);

            $preview[] = [
                'id' => count($preview) + 1,
                'id_keu' => $idKeu !== '' ? $idKeu : '-',
                'custid' => $siswa?->CUSTID,
                'nama' => $siswa?->NMCUST ?: ($namaFile !== '' ? $namaFile : '-'),
                'nowa' => $noWa,
                'unit' => $siswa ? (trim((string) $siswa->DESC01) ?: trim((string) $siswa->CODE01) ?: '-') : '-',
                'kelas' => $siswa ? (trim((string) $siswa->DESC02) ?: '-') : '-',
                'kelompok' => $siswa ? (trim((string) $siswa->DESC03) ?: '-') : '-',
                'tahun_siswa' => $siswa ? (trim((string) $siswa->DESC04) ?: '-') : '-',
                'matched' => $siswa !== null,
                'row_number' => $index + 2,
            ];
        }

        if ($preview === []) {
            return redirect()
                ->route(Portal::routeName('update-wa-walsan.index'))
                ->withErrors(['file' => 'File Excel tidak berisi data nomor WA.']);
        }

        $request->session()->put(self::SESSION_KEY, [
            'file_name' => $request->file('file')->getClientOriginalName(),
            'rows' => $preview,
        ]);

        return redirect()
            ->route(Portal::routeName('update-wa-walsan.index'))
            ->with('status', count($preview).' baris berhasil dibuka. Periksa lalu klik Update.');
    }

    public function update(Request $request): RedirectResponse
    {
        /** @var CyberKey $user */
        $user = $request->user();

        if (! $user instanceof CyberKey || (! $user->isYayasan() && ! $user->isAdmfak())) {
            abort(403);
        }

        $payload = $request->session()->get(self::SESSION_KEY);

        if (! is_array($payload) || empty($payload['rows']) || ! is_array($payload['rows'])) {
            return redirect()
                ->route(Portal::routeName('update-wa-walsan.index'))
                ->withErrors(['file' => 'Belum ada data. Buka file Excel terlebih dahulu.']);
        }

        $codes = $user->schoolAccessCodes();
        $updated = 0;
        $skipped = 0;

        foreach ($payload['rows'] as $row) {
            if (! is_array($row) || empty($row['matched']) || empty($row['custid'])) {
                $skipped++;

                continue;
            }

            $noWa = trim((string) ($row['nowa'] ?? ''));

            if ($noWa === '') {
                $skipped++;

                continue;
            }

            $query = Scctcust::query()->where('CUSTID', (int) $row['custid']);

            if ($codes !== null) {
                $query->whereIn('CODE01', $codes);
            }

            $affected = $query->update([
                'NO_WA' => $noWa,
                'LastUpdate' => now(),
            ]);

            if ($affected > 0) {
                $updated++;
            } else {
                $skipped++;
            }
        }

        $request->session()->forget(self::SESSION_KEY);

        return redirect()
            ->route(Portal::routeName('update-wa-walsan.index'))
            ->with('status', "Update selesai: {$updated} nomor WA diperbarui, {$skipped} baris dilewati.");
    }

    public function cancel(Request $request): RedirectResponse
    {
        $request->session()->forget(self::SESSION_KEY);

        return redirect()
            ->route(Portal::routeName('update-wa-walsan.index'))
            ->with('status', 'Preview dibatalkan.');
    }

    /**
     * @param  list<string>|null  $codes
     */
    private function findStudent(string $idKeu, ?array $codes): ?Scctcust
    {
        $idKeu = trim($idKeu);

        if ($idKeu === '') {
            return null;
        }

        $query = Scctcust::query();

        if ($codes !== null) {
            $query->whereIn('CODE01', $codes);
        }

        if (ctype_digit($idKeu)) {
            $byCustId = (clone $query)->where('CUSTID', (int) $idKeu)->first();

            if ($byCustId !== null) {
                return $byCustId;
            }
        }

        $normalized = ltrim(str_replace(["'", '`', ' ', '.'], '', $idKeu), '0');

        return $query
            ->where(function ($builder) use ($idKeu, $normalized): void {
                $builder->where('NOCUST', $idKeu);

                if ($normalized !== '' && $normalized !== $idKeu) {
                    $builder->orWhere('NOCUST', $normalized);
                }
            })
            ->first();
    }

    /**
     * @param  list<string|null>  $row
     */
    private function rowIsEmpty(array $row): bool
    {
        foreach ($row as $value) {
            if (trim((string) ($value ?? '')) !== '') {
                return false;
            }
        }

        return true;
    }
}
