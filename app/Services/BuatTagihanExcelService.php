<?php

namespace App\Services;

use App\Models\MstTagihan;
use App\Models\Scctbill;
use App\Models\Scctcust;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class BuatTagihanExcelService
{
    /**
     * @param  list<list<string>>  $rows
     * @return list<array<string, mixed>>
     */
    public function previewRows(array $rows, string $code01, MstTagihan $tagihan, string $billAc, string $bta): array
    {
        $dataRows = array_slice($rows, 1);
        $parsed = [];

        foreach ($dataRows as $index => $row) {
            if ($this->rowIsEmpty($row)) {
                continue;
            }

            $parsed[] = $this->mapRow($row, $index + 2);
        }

        if ($parsed === []) {
            return [];
        }

        $nisList = collect($parsed)
            ->pluck('nis')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $students = Scctcust::query()
            ->where('CODE01', $code01)
            ->whereIn('NOCUST', $nisList)
            ->get()
            ->keyBy(fn (Scctcust $siswa): string => trim((string) $siswa->NOCUST));

        $custIds = $students
            ->pluck('CUSTID')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $existing = $custIds === []
            ? collect()
            : Scctbill::query()
                ->whereIn('CUSTID', $custIds)
                ->where('BILLNM', (string) $tagihan->tagihan)
                ->where('BILLAC', $billAc)
                ->get()
                ->keyBy(fn (Scctbill $bill): string => (string) $bill->CUSTID);

        foreach ($parsed as &$item) {
            $siswa = $item['nis'] !== '' ? ($students->get($item['nis']) ?? null) : null;

            if ($siswa === null) {
                $item['status'] = 'skip';
                $item['reason'] = 'Siswa tidak ditemukan di sekolah ini.';
                $item['ready'] = false;

                continue;
            }

            $item['custid'] = (int) $siswa->CUSTID;
            $item['nama_db'] = (string) $siswa->NMCUST;

            if ($existing->has((string) $siswa->CUSTID)) {
                $item['status'] = 'skip';
                $item['reason'] = 'Tagihan periode ini sudah ada.';
                $item['ready'] = false;

                continue;
            }

            if ($item['nominal'] <= 0) {
                $item['status'] = 'skip';
                $item['reason'] = 'Nominal harus lebih dari 0.';
                $item['ready'] = false;

                continue;
            }

            $item['status'] = 'ok';
            $item['reason'] = 'Siap dibuat.';
            $item['ready'] = true;
        }

        unset($item);

        return $parsed;
    }

    /**
     * @param  array{CODE01: string, bill_ac: string, bta: string, tagihan: array<string, mixed>, rows: list<array<string, mixed>>}  $payload
     * @return array{inserted: list<array<string, mixed>>, skipped: list<array<string, mixed>>, failed: list<array<string, mixed>>}
     */
    public function persist(array $payload): array
    {
        $inserted = [];
        $skipped = [];
        $failed = [];

        $tagihan = $payload['tagihan'];
        $now = now();

        DB::transaction(function () use ($payload, $tagihan, $now, &$inserted, &$skipped, &$failed): void {
            $nextAa = ((int) Scctbill::query()->lockForUpdate()->max('AA')) + 1;

            foreach ($payload['rows'] as $row) {
                $entry = [
                    'row' => $row['row'],
                    'id_keu' => $row['nis'],
                    'nama' => $row['nama_db'] ?: $row['nama_excel'],
                    'reason' => $row['reason'] ?? null,
                ];

                if (($row['ready'] ?? false) !== true || empty($row['custid'])) {
                    $skipped[] = $entry;

                    continue;
                }

                try {
                    Scctbill::query()->create([
                        'AA' => $nextAa,
                        'CUSTID' => (int) $row['custid'],
                        'BILLCD' => (string) $tagihan['kode'],
                        'BILLAC' => (string) $payload['bill_ac'],
                        'BILLNM' => (string) $tagihan['tagihan'],
                        'BILLPAID' => 0,
                        'BILLAM' => (int) $row['nominal_asli'],
                        'PAYMENTLEFT' => (int) $row['nominal'],
                        'FLPART' => '0',
                        'INSTALLMENT' => '0',
                        'isINSTALLABLE' => (string) $tagihan['isINSTALLMENT'],
                        'PAIDST' => '0',
                        'FSTSBolehBayar' => 1,
                        'FUrutan' => (int) $tagihan['Priority'],
                        'FTGLTagihan' => $now,
                        'BTA' => (string) $payload['bta'],
                        'DISCAM' => (int) $row['diskon'],
                        'CUTAM_REASON' => $row['ket'] !== '' ? mb_substr((string) $row['ket'], 0, 100) : null,
                    ]);

                    $entry['reason'] = 'Tagihan dibuat.';
                    $inserted[] = $entry;
                    $nextAa++;
                } catch (\Throwable $exception) {
                    $entry['reason'] = $exception->getMessage();
                    $failed[] = $entry;
                }
            }
        });

        return compact('inserted', 'skipped', 'failed');
    }

    /**
     * @param  list<string>  $row
     * @return array<string, mixed>
     */
    private function mapRow(array $row, int $excelRow): array
    {
        $nis = trim((string) ($row[0] ?? ''));
        $nama = trim((string) ($row[1] ?? ''));
        $nominal = $this->parseAmount($row[2] ?? null);
        $diskon = $this->parseAmount($row[3] ?? null) ?? 0;
        $nominalAsli = $this->parseAmount($row[4] ?? null);
        $ket = trim((string) ($row[5] ?? ''));

        if ($nominal === null && $nominalAsli !== null) {
            $nominal = max(0, $nominalAsli - $diskon);
        }

        if ($nominalAsli === null && $nominal !== null) {
            $nominalAsli = $nominal + $diskon;
        }

        return [
            'row' => $excelRow,
            'nis' => $nis,
            'nama_excel' => $nama,
            'nama_db' => '',
            'custid' => null,
            'nominal' => $nominal ?? 0,
            'diskon' => $diskon,
            'nominal_asli' => $nominalAsli ?? 0,
            'ket' => $ket,
            'status' => 'skip',
            'reason' => '',
            'ready' => false,
        ];
    }

    private function parseAmount(mixed $value): ?int
    {
        $raw = trim((string) $value);

        if ($raw === '') {
            return null;
        }

        $normalized = str_replace(["\u{00A0}", ' ', '.'], '', $raw);
        $normalized = str_replace(',', '.', $normalized);

        if (! is_numeric($normalized)) {
            return null;
        }

        return (int) round((float) $normalized);
    }

    /**
     * @param  list<string>  $row
     */
    private function rowIsEmpty(array $row): bool
    {
        foreach ($row as $value) {
            if (trim((string) $value) !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * @return Collection<int, string>
     */
    public function monthLabels(): Collection
    {
        return collect([
            '01' => 'Januari',
            '02' => 'Februari',
            '03' => 'Maret',
            '04' => 'April',
            '05' => 'Mei',
            '06' => 'Juni',
            '07' => 'Juli',
            '08' => 'Agustus',
            '09' => 'September',
            '10' => 'Oktober',
            '11' => 'November',
            '12' => 'Desember',
        ]);
    }

    public function billAc(string $year, string $month): string
    {
        return $year.str_pad($month, 2, '0', STR_PAD_LEFT);
    }

    public function periodLabel(string $billAc): string
    {
        $year = substr($billAc, 0, 4);
        $month = substr($billAc, 4, 2);
        $label = $this->monthLabels()->get($month, $month);

        return $label.' '.$year;
    }
}
