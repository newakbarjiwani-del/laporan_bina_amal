<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Sccttran extends Model
{
    protected $table = 'sccttran';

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
        'BILLID',
        'BILLTARGET',
        'INSTALLMENT',
        'ISREVERSAL',
        'BILLPERIOD',
        'HELPDESK',
    ];

    /**
     * @return BelongsTo<Scctcust, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Scctcust::class, 'CUSTID', 'CUSTID');
    }

    /**
     * @param  Builder<Sccttran>  $query
     * @return Builder<Sccttran>
     */
    public function scopePembayaran(Builder $query): Builder
    {
        return $query->where($query->getModel()->getTable().'.METODE', 'FROM INVOICE');
    }

    /**
     * TOP UP via VA reference (exclude loket counters).
     *
     * @param  Builder<Sccttran>  $query
     * @return Builder<Sccttran>
     */
    public function scopeTransferVa(Builder $query): Builder
    {
        $table = $query->getModel()->getTable();
        $column = $table.'.NOREFF';

        $query
            ->where($table.'.METODE', 'TOP UP')
            ->whereNotNull($column)
            ->where($column, '!=', '')
            ->where($column, 'not like', 'LOKET%');

        $driver = $query->getConnection()->getDriverName();

        if ($driver === 'sqlite') {
            return $query->whereRaw($column." NOT GLOB '*[^0-9]*'");
        }

        return $query->whereRaw($column." REGEXP '^[0-9]+$'");
    }

    public function amountValue(string $field = 'DEBET'): ?int
    {
        $raw = $this->getAttribute($field);

        return $raw !== null ? (int) $raw : null;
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

    public function money(?int $amount): string
    {
        if ($amount === null) {
            return '—';
        }

        return number_format($amount, 0, ',', '.');
    }

    public function remarkLabel(): string
    {
        $helpdesk = trim((string) ($this->HELPDESK ?? ''));
        $metode = trim((string) ($this->METODE ?? ''));

        if ($helpdesk !== '') {
            return $helpdesk;
        }

        return $metode !== '' ? $metode : '—';
    }
}
