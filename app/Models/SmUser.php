<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmUser extends Model
{
    protected $table = 'sm_user';

    protected $primaryKey = 'userlogin';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'userlogin',
        'kunci',
        'ket',
        'CODE01',
    ];
}
