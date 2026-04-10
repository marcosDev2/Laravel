<?php

namespace App\Models\Faturamento;

use App\Models\BaseModel;
use App\Models\Comercial\TabelaDeApoio\PlanoPagamento;
use App\Models\Comercial\TabelaDeApoio\ProdutoServico;
use App\Models\Comercial\TabelaDeApoio\TipoFaturamento;
use App\Models\Controladoria\CentroDeCusto;
use App\Models\Controladoria\Historico;
use App\Models\Controladoria\PlanoDeContas;
use App\Models\Controladoria\TabelaDeApoio\FinanceiroCategoria;
use App\Models\Crm\Pessoa;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class ParametroFatura extends BaseModel
{
    protected $table = 'parametros_fatura';

    protected $primaryKey = 'uuid';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'uuid',
        'pessoa_uuid',
        'plano_pagamento_uuid',
        'produto_servicos_uuid',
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
        'ativo',
    ];

    protected $casts = [
        'taxa' => 'decimal:2',
        'ativo' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model) {
            if (empty($model->uuid)) {
                $model->uuid = Str::uuid()->toString();
            }
        });
    }

    public function pessoa(): BelongsTo
    {
        return $this->belongsTo(Pessoa::class, 'pessoa_uuid', 'uuid');
    }

    public function planoPagamento(): BelongsTo
    {
        return $this->belongsTo(PlanoPagamento::class, 'plano_pagamento_uuid', 'uuid');
    }

    public function produtoServico(): BelongsTo
    {
        return $this->belongsTo(ProdutoServico::class, 'produto_servicos_uuid', 'uuid');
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

    public function faturas(): HasMany
    {
        return $this->hasMany(Fatura::class, 'parametro_fatura_uuid', 'uuid');
    }
}
