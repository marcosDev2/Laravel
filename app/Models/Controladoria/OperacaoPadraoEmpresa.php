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
        'operacao_padrao_id',
        'empresa_id',
        'historico_id',
        'historico_conta_debito_id',
        'historico_conta_credito_id',
        'conta_fluxo_id',
        'centro_de_custo_id',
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
        return $this->belongsTo(OperacaoPadrao::class, 'operacao_padrao_id');
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }

    public function historico(): BelongsTo
    {
        return $this->belongsTo(Historico::class, 'historico_id');
    }

    public function contaDebito(): BelongsTo
    {
        return $this->belongsTo(PlanoDeContas::class, 'historico_conta_debito_id');
    }

    public function contaCredito(): BelongsTo
    {
        return $this->belongsTo(PlanoDeContas::class, 'historico_conta_credito_id');
    }

    public function contaFluxo(): BelongsTo
    {
        return $this->belongsTo(PlanoDeContas::class, 'conta_fluxo_id');
    }

    public function centroDeCusto(): BelongsTo
    {
        return $this->belongsTo(CentroDeCusto::class, 'centro_de_custo_id');
    }
}
