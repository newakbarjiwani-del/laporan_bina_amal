<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class WebInputSiswa
{
    /**
     * Mirror of MySQL procedure web_InputSiswa (for app + SQLite tests).
     *
     * @return array{status: 'inserted'|'updated'|'skipped', reason: string|null}
     */
    public function handle(
        string $nimRaw,
        string $namaRaw,
        string $desc02,
        string $code02,
        string $code01,
        string $desc03,
        string $desc04,
        string $desc05,
        string $code04,
        string $genus,
        string $code05 = '',
        string $noWa = '',
    ): array {
        if (trim($nimRaw) === '') {
            return [
                'status' => 'skipped',
                'reason' => 'NIS kosong.',
            ];
        }

        $class = DB::table('mst_kelas')
            ->where('kelas', $desc03)
            ->where('jenjang', $desc02)
            ->where('unit', $code02)
            ->where('CODE01', $code01)
            ->first();

        $isClassExist = $class !== null;
        $idClass = $class?->id;

        $schoolName = DB::table('mst_sekolah')
            ->where('CODE01', $code01)
            ->value('DESC01');

        $isExistAcaYear = DB::table('mst_thn_aka')
            ->where('thn_aka', $desc04)
            ->count() > 0;

        $nim = $this->sanitizeNim($nimRaw);
        $nama = $this->sanitizeName($namaRaw);
        $label = $nama !== '' ? "{$nim} ({$nama})" : $nim;

        if (! $isClassExist) {
            return [
                'status' => 'skipped',
                'reason' => "{$label}: kelas tidak ditemukan (kelompok={$desc03}, kelas={$desc02}, unit={$code02}, sekolah={$code01}).",
            ];
        }

        if (! $isExistAcaYear) {
            return [
                'status' => 'skipped',
                'reason' => "{$label}: tahun akademik/angkatan tidak ditemukan ({$desc04}).",
            ];
        }

        $exists = DB::table('scctcust')
            ->where('NOCUST', $nim)
            ->where('CODE01', $code01)
            ->count();

        if ($exists === 0) {
            DB::table('scctcust')->insert([
                'NOCUST' => $nim,
                'NUM2ND' => '-',
                'NMCUST' => $nama,
                'DESC02' => $desc02,
                'CODE02' => $code02,
                'CODE01' => $code01,
                'DESC03' => $desc03,
                'DESC04' => $desc04,
                'DESC05' => $desc05,
                'CODE04' => $code04,
                'CODE03' => (string) $idClass,
                'GENUS' => $genus,
                'CODE05' => $code05,
                'LastUpdate' => now(),
                'DESC01' => $schoolName,
                'NO_WA' => $noWa,
            ]);

            DB::table('sm_user')->insert([
                'userlogin' => $nim,
                'kunci' => '40bd001563085fc35165329ea1ff5c5ecbdbbeef',
                'ket' => 'Input',
                'CODE01' => $code01,
            ]);

            return [
                'status' => 'inserted',
                'reason' => null,
            ];
        }

        $sameYear = DB::table('scctcust')
            ->where('NOCUST', $nim)
            ->where('DESC04', $desc04)
            ->count();

        if ($sameYear === 1) {
            DB::table('scctcust')
                ->where('NOCUST', $nim)
                ->where('DESC04', $desc04)
                ->where('CODE01', $code01)
                ->update([
                    'DESC01' => $schoolName,
                    'DESC02' => $desc02,
                    'DESC03' => $desc03,
                    'DESC05' => $desc05,
                    'CODE04' => $code04,
                    'CODE02' => $code02,
                    'CODE03' => (string) $idClass,
                    'GENUS' => $genus,
                    'CODE05' => $code05,
                    'NO_WA' => $noWa,
                    'LastUpdate' => now(),
                ]);

            return [
                'status' => 'updated',
                'reason' => null,
            ];
        }

        return [
            'status' => 'skipped',
            'reason' => "{$label}: siswa sudah ada tetapi angkatan berbeda (bukan {$desc04}).",
        ];
    }

    private function sanitizeNim(string $value): string
    {
        $nim = str_replace(["'", '`', ' ', '.'], '', $value);

        return ltrim($nim, '0');
    }

    private function sanitizeName(string $value): string
    {
        return str_replace(["'", '`'], '', $value);
    }
}
