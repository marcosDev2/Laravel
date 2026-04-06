<?php

namespace App\Models\Controladoria\Financeiro\GestaoFinaceira;

use App\Enums\PrevisaoDespesaStatus;
use App\Models\BaseModel;
use App\Models\Controladoria\CentroDeCusto;
use App\Models\Controladoria\Financeiro\StatusFaturaPersonalizado;
use App\Models\Controladoria\Historico;
use App\Models\Controladoria\PlanoDeContas;
use App\Models\Controladoria\TabelaDeApoio\FinanceiroCategoria;
use App\Models\Crm\Empresa;
use App\Models\Crm\Pessoa;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class PrevisaoDespesa extends BaseModel
{
    use SoftDeletes;

    protected $table = 'controladoria.previsao_despesa';

    protected $primaryKey = 'uuid';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'empresa_uuid',
        'pessoa_uuid',
        'historico_uuid',
        'categoria_financeira_uuid',
        'centro_custo_uuid',
        'conta_fluxo_uuid',
        'status_fatura_personalizado_uuid',
        'descricao',
        'documento',
        'serie',
        'observacao',
        'data_inicial_vencimento',
        'tempo_indefinido',
        'quantidade_meses',
        'valor_previsto',
        'status',
    ];

    protected $casts = [
        'tempo_indefinido' => 'boolean',
        'quantidade_meses' => 'integer',
        'valor_previsto' => 'float',
        'data_inicial_vencimento' => 'date',
        'status' => PrevisaoDespesaStatus::class,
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

    public function competencias(): HasMany
    {
        return $this->hasMany(PrevisaoDespesaCompetencia::class, 'previsao_despesa_uuid', 'uuid')
            ->orderBy('data_vencimento');
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'empresa_uuid', 'uuid');
    }

    public function pessoa(): BelongsTo
    {
        return $this->belongsTo(Pessoa::class, 'pessoa_uuid', 'uuid');
    }

    public function historico(): BelongsTo
    {
        return $this->belongsTo(Historico::class, 'historico_uuid', 'uuid');
    }

    public function categoriaFinanceira(): BelongsTo
    {
        return $this->belongsTo(FinanceiroCategoria::class, 'categoria_financeira_uuid', 'uuid');
    }

    public function centroDeCusto(): BelongsTo
    {
        return $this->belongsTo(CentroDeCusto::class, 'centro_custo_uuid', 'uuid');
    }

    public function contaFluxo(): BelongsTo
    {
        return $this->belongsTo(PlanoDeContas::class, 'conta_fluxo_uuid', 'uuid');
    }

    public function statusPersonalizado(): BelongsTo
    {
        return $this->belongsTo(StatusFaturaPersonalizado::class, 'status_fatura_personalizado_uuid', 'uuid');
    }
}
