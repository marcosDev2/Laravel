<?php

namespace App\Models\Faturamento;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\HasOne;
use App\Models\Crm\Pessoa;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Operacao extends BaseModel
{
    protected $table = 'lancamento.operacoes';

    protected $primaryKey = 'uuid';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'valor_utilizado',
        'valor_taxa_beneficiario',
        'taxa_percentual_snapshot',
        'parametro_app_consumo_pessoa_uuid',
        'data_utilizacao',
        'faturado',
        'beneficiario_uuid',
        'fatura_uuid',
        'lancamento_item_uuid',
    ];

    protected $casts = [
        'valor_utilizado' => 'decimal:2',
        'valor_taxa_beneficiario' => 'decimal:2',
        'taxa_percentual_snapshot' => 'decimal:2',
        'data_utilizacao' => 'date',
        'faturado' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model) {
            if (empty($model->uuid)) {
                $model->uuid = Str::uuid()->toString();
            }
        });
    }

    public function beneficiario(): BelongsTo
    {
        return $this->belongsTo(Pessoa::class, 'beneficiario_uuid', 'uuid');
    }

    public function fatura(): BelongsTo
    {
        return $this->belongsTo(Fatura::class, 'fatura_uuid', 'uuid');
    }

    public function lancamentoItem(): BelongsTo
    {
        return $this->belongsTo(LancamentoItem::class, 'lancamento_item_uuid', 'uuid');
    }

    public function pagamento(): HasOne
    {
        return $this->hasOne(OperacaoPagamento::class, 'operacao_uuid', 'uuid');
    }
}
