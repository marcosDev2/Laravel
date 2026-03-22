<?php

namespace App\Models\Comercial\Pipeline;

use App\Models\BaseModel;
use App\Models\Comercial\TabelaDeApoio\MotivoReprovacao;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ParecerAltaDirecao extends BaseModel
{
    protected $table = 'comercial.parecer_alta_direcao';

    protected $primaryKey = 'uuid';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'analise_credito_uuid',
        'parecer',
        'motivo_alterar',
        'observacoes',
        'motivo_reprovacao_uuid',
    ];

    protected array $uppercaseIgnore = ['observacoes'];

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

    public function analiseCredito(): BelongsTo
    {
        return $this->belongsTo(AnaliseCredito::class, 'analise_credito_uuid', 'uuid');
    }

    public function motivoReprovacao(): BelongsTo
    {
        return $this->belongsTo(MotivoReprovacao::class, 'motivo_reprovacao_uuid', 'uuid');
    }
}
