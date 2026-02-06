<?php

namespace App\Models\Crm;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Endereco extends BaseModel
{
    use SoftDeletes, HasFactory;

    protected $table = 'crm.endereco';
    protected $guarded = [];

    protected $casts = [
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
        'principal' => 'boolean',
        'ativo' => 'boolean',
    ];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function pessoa(): BelongsTo
    {
        return $this->belongsTo(Pessoa::class, 'pessoa_uuid', 'uuid');
    }

    public function cidade(): BelongsTo
    {
        return $this->belongsTo(Cidade::class, 'cidade_uuid', 'uuid');
    }

    /**
     * Estado acessado através da cidade
     */
    public function estado()
    {
        return $this->hasOneThrough(
            Estado::class,
            Cidade::class,
            'uuid',        // FK em cidade (para Endereco)
            'id',          // FK em estado (para Cidade)
            'cidade_uuid', // Local key em Endereco
            'estado_id'    // Local key em Cidade
        );
    }
}
