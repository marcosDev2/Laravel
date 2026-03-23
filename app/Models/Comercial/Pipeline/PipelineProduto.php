<?php

namespace App\Models\Comercial\Pipeline;

use App\Models\BaseModel;
use App\Models\Comercial\TabelaDeApoio\ProdutoServico;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class PipelineProduto extends BaseModel
{
    use SoftDeletes;

    protected $table = 'comercial.pipeline_produto';

    protected $primaryKey = 'uuid';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'pipeline_uuid',
        'produto_servicos_uuid',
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

    public function pipeline(): BelongsTo
    {
        return $this->belongsTo(Pipeline::class, 'pipeline_uuid', 'uuid');
    }

    public function produtoServico(): BelongsTo
    {
        return $this->belongsTo(ProdutoServico::class, 'produto_servicos_uuid', 'uuid');
    }

    public function detalhe(): HasOne
    {
        return $this->hasOne(PipelineProdutoDetalhe::class, 'pipeline_produto_uuid', 'uuid');
    }
}
