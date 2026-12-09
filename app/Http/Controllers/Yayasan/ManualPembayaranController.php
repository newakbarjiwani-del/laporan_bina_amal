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

        if ($code01 === '' && $schools->count() === 1) {
            $code01 = (string) $schools->first()->CODE01;
        }

        $siswa = null;
        $bills = collect();
        $saldo = 0;
        $searched = $request->boolean('cari') || ($code01 !== '' && $idKeu !== '');

        if ($searched && $code01 !== '' && $idKeu !== '') {
            $siswa = $this->manualPembayaran->findStudent($code01, $idKeu, $codes);

            if ($siswa !== null) {
                $bills = $this->manualPembayaran->unpaidBills((int) $siswa->CUSTID);
                $saldo = $this->manualPembayaran->saldoSpp((int) $siswa->CUSTID);
            }
        }

        return view('yayasan.manual-pembayaran.index', [
            'schools' => $schools,
            'siswa' => $siswa,
            'bills' => $bills,
            'saldo' => $saldo,
            'searched' => $searched,
            'filters' => [
                'CODE01' => $code01,
                'id_keu' => $idKeu,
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
                $validated['bayar'] ?? [],
                $user,
            );
        } catch (InvalidArgumentException $exception) {
            return redirect()
                ->route(Portal::routeName('manual-pembayaran.index'), [
                    'CODE01' => $validated['CODE01'],
                    'id_keu' => $validated['id_keu'],
                    'cari' => 1,
                ])
                ->withErrors(['bayar' => $exception->getMessage()]);
        }

        $totalLabel = number_format($result['total'], 0, ',', '.');

        return redirect()
            ->route(Portal::routeName('manual-pembayaran.index'), [
                'CODE01' => $validated['CODE01'],
                'id_keu' => $validated['id_keu'],
                'cari' => 1,
            ])
            ->with('status', "Berhasil bayar {$result['updated']} tagihan (Rp {$totalLabel}) via loket unit.");
    }
}
