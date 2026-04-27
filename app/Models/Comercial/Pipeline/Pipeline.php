<?php

namespace App\Models\Comercial\Pipeline;

use App\Models\BaseModel;
use App\Models\Comercial\TabelaDeApoio\CanalOrigem;
use App\Models\Comercial\TabelaDeApoio\ConsultorVenda;
use App\Models\Crm\Pessoa;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Pipeline extends BaseModel
{
    use SoftDeletes;

    protected $table = 'comercial.pipeline';

    protected $primaryKey = 'uuid';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'canal_origem_uuid',
        'pessoa_uuid',
        'consultor_venda_uuid',
        'funil',
        'nome_contato',
        'ativo',
        'visualizada',
    ];

    protected $casts = [
        'funil' => 'integer',
        'ativo' => 'boolean',
        'visualizada' => 'boolean',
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

    public function canalOrigem(): BelongsTo
    {
        return $this->belongsTo(CanalOrigem::class, 'canal_origem_uuid', 'uuid');
    }

    public function pessoa(): BelongsTo
    {
        return $this->belongsTo(Pessoa::class, 'pessoa_uuid', 'uuid');
    }

    public function consultorVenda(): BelongsTo
    {
        return $this->belongsTo(ConsultorVenda::class, 'consultor_venda_uuid', 'uuid');
    }

    public function slaFunil(): HasOne
    {
        return $this->hasOne(PipelineSlaFunil::class, 'funil', 'funil');
    }

    public function produtos(): HasMany
    {
        return $this->hasMany(PipelineProduto::class, 'pipeline_uuid', 'uuid');
    }

    public function transacoesFunil(): HasMany
    {
        return $this->hasMany(TransacaoFunil::class, 'pipeline_uuid', 'uuid');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(PipelineLog::class, 'pipeline_uuid', 'uuid');
    }

    public function anotacoes(): HasMany
    {
        return $this->hasMany(Anotacao::class, 'pipeline_uuid', 'uuid');
    }

    public function documentos(): HasMany
    {
        return $this->hasMany(PipelineDocumento::class, 'pipeline_uuid', 'uuid');
    }

    public function contrato(): HasOne
    {
        return $this->hasOne(PipelineContrato::class, 'pipeline_uuid', 'uuid');
    }

    public function contratoParticipantes(): HasMany
    {
        return $this->hasMany(PipelineContratoParticipante::class, 'pipeline_uuid', 'uuid');
    }

    public function analiseCredito(): HasOne
    {
        return $this->hasOne(AnaliseCredito::class, 'pipeline_uuid', 'uuid');
    }
}
