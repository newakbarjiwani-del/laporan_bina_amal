<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MstThnAka extends Model
{
    protected $table = 'mst_thn_aka';

    protected $primaryKey = 'urut';

    public $incrementing = false;

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'urut',
        'thn_aka',
    ];
}
