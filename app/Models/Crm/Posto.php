<?php

namespace App\Models\Crm;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Posto extends BaseModel
{
    protected $table = 'crm.posto';
    protected $primaryKey = 'pessoa_uuid';
    protected $keyType = 'string';
    public $incrementing = false;
    protected $guarded = [];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function pessoa(): BelongsTo
    {
        return $this->belongsTo(Pessoa::class, 'pessoa_uuid', 'uuid');
    }

    public function rede(): BelongsTo
    {
        return $this->belongsTo(Rede::class, 'rede_uuid', 'uuid');
    }

    public function bandeira(): BelongsTo
    {
        return $this->belongsTo(Bandeira::class, 'bandeira_uuid', 'uuid');
    }
}
