<?php

namespace App\Models\Controladoria;

use App\Models\BaseModel;
use App\Models\Crm\Empresa;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class OperacaoPadraoEmpresa extends BaseModel
{
    use SoftDeletes;

    protected $table = 'controladoria.operacao_padrao_empresa';

    protected $fillable = [
        'uuid',
        'operacao_padrao_uuid',
        'empresa_uuid',
        'uuid_pessoa',
        'historico_uuid',
        'historico_conta_debito_uuid',
        'historico_conta_credito_uuid',
        'conta_fluxo_uuid',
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

    public function operacao(): BelongsTo
    {
        return $this->belongsTo(OperacaoPadrao::class, 'operacao_padrao_uuid', 'uuid');
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'empresa_uuid', 'uuid');
    }

    public function historico(): BelongsTo
    {
        return $this->belongsTo(Historico::class, 'historico_uuid', 'uuid');
    }

    public function contaDebito(): BelongsTo
    {
        return $this->belongsTo(PlanoDeContas::class, 'historico_conta_debito_uuid', 'uuid');
    }

    public function contaCredito(): BelongsTo
    {
        return $this->belongsTo(PlanoDeContas::class, 'historico_conta_credito_uuid', 'uuid');
    }

    public function contaFluxo(): BelongsTo
    {
        return $this->belongsTo(PlanoDeContas::class, 'conta_fluxo_uuid', 'uuid');
    }

    public function centroDeCusto(): BelongsTo
    {
        return $this->belongsTo(CentroDeCusto::class, 'centro_de_custo_uuid', 'uuid');
    }
}
