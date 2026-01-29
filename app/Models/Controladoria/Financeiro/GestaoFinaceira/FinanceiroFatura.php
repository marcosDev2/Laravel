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
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FinanceiroFatura extends BaseModel
{
    protected $table = 'controladoria.financeiro_fatura';

    protected $fillable = [
        'uuid',
        'empresa_id',
        'pessoa_id',
        'historico_id',
        'categoria_financeira_id',
        'centro_custo_id',
        'conta_fluxo_id',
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

    public function anotacoes(): HasMany
    {
        return $this->hasMany(FinanceiroFaturaAnotacao::class, 'documento', 'documento');
    }

    public function anexos(): HasMany
    {
        return $this->hasMany(FinanceiroFaturaAnexo::class, 'documento', 'documento');
    }

    public function anexosPorFatura(): HasMany
    {
        return $this->hasMany(FinanceiroFaturaAnexo::class, 'fatura_id');
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }

    public function pessoa(): BelongsTo
    {
        return $this->belongsTo(Pessoa::class, 'pessoa_id');
    }

    public function historico(): BelongsTo
    {
        return $this->belongsTo(Historico::class, 'historico_id');
    }

    public function categoriaFinanceira(): BelongsTo
    {
        return $this->belongsTo(FinanceiroCategoria::class, 'categoria_financeira_id');
    }

    public function centroDeCusto(): BelongsTo
    {
        return $this->belongsTo(CentroDeCusto::class, 'centro_custo_id');
    }

    public function contaFluxo(): BelongsTo
    {
        return $this->belongsTo(PlanoDeContas::class, 'conta_fluxo_id');
    }
}
