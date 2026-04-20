<?php

namespace App\Models\Controladoria;

use App\Models\BaseModel;
use App\Models\Crm\Empresa;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ParametroPorEmpresa extends BaseModel
{
    use SoftDeletes;

    protected $table = 'parametros_por_empresas';

    protected $primaryKey = 'uuid';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'empresa_uuid',
        'uuid_pessoa',
        'conta_fluxo_uuid',
        'taxa_juros',
        'taxa_multa',
        'tipo_juros',
    ];

    protected $casts = [
        'taxa_juros' => 'decimal:4',
        'taxa_multa' => 'decimal:4',
    ];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'empresa_uuid', 'uuid');
    }

    public function contaFluxo(): BelongsTo
    {
        return $this->belongsTo(PlanoDeContas::class, 'conta_fluxo_uuid', 'uuid');
    }
}
