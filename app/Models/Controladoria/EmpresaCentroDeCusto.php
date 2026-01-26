<?php

namespace App\Models\Controladoria;

use App\Models\BaseModel;
use App\Models\Crm\Empresa;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Controladoria\CentroDeCusto;

class EmpresaCentroDeCusto extends BaseModel
{
    protected $table = 'controladoria.empresa_centro_de_custo';

    protected $fillable = [
        'empresa_id',
        'centro_de_custo_id',
        'ativo',
    ];

    protected $casts = [
        'ativo' => 'boolean',
    ];

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }

    public function centroDeCusto(): BelongsTo
    {
        return $this->belongsTo(CentroDeCusto::class, 'centro_de_custo_id');
    }
}
