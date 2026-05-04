<?php

namespace App\Models\Protocolo;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class RecepcaoProtocolo extends BaseModel
{
    protected $table = 'protocolo.recepcao_protocolo';

    protected $primaryKey = 'uuid';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'protocolo_uuid',
        'nome_entregador',
        'documento_entregador',
        'quantidade_total',
        'avariado',
        'obs_avaria',
        'via_recebimento',
        'numero_registro',
        'funcionario_responsavel_uuid',
        'observacoes',
        'envelopes_identificados',
    ];

    protected $casts = [
        'quantidade_total' => 'integer',
        'avariado' => 'boolean',
        'envelopes_identificados' => 'boolean',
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

    public function protocolo(): BelongsTo
    {
        return $this->belongsTo(Protocolo::class, 'protocolo_uuid', 'uuid');
    }
}
