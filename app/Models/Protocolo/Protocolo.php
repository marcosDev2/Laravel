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
    public const STATUS_ABERTO = 'ABERTO';

    public const STATUS_RECEPCIONADO = 'RECEPCIONADO';

    public const STATUS_PRE_TRIAGEM = 'PRE_TRIAGEM';

    public const STATUS_TRIAGEM = 'TRIAGEM';

    public const STATUS_PRE_EXPEDICAO = 'PRE_EXPEDICAO';

    public const STATUS_EXPEDICAO = 'EXPEDICAO';

    public const STATUS_CHEGOU = 'CHEGOU';

    public const STATUS_FINALIZADO = 'FINALIZADO';

    public const STATUS_CANCELADO = 'CANCELADO';

    public const POSTO_CANCELABLE_STATUSES = [
        self::STATUS_ABERTO,
        self::STATUS_PRE_TRIAGEM,
        self::STATUS_TRIAGEM,
    ];

    public const INACTIVE_STATUSES = [
        self::STATUS_FINALIZADO,
        self::STATUS_CANCELADO,
    ];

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
        'chegou_em',
        'finalizado_em',
        'cancelado_em',
        'cancelado_por_uuid',
        'motivo_cancelamento',
        'enviado_em',
        'recepcionado_em',
        'triado_em',
        'expedido_em',
        'funcionario_responsavel_uuid',
        'observacoes',
        'pessoa_remetente_uuid',
        'pessoa_destinatario_uuid',
        'data_criacao',
    ];

    protected $casts = [
        'numero_sequencial' => 'integer',
        'status' => 'string',
        'identificado' => 'boolean',
        'dados_envio' => 'array',
        'quantidade_documentos' => 'integer',
        'chegou_em' => 'datetime',
        'finalizado_em' => 'datetime',
        'cancelado_em' => 'datetime',
        'enviado_em' => 'datetime',
        'recepcionado_em' => 'datetime',
        'triado_em' => 'datetime',
        'expedido_em' => 'datetime',
        'data_criacao' => 'datetime',
    ];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function isAtivo(): bool
    {
        return ! in_array($this->status, self::INACTIVE_STATUSES, true);
    }

    public function isCancelavelPeloPosto(): bool
    {
        return in_array($this->status, self::POSTO_CANCELABLE_STATUSES, true);
    }

    public function isFinalizado(): bool
    {
        return $this->status === self::STATUS_FINALIZADO;
    }

    public function isCancelado(): bool
    {
        return $this->status === self::STATUS_CANCELADO;
    }

    public static function timestampColumnForStatus(string $status): ?string
    {
        return match ($status) {
            self::STATUS_PRE_TRIAGEM => 'enviado_em',
            self::STATUS_RECEPCIONADO => 'recepcionado_em',
            self::STATUS_TRIAGEM => 'triado_em',
            self::STATUS_EXPEDICAO, self::STATUS_PRE_EXPEDICAO => 'expedido_em',
            self::STATUS_CHEGOU => 'chegou_em',
            self::STATUS_FINALIZADO => 'finalizado_em',
            self::STATUS_CANCELADO => 'cancelado_em',
            default => null,
        };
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

    public function lancamentosAtivos(): HasMany
    {
        return $this->lancamentos()->where('ativo', true);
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
