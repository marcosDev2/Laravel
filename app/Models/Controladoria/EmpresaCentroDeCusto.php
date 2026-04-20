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
        'uuid',
        'empresa_uuid',
        'uuid_pessoa',
        'centro_de_custo_uuid',
        'ativo',
    ];

    protected $casts = [
        'ativo' => 'boolean',
    ];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'empresa_uuid', 'uuid');
    }

    public function centroDeCusto(): BelongsTo
    {
        return $this->belongsTo(CentroDeCusto::class, 'centro_de_custo_uuid', 'uuid');
    }
}
