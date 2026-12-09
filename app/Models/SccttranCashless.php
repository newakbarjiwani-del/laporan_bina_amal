<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SccttranCashless extends Model
{
    protected $table = 'sccttran_cashless';

    protected $primaryKey = 'urut';

    public $incrementing = false;

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'urut',
        'CUSTID',
        'METODE',
        'TRXDATE',
        'NOREFF',
        'FIDBANK',
        'KDCHANNEL',
        'DEBET',
        'KREDIT',
        'REFFBANK',
        'TRANSNO',
        'MERCHANT',
        'KET',
    ];

    /**
     * @return BelongsTo<Scctcust, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Scctcust::class, 'CUSTID', 'CUSTID');
    }

    public function amountValue(string $field = 'DEBET'): ?int
    {
        $raw = $this->getAttribute($field);

        return $raw !== null ? (int) $raw : null;
    }

    public function money(?int $amount): string
    {
        if ($amount === null) {
            return '—';
        }

        return number_format($amount, 0, ',', '.');
    }

    public function remarkLabel(): string
    {
        $ket = trim((string) ($this->KET ?? ''));
        $metode = trim((string) ($this->METODE ?? ''));
        $merchant = trim((string) ($this->MERCHANT ?? ''));

        if ($ket !== '') {
            return $ket;
        }

        if ($metode !== '') {
            return $metode;
        }

        return $merchant !== '' ? $merchant : '—';
    }
}
