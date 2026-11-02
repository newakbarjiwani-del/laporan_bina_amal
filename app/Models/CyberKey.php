<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Foundation\Auth\User as Authenticatable;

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
        $accessible = $this->accessibleUnitIds();

        if ($accessible === null) {
            return true;
        }

        return in_array($unitId, $accessible, true);
    }
}
