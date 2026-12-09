<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;

#[Fillable(['users', 'kunci', 'fid', 'ket', 'kel', 'urut', 'password', 'unit_id'])]
#[Hidden(['password', 'kunci'])]
class CyberKey extends Authenticatable
{
    protected $table = 'cyber_key';

    protected $primaryKey = 'urut';

    public $incrementing = false;

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    public function getAuthIdentifierName(): string
    {
        return 'urut';
    }

    public function getAuthPasswordName(): string
    {
        return 'password';
    }

    public function requiresPassword(): bool
    {
        return filled($this->getAttributes()['password'] ?? null);
    }

    public function passwordMatches(string $plain): bool
    {
        $stored = $this->getAttributes()['password'] ?? null;

        if (! filled($stored)) {
            return false;
        }

        if (Hash::isHashed($stored)) {
            return Hash::check($plain, $stored);
        }

        return hash_equals($stored, md5($plain))
            || hash_equals($stored, $plain);
    }

    public function displayName(): string
    {
        return filled($this->ket) ? (string) $this->ket : (string) $this->users;
    }

    public function canAccessAllUnits(): bool
    {
        return blank($this->unit_id);
    }

    /**
     * @return list<int>|null Null means all units are accessible.
     */
    public function accessibleUnitIds(): ?array
    {
        if ($this->canAccessAllUnits()) {
            return null;
        }

        $ids = collect(explode(',', (string) $this->unit_id))
            ->map(fn (string $id): string => trim($id))
            ->filter(fn (string $id): bool => $id !== '' && ctype_digit($id))
            ->map(fn (string $id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        return $ids;
    }

    public function canAccessUnit(int $unitId): bool
    {
        $accessible = $this->reportSchoolIds();

        if ($accessible === null) {
            return true;
        }

        return in_array($unitId, $accessible, true);
    }

    /**
     * School ids (mst_sekolah.id) for laporan/unit filters.
     * Null means all schools. Empty array means no school access.
     *
     * admyys / unrestricted: all schools.
     * admfak with fid: schools matching fid as CODE01 (fallback: id).
     * other scoped users: unit_id as school ids (legacy laporan).
     *
     * @return list<int>|null
     */
    public function reportSchoolIds(): ?array
    {
        if ($this->isYayasan() || $this->isBprs()) {
            return null;
        }

        if ($this->isAdmfak()) {
            $raw = trim((string) $this->fid);

            if ($raw === '') {
                $raw = trim((string) $this->unit_id);
            }

            if ($raw === '') {
                return [];
            }

            return $this->resolveSchoolIdsFromTokens($raw);
        }

        if ($this->isKantin() || $this->isKasir()) {
            $codes = $this->unitCode01s();

            if ($codes->isEmpty()) {
                return [];
            }

            return $this->resolveSchoolIdsFromTokens($codes->implode(','));
        }

        return $this->accessibleUnitIds();
    }

    /**
     * School CODE01 values for master-data / dropdown scoping.
     * Null means all schools. Empty array means no school access.
     *
     * @return list<string>|null
     */
    public function schoolAccessCodes(): ?array
    {
        $schoolIds = $this->reportSchoolIds();

        if ($schoolIds === null) {
            return null;
        }

        if ($schoolIds === []) {
            return [];
        }

        return MstSekolah::query()
            ->whereIn('id', $schoolIds)
            ->orderBy('CODE01')
            ->pluck('CODE01')
            ->map(fn ($code): string => trim((string) $code))
            ->filter(fn (string $code): bool => $code !== '')
            ->unique()
            ->values()
            ->all();
    }

    public function canAccessSchoolCode(string $code01): bool
    {
        $codes = $this->schoolAccessCodes();

        if ($codes === null) {
            return true;
        }

        return in_array(trim($code01), $codes, true);
    }

    /**
     * Resolve school ids from comma-separated tokens.
     * Prefer CODE01 match; only fall back to mst_sekolah.id when CODE01 misses.
     *
     * @return list<int>
     */
    private function resolveSchoolIdsFromTokens(string $raw): array
    {
        $tokens = collect(explode(',', $raw))
            ->map(fn (string $token): string => trim($token))
            ->filter(fn (string $token): bool => $token !== '')
            ->values();

        if ($tokens->isEmpty()) {
            return [];
        }

        $matchedIds = collect();

        foreach ($tokens as $token) {
            $byCode = MstSekolah::query()
                ->where('CODE01', $token)
                ->pluck('id')
                ->map(fn ($id): int => (int) $id);

            if ($byCode->isNotEmpty()) {
                $matchedIds = $matchedIds->merge($byCode);

                continue;
            }

            if (! ctype_digit($token)) {
                continue;
            }

            $byId = MstSekolah::query()
                ->where('id', (int) $token)
                ->pluck('id')
                ->map(fn ($id): int => (int) $id);

            $matchedIds = $matchedIds->merge($byId);
        }

        return $matchedIds
            ->unique()
            ->values()
            ->all();
    }

    public function isYayasan(): bool
    {
        return strtolower(trim((string) $this->kel)) === 'admyys';
    }

    public function isAdmfak(): bool
    {
        return strtolower(trim((string) $this->kel)) === 'admfak';
    }

    public function isKantin(): bool
    {
        return strtolower(trim((string) $this->kel)) === 'kantin';
    }

    public function isKasir(): bool
    {
        return strtolower(trim((string) $this->kel)) === 'kasir';
    }

    public function isBprs(): bool
    {
        return in_array(strtolower(trim((string) $this->kel)), ['bprs', 'bmt'], true);
    }

    /**
     * @param  Builder<CyberKey>  $query
     * @return Builder<CyberKey>
     */
    public function scopeAdmfak(Builder $query): Builder
    {
        return $query->whereRaw('LOWER(TRIM(kel)) = ?', ['admfak']);
    }

    /**
     * @param  Builder<CyberKey>  $query
     * @return Builder<CyberKey>
     */
    public function scopeKantin(Builder $query): Builder
    {
        return $query->whereRaw('LOWER(TRIM(kel)) = ?', ['kantin']);
    }

    /**
     * @param  Builder<CyberKey>  $query
     * @return Builder<CyberKey>
     */
    public function scopeKasir(Builder $query): Builder
    {
        return $query->whereRaw('LOWER(TRIM(kel)) = ?', ['kasir']);
    }

    /**
     * @param  Builder<CyberKey>  $query
     * @return Builder<CyberKey>
     */
    public function scopeBprs(Builder $query): Builder
    {
        return $query->whereRaw('LOWER(TRIM(kel)) in (?, ?)', ['bprs', 'bmt']);
    }

    /**
     * @return Collection<int, string>
     */
    public function schoolCodes(): Collection
    {
        return collect(explode(',', (string) $this->unit_id))
            ->map(fn (string $code): string => trim($code))
            ->filter(fn (string $code): bool => $code !== '')
            ->values();
    }

    /**
     * CODE01 values for unit-scoped roles (unit_id, fallback fid).
     *
     * @return Collection<int, string>
     */
    public function unitCode01s(): Collection
    {
        $codes = $this->schoolCodes();

        if ($codes->isEmpty() && filled($this->fid)) {
            $codes = collect([trim((string) $this->fid)]);
        }

        return $codes->unique()->values();
    }

    /**
     * @return Collection<int, string>
     */
    public function kantinSchoolCodes(): Collection
    {
        return $this->unitCode01s();
    }

    public function homeRoute(): string
    {
        if ($this->isYayasan()) {
            return 'yayasan.dashboard';
        }

        if ($this->isAdmfak()) {
            return 'admfak.dashboard';
        }

        if ($this->isKantin()) {
            return 'kantin.tap.index';
        }

        if ($this->isKasir()) {
            return 'kasir.tagihan-siswa.index';
        }

        if ($this->isBprs()) {
            return 'bprs.data-siswa.index';
        }

        return 'dashboard';
    }
}
