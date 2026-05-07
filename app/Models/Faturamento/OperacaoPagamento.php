<?php

namespace App\Models\Faturamento;

use App\Enums\TipoPagamentoConsumo;
use App\Models\BaseModel;
use App\Models\Crm\Banco;
use App\Models\Crm\DadoBancario;
use App\Models\Crm\PessoaPix;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class OperacaoPagamento extends BaseModel
{
    protected $table = 'lancamento.operacao_pagamento';

    protected $primaryKey = 'uuid';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'operacao_uuid',
        'tipo_pagamento',
        'pessoa_pix_uuid',
        'dado_bancario_uuid',
        'pix_tipo_chave',
        'pix_chave',
        'banco_uuid',
        'agencia',
        'conta',
        'tipo_conta',
        'favorecido_nome',
        'favorecido_documento',
    ];

    protected $casts = [
        'tipo_pagamento' => TipoPagamentoConsumo::class,
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model) {
            if (empty($model->uuid)) {
                $model->uuid = Str::uuid()->toString();
            }
        });
    }

    public function operacao(): BelongsTo
    {
        return $this->belongsTo(Operacao::class, 'operacao_uuid', 'uuid');
    }

    public function pessoaPix(): BelongsTo
    {
        return $this->belongsTo(PessoaPix::class, 'pessoa_pix_uuid', 'uuid');
    }

    public function dadoBancario(): BelongsTo
    {
        return $this->belongsTo(DadoBancario::class, 'dado_bancario_uuid', 'uuid');
    }

    public function banco(): BelongsTo
    {
        return $this->belongsTo(Banco::class, 'banco_uuid', 'uuid');
    }
}
