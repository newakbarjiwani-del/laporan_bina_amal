<?php

namespace App\Http\Controllers\Yayasan;

use App\Http\Controllers\Controller;
use App\Models\CyberKey;
use App\Models\Scctbill;
use App\Models\Sccttran;
use App\Support\Portal;
use App\Support\YayasanLookups;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class TagihanSiswaController extends Controller
{
    protected string $pageTitle = 'Tagihan Siswa';

    protected string $pageKicker = 'Keuangan / Tagihan Siswa';

    protected string $pageSubtitle = 'Tagihan per siswa, periode, dan status pembayaran.';

    protected string $sectionTitle = 'Daftar Tagihan';

    protected string $routeName = 'yayasan.tagihan-siswa.index';

    protected bool $onlyPaid = false;

    protected bool $showLunasExtras = false;

    protected string $defaultSort = 'tgl_tagih';

    /**
     * @var array<string, array{column: string, join?: bool}>
     */
    protected const SORTABLE = [
        'id_keu' => ['column' => 'scctbill.CUSTID'],
        'nama' => ['column' => 'c.NMCUST', 'join' => true],
        'kelas' => ['column' => 'c.DESC02', 'join' => true],
        'unit' => ['column' => 'c.CODE01', 'join' => true],
        'nama_tagihan' => ['column' => 'scctbill.BILLNM'],
        'periode' => ['column' => 'scctbill.BILLAC'],
        'sisa' => ['column' => 'scctbill.PAYMENTLEFT'],
        'terbayar' => ['column' => 'scctbill.BILLPAID'],
        'tgl_bayar' => ['column' => 'scctbill.PAIDDT'],
        'cicilan' => ['column' => 'scctbill.INSTALLMENT'],
        'urutan' => ['column' => 'scctbill.FUrutan'],
        'no_daftar' => ['column' => 'c.NUM2ND', 'join' => true],
        'boleh_cicil' => ['column' => 'scctbill.isINSTALLABLE'],
        'tgl_tagih' => ['column' => 'scctbill.FTGLTagihan'],
        'discount' => ['column' => 'scctbill.DISCAM'],
        'nominal' => ['column' => 'scctbill.BILLAM'],
        'ket' => ['column' => 'scctbill.CUTAM_REASON'],
        'bill_id' => ['column' => 'scctbill.BILLCD'],
        'va_spp' => ['column' => 'c.NOCUST', 'join' => true],
        'nama_ortu' => ['column' => 'c.GENUS', 'join' => true],
        'bank' => ['column' => 'scctbill.FIDBANK'],
    ];

    public function index(Request $request): View
    {
        $periode = trim((string) $request->query('periode', ''));
        $idKeu = trim((string) $request->query('id_keu', ''));
        $kelas = trim((string) $request->query('kelas', ''));
        $nama = trim((string) $request->query('nama', ''));
        $namaTagihan = trim((string) $request->query('nama_tagihan', ''));
        $tahunAngkatan = trim((string) $request->query('tahun_angkatan', ''));
        $jumlahDibayar = trim((string) $request->query('jumlah_dibayar', ''));
        $dariTanggal = trim((string) $request->query('dari_tanggal', ''));
        $sampaiTanggal = trim((string) $request->query('sampai_tanggal', ''));
        $bank = trim((string) $request->query('bank', ''));

        $sort = trim((string) $request->query('sort', ''));
        $dir = strtolower(trim((string) $request->query('dir', 'desc'))) === 'asc' ? 'asc' : 'desc';

        if (! array_key_exists($sort, self::SORTABLE)) {
            $sort = $this->defaultSort;
            $dir = 'desc';
        }

        $sortConfig = self::SORTABLE[$sort];
        $needsJoin = ($sortConfig['join'] ?? false)
            || ($kelas !== '' && str_contains($kelas, '||'))
            || $nama !== ''
            || $this->showLunasExtras;

        $query = Scctbill::query()->with('customer');
        $this->applyPaidScope($query);

        if ($needsJoin) {
            $query
                ->leftJoin('scctcust as c', 'c.CUSTID', '=', 'scctbill.CUSTID')
                ->select('scctbill.*');
        }

        if ($this->showLunasExtras) {
            $query->addSelect([
                'teller_manual' => Sccttran::query()
                    ->select('HELPDESK')
                    ->whereColumn('sccttran.CUSTID', 'scctbill.CUSTID')
                    ->whereColumn('sccttran.BILLTARGET', 'scctbill.BILLNM')
                    ->where('sccttran.METODE', 'FROM INVOICE')
                    ->orderByDesc('sccttran.TRXDATE')
                    ->orderByDesc('sccttran.urut')
                    ->limit(1),
            ]);
        }

        if ($periode !== '') {
            $query->where('scctbill.BILLAC', $periode);
        }

        if ($idKeu !== '') {
            $query->where('scctbill.CUSTID', $idKeu);
        }

        if ($namaTagihan !== '') {
            $query->where('scctbill.BILLNM', $namaTagihan);
        }

        if ($tahunAngkatan !== '') {
            $query->where('scctbill.BTA', $tahunAngkatan);
        }

        if ($jumlahDibayar !== '' && ! $this->showLunasExtras) {
            $query->where('scctbill.BILLPAID', $jumlahDibayar);
        }

        if ($this->showLunasExtras) {
            if ($dariTanggal !== '' && $this->isValidDate($dariTanggal)) {
                $query->whereDate('scctbill.PAIDDT', '>=', $dariTanggal);
            }

            if ($sampaiTanggal !== '' && $this->isValidDate($sampaiTanggal)) {
                $query->whereDate('scctbill.PAIDDT', '<=', $sampaiTanggal);
            }

            if ($bank !== '') {
                $query->where('scctbill.FIDBANK', $bank);
            }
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

        if ($nama !== '') {
            if ($needsJoin) {
                $query->where('c.NMCUST', 'like', '%'.$nama.'%');
            } else {
                $query->whereHas('customer', function (Builder $builder) use ($nama): void {
                    $builder->where('NMCUST', 'like', '%'.$nama.'%');
                });
            }
        }

        $this->applySchoolScope($query, $needsJoin);

        $query->orderBy($sortConfig['column'], $dir)->orderByDesc('scctbill.AA');

        $bills = $query->paginate(25)->withQueryString();

        return view('yayasan.tagihan-siswa.index', [
            'bills' => $bills,
            'periodes' => YayasanLookups::billPeriodes($this->onlyPaid),
            'namaTagihans' => YayasanLookups::billNames($this->onlyPaid),
            'tahunAngkatans' => YayasanLookups::billAngkatans($this->onlyPaid),
            'kelasOptions' => YayasanLookups::kelasOptions(),
            'bankOptions' => $this->showLunasExtras ? YayasanLookups::billBanks() : collect(),
            'showLunasExtras' => $this->showLunasExtras,
            'sort' => $sort,
            'dir' => $dir,
            'pageTitle' => $this->pageTitle,
            'pageKicker' => $this->pageKicker,
            'pageSubtitle' => $this->pageSubtitle,
            'sectionTitle' => $this->sectionTitle,
            'routeName' => Portal::routeName($this->routeName),
            'filters' => [
                'periode' => $periode,
                'id_keu' => $idKeu,
                'kelas' => $kelas,
                'nama' => $nama,
                'nama_tagihan' => $namaTagihan,
                'tahun_angkatan' => $tahunAngkatan,
                'jumlah_dibayar' => $jumlahDibayar,
                'dari_tanggal' => $dariTanggal,
                'sampai_tanggal' => $sampaiTanggal,
                'bank' => $bank,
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

    /**
     * @param  Builder<Scctbill>  $query
     */
    protected function applyPaidScope(Builder $query): void
    {
        if ($this->onlyPaid) {
            $query->lunas();
        }
    }

    /**
     * @param  Builder<Scctbill>  $query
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
}
