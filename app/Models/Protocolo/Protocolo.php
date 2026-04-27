<?php

namespace App\Models\Protocolo;

use App\Models\BaseModel;
use App\Models\Crm\Pessoa;
use App\Models\Crm\Transportadora;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Protocolo extends BaseModel
{
    protected $table = 'protocolo.protocolo';

    protected $primaryKey = 'uuid';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'lote_uuid',
        'numero_sequencial',
        'codigo',
        'barcode',
        'status',
        'identificado',
        'dados_envio',
        'transportadora_uuid',
        'quantidade_documentos',
        'chegada_em',
        'concluido_em',
        'finalizado_em',
        'funcionario_responsavel_uuid',
        'observacoes',
        'recepcao',
        'data_recepcao',
        'pre_triagem',
        'triagem',
        'data_triagem',
        'expedicao',
        'data_expedicao',
        'pessoa_remetente_uuid',
        'pessoa_destinatario_uuid',
        'cancelado',
        'data_criacao',
        'despacho',
        'data_despacho',
        'finalizado',
        'observacao',
    ];

    protected $casts = [
        'numero_sequencial' => 'integer',
        'status' => 'string',
        'identificado' => 'boolean',
        'dados_envio' => 'array',
        'quantidade_documentos' => 'integer',
        'chegada_em' => 'datetime',
        'concluido_em' => 'datetime',
        'finalizado_em' => 'datetime',
        'recepcao' => 'boolean',
        'data_recepcao' => 'datetime',
        'pre_triagem' => 'boolean',
        'triagem' => 'boolean',
        'data_triagem' => 'datetime',
        'expedicao' => 'boolean',
        'data_expedicao' => 'datetime',
        'cancelado' => 'boolean',
        'data_criacao' => 'datetime',
        'despacho' => 'boolean',
        'data_despacho' => 'datetime',
        'finalizado' => 'boolean',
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

    public function lote(): BelongsTo
    {
        return $this->belongsTo(Lote::class, 'lote_uuid', 'uuid');
    }

    public function remetente(): BelongsTo
    {
        return $this->belongsTo(Pessoa::class, 'pessoa_remetente_uuid', 'uuid');
    }

    public function destinatario(): BelongsTo
    {
        return $this->belongsTo(Pessoa::class, 'pessoa_destinatario_uuid', 'uuid');
    }

    public function transportadora(): BelongsTo
    {
        return $this->belongsTo(Transportadora::class, 'transportadora_uuid', 'pessoa_uuid');
    }

    public function funcionarioResponsavel(): BelongsTo
    {
        return $this->belongsTo(User::class, 'funcionario_responsavel_uuid', 'uuid');
    }

    public function lancamentos(): HasMany
    {
        return $this->hasMany(ProtocoloLancamento::class, 'protocolo_uuid', 'uuid');
    }

    public function recepcaoProtocolo(): HasOne
    {
        return $this->hasOne(RecepcaoProtocolo::class, 'protocolo_uuid', 'uuid');
    }

    public function despachoProtocolo(): HasOne
    {
        return $this->hasOne(DespachoProtocolo::class, 'protocolo_uuid', 'uuid');
    }
}
