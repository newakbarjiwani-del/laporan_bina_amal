<?php

namespace App\Http\Controllers\Kantin;

use App\Http\Controllers\Controller;
use App\Models\CyberKey;
use App\Models\SccttranCashless;
use App\Support\YayasanLookups;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class TransaksiController extends Controller
{
    public function index(Request $request): View
    {
        /** @var CyberKey $user */
        $user = auth()->user();

        $idKeu = trim((string) $request->query('id_keu', ''));
        $nama = trim((string) $request->query('nama', ''));
        $kelas = trim((string) $request->query('kelas', ''));
        $dariTanggal = trim((string) $request->query('dari_tanggal', ''));
        $sampaiTanggal = trim((string) $request->query('sampai_tanggal', ''));

        $needsJoin = $idKeu !== ''
            || $nama !== ''
            || ($kelas !== '' && str_contains($kelas, '||'));

        $query = SccttranCashless::query()
            ->with('customer')
            ->where('sccttran_cashless.MERCHANT', $user->users)
            ->orderByDesc('sccttran_cashless.TRXDATE')
            ->orderByDesc('sccttran_cashless.urut');

        if ($needsJoin) {
            $query
                ->leftJoin('scctcust as c', 'c.CUSTID', '=', 'sccttran_cashless.CUSTID')
                ->select('sccttran_cashless.*');
        }

        if ($idKeu !== '') {
            $query->where(function (Builder $builder) use ($idKeu): void {
                $builder
                    ->where('c.NOCUST', 'like', '%'.$idKeu.'%')
                    ->orWhere('sccttran_cashless.CUSTID', $idKeu);
            });
        }

        if ($nama !== '') {
            $query->where('c.NMCUST', 'like', '%'.$nama.'%');
        }

        if ($kelas !== '' && str_contains($kelas, '||')) {
            [$unitCode, $unitKelas] = explode('||', $kelas, 2);
            $query->where('c.CODE01', $unitCode)->where('c.DESC02', $unitKelas);
        }

        if ($dariTanggal !== '' && $this->isValidDate($dariTanggal)) {
            $query->whereDate('sccttran_cashless.TRXDATE', '>=', $dariTanggal);
        }

        if ($sampaiTanggal !== '' && $this->isValidDate($sampaiTanggal)) {
            $query->whereDate('sccttran_cashless.TRXDATE', '<=', $sampaiTanggal);
        }

        $codes = $user->kantinSchoolCodes();
        $kelasOptions = YayasanLookups::kelasOptions()
            ->when(
                $codes->isNotEmpty(),
                fn ($options) => $options->filter(
                    fn (array $option): bool => $codes->contains(explode('||', $option['value'], 2)[0] ?? '')
                )->values()
            );

        return view('kantin.transaksi.index', [
            'transactions' => $query->paginate(25)->withQueryString(),
            'kelasOptions' => $kelasOptions,
            'kantinName' => $user->users,
            'filters' => [
                'id_keu' => $idKeu,
                'nama' => $nama,
                'kelas' => $kelas,
                'dari_tanggal' => $dariTanggal,
                'sampai_tanggal' => $sampaiTanggal,
            ],
        ]);
    }

    private function isValidDate(string $value): bool
    {
        try {
            Carbon::parse($value);

            return true;
        } catch (\Throwable) {
            return false;
        }
    }
}
