<?php

namespace App\Http\Controllers\Yayasan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Yayasan\UploadBuatTagihanExcelRequest;
use App\Models\CyberKey;
use App\Models\MstSekolah;
use App\Models\MstTagihan;
use App\Models\MstThnAka;
use App\Services\BuatTagihanExcelService;
use App\Support\Portal;
use App\Support\SimpleXlsx;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BuatTagihanExcelController extends Controller
{
    private const SESSION_KEY = 'admfak.buat_tagihan_excel';

    private const RESULT_SESSION_KEY = 'admfak.buat_tagihan_excel_result';

    public function __construct(private BuatTagihanExcelService $buatTagihan) {}

    public function index(): View
    {
        /** @var CyberKey $user */
        $user = auth()->user();
        $codes = $user->schoolAccessCodes();

        $schoolsQuery = MstSekolah::query()->orderBy('DESC01');
        $tagihanQuery = MstTagihan::query()->orderBy('Priority')->orderBy('urut');

        if ($codes !== null) {
            $schoolsQuery->whereIn('CODE01', $codes);
            $tagihanQuery->whereIn('CODE01', $codes);
        }

        return view('yayasan.buat-tagihan-excel.index', [
            'schools' => $schoolsQuery->get(['CODE01', 'DESC01']),
            'tagihans' => $tagihanQuery->get(['urut', 'tagihan', 'kode', 'CODE01']),
            'tahunAkademik' => MstThnAka::query()->orderByDesc('urut')->get(['thn_aka']),
            'defaultPeriode' => now()->format('Ym'),
        ]);
    }

    public function template(): BinaryFileResponse
    {
        $path = storage_path('app/templates/template-buat-tagihan.xlsx');

        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }

        SimpleXlsx::write($path, [
            ['NIS', 'NAMA', 'NOMINAL', 'DISKON', 'NOMINALASLI', 'KET'],
            ['11111115', 'ICT TEST 5', 550000, 450000, 1000000, 'diskon 450.000'],
        ]);

        return response()->download(
            $path,
            'template-buat-tagihan.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }

    public function upload(UploadBuatTagihanExcelRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $school = MstSekolah::query()
            ->where('CODE01', $validated['CODE01'])
            ->firstOrFail();

        $tagihan = MstTagihan::query()
            ->where('urut', $validated['tagihan_urut'])
            ->where('CODE01', $school->CODE01)
            ->firstOrFail();

        $billAc = (string) $validated['periode'];
        $rows = SimpleXlsx::read($request->file('file')->getRealPath());
        $preview = $this->buatTagihan->previewRows(
            $rows,
            (string) $school->CODE01,
            $tagihan,
            $billAc,
            (string) $validated['thn_aka'],
        );

        if ($preview === []) {
            return redirect()
                ->route(Portal::routeName('buat-tagihan-excel.index'))
                ->withErrors(['file' => 'File Excel tidak berisi data tagihan.']);
        }

        $request->session()->put(self::SESSION_KEY, [
            'CODE01' => (string) $school->CODE01,
            'sekolah' => (string) $school->DESC01,
            'bill_ac' => $billAc,
            'periode' => $billAc,
            'bta' => (string) $validated['thn_aka'],
            'tagihan' => [
                'urut' => (int) $tagihan->urut,
                'tagihan' => (string) $tagihan->tagihan,
                'kode' => (string) $tagihan->kode,
                'isINSTALLMENT' => (string) $tagihan->isINSTALLMENT,
                'Priority' => (int) $tagihan->Priority,
            ],
            'rows' => $preview,
        ]);

        return redirect()->route(Portal::routeName('buat-tagihan-excel.preview'));
    }

    public function preview(Request $request): View|RedirectResponse
    {
        $payload = $request->session()->get(self::SESSION_KEY);

        if (! is_array($payload) || empty($payload['rows'])) {
            return redirect()
                ->route(Portal::routeName('buat-tagihan-excel.index'))
                ->withErrors(['file' => 'Belum ada data preview. Unggah Excel terlebih dahulu.']);
        }

        $readyCount = collect($payload['rows'])->where('ready', true)->count();

        return view('yayasan.buat-tagihan-excel.preview', [
            'payload' => $payload,
            'readyCount' => $readyCount,
        ]);
    }

    public function confirm(Request $request): RedirectResponse
    {
        $payload = $request->session()->get(self::SESSION_KEY);

        if (! is_array($payload) || empty($payload['rows'])) {
            return redirect()
                ->route(Portal::routeName('buat-tagihan-excel.index'))
                ->withErrors(['file' => 'Belum ada data untuk dikirim.']);
        }

        $result = $this->buatTagihan->persist($payload);
        $request->session()->forget(self::SESSION_KEY);

        $summary = sprintf(
            'Pembuatan tagihan selesai. Dibuat: %d, dilewati: %d, gagal: %d.',
            count($result['inserted']),
            count($result['skipped']),
            count($result['failed']),
        );

        $request->session()->put(self::RESULT_SESSION_KEY, [
            'sekolah' => $payload['sekolah'] ?? '-',
            'periode' => $payload['periode'] ?? '-',
            'bta' => $payload['bta'] ?? '-',
            'tagihan' => $payload['tagihan']['tagihan'] ?? '-',
            'summary' => $summary,
            'inserted' => $result['inserted'],
            'skipped' => $result['skipped'],
            'failed' => $result['failed'],
        ]);

        $toastType = count($result['failed']) > 0
            ? 'error'
            : (count($result['inserted']) === 0 ? 'warning' : 'success');

        return redirect()
            ->route(Portal::routeName('buat-tagihan-excel.result'))
            ->with('toasts', [
                ['type' => $toastType, 'text' => $summary],
            ]);
    }

    public function result(Request $request): View|RedirectResponse
    {
        $result = $request->session()->get(self::RESULT_SESSION_KEY);

        if (! is_array($result)) {
            return redirect()
                ->route(Portal::routeName('buat-tagihan-excel.index'))
                ->withErrors(['file' => 'Belum ada hasil untuk ditampilkan.']);
        }

        return view('yayasan.buat-tagihan-excel.result', [
            'result' => $result,
        ]);
    }

    public function cancel(Request $request): RedirectResponse
    {
        $request->session()->forget(self::SESSION_KEY);

        return redirect()->route(Portal::routeName('buat-tagihan-excel.index'));
    }
}
