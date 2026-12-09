<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmBatasan extends Model
{
    protected $table = 'sm_batasan';

    protected $primaryKey = 'urut';

    public $incrementing = false;

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'urut',
        'periode',
        'batas_belanja_hari',
        'batas_cash',
        'aktif',
        'kelompok_kantin',
        'CODE01',
    ];

    public function batasLabel(): string
    {
        $batas = $this->batas_belanja_hari;

        if ($batas === null) {
            return '—';
        }

        return number_format((int) $batas, 0, ',', '.');
    }
}
