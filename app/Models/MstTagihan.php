<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MstTagihan extends Model
{
    protected $table = 'mst_tagihan';

    protected $primaryKey = 'urut';

    public $incrementing = false;

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'urut',
        'tagihan',
        'kode',
        'isINSTALLMENT',
        'CODE01',
        'Priority',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'Priority' => 'integer',
        ];
    }

    public function isInstallment(): bool
    {
        return (string) $this->isINSTALLMENT === '1';
    }
}
