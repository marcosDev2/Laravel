<?php

namespace App\Models\Controladoria\Financeiro\GestaoFinaceira;

use App\Models\BaseModel;
use App\Models\Controladoria\TabelaDeApoio\FinanceiroCategoria;
use App\Models\Crm\Empresa;
use App\Models\Crm\Pessoa;
use App\Models\Controladoria\Historico;
use App\Models\Controladoria\CentroDeCusto;
use App\Models\Controladoria\PlanoDeContas;
use App\Models\Controladoria\Financeiro\GestaoFinaceira\FinanceiroFaturaAnexo;
use App\Models\Controladoria\Financeiro\GestaoFinaceira\FinanceiroFaturaAnotacao;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class FinanceiroFatura extends BaseModel
{
    protected $table = 'controladoria.financeiro_fatura';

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
        'tipo',
        'documento',
        'serie',
        'emissao',
        'lancamento',
        'vencimento',
        'numero_parcela',
        'total_parcelas',
        'valor',
        'observacao',
        'status',
        'adiantamento',
    ];

    protected $casts = [
        'tipo' => 'integer',
        'numero_parcela' => 'integer',
        'total_parcelas' => 'integer',
        'valor' => 'float',
        'adiantamento' => 'boolean',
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

    public function anotacoes(): HasMany
    {
        return $this->hasMany(FinanceiroFaturaAnotacao::class, 'documento', 'documento');
    }

    public function anexos(): HasMany
    {
        return $this->hasMany(FinanceiroFaturaAnexo::class, 'documento', 'documento');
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
}
