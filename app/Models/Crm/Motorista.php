<?php

namespace App\Models\Crm;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Motorista extends BaseModel
{
    protected $table = 'crm.motorista';
    protected $primaryKey = 'pessoa_uuid';
    protected $keyType = 'string';
    public $incrementing = false;
    protected $guarded = [];

    protected $casts = [
        'cnh_validade' => 'date',
        'toxicologico_validade' => 'date',
    ];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function pessoa(): BelongsTo
    {
        return $this->belongsTo(Pessoa::class, 'pessoa_uuid', 'uuid');
    }
}
