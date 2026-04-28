<?php

namespace App\Models\Protocolo;

use App\Models\BaseModel;
use App\Models\Comercial\TabelaDeApoio\ProdutoServico;
use App\Models\Lancamento\Lancamento;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ProtocoloLancamento extends BaseModel
{
    protected $table = 'protocolo.protocolo_lancamento';

    protected $primaryKey = 'uuid';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'protocolo_uuid',
        'lancamento_uuid',
        'produto_servicos_uuid',
        'conferido',
        'data_conferido',
        'status_conferencia',
        'justificativa_rejeicao',
        'usuario_conferente_uuid',
        'observacao',
        'adicionado_manualmente',
        'pre_expedicao',
        'existe',
        'expedicao_aproms',
        'ativo',
        'desvinculado_em',
        'desvinculado_motivo',
    ];

    protected $casts = [
        'conferido' => 'boolean',
        'data_conferido' => 'datetime',
        'adicionado_manualmente' => 'boolean',
        'pre_expedicao' => 'boolean',
        'existe' => 'boolean',
        'expedicao_aproms' => 'boolean',
        'ativo' => 'boolean',
        'desvinculado_em' => 'datetime',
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

    public function lancamento(): BelongsTo
    {
        return $this->belongsTo(Lancamento::class, 'lancamento_uuid', 'uuid');
    }

    public function produtoServico(): BelongsTo
    {
        return $this->belongsTo(ProdutoServico::class, 'produto_servicos_uuid', 'uuid');
    }

    public function usuarioConferente(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_conferente_uuid', 'uuid');
    }
}
