<?php

namespace App\Models\Controladoria\Contabilidade\GestaoContabil;

use App\Models\BaseModel;
use App\Models\Controladoria\CentroDeCusto;
use App\Models\Controladoria\Historico;
use App\Models\Controladoria\PlanoDeContas;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LancamentoDetalhado extends BaseModel
{
    protected $table = 'controladoria.lancamento_detalhado';

    protected $primaryKey = 'uuid';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'lancamento_uuid',
        'historico_uuid',
        'conta_debito_uuid',
        'conta_credito_uuid',
        'valor',
        'centro_custo_uuid',
        'conta_fluxo_uuid',
    ];

    protected $casts = [
        'valor' => 'decimal:2',
    ];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function lancamento(): BelongsTo
    {
        return $this->belongsTo(Lancamento::class, 'lancamento_uuid', 'uuid');
    }

    public function historico(): BelongsTo
    {
        return $this->belongsTo(Historico::class, 'historico_uuid', 'uuid');
    }

    public function contaDebito(): BelongsTo
    {
        return $this->belongsTo(PlanoDeContas::class, 'conta_debito_uuid', 'uuid');
    }

    public function contaCredito(): BelongsTo
    {
        return $this->belongsTo(PlanoDeContas::class, 'conta_credito_uuid', 'uuid');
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
