<?php

namespace App\Models\Controladoria\Contabilidade\GestaoContabil;

use App\Models\BaseModel;
use App\Models\Controladoria\Historico;
use App\Models\Controladoria\PlanoDeContas;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class LancamentoDetalhado extends BaseModel
{
    public const TIPO_DEBITO = 1;
    public const TIPO_CREDITO = 2;

    use SoftDeletes;

    protected $table = 'controladoria.lancamento_detalhado';

    protected $primaryKey = 'uuid';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'lancamento_uuid',
        'historico_uuid',
        'conta_uuid',
        'tipo_lancamento_detalhado',
        'valor',
        'deleted_at',
    ];

    protected $casts = [
        'valor' => 'decimal:2',
        'tipo_lancamento_detalhado' => 'integer',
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

    public function conta(): BelongsTo
    {
        return $this->belongsTo(PlanoDeContas::class, 'conta_uuid', 'uuid');
    }

}
