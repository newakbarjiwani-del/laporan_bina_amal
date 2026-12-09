<?php

namespace App\Http\Controllers\Yayasan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Yayasan\StoreSettingKartuRequest;
use App\Http\Requests\Yayasan\UploadSettingKartuRequest;
use App\Models\CyberKey;
use App\Models\Scctcust;
use App\Models\SmPin;
use App\Support\Portal;
use App\Support\SimpleXlsx;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SettingKartuController extends Controller
{
    private const SESSION_KEY = 'yayasan.setting_kartu_import';

    public function index(Request $request): View
    {
        /** @var CyberKey $user */
        $user = auth()->user();
        $codes = $user->schoolAccessCodes();

        $noInduk = trim((string) $request->query('no_induk', old('no_induk', '')));
        $siswa = null;
        $kartu = null;
        $listRows = collect();

        if ($noInduk !== '') {
            $siswa = $this->findStudent($noInduk, $codes);

            if ($siswa !== null) {
                $kartu = SmPin::query()->where('CUSTID', $siswa->CUSTID)->orderByDesc('urut')->first();
                $listRows = collect([[
                    'id_keu' => (string) $siswa->NOCUST,
                    'nama' => (string) $siswa->NMCUST,
                    'no_kartu' => (string) ($kartu?->PID ?? ''),
                ]]);
            }
        }

        $payload = $request->session()->get(self::SESSION_KEY);
        $importRows = is_array($payload) && is_array($payload['rows'] ?? null)
            ? $payload['rows']
            : [];

        return view('yayasan.cashless.setting-kartu.index', [
            'noInduk' => $noInduk,
            'siswa' => $siswa,
            'kartu' => $kartu,
            'listRows' => $listRows,
            'importRows' => $importRows,
            'importFileName' => is_array($payload) ? (string) ($payload['file_name'] ?? '') : '',
            'form' => [
                'no_induk' => $noInduk,
                'nama' => old('nama', $siswa?->NMCUST ?? ''),
                'no_kartu' => old('no_kartu', $kartu?->PID ?? ''),
                'pin' => old('pin', $kartu?->PIN ?? '123'),
            ],
        ]);
    }

    public function store(StoreSettingKartuRequest $request): RedirectResponse
    {
        /** @var CyberKey $user */
        $user = $request->user();
        $codes = $user->schoolAccessCodes();
        $validated = $request->validated();

        $siswa = $this->findStudent((string) $validated['no_induk'], $codes);

        if ($siswa === null) {
            return redirect()
                ->route(Portal::routeName('cashless.setting-kartu.index'), [
                    'no_induk' => $validated['no_induk'],
                ])
                ->withInput()
                ->withErrors(['no_induk' => 'Siswa tidak ditemukan di unit Anda.']);
        }

        $noKartu = trim((string) $validated['no_kartu']);
        $pin = trim((string) $validated['pin']);

        $duplicatePid = SmPin::query()
            ->where('PID', $noKartu)
            ->where('CUSTID', '!=', $siswa->CUSTID)
            ->exists();

        if ($duplicatePid) {
            return redirect()
                ->route(Portal::routeName('cashless.setting-kartu.index'), [
                    'no_induk' => $validated['no_induk'],
                ])
                ->withInput()
                ->withErrors(['no_kartu' => 'No kartu sudah dipakai siswa lain.']);
        }

        $existing = SmPin::query()->where('CUSTID', $siswa->CUSTID)->orderByDesc('urut')->first();

        if ($existing !== null) {
            $existing->forceFill([
                'PID' => $noKartu,
                'PIN' => $pin,
                'CODE01' => (string) $siswa->CODE01,
            ])->save();
        } else {
            SmPin::query()->create([
                'urut' => ((int) SmPin::query()->max('urut')) + 1,
                'CUSTID' => (int) $siswa->CUSTID,
                'PID' => $noKartu,
                'PIN' => $pin,
                'BLOKIR' => null,
                'CODE01' => (string) $siswa->CODE01,
            ]);
        }

        return redirect()
            ->route(Portal::routeName('cashless.setting-kartu.index'), [
                'no_induk' => $validated['no_induk'],
            ])
            ->with('status', 'Kartu siswa '.$siswa->NMCUST.' berhasil disimpan.');
    }

    public function template(): BinaryFileResponse
    {
        $path = storage_path('app/templates/template-setting-kartu.xlsx');

        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }

        SimpleXlsx::write($path, [
            ['IDKEU(NIS)', 'Nama', 'NO KARTU', 'PIN'],
            ['131234570', 'GARIN', 'ABC123', '123'],
            ['131234571', 'Anak Testing', 'ABC124', '123'],
        ]);

        return response()->download(
            $path,
            'template-setting-kartu.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }

    public function open(UploadSettingKartuRequest $request): RedirectResponse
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
            $noKartu = trim((string) ($row[2] ?? ''));
            $pin = trim((string) ($row[3] ?? ''));

            $siswa = $this->findStudent($idKeu, $codes);

            $preview[] = [
                'id' => count($preview) + 1,
                'id_keu' => $idKeu !== '' ? $idKeu : '-',
                'custid' => $siswa?->CUSTID,
                'nama' => $siswa?->NMCUST ?: ($namaFile !== '' ? $namaFile : '-'),
                'sekolah' => $siswa ? (trim((string) $siswa->DESC01) ?: trim((string) $siswa->CODE01) ?: '-') : '-',
                'no_kartu' => $noKartu,
                'pin' => $pin !== '' ? $pin : '123',
                'kelas' => $siswa ? (trim((string) $siswa->DESC02) ?: '-') : '-',
                'kelompok' => $siswa ? (trim((string) $siswa->DESC03) ?: '-') : '-',
                'angkatan' => $siswa ? (trim((string) $siswa->DESC04) ?: '-') : '-',
                'matched' => $siswa !== null,
                'row_number' => $index + 2,
            ];
        }

        if ($preview === []) {
            return redirect()
                ->route(Portal::routeName('cashless.setting-kartu.index'))
                ->withErrors(['file' => 'File Excel tidak berisi data kartu.']);
        }

        $request->session()->put(self::SESSION_KEY, [
            'file_name' => $request->file('file')->getClientOriginalName(),
            'rows' => $preview,
        ]);

        return redirect()
            ->route(Portal::routeName('cashless.setting-kartu.index'))
            ->with('status', count($preview).' baris berhasil dibuka. Periksa lalu klik Update.');
    }

    public function updateImport(Request $request): RedirectResponse
    {
        /** @var CyberKey $user */
        $user = $request->user();

        if (! $user instanceof CyberKey || (! $user->isYayasan() && ! $user->isAdmfak())) {
            abort(403);
        }

        $payload = $request->session()->get(self::SESSION_KEY);

        if (! is_array($payload) || empty($payload['rows']) || ! is_array($payload['rows'])) {
            return redirect()
                ->route(Portal::routeName('cashless.setting-kartu.index'))
                ->withErrors(['file' => 'Belum ada data. Buka file Excel terlebih dahulu.']);
        }

        $codes = $user->schoolAccessCodes();
        $updated = 0;
        $skipped = 0;

        DB::transaction(function () use ($payload, $codes, &$updated, &$skipped): void {
            foreach ($payload['rows'] as $row) {
                if (! is_array($row) || empty($row['matched']) || empty($row['custid'])) {
                    $skipped++;

                    continue;
                }

                $noKartu = trim((string) ($row['no_kartu'] ?? ''));
                $pin = trim((string) ($row['pin'] ?? ''));

                if ($noKartu === '' || $pin === '') {
                    $skipped++;

                    continue;
                }

                $siswaQuery = Scctcust::query()->where('CUSTID', (int) $row['custid']);

                if ($codes !== null) {
                    $siswaQuery->whereIn('CODE01', $codes);
                }

                $siswa = $siswaQuery->first();

                if ($siswa === null) {
                    $skipped++;

                    continue;
                }

                $duplicatePid = SmPin::query()
                    ->where('PID', $noKartu)
                    ->where('CUSTID', '!=', $siswa->CUSTID)
                    ->exists();

                if ($duplicatePid) {
                    $skipped++;

                    continue;
                }

                $existing = SmPin::query()->where('CUSTID', $siswa->CUSTID)->orderByDesc('urut')->first();

                if ($existing !== null) {
                    $existing->forceFill([
                        'PID' => $noKartu,
                        'PIN' => $pin,
                        'CODE01' => (string) $siswa->CODE01,
                    ])->save();
                } else {
                    SmPin::query()->create([
                        'urut' => ((int) SmPin::query()->max('urut')) + 1,
                        'CUSTID' => (int) $siswa->CUSTID,
                        'PID' => $noKartu,
                        'PIN' => $pin,
                        'BLOKIR' => null,
                        'CODE01' => (string) $siswa->CODE01,
                    ]);
                }

                $updated++;
            }
        });

        $request->session()->forget(self::SESSION_KEY);

        return redirect()
            ->route(Portal::routeName('cashless.setting-kartu.index'))
            ->with('status', "Update selesai: {$updated} kartu disimpan, {$skipped} baris dilewati.");
    }

    public function cancelImport(Request $request): RedirectResponse
    {
        $request->session()->forget(self::SESSION_KEY);

        return redirect()
            ->route(Portal::routeName('cashless.setting-kartu.index'))
            ->with('status', 'Preview import dibatalkan.');
    }

    /**
     * @param  list<string>|null  $codes
     */
    private function findStudent(string $noInduk, ?array $codes): ?Scctcust
    {
        $noInduk = trim($noInduk);

        if ($noInduk === '') {
            return null;
        }

        $query = Scctcust::query()->where('NOCUST', $noInduk);

        if ($codes !== null) {
            $query->whereIn('CODE01', $codes);
        }

        $byNocust = $query->first();

        if ($byNocust !== null) {
            return $byNocust;
        }

        if (! ctype_digit($noInduk)) {
            return null;
        }

        $byCustId = Scctcust::query()->where('CUSTID', (int) $noInduk);

        if ($codes !== null) {
            $byCustId->whereIn('CODE01', $codes);
        }

        return $byCustId->first();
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
