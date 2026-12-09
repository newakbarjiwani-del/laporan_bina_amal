<?php

namespace App\Http\Controllers\Yayasan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Yayasan\UpdateBlokirKartuRequest;
use App\Http\Requests\Yayasan\UpdatePinKartuRequest;
use App\Models\CyberKey;
use App\Models\Scctcust;
use App\Models\SmPin;
use App\Support\Portal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class BlokirKartuController extends Controller
{
    public function index(Request $request): View
    {
        /** @var CyberKey $user */
        $user = auth()->user();
        $codes = $user->schoolAccessCodes();

        $idKeu = trim((string) $request->query('id_keu', ''));
        $siswa = null;
        /** @var Collection<int, SmPin> $cards */
        $cards = collect();
        $searched = $idKeu !== '';

        if ($searched) {
            $siswa = $this->findStudent($idKeu, $codes);

            if ($siswa !== null) {
                $cards = SmPin::query()
                    ->where('CUSTID', $siswa->CUSTID)
                    ->orderByDesc('urut')
                    ->get();
            }
        }

        return view('yayasan.cashless.blokir-kartu.index', [
            'siswa' => $siswa,
            'cards' => $cards,
            'searched' => $searched,
            'filters' => [
                'id_keu' => $idKeu,
            ],
        ]);
    }

    public function updateBlokir(UpdateBlokirKartuRequest $request): RedirectResponse
    {
        /** @var CyberKey $user */
        $user = $request->user();
        $codes = $user->schoolAccessCodes();
        $validated = $request->validated();

        $card = $this->findAccessibleCard((int) $validated['urut'], $codes);

        if ($card === null) {
            return $this->redirectWithIdKeu($validated['id_keu'] ?? null)
                ->withErrors(['urut' => 'Kartu tidak ditemukan di unit Anda.']);
        }

        $aksi = (string) $validated['aksi'];
        $card->forceFill([
            'BLOKIR' => $aksi === 'blokir' ? '1' : null,
        ])->save();

        $label = $aksi === 'blokir' ? 'diblokir' : 'dibuka (unblock)';

        return $this->redirectWithIdKeu($validated['id_keu'] ?? $card->customer?->NOCUST)
            ->with('status', 'Kartu '.$card->PID.' berhasil '.$label.'.');
    }

    public function updatePin(UpdatePinKartuRequest $request): RedirectResponse
    {
        /** @var CyberKey $user */
        $user = $request->user();
        $codes = $user->schoolAccessCodes();
        $validated = $request->validated();

        $card = $this->findAccessibleCard((int) $validated['urut'], $codes);

        if ($card === null) {
            return $this->redirectWithIdKeu($validated['id_keu'] ?? null)
                ->withErrors(['urut' => 'Kartu tidak ditemukan di unit Anda.']);
        }

        $card->forceFill([
            'PIN' => trim((string) $validated['new_pin']),
        ])->save();

        return $this->redirectWithIdKeu($validated['id_keu'] ?? $card->customer?->NOCUST)
            ->with('status', 'PIN kartu '.$card->PID.' berhasil diganti.');
    }

    /**
     * @param  list<string>|null  $codes
     */
    private function findAccessibleCard(int $urut, ?array $codes): ?SmPin
    {
        $query = SmPin::query()->with('customer')->where('urut', $urut);

        if ($codes !== null) {
            $query->whereIn('CODE01', $codes);
        }

        return $query->first();
    }

    /**
     * @param  list<string>|null  $codes
     */
    private function findStudent(string $idKeu, ?array $codes): ?Scctcust
    {
        $idKeu = trim($idKeu);

        if ($idKeu === '') {
            return null;
        }

        $query = Scctcust::query()->where('NOCUST', $idKeu);

        if ($codes !== null) {
            $query->whereIn('CODE01', $codes);
        }

        $byNocust = $query->first();

        if ($byNocust !== null) {
            return $byNocust;
        }

        if (! ctype_digit($idKeu)) {
            return null;
        }

        $byCustId = Scctcust::query()->where('CUSTID', (int) $idKeu);

        if ($codes !== null) {
            $byCustId->whereIn('CODE01', $codes);
        }

        return $byCustId->first();
    }

    private function redirectWithIdKeu(?string $idKeu): RedirectResponse
    {
        $params = [];
        $idKeu = trim((string) $idKeu);

        if ($idKeu !== '') {
            $params['id_keu'] = $idKeu;
        }

        return redirect()->route(Portal::routeName('cashless.blokir-kartu.index'), $params);
    }
}
