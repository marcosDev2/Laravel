<?php

namespace App\Models\Faturamento;

use App\Models\BaseModel;
use App\Models\Comercial\TabelaDeApoio\PlanoPagamento;
use App\Models\Comercial\TabelaDeApoio\ProdutoServico;
use App\Models\Comercial\TabelaDeApoio\TipoFaturamento;
use App\Models\Controladoria\Financeiro\GestaoFinaceira\FinanceiroFatura;
use App\Models\Crm\Pessoa;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Fatura extends BaseModel
{
    protected $table = 'faturamento.fatura';

    protected $primaryKey = 'uuid';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'serial',
        'pessoa_uuid',
        'produto_servicos_uuid',
        'parametro_fatura_uuid',
        'plano_pagamento_uuid',
        'tipo_faturamento_uuid',
        'data',
        'regra_origem',
        'tipo',
        'status',
        'periodo_inicio',
        'periodo_fim',
        'data_vencimento',
        'taxa_snapshot',
        'valor_bruto',
        'valor_taxa',
        'valor_final',
        'envio_valor',
        'financeiro_integrado',
        'financeiro_fatura_uuid',
    ];

    protected $casts = [
        'serial' => 'integer',
        'data' => 'date',
        'periodo_inicio' => 'date',
        'periodo_fim' => 'date',
        'data_vencimento' => 'date',
        'taxa_snapshot' => 'decimal:2',
        'valor_bruto' => 'decimal:2',
        'valor_taxa' => 'decimal:2',
        'valor_final' => 'decimal:2',
        'envio_valor' => 'decimal:2',
        'financeiro_integrado' => 'boolean',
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

    public function produtoServico(): BelongsTo
    {
        return $this->belongsTo(ProdutoServico::class, 'produto_servicos_uuid', 'uuid');
    }

    public function parametroFatura(): BelongsTo
    {
        return $this->belongsTo(ParametroFatura::class, 'parametro_fatura_uuid', 'uuid');
    }

    public function planoPagamento(): BelongsTo
    {
        return $this->belongsTo(PlanoPagamento::class, 'plano_pagamento_uuid', 'uuid');
    }

    public function tipoFaturamento(): BelongsTo
    {
        return $this->belongsTo(TipoFaturamento::class, 'tipo_faturamento_uuid', 'uuid');
    }

    public function financeiroFatura(): BelongsTo
    {
        return $this->belongsTo(FinanceiroFatura::class, 'financeiro_fatura_uuid', 'uuid');
    }

    public function itens(): HasMany
    {
        return $this->hasMany(FaturaItem::class, 'fatura_uuid', 'uuid');
    }

    public function faturaFinanceiros(): HasMany
    {
        return $this->hasMany(FaturaFinanceiro::class, 'fatura_uuid', 'uuid');
    }
}
