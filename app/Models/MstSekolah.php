<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MstSekolah extends Model
{
    protected $table = 'mst_sekolah';

    protected $primaryKey = 'id';

    public $incrementing = false;

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'id',
        'CODE01',
        'DESC01',
        'Rek',
    ];
}
