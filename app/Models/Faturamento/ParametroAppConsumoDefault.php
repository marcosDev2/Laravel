<?php

namespace App\Models\Faturamento;

use App\Enums\TipoPagamentoConsumo;
use App\Enums\TipoParceiroAppConsumo;
use App\Models\BaseModel;
use App\Models\Comercial\TabelaDeApoio\ProdutoServico;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ParametroAppConsumoDefault extends BaseModel
{
    protected array $uppercaseIgnore = [
        'tipo_parceiro',
        'tipo_pagamento_default',
    ];

    protected $table = 'faturamento.parametro_app_consumo_default';

    protected $primaryKey = 'uuid';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'tipo_parceiro',
        'produto_servicos_uuid',
        'taxa',
        'max_consumos_total',
        'max_consumos_dia',
        'tipo_pagamento_default',
        'ativo',
    ];

    protected $casts = [
        'tipo_parceiro' => TipoParceiroAppConsumo::class,
        'taxa' => 'decimal:2',
        'max_consumos_total' => 'integer',
        'max_consumos_dia' => 'integer',
        'tipo_pagamento_default' => TipoPagamentoConsumo::class,
        'ativo' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model): void {
            if (empty($model->uuid)) {
                $model->uuid = Str::uuid()->toString();
            }
        });
    }

    public function produtoServico(): BelongsTo
    {
        return $this->belongsTo(ProdutoServico::class, 'produto_servicos_uuid', 'uuid');
    }
}
