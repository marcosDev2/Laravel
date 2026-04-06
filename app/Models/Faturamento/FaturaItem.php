<?php

namespace App\Models\Faturamento;

use App\Models\BaseModel;
use App\Models\Lancamento\Lancamento;
use App\Models\Faturamento\TabelaDeApoio\TipoDocumento;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class FaturaItem extends BaseModel
{
    protected $table = 'faturamento.fatura_item';

    protected $primaryKey = 'uuid';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'fatura_uuid',
        'fato_gerador_tipo',
        'lancamento_uuid',
        'lancamento_item_uuid',
        'operacao_uuid',
        'tipo_documento_uuid',
        'data_origem',
        'valor_origem',
        'valor_taxa',
        'valor_total',
        'metadata',
    ];

    protected $casts = [
        'data_origem' => 'date',
        'valor_origem' => 'decimal:2',
        'valor_taxa' => 'decimal:2',
        'valor_total' => 'decimal:2',
        'metadata' => 'array',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model) {
            if (empty($model->uuid)) {
                $model->uuid = Str::uuid()->toString();
            }
        });
    }

    public function fatura(): BelongsTo
    {
        return $this->belongsTo(Fatura::class, 'fatura_uuid', 'uuid');
    }

    public function lancamento(): BelongsTo
    {
        return $this->belongsTo(Lancamento::class, 'lancamento_uuid', 'uuid');
    }

    public function lancamentoItem(): BelongsTo
    {
        return $this->belongsTo(LancamentoItem::class, 'lancamento_item_uuid', 'uuid');
    }

    public function operacao(): BelongsTo
    {
        return $this->belongsTo(Operacao::class, 'operacao_uuid', 'uuid');
    }

    public function tipoDocumento(): BelongsTo
    {
        return $this->belongsTo(TipoDocumento::class, 'tipo_documento_uuid', 'uuid');
    }
}
