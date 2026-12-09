<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmMercanCair extends Model
{
    protected $table = 'sm_mercan_cair';

    protected $primaryKey = 'urut';

    public $incrementing = false;

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'urut',
        'KDMERCAN',
        'NamaPenerima',
        'TglTerima',
        'Nominal',
        'NoTerima',
        'dari_tgl_tran',
        'akhir_tgl_tran',
    ];

    public function money(?int $amount = null): string
    {
        $value = $amount ?? ($this->Nominal !== null ? (int) $this->Nominal : null);

        if ($value === null) {
            return '—';
        }

        return number_format($value, 0, ',', '.');
    }
}
