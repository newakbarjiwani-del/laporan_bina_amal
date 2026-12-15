<?php

namespace App\Http\Controllers\Yayasan;

use App\Http\Controllers\Controller;
use App\Models\CyberKey;
use App\Models\Scctcust;
use App\Models\Sccttran;
use App\Models\SccttranCashless;
use App\Support\Portal;
use App\Support\YayasanLookups;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SaldoVaController extends Controller
{
    public function spp(Request $request): View
    {
        return $this->index($request, 'spp');
    }

    public function saku(Request $request): View
    {
        return $this->index($request, 'saku');
    }

    public function index(Request $request, string $mode): View
    {
        $mode = $mode === 'saku' ? 'saku' : 'spp';
        $viewMode = trim((string) $request->query('view', 'saldo')) === 'cari' ? 'cari' : 'saldo';
        $unit = trim((string) $request->query('unit', ''));
        $idKeu = trim((string) $request->query('id_keu', ''));
        $nama = trim((string) $request->query('nama', ''));
        $kelas = trim((string) $request->query('kelas', ''));
        $tahunAngkatan = trim((string) $request->query('tahun_angkatan', ''));
        $custid = (int) $request->query('custid', 0);

        /** @var CyberKey $user */
        $user = auth()->user();
        $codes = $user->schoolAccessCodes();

        if ($codes !== null && ($unit === '' || ! in_array($unit, $codes, true))) {
            $unit = count($codes) === 1 ? (string) $codes[0] : '';
        }

        $tranTable = $mode === 'saku' ? 'sccttran_cashless' : 'sccttran';

        $query = Scctcust::query()
            ->select([
                'scctcust.CUSTID',
                'scctcust.NOCUST',
                'scctcust.NMCUST',
                'scctcust.CODE01',
                'scctcust.DESC01',
                'scctcust.DESC02',
                'scctcust.DESC03',
                'scctcust.CODE04',
                'scctcust.DESC04',
            ])
            ->where('scctcust.STCUST', '1')
            ->orderBy('scctcust.NMCUST');

        if ($codes !== null) {
            $query->whereIn('scctcust.CODE01', $codes);
        }

        if ($unit !== '') {
            $query->where('scctcust.CODE01', $unit);
        }

        if ($idKeu !== '') {
            $query->where(function (Builder $builder) use ($idKeu): void {
                $builder->where('scctcust.NOCUST', 'like', $idKeu.'%');

                if (ctype_digit($idKeu)) {
                    $builder->orWhere('scctcust.CUSTID', $idKeu);
                }
            });
        }

        if ($nama !== '') {
            $query->where('scctcust.NMCUST', 'like', $nama.'%');
        }

        if ($kelas !== '' && str_contains($kelas, '||')) {
            [$unitCode, $unitKelas] = explode('||', $kelas, 2);

            if ($codes === null || in_array($unitCode, $codes, true)) {
                $query->where('scctcust.CODE01', $unitCode)->where('scctcust.DESC02', $unitKelas);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        if ($tahunAngkatan !== '') {
            $query->where('scctcust.DESC04', $tahunAngkatan);
        }

        $students = $query->paginate(25)->withQueryString();

        $custIds = $students->getCollection()
            ->pluck('CUSTID')
            ->map(fn ($id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0)
            ->values();

        if ($custid > 0) {
            $custIds->push($custid);
        }

        $saldos = collect();

        if ($custIds->isNotEmpty()) {
            $saldos = DB::table($tranTable)
                ->select('CUSTID', DB::raw('COALESCE(SUM(KREDIT - DEBET), 0) as SALDO'))
                ->whereIn('CUSTID', $custIds->unique()->all())
                ->groupBy('CUSTID')
                ->pluck('SALDO', 'CUSTID');
        }

        $students->getCollection()->transform(function (Scctcust $siswa) use ($saldos): Scctcust {
            $siswa->setAttribute('SALDO', (int) ($saldos[$siswa->CUSTID] ?? $saldos[(int) $siswa->CUSTID] ?? 0));

            return $siswa;
        });

        $selectedSaldo = 0;
        $transactions = collect();

        if ($custid > 0) {
            $selected = $students->getCollection()->first(
                fn (Scctcust $siswa): bool => (int) $siswa->CUSTID === $custid,
            );

            if ($selected === null) {
                $selected = Scctcust::query()
                    ->select(['CUSTID', 'NOCUST', 'NMCUST', 'CODE01'])
                    ->where('CUSTID', $custid)
                    ->where('STCUST', '1')
                    ->when($codes !== null, fn (Builder $builder) => $builder->whereIn('CODE01', $codes))
                    ->first();
            }

            if ($selected !== null) {
                $selectedSaldo = (int) ($saldos[$custid] ?? $saldos[(string) $custid] ?? 0);

                if ($mode === 'saku') {
                    $transactions = SccttranCashless::query()
                        ->where('CUSTID', $custid)
                        ->orderByDesc('TRXDATE')
                        ->orderByDesc('urut')
                        ->limit(100)
                        ->get();
                } else {
                    $transactions = Sccttran::query()
                        ->where('CUSTID', $custid)
                        ->orderByDesc('TRXDATE')
                        ->orderByDesc('urut')
                        ->limit(100)
                        ->get();
                }
            } else {
                $custid = 0;
            }
        }

        $isSaku = $mode === 'saku';
        $units = YayasanLookups::unitOptionsForCodes($codes);
        $kelasOptions = YayasanLookups::kelasOptions();

        if ($codes !== null) {
            $kelasOptions = $kelasOptions
                ->filter(function (array $option) use ($codes): bool {
                    $unitCode = explode('||', $option['value'], 2)[0] ?? '';

                    return in_array($unitCode, $codes, true);
                })
                ->values();
        }

        return view('yayasan.saldo-va.index', [
            'mode' => $mode,
            'viewMode' => $viewMode,
            'students' => $students,
            'transactions' => $transactions,
            'selectedCustid' => $custid,
            'selectedSaldo' => $selectedSaldo,
            'units' => $units,
            'canSelectAllUnits' => $codes === null,
            'kelasOptions' => $kelasOptions,
            'tahunAngkatans' => YayasanLookups::angkatans(),
            'pageTitle' => $isSaku ? 'Saldo VA Saku' : 'Saldo VA SPP DLL',
            'pageKicker' => $isSaku ? 'Keuangan / Saldo VA Saku' : 'Keuangan / Saldo VA SPP DLL',
            'pageSubtitle' => $isSaku
                ? 'DATA SALDO VIRTUAL ACCOUNT SAKU SISWA'
                : 'DATA SALDO VIRTUAL ACCOUNT SISWA',
            'sectionTitle' => $isSaku ? 'Daftar Saldo VA Saku' : 'Daftar Saldo VA SPP',
            'routeName' => Portal::routeName($isSaku ? 'saldo-va-saku.index' : 'saldo-va-spp.index'),
            'vaLabel' => $isSaku ? 'NO VA SAKU' : 'NO VA SPP',
            'filters' => [
                'unit' => $unit,
                'id_keu' => $idKeu,
                'nama' => $nama,
                'kelas' => $kelas,
                'tahun_angkatan' => $tahunAngkatan,
                'view' => $viewMode,
                'custid' => $custid > 0 ? (string) $custid : '',
            ],
        ]);
    }
}
