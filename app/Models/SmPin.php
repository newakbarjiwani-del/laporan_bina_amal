<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SmPin extends Model
{
    protected $table = 'sm_pin';

    protected $primaryKey = 'urut';

    public $incrementing = false;

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'urut',
        'CUSTID',
        'PID',
        'PIN',
        'BLOKIR',
        'CODE01',
    ];

    /**
     * @return BelongsTo<Scctcust, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Scctcust::class, 'CUSTID', 'CUSTID');
    }

    public function isBlocked(): bool
    {
        return trim((string) $this->BLOKIR) === '1';
    }

    public function blokirLabel(): string
    {
        return $this->isBlocked() ? 'BLOKIR' : 'OPEN';
    }
}
