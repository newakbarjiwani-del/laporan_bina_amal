<?php

namespace App\Http\Controllers\Yayasan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Yayasan\UploadImportSiswaRequest;
use App\Models\CyberKey;
use App\Models\MstSekolah;
use App\Services\WebInputSiswa;
use App\Support\Portal;
use App\Support\SimpleXlsx;
use App\Support\YayasanLookups;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ExportImportDataController extends Controller
{
    private const SESSION_KEY = 'yayasan.import_siswa';

    private const RESULT_SESSION_KEY = 'yayasan.import_siswa_result';

    public function index(): View
    {
        /** @var CyberKey $user */
        $user = auth()->user();
        $codes = $user->schoolAccessCodes();

        $schoolsQuery = MstSekolah::query()->orderBy('DESC01');

        if ($codes !== null) {
            $schoolsQuery->whereIn('CODE01', $codes);
        }

        return view('yayasan.export-import.index', [
            'schools' => $schoolsQuery->get(['CODE01', 'DESC01']),
        ]);
    }

    public function template(): BinaryFileResponse
    {
        $path = storage_path('app/templates/template-import-siswa.xlsx');

        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }

        SimpleXlsx::write($path, [
            ['NIS', 'NAMA', 'GENDER', 'UNIT', 'KELAS', 'KELOMPOK', 'ANGKATAN', 'ALAMAT', 'NAMA ORTU', 'NO WA'],
            ['240100001', 'Anak Testing 1', 'L', 'SDIT BINA AMAL 01', 'KELAS 1', 'ADAM', '2025/2026 - GANJIL', 'Jl. Melati No. 1', 'Orang Tua Testing 1', '081234567890'],
            ['240100002', 'Anak Testing 2', 'P', 'SDIT BINA AMAL 01', 'KELAS 1', 'HAWA', '2025/2026 - GANJIL', 'Jl. Mawar No. 2', 'Orang Tua Testing 2', '081298765432'],
        ]);

        return response()->download(
            $path,
            'template-import-siswa.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }

    public function upload(UploadImportSiswaRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $school = MstSekolah::query()
            ->where('CODE01', $validated['CODE01'])
            ->firstOrFail();

        $rows = SimpleXlsx::read($request->file('file')->getRealPath());
        $dataRows = array_slice($rows, 1);

        $preview = [];

        foreach ($dataRows as $row) {
            if ($this->rowIsEmpty($row)) {
                continue;
            }

            $nocust = trim((string) ($row[0] ?? ''));
            $nama = trim((string) ($row[1] ?? ''));
            $gender = trim((string) ($row[2] ?? ''));
            $unit = trim((string) ($row[3] ?? ''));
            $kelas = trim((string) ($row[4] ?? ''));
            $kelompok = trim((string) ($row[5] ?? ''));
            $angkatan = trim((string) ($row[6] ?? ''));
            $alamat = trim((string) ($row[7] ?? ''));
            $ortu = trim((string) ($row[8] ?? ''));
            $noWa = trim((string) ($row[9] ?? ''));

            $preview[] = [
                'id_keu' => ltrim(str_replace(["'", '`', ' ', '.'], '', $nocust), '0') ?: $nocust,
                'nama' => $nama,
                'gender' => $gender !== '' ? $gender : '-',
                'sekolah' => (string) $school->DESC01,
                'kelas' => $kelas !== '' ? $kelas : '-',
                'kelompok' => $kelompok !== '' ? $kelompok : '-',
                'semester' => $angkatan !== '' ? $angkatan : '-',
                'alamat' => $alamat !== '' ? $alamat : '-',
                'no_pendaftaran' => '-',
                'orang_tua' => $ortu !== '' ? $ortu : '-',
                'payload' => [
                    'nim_raw' => $nocust,
                    'nama_raw' => $nama,
                    'desc02' => $kelas,
                    'code02' => $unit,
                    'code01' => (string) $school->CODE01,
                    'desc03' => $kelompok,
                    'desc04' => $angkatan,
                    'desc05' => $alamat,
                    'code04' => $gender,
                    'genus' => $ortu,
                    'code05' => '',
                    'no_wa' => $noWa,
                ],
            ];
        }

        if ($preview === []) {
            return redirect()
                ->route(Portal::routeName('export-import.index'))
                ->withErrors(['file' => 'File Excel tidak berisi data siswa.']);
        }

        $request->session()->put(self::SESSION_KEY, [
            'CODE01' => (string) $school->CODE01,
            'sekolah' => (string) $school->DESC01,
            'rows' => $preview,
        ]);

        return redirect()->route(Portal::routeName('export-import.preview'));
    }

    public function preview(Request $request): View|RedirectResponse
    {
        $payload = $request->session()->get(self::SESSION_KEY);

        if (! is_array($payload) || empty($payload['rows'])) {
            return redirect()
                ->route(Portal::routeName('export-import.index'))
                ->withErrors(['file' => 'Belum ada data preview. Unggah Excel terlebih dahulu.']);
        }

        return view('yayasan.export-import.preview', [
            'sekolah' => $payload['sekolah'] ?? '-',
            'rows' => $payload['rows'],
        ]);
    }

    public function confirm(Request $request, WebInputSiswa $webInputSiswa): RedirectResponse
    {
        $payload = $request->session()->get(self::SESSION_KEY);

        if (! is_array($payload) || empty($payload['rows'])) {
            return redirect()
                ->route(Portal::routeName('export-import.index'))
                ->withErrors(['file' => 'Belum ada data untuk dikirim.']);
        }

        $inserted = [];
        $updated = [];
        $skipped = [];
        $failed = [];

        foreach ($payload['rows'] as $index => $row) {
            $data = $row['payload'] ?? null;
            $rowNumber = $index + 1;
            $idKeu = (string) ($row['id_keu'] ?? '-');
            $nama = (string) ($row['nama'] ?? '-');

            if (! is_array($data)) {
                $failed[] = [
                    'row' => $rowNumber,
                    'id_keu' => $idKeu,
                    'nama' => $nama,
                    'reason' => 'Data baris tidak valid.',
                ];

                continue;
            }

            try {
                $result = $webInputSiswa->handle(
                    (string) $data['nim_raw'],
                    (string) $data['nama_raw'],
                    (string) $data['desc02'],
                    (string) $data['code02'],
                    (string) $data['code01'],
                    (string) $data['desc03'],
                    (string) $data['desc04'],
                    (string) $data['desc05'],
                    (string) $data['code04'],
                    (string) $data['genus'],
                    (string) ($data['code05'] ?? ''),
                    (string) ($data['no_wa'] ?? ''),
                );

                $entry = [
                    'row' => $rowNumber,
                    'id_keu' => $idKeu,
                    'nama' => $nama,
                    'reason' => $result['reason'],
                ];

                match ($result['status']) {
                    'inserted' => $inserted[] = $entry,
                    'updated' => $updated[] = $entry,
                    default => $skipped[] = $entry,
                };
            } catch (\Throwable $exception) {
                $failed[] = [
                    'row' => $rowNumber,
                    'id_keu' => $idKeu,
                    'nama' => $nama,
                    'reason' => $exception->getMessage(),
                ];
            }
        }

        $request->session()->forget(self::SESSION_KEY);

        $summary = sprintf(
            'Import selesai. Ditambah: %d, diperbarui: %d, dilewati: %d, gagal: %d.',
            count($inserted),
            count($updated),
            count($skipped),
            count($failed),
        );

        $request->session()->put(self::RESULT_SESSION_KEY, [
            'sekolah' => $payload['sekolah'] ?? '-',
            'summary' => $summary,
            'inserted' => $inserted,
            'updated' => $updated,
            'skipped' => $skipped,
            'failed' => $failed,
        ]);

        $toastType = (count($failed) > 0 || (count($skipped) > 0 && count($inserted) + count($updated) === 0))
            ? 'error'
            : (count($skipped) > 0 || count($failed) > 0 ? 'warning' : 'success');

        YayasanLookups::forgetAll();

        return redirect()
            ->route(Portal::routeName('export-import.result'))
            ->with('toasts', [
                ['type' => $toastType, 'text' => $summary],
            ]);
    }

    public function result(Request $request): View|RedirectResponse
    {
        $result = $request->session()->get(self::RESULT_SESSION_KEY);

        if (! is_array($result)) {
            return redirect()
                ->route(Portal::routeName('export-import.index'))
                ->withErrors(['file' => 'Belum ada hasil import untuk ditampilkan.']);
        }

        return view('yayasan.export-import.result', [
            'result' => $result,
        ]);
    }

    public function cancel(Request $request): RedirectResponse
    {
        $request->session()->forget(self::SESSION_KEY);

        return redirect()->route(Portal::routeName('export-import.index'));
    }

    /**
     * @param  list<string>  $row
     */
    private function rowIsEmpty(array $row): bool
    {
        foreach ($row as $value) {
            if (trim((string) $value) !== '') {
                return false;
            }
        }

        return true;
    }
}
