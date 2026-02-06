<?php

namespace App\Models\Crm;

use App\Models\BaseModel;
use App\Models\Controladoria\CentroDeCusto;
use App\Models\Controladoria\PlanoDeContas;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Empresa extends BaseModel
{
    use SoftDeletes;

    protected $table = 'crm.empresa';

    protected $fillable = [
        'pessoa_uuid',
        'uuid',
        'ativo',
    ];

    protected $casts = [
        'ativo' => 'boolean',
    ];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /**
     * Relação com Pessoa (BelongsTo)
     */
    public function pessoa(): BelongsTo
    {
        return $this->belongsTo(Pessoa::class, 'pessoa_uuid', 'uuid');
    }

    /**
     * Relação com Plano de Contas
     */
    public function planosDeContas(): HasMany
    {
        return $this->hasMany(
            PlanoDeContas::class,
            'empresa_id',
            'id'
        );
    }

    /**
     * Relação com Centro de Custo
     */
    public function centrosDeCusto(): BelongsToMany
    {
        return $this->belongsToMany(
            CentroDeCusto::class,
            'controladoria.empresa_centro_de_custo',
            'empresa_uuid',
            'centro_de_custo_uuid',
            'uuid',
            'uuid'
        );
    }
}
