<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Scctcust extends Model
{
    protected $table = 'scctcust';

    protected $primaryKey = 'CUSTID';

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'NOCUST',
        'NMCUST',
        'NUM2ND',
        'STCUST',
        'CODE01',
        'DESC01',
        'CODE02',
        'DESC02',
        'CODE03',
        'DESC03',
        'CODE04',
        'DESC04',
        'CODE05',
        'DESC05',
        'GENUS',
        'NO_WA',
        'LastUpdate',
    ];

    public function vaSpp(): string
    {
        return '5012'.trim((string) $this->CODE01).trim((string) $this->NOCUST);
    }

    public function vaSaku(): string
    {
        return '1876'.trim((string) $this->CODE01).trim((string) $this->NOCUST);
    }

    public function kelasKey(): string
    {
        return trim((string) $this->CODE01).'||'.trim((string) $this->DESC02);
    }

    public function kelasLabel(): string
    {
        $unit = trim((string) $this->CODE01);
        $kelas = trim((string) $this->DESC02);
        $jenjang = trim((string) $this->CODE02);

        if ($unit !== '' && $kelas !== '') {
            return $jenjang !== ''
                ? $unit.' · '.$kelas.' ('.$jenjang.')'
                : $unit.' · '.$kelas;
        }

        return $unit !== '' ? $unit : ($kelas !== '' ? $kelas : '—');
    }

    public function kelasDisplay(): string
    {
        $unit = trim((string) $this->CODE01);
        $kelas = trim((string) $this->DESC02);

        if ($unit !== '' && $kelas !== '') {
            return $unit.' · '.$kelas;
        }

        return $unit !== '' ? $unit : ($kelas !== '' ? $kelas : '—');
    }

    public function statusLabel(): string
    {
        return match (trim((string) $this->STCUST)) {
            '1' => 'Aktif',
            '0' => 'Nonaktif',
            '' => '—',
            default => 'Status '.trim((string) $this->STCUST),
        };
    }

    public function genderLabel(): string
    {
        return match (strtoupper(trim((string) $this->CODE04))) {
            'L' => 'L',
            'P' => 'P',
            '' => '—',
            default => trim((string) $this->CODE04),
        };
    }
}
