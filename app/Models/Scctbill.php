<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Scctbill extends Model
{
    protected $table = 'scctbill';

    protected $primaryKey = 'AA';

    public $incrementing = false;

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'AA',
        'CUSTID',
        'BILLCD',
        'BILLAC',
        'BILLNM',
        'BILLPAID',
        'BILLAM',
        'PAYMENTLEFT',
        'FLPART',
        'INSTALLMENT',
        'isINSTALLABLE',
        'PAIDST',
        'PAIDDT',
        'NOREFF',
        'FSTSBolehBayar',
        'FUrutan',
        'FTGLTagihan',
        'FIDBANK',
        'FRecID',
        'BTA',
        'TRANSNO',
        'PAIDDT_ACTUAL',
        'CUTAM',
        'CUTAM_REASON',
        'DISCAM',
    ];

    /**
     * @return BelongsTo<Scctcust, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Scctcust::class, 'CUSTID', 'CUSTID');
    }

    /**
     * @param  Builder<Scctbill>  $query
     * @return Builder<Scctbill>
     */
    public function scopeLunas(Builder $query): Builder
    {
        return $query->where($query->getModel()->getTable().'.PAIDST', '1');
    }

    public function vaSpp(): string
    {
        $code01 = trim((string) ($this->customer?->CODE01 ?? ''));
        $nocust = trim((string) ($this->customer?->NOCUST ?? ''));

        if ($code01 === '' && $nocust === '') {
            return '—';
        }

        return '5012'.$code01.$nocust;
    }

    public function bolehCicilLabel(): string
    {
        return match (trim((string) $this->isINSTALLABLE)) {
            '1' => 'Ya',
            '0' => 'Tidak',
            '' => '—',
            default => trim((string) $this->isINSTALLABLE),
        };
    }

    public function statusPembayaranLabel(): string
    {
        return match (trim((string) $this->PAIDST)) {
            '1' => 'Lunas',
            '0' => 'Belum Lunas',
            '' => '—',
            default => 'Status '.trim((string) $this->PAIDST),
        };
    }

    public function statusTagihanLabel(): string
    {
        return match (trim((string) $this->isINSTALLABLE)) {
            '1' => 'BISA DICICIL',
            '0' => 'TIDAK DICICIL',
            '' => '—',
            default => trim((string) $this->isINSTALLABLE),
        };
    }

    public function kelasKelompokLabel(): string
    {
        $kelas = trim((string) ($this->customer?->DESC02 ?? ''));
        $kelompok = trim((string) ($this->customer?->DESC03 ?? ''));

        if ($kelas !== '' && $kelompok !== '') {
            return $kelas.' '.$kelompok;
        }

        return $kelas !== '' ? $kelas : ($kelompok !== '' ? $kelompok : '—');
    }

    public function money(?int $amount): string
    {
        if ($amount === null) {
            return '—';
        }

        return number_format($amount, 0, ',', '.');
    }
}
