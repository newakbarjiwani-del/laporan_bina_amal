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
