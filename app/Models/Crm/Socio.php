<?php

namespace App\Models\Crm;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tabela de especialização - caracteriza que uma pessoa é sócio
 */
class Socio extends BaseModel
{
    use HasFactory;
    
    protected $table = 'crm.socio';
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
}
