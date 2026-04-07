<?php

namespace App\Models\Comercial\TabelaDeApoio;

use App\Models\BaseModel;
use App\Models\Crm\Empresa;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class ProdutoServico extends BaseModel
{
    use SoftDeletes;

    protected $table = 'comercial.produto_servicos';

    protected $primaryKey = 'uuid';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'nome',
        'codigo',
        'ativo',
        'empresa_uuid',
        'categoria_produto_servicos_uuid',
    ];

    protected $hidden = [
        'created_at',
        'updated_at',
        'deleted_at',
        'categoria_produto_servicos_uuid',
    ];

    protected $casts = [
        'ativo' => 'boolean',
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

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'empresa_uuid', 'pessoa_uuid');
    }

    public function categoriaProdutoServico(): BelongsTo
    {
        return $this->belongsTo(
            CategoriaProdutoServico::class,
            'categoria_produto_servicos_uuid',
            'uuid'
        );
    }
}
