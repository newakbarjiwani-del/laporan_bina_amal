<?php

namespace App\Http\Controllers\Yayasan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Yayasan\StoreManualPembayaranRequest;
use App\Models\CyberKey;
use App\Models\MstSekolah;
use App\Services\ManualPembayaranService;
use App\Support\Portal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class ManualPembayaranController extends Controller
{
    public function __construct(private ManualPembayaranService $manualPembayaran) {}

    public function index(Request $request): View
    {
        /** @var CyberKey $user */
        $user = auth()->user();
        $codes = $user->schoolAccessCodes();

        $schoolsQuery = MstSekolah::query()->orderBy('DESC01');

        if ($codes !== null) {
            $schoolsQuery->whereIn('CODE01', $codes);
        }

        $schools = $schoolsQuery->get(['CODE01', 'DESC01']);

        $code01 = trim((string) $request->query('CODE01', ''));
        $idKeu = trim((string) $request->query('id_keu', ''));
        $nama = trim((string) $request->query('nama', ''));

        if ($code01 === '' && $schools->count() === 1) {
            $code01 = (string) $schools->first()->CODE01;
        }

        $siswa = null;
        $matches = collect();
        $bills = collect();
        $saldo = 0;
        $searched = $request->boolean('cari')
            || ($code01 !== '' && ($idKeu !== '' || $nama !== ''));

        if ($searched && $code01 !== '' && ($idKeu !== '' || $nama !== '')) {
            $matches = $this->manualPembayaran->findStudents($code01, $idKeu, $nama, $codes);

            if ($matches->count() === 1) {
                $siswa = $matches->first();
                $bills = $this->manualPembayaran->unpaidBills((int) $siswa->CUSTID);
                $saldo = $this->manualPembayaran->saldoSpp((int) $siswa->CUSTID);
                $nama = (string) $siswa->NMCUST;
                $idKeu = (string) ($siswa->NOCUST ?: $siswa->CUSTID);
            }
        }

        return view('yayasan.manual-pembayaran.index', [
            'schools' => $schools,
            'siswa' => $siswa,
            'matches' => $matches,
            'bills' => $bills,
            'saldo' => $saldo,
            'searched' => $searched,
            'filters' => [
                'CODE01' => $code01,
                'id_keu' => $idKeu,
                'nama' => $nama,
            ],
        ]);
    }

    public function store(StoreManualPembayaranRequest $request): RedirectResponse
    {
        /** @var CyberKey $user */
        $user = $request->user();
        $validated = $request->validated();
        $codes = $user->schoolAccessCodes();

        $siswa = $this->manualPembayaran->findStudent(
            (string) $validated['CODE01'],
            (string) $validated['id_keu'],
            $codes,
        );

        if ($siswa === null || (int) $siswa->CUSTID !== (int) $validated['custid']) {
            return redirect()
                ->route(Portal::routeName('manual-pembayaran.index'), [
                    'CODE01' => $validated['CODE01'],
                    'id_keu' => $validated['id_keu'],
                    'cari' => 1,
                ])
                ->withErrors(['id_keu' => 'Siswa tidak ditemukan atau di luar akses unit Anda.']);
        }

        try {
            $result = $this->manualPembayaran->pay(
                $siswa,
                (int) $validated['jumlah'],
                Portal::isBprs(),
            );
        } catch (InvalidArgumentException $exception) {
            return redirect()
                ->route(Portal::routeName('manual-pembayaran.index'), [
                    'CODE01' => $validated['CODE01'],
                    'id_keu' => $validated['id_keu'],
                    'cari' => 1,
                ])
                ->withErrors(['jumlah' => $exception->getMessage()]);
        }

        $totalLabel = number_format($result['total'], 0, ',', '.');
        $loket = $result['channel'] === 'LOKET_BMT' ? 'loket BMT' : 'loket unit';

        return redirect()
            ->route(Portal::routeName('manual-pembayaran.index'), [
                'CODE01' => $validated['CODE01'],
                'id_keu' => $validated['id_keu'],
                'cari' => 1,
            ])
            ->with('status', "Berhasil proses pembayaran Rp {$totalLabel} via {$loket} ({$result['updated']} tagihan teralokasi).");
    }
}
