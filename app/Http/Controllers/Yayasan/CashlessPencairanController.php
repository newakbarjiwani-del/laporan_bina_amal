<?php

namespace App\Http\Controllers\Yayasan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Yayasan\StoreCashlessPencairanRequest;
use App\Models\CyberKey;
use App\Models\SmMercanCair;
use App\Support\Portal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class CashlessPencairanController extends Controller
{
    public function index(Request $request): View
    {
        $namaPenerima = trim((string) $request->query('nama_penerima', ''));
        $noTerima = trim((string) $request->query('no_terima', ''));

        $query = SmMercanCair::query()
            ->orderByDesc('TglTerima')
            ->orderByDesc('urut');

        if ($namaPenerima !== '') {
            $query->where('NamaPenerima', 'like', '%'.$namaPenerima.'%');
        }

        if ($noTerima !== '') {
            $query->where('NoTerima', 'like', '%'.$noTerima.'%');
        }

        return view('yayasan.cashless.pencairan.index', [
            'rows' => $query->paginate(25)->withQueryString(),
            'filters' => [
                'nama_penerima' => $namaPenerima,
                'nominal' => trim((string) $request->query('nominal', '')),
                'no_terima' => $noTerima,
            ],
        ]);
    }

    public function store(StoreCashlessPencairanRequest $request): RedirectResponse
    {
        /** @var CyberKey $user */
        $user = $request->user();
        $validated = $request->validated();
        $now = Carbon::now();

        SmMercanCair::query()->create([
            'urut' => ((int) SmMercanCair::query()->max('urut')) + 1,
            'KDMERCAN' => $this->merchantCode($user),
            'NamaPenerima' => trim((string) $validated['nama_penerima']),
            'TglTerima' => $now->format('Y-m-d H:i:s'),
            'Nominal' => (int) $validated['nominal'],
            'NoTerima' => trim((string) $validated['no_terima']),
            'dari_tgl_tran' => null,
            'akhir_tgl_tran' => null,
        ]);

        return redirect()
            ->route(Portal::routeName('cashless.pencairan.index'), ['lihat' => 1])
            ->with('status', 'Pencairan berhasil disimpan.');
    }

    private function merchantCode(CyberKey $user): string
    {
        $source = preg_replace('/[^A-Za-z0-9]/', '', (string) $user->users) ?: 'BMT';

        return strtoupper(substr((string) $source, 0, 3));
    }
}
