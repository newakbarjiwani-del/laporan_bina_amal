<?php

namespace App\Support;

use App\Models\CyberKey;
use App\Models\MstKelas;
use App\Models\MstSekolah;
use App\Models\Scctbill;
use App\Models\Scctcust;
use App\Models\Sccttran;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class YayasanLookups
{
    private const TTL_SECONDS = 600;

    /**
     * @return array{schools: int, kelas: int, akun: int}
     */
    public static function topbarCounts(?CyberKey $user = null): array
    {
        $user ??= auth()->user() instanceof CyberKey ? auth()->user() : null;
        $codes = $user?->schoolAccessCodes();
        $cacheKey = 'yayasan.lookups.topbar';

        if ($codes !== null) {
            $cacheKey .= '.'.md5(implode(',', $codes));
        }

        /** @var array{schools: int, kelas: int, akun: int} */
        return Cache::remember($cacheKey, self::TTL_SECONDS, function () use ($codes): array {
            $schoolsQuery = MstSekolah::query();
            $kelasQuery = MstKelas::query();

            if ($codes !== null) {
                $schoolsQuery->whereIn('CODE01', $codes);
                $kelasQuery->whereIn('CODE01', $codes);
            }

            return [
                'schools' => (int) $schoolsQuery->count(),
                'kelas' => (int) $kelasQuery->count(),
                'akun' => (int) CyberKey::query()->where('kel', 'admfak')->count(),
            ];
        });
    }

    /**
     * @return Collection<int, array{value: string, label: string}>
     */
    public static function kelasOptions(): Collection
    {
        /** @var list<array{value: string, label: string}> $cached */
        $cached = Cache::remember('yayasan.lookups.kelas_options', self::TTL_SECONDS, function (): array {
            return Scctcust::query()
                ->select('CODE01', 'CODE02', 'DESC02')
                ->where(function ($builder): void {
                    $builder->whereNotNull('CODE01')->orWhereNotNull('DESC02');
                })
                ->distinct()
                ->orderBy('CODE01')
                ->orderBy('DESC02')
                ->get()
                ->map(fn (Scctcust $row): array => [
                    'value' => $row->kelasKey(),
                    'label' => $row->kelasLabel(),
                ])
                ->filter(fn (array $option): bool => $option['value'] !== '||')
                ->unique('value')
                ->values()
                ->all();
        });

        return collect(is_array($cached) ? $cached : []);
    }

    /**
     * @return Collection<int, string>
     */
    public static function angkatans(): Collection
    {
        return self::rememberStringList('yayasan.lookups.angkatans', function (): array {
            return Scctcust::query()
                ->whereNotNull('DESC04')
                ->where('DESC04', '!=', '')
                ->distinct()
                ->orderByDesc('DESC04')
                ->pluck('DESC04')
                ->all();
        });
    }

    /**
     * @return Collection<int, string>
     */
    public static function kelompoks(): Collection
    {
        return self::rememberStringList('yayasan.lookups.kelompoks', function (): array {
            return Scctcust::query()
                ->whereNotNull('DESC03')
                ->where('DESC03', '!=', '')
                ->distinct()
                ->orderBy('DESC03')
                ->pluck('DESC03')
                ->all();
        });
    }

    /**
     * @return Collection<int, string>
     */
    public static function units(): Collection
    {
        return self::rememberStringList('yayasan.lookups.units', function (): array {
            return Scctcust::query()
                ->whereNotNull('CODE01')
                ->where('CODE01', '!=', '')
                ->distinct()
                ->orderBy('CODE01')
                ->pluck('CODE01')
                ->all();
        });
    }

    /**
     * @return Collection<int, array{value: string, label: string}>
     */
    public static function unitOptions(): Collection
    {
        /** @var list<array{value: string, label: string}> $cached */
        $cached = Cache::remember('yayasan.lookups.unit_options', self::TTL_SECONDS, function (): array {
            $namesByCode = MstSekolah::query()
                ->whereNotNull('CODE01')
                ->where('CODE01', '!=', '')
                ->orderBy('CODE01')
                ->get(['CODE01', 'DESC01'])
                ->mapWithKeys(function (MstSekolah $school): array {
                    $code = trim((string) $school->CODE01);
                    $name = trim((string) $school->DESC01);

                    return [$code => $name !== '' ? $name : $code];
                });

            $options = [];

            foreach ($namesByCode as $code => $name) {
                $options[$code] = [
                    'value' => $code,
                    'label' => $name === $code ? $code : $name.' ('.$code.')',
                ];
            }

            $fromStudents = Scctcust::query()
                ->select('CODE01', 'DESC01')
                ->whereNotNull('CODE01')
                ->where('CODE01', '!=', '')
                ->distinct()
                ->orderBy('CODE01')
                ->get();

            foreach ($fromStudents as $row) {
                $code = trim((string) $row->CODE01);

                if ($code === '' || isset($options[$code])) {
                    continue;
                }

                $name = trim((string) $row->DESC01);

                $options[$code] = [
                    'value' => $code,
                    'label' => $name !== '' && $name !== $code ? $name.' ('.$code.')' : $code,
                ];
            }

            return collect($options)
                ->sortBy('value', SORT_NATURAL)
                ->values()
                ->all();
        });

        return collect(is_array($cached) ? $cached : []);
    }

    /**
     * @param  list<string>|null  $codes
     * @return Collection<int, array{value: string, label: string}>
     */
    public static function unitOptionsForCodes(?array $codes): Collection
    {
        $options = self::unitOptions();

        if ($codes === null) {
            return $options;
        }

        $filtered = $options
            ->filter(fn (array $option): bool => in_array($option['value'], $codes, true))
            ->values();

        $present = $filtered->pluck('value')->all();
        $missing = array_values(array_diff($codes, $present));

        if ($missing === []) {
            return $filtered;
        }

        $namesByCode = MstSekolah::query()
            ->whereIn('CODE01', $missing)
            ->get(['CODE01', 'DESC01'])
            ->mapWithKeys(function (MstSekolah $school): array {
                $code = trim((string) $school->CODE01);
                $name = trim((string) $school->DESC01);

                return [$code => $name !== '' ? $name : $code];
            });

        foreach ($missing as $code) {
            $name = (string) ($namesByCode[$code] ?? $code);
            $filtered->push([
                'value' => $code,
                'label' => $name !== $code ? $name.' ('.$code.')' : $code,
            ]);
        }

        return $filtered->sortBy('value', SORT_NATURAL)->values();
    }

    /**
     * @return Collection<int, string>
     */
    public static function billPeriodes(bool $onlyPaid = false): Collection
    {
        $key = $onlyPaid ? 'yayasan.lookups.bill_periodes_lunas' : 'yayasan.lookups.bill_periodes';

        return self::rememberStringList($key, function () use ($onlyPaid): array {
            $query = Scctbill::query()
                ->whereNotNull('BILLAC')
                ->where('BILLAC', '!=', '');

            if ($onlyPaid) {
                $query->lunas();
            }

            return $query->distinct()->orderByDesc('BILLAC')->pluck('BILLAC')->all();
        });
    }

    /**
     * @return Collection<int, string>
     */
    public static function billNames(bool $onlyPaid = false): Collection
    {
        $key = $onlyPaid ? 'yayasan.lookups.bill_names_lunas' : 'yayasan.lookups.bill_names';

        return self::rememberStringList($key, function () use ($onlyPaid): array {
            $query = Scctbill::query()
                ->whereNotNull('BILLNM')
                ->where('BILLNM', '!=', '');

            if ($onlyPaid) {
                $query->lunas();
            }

            return $query->distinct()->orderBy('BILLNM')->pluck('BILLNM')->all();
        });
    }

    /**
     * @return Collection<int, string>
     */
    public static function billAngkatans(bool $onlyPaid = false): Collection
    {
        $key = $onlyPaid ? 'yayasan.lookups.bill_angkatans_lunas' : 'yayasan.lookups.bill_angkatans';

        return self::rememberStringList($key, function () use ($onlyPaid): array {
            $query = Scctbill::query()
                ->whereNotNull('BTA')
                ->where('BTA', '!=', '');

            if ($onlyPaid) {
                $query->lunas();
            }

            return $query->distinct()->orderByDesc('BTA')->pluck('BTA')->all();
        });
    }

    /**
     * @return Collection<int, string>
     */
    public static function billBanks(): Collection
    {
        return self::rememberStringList('yayasan.lookups.bill_banks', function (): array {
            return Scctbill::query()
                ->lunas()
                ->whereNotNull('FIDBANK')
                ->where('FIDBANK', '!=', '')
                ->distinct()
                ->orderBy('FIDBANK')
                ->pluck('FIDBANK')
                ->all();
        });
    }

    /**
     * @return Collection<int, string>
     */
    public static function paymentChannels(): Collection
    {
        return self::rememberStringList('yayasan.lookups.payment_channels', function (): array {
            return Sccttran::query()
                ->pembayaran()
                ->whereNotNull('KDCHANNEL')
                ->where('KDCHANNEL', '!=', '')
                ->distinct()
                ->orderBy('KDCHANNEL')
                ->pluck('KDCHANNEL')
                ->all();
        });
    }

    /**
     * @return Collection<int, string>
     */
    public static function paymentBillTargets(): Collection
    {
        return self::rememberStringList('yayasan.lookups.payment_bill_targets', function (): array {
            return Sccttran::query()
                ->pembayaran()
                ->whereNotNull('BILLTARGET')
                ->where('BILLTARGET', '!=', '')
                ->distinct()
                ->orderBy('BILLTARGET')
                ->pluck('BILLTARGET')
                ->all();
        });
    }

    /**
     * @return Collection<int, string>
     */
    public static function transferVaChannels(): Collection
    {
        return self::rememberStringList('yayasan.lookups.transfer_va_channels', function (): array {
            return Sccttran::query()
                ->transferVa()
                ->whereNotNull('KDCHANNEL')
                ->where('KDCHANNEL', '!=', '')
                ->distinct()
                ->orderBy('KDCHANNEL')
                ->pluck('KDCHANNEL')
                ->all();
        });
    }

    /**
     * @return Collection<int, string>
     */
    public static function transferVaBillTargets(): Collection
    {
        return self::rememberStringList('yayasan.lookups.transfer_va_bill_targets', function (): array {
            return Sccttran::query()
                ->transferVa()
                ->whereNotNull('BILLTARGET')
                ->where('BILLTARGET', '!=', '')
                ->distinct()
                ->orderBy('BILLTARGET')
                ->pluck('BILLTARGET')
                ->all();
        });
    }

    public static function forgetAll(): void
    {
        foreach ([
            'yayasan.lookups.topbar',
            'yayasan.lookups.kelas_options',
            'yayasan.lookups.angkatans',
            'yayasan.lookups.kelompoks',
            'yayasan.lookups.units',
            'yayasan.lookups.unit_options',
            'yayasan.lookups.bill_periodes',
            'yayasan.lookups.bill_periodes_lunas',
            'yayasan.lookups.bill_names',
            'yayasan.lookups.bill_names_lunas',
            'yayasan.lookups.bill_angkatans',
            'yayasan.lookups.bill_angkatans_lunas',
            'yayasan.lookups.payment_channels',
            'yayasan.lookups.payment_bill_targets',
            'yayasan.lookups.transfer_va_channels',
            'yayasan.lookups.transfer_va_bill_targets',
        ] as $key) {
            Cache::forget($key);
        }
    }

    /**
     * @param  callable(): list<string>  $callback
     * @return Collection<int, string>
     */
    private static function rememberStringList(string $key, callable $callback): Collection
    {
        $cached = Cache::remember($key, self::TTL_SECONDS, $callback);

        return collect(is_array($cached) ? $cached : []);
    }
}
