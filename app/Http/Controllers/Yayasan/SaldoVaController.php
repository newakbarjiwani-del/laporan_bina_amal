<?php

namespace App\Http\Controllers\Yayasan;

use App\Http\Controllers\Controller;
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

        $tranTable = $mode === 'saku' ? 'sccttran_cashless' : 'sccttran';

        $saldoSub = DB::table($tranTable)
            ->select('CUSTID', DB::raw('SUM(KREDIT - DEBET) as SALDO'))
            ->groupBy('CUSTID');

        $query = Scctcust::query()
            ->from('scctcust')
            ->leftJoinSub($saldoSub, 'saldo', 'saldo.CUSTID', '=', 'scctcust.CUSTID')
            ->select('scctcust.*', DB::raw('COALESCE(saldo.SALDO, 0) as SALDO'))
            ->where('scctcust.STCUST', '1')
            ->orderBy('scctcust.NMCUST');

        if ($unit !== '') {
            $query->where('scctcust.CODE01', $unit);
        }

        if ($idKeu !== '') {
            $query->where(function (Builder $builder) use ($idKeu): void {
                $builder
                    ->where('scctcust.NOCUST', 'like', '%'.$idKeu.'%')
                    ->orWhere('scctcust.CUSTID', $idKeu);
            });
        }

        if ($nama !== '') {
            $query->where('scctcust.NMCUST', 'like', '%'.$nama.'%');
        }

        if ($kelas !== '' && str_contains($kelas, '||')) {
            [$unitCode, $unitKelas] = explode('||', $kelas, 2);
            $query->where('scctcust.CODE01', $unitCode)->where('scctcust.DESC02', $unitKelas);
        }

        if ($tahunAngkatan !== '') {
            $query->where('scctcust.DESC04', $tahunAngkatan);
        }

        $students = $query->paginate(25)->withQueryString();

        $selectedSaldo = 0;
        $transactions = collect();

        if ($custid > 0) {
            $selected = Scctcust::query()
                ->from('scctcust')
                ->leftJoinSub($saldoSub, 'saldo', 'saldo.CUSTID', '=', 'scctcust.CUSTID')
                ->select('scctcust.*', DB::raw('COALESCE(saldo.SALDO, 0) as SALDO'))
                ->where('scctcust.CUSTID', $custid)
                ->where('scctcust.STCUST', '1')
                ->first();

            if ($selected !== null) {
                $selectedSaldo = (int) $selected->SALDO;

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

        return view('yayasan.saldo-va.index', [
            'mode' => $mode,
            'viewMode' => $viewMode,
            'students' => $students,
            'transactions' => $transactions,
            'selectedCustid' => $custid,
            'selectedSaldo' => $selectedSaldo,
            'units' => YayasanLookups::units(),
            'kelasOptions' => YayasanLookups::kelasOptions(),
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
