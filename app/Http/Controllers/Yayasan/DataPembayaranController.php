<?php

namespace App\Http\Controllers\Yayasan;

use App\Http\Controllers\Controller;
use App\Models\CyberKey;
use App\Models\Sccttran;
use App\Support\Portal;
use App\Support\YayasanLookups;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DataPembayaranController extends Controller
{
    protected string $pageTitle = 'Data Pembayaran';

    protected string $pageKicker = 'Keuangan / Data Pembayaran';

    protected string $pageSubtitle = 'Transaksi pembayaran tagihan (FROM INVOICE) per siswa.';

    protected string $sectionTitle = 'Daftar Pembayaran';

    protected string $routeName = 'yayasan.data-pembayaran.index';

    protected string $emptyMessage = 'Belum ada data pembayaran.';

    protected string $amountField = 'DEBET';

    public function index(Request $request): View
    {
        $dariTanggal = trim((string) $request->query('dari_tanggal', ''));
        $sampaiTanggal = trim((string) $request->query('sampai_tanggal', ''));
        $kelas = trim((string) $request->query('kelas', ''));
        $kelompok = trim((string) $request->query('kelompok', ''));
        $metode = trim((string) $request->query('metode', ''));
        $unit = trim((string) $request->query('unit', ''));
        $namaTagihan = trim((string) $request->query('nama_tagihan', ''));

        $needsJoin = ($kelas !== '' && str_contains($kelas, '||'))
            || $kelompok !== ''
            || $unit !== '';

        $query = Sccttran::query()
            ->with('customer')
            ->orderByDesc('sccttran.TRXDATE')
            ->orderByDesc('sccttran.urut');

        $this->applyTransactionScope($query);

        if ($needsJoin) {
            $query
                ->leftJoin('scctcust as c', 'c.CUSTID', '=', 'sccttran.CUSTID')
                ->select('sccttran.*');
        }

        if ($dariTanggal !== '' && $this->isValidDate($dariTanggal)) {
            $query->whereDate('sccttran.TRXDATE', '>=', $dariTanggal);
        }

        if ($sampaiTanggal !== '' && $this->isValidDate($sampaiTanggal)) {
            $query->whereDate('sccttran.TRXDATE', '<=', $sampaiTanggal);
        }

        if ($metode !== '') {
            $query->where('sccttran.KDCHANNEL', $metode);
        }

        if ($namaTagihan !== '') {
            $query->where('sccttran.BILLTARGET', $namaTagihan);
        }

        if ($kelas !== '' && str_contains($kelas, '||')) {
            [$unitCode, $unitKelas] = explode('||', $kelas, 2);
            if ($needsJoin) {
                $query->where('c.CODE01', $unitCode)->where('c.DESC02', $unitKelas);
            } else {
                $query->whereHas('customer', function (Builder $builder) use ($unitCode, $unitKelas): void {
                    $builder->where('CODE01', $unitCode)->where('DESC02', $unitKelas);
                });
            }
        }

        if ($kelompok !== '') {
            if ($needsJoin) {
                $query->where('c.DESC03', $kelompok);
            } else {
                $query->whereHas('customer', function (Builder $builder) use ($kelompok): void {
                    $builder->where('DESC03', $kelompok);
                });
            }
        }

        if ($unit !== '') {
            if ($needsJoin) {
                $query->where('c.CODE01', $unit);
            } else {
                $query->whereHas('customer', function (Builder $builder) use ($unit): void {
                    $builder->where('CODE01', $unit);
                });
            }
        }

        $this->applySchoolScope($query, $needsJoin);

        $payments = $query->paginate(25)->withQueryString();

        return view('yayasan.data-pembayaran.index', [
            'payments' => $payments,
            'metodes' => $this->channelOptions(),
            'namaTagihans' => $this->billTargetOptions(),
            'units' => YayasanLookups::units(),
            'kelompoks' => YayasanLookups::kelompoks(),
            'kelasOptions' => YayasanLookups::kelasOptions(),
            'pageTitle' => $this->pageTitle,
            'pageKicker' => $this->pageKicker,
            'pageSubtitle' => $this->pageSubtitle,
            'sectionTitle' => $this->sectionTitle,
            'routeName' => Portal::routeName($this->routeName),
            'emptyMessage' => $this->emptyMessage,
            'amountField' => $this->amountField,
            'filters' => [
                'dari_tanggal' => $dariTanggal,
                'sampai_tanggal' => $sampaiTanggal,
                'kelas' => $kelas,
                'kelompok' => $kelompok,
                'metode' => $metode,
                'unit' => $unit,
                'nama_tagihan' => $namaTagihan,
            ],
        ]);
    }

    /**
     * @param  Builder<Sccttran>  $query
     */
    protected function applyTransactionScope(Builder $query): void
    {
        $query->pembayaran();
    }

    /**
     * @param  Builder<Sccttran>  $query
     */
    protected function applySchoolScope(Builder $query, bool $joined): void
    {
        $user = auth()->user();

        if (! $user instanceof CyberKey) {
            return;
        }

        $codes = $user->schoolAccessCodes();

        if ($codes === null) {
            return;
        }

        if ($codes === []) {
            $query->whereRaw('1 = 0');

            return;
        }

        if ($joined) {
            $query->whereIn('c.CODE01', $codes);

            return;
        }

        $query->whereHas('customer', function (Builder $builder) use ($codes): void {
            $builder->whereIn('CODE01', $codes);
        });
    }

    /**
     * @return Collection<int, string>
     */
    protected function channelOptions(): Collection
    {
        return YayasanLookups::paymentChannels();
    }

    /**
     * @return Collection<int, string>
     */
    protected function billTargetOptions(): Collection
    {
        return YayasanLookups::paymentBillTargets();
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
