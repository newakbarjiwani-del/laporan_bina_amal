<?php

namespace App\Http\Controllers\Kantin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Kantin\StoreTapBelanjaRequest;
use App\Models\CyberKey;
use App\Services\TapBelanjaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TapBelanjaController extends Controller
{
    public function __construct(private TapBelanjaService $tapBelanja) {}

    public function index(Request $request): View
    {
        /** @var CyberKey $user */
        $user = auth()->user();
        $tapId = trim((string) $request->query('tap_id', ''));

        $lookup = null;
        $lookupError = null;

        if ($tapId !== '') {
            try {
                $lookup = $this->tapBelanja->lookup($user, $tapId);
            } catch (ValidationException $exception) {
                $lookupError = collect($exception->errors())->flatten()->first();
            }
        }

        return view('kantin.tap.index', [
            'tapId' => $tapId,
            'lookup' => $lookup,
            'lookupError' => $lookupError,
            'kantinName' => $user->displayName(),
        ]);
    }

    public function store(StoreTapBelanjaRequest $request): RedirectResponse
    {
        /** @var CyberKey $user */
        $user = $request->user();
        $validated = $request->validated();

        try {
            $result = $this->tapBelanja->charge(
                $user,
                (string) $validated['tap_id'],
                (string) $validated['pin'],
                (int) $validated['belanja'],
            );
        } catch (ValidationException $exception) {
            return redirect()
                ->route('kantin.tap.index', ['tap_id' => $validated['tap_id']])
                ->withInput()
                ->withErrors($exception->errors());
        }

        return redirect()
            ->route('kantin.tap.index')
            ->with('status', 'Transaksi berhasil. Debet '.number_format((int) $validated['belanja'], 0, ',', '.').'. Sisa saldo '.number_format($result['saldo'], 0, ',', '.').'.');
    }
}
