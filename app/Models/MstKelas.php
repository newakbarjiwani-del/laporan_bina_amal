<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MstKelas extends Model
{
    protected $table = 'mst_kelas';

    protected $primaryKey = 'id';

    public $incrementing = false;

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'id',
        'kelas',
        'jenjang',
        'unit',
        'kelompok',
        'CODE01',
    ];

    public function label(): string
    {
        $kelas = trim((string) $this->kelas);
        $jenjang = trim((string) $this->jenjang);

        if ($kelas !== '' && $jenjang !== '') {
            return $kelas.'-'.$jenjang;
        }

        return $kelas !== '' ? $kelas : ($jenjang !== '' ? $jenjang : (string) $this->id);
    }
}
