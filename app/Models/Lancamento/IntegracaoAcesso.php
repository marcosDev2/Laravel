<?php

namespace App\Models\Lancamento;

use App\Models\BaseModel;
use App\Models\Comercial\TabelaDeApoio\ProdutoServico;
use App\Models\Crm\Transportadora;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

class IntegracaoAcesso extends BaseModel
{
    use HasApiTokens;

    protected $table = 'lancamento.integracao_acesso';

    protected $primaryKey = 'uuid';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'transportadora_uuid',
        'produto_uuid',
        'ativo',
        'parametros',
    ];

    protected $casts = [
        'ativo' => 'boolean',
        'parametros' => 'array',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model): void {
            if (blank($model->uuid)) {
                $model->uuid = (string) Str::uuid();
            }
        });
    }

    public function transportadora(): BelongsTo
    {
        return $this->belongsTo(Transportadora::class, 'transportadora_uuid', 'pessoa_uuid');
    }

    public function produto(): BelongsTo
    {
        return $this->belongsTo(ProdutoServico::class, 'produto_uuid', 'uuid');
    }

    public function emitentes(): HasMany
    {
        return $this->hasMany(IntegracaoAcessoEmitente::class, 'integracao_acesso_uuid', 'uuid');
    }
}
