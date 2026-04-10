<?php

namespace App\Models\Comercial\Pipeline;

use App\Models\BaseModel;
use App\Models\Comercial\TabelaDeApoio\PlanoPagamento;
use App\Models\Comercial\TabelaDeApoio\TipoFaturamento;
use App\Models\Controladoria\CentroDeCusto;
use App\Models\Controladoria\Historico;
use App\Models\Controladoria\PlanoDeContas;
use App\Models\Controladoria\TabelaDeApoio\FinanceiroCategoria;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class PipelineProdutoDetalhe extends BaseModel
{
    use SoftDeletes;

    protected $table = 'comercial.pipeline_produto_detalhe';

    protected $primaryKey = 'uuid';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'pipeline_produto_uuid',
        'plano_pagamento_uuid',
        'tipo_faturamento_uuid',
        'taxa',
        'historico_uuid_lancamento',
        'categoria_financeira_uuid_lancamento',
        'centro_custo_uuid_lancamento',
        'conta_fluxo_uuid_lancamento',
        'historico_uuid_consumo',
        'categoria_financeira_uuid_consumo',
        'centro_custo_uuid_consumo',
        'conta_fluxo_uuid_consumo',
    ];

    protected $casts = [
        'taxa' => 'decimal:2',
    ];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    protected static function booted(): void
    {
        static::creating(function (self $model) {
            if (empty($model->uuid)) {
                $model->uuid = Str::uuid()->toString();
            }
        });
    }

    public function pipelineProduto(): BelongsTo
    {
        return $this->belongsTo(PipelineProduto::class, 'pipeline_produto_uuid', 'uuid');
    }

    public function planoPagamento(): BelongsTo
    {
        return $this->belongsTo(PlanoPagamento::class, 'plano_pagamento_uuid', 'uuid');
    }

    public function tipoFaturamento(): BelongsTo
    {
        return $this->belongsTo(TipoFaturamento::class, 'tipo_faturamento_uuid', 'uuid');
    }

    public function historicoLancamento(): BelongsTo
    {
        return $this->belongsTo(Historico::class, 'historico_uuid_lancamento', 'uuid');
    }

    public function categoriaFinanceiraLancamento(): BelongsTo
    {
        return $this->belongsTo(FinanceiroCategoria::class, 'categoria_financeira_uuid_lancamento', 'uuid');
    }

    public function centroCustoLancamento(): BelongsTo
    {
        return $this->belongsTo(CentroDeCusto::class, 'centro_custo_uuid_lancamento', 'uuid');
    }

    public function contaFluxoLancamento(): BelongsTo
    {
        return $this->belongsTo(PlanoDeContas::class, 'conta_fluxo_uuid_lancamento', 'uuid');
    }

    public function historicoConsumo(): BelongsTo
    {
        return $this->belongsTo(Historico::class, 'historico_uuid_consumo', 'uuid');
    }

    public function categoriaFinanceiraConsumo(): BelongsTo
    {
        return $this->belongsTo(FinanceiroCategoria::class, 'categoria_financeira_uuid_consumo', 'uuid');
    }

    public function centroCustoConsumo(): BelongsTo
    {
        return $this->belongsTo(CentroDeCusto::class, 'centro_custo_uuid_consumo', 'uuid');
    }

    public function contaFluxoConsumo(): BelongsTo
    {
        return $this->belongsTo(PlanoDeContas::class, 'conta_fluxo_uuid_consumo', 'uuid');
    }
}
