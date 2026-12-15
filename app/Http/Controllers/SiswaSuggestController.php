<?php

namespace App\Http\Controllers;

use App\Models\CyberKey;
use App\Models\Scctcust;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SiswaSuggestController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:3', 'max:40'],
            'field' => ['nullable', 'in:id_keu,nama,all'],
            'unit' => ['nullable', 'string', 'max:20'],
        ]);

        /** @var CyberKey|null $user */
        $user = $request->user();
        $codes = $user instanceof CyberKey ? $user->schoolAccessCodes() : [];

        if ($codes === []) {
            return response()->json(['data' => []]);
        }

        $queryText = trim($validated['q']);
        $field = $validated['field'] ?? 'id_keu';
        $unit = trim((string) ($validated['unit'] ?? ''));

        if ($codes !== null && $unit !== '' && ! in_array($unit, $codes, true)) {
            $unit = '';
        }

        $query = Scctcust::query()
            ->select(['CUSTID', 'NOCUST', 'NMCUST', 'CODE01', 'DESC01', 'DESC02'])
            ->where('STCUST', '1')
            ->orderBy('NMCUST')
            ->limit(15);

        if ($codes !== null) {
            $query->whereIn('CODE01', $codes);
        }

        if ($unit !== '') {
            $query->where('CODE01', $unit);
        }

        $prefix = $queryText.'%';

        if ($field === 'nama') {
            $query->where('NMCUST', 'like', $prefix);
        } elseif ($field === 'all') {
            $query->where(function (Builder $builder) use ($prefix, $queryText): void {
                $builder
                    ->where('NMCUST', 'like', $prefix)
                    ->orWhere('NOCUST', 'like', $prefix);

                if (ctype_digit($queryText)) {
                    $builder->orWhere('CUSTID', $queryText);
                }
            });
        } else {
            $query->where(function (Builder $builder) use ($prefix, $queryText): void {
                $builder->where('NOCUST', 'like', $prefix);

                if (ctype_digit($queryText)) {
                    $builder->orWhere('CUSTID', $queryText);
                }
            });
        }

        $data = $query->toBase()->get()->map(function (object $siswa): array {
            $unitCode = trim((string) ($siswa->CODE01 ?? ''));
            $unitName = trim((string) ($siswa->DESC01 ?? ''));
            $kelas = trim((string) ($siswa->DESC02 ?? ''));

            return [
                'id_keu' => trim((string) ($siswa->NOCUST ?? '')),
                'nama' => trim((string) ($siswa->NMCUST ?? '')),
                'unit' => $unitCode,
                'unit_nama' => $unitName !== '' ? $unitName : $unitCode,
                'kelas' => $kelas,
                'kelas_value' => $unitCode.'||'.$kelas,
            ];
        })->values();

        return response()->json(['data' => $data]);
    }
}
