<?php

namespace App\Models\Lancamento;

use App\Models\BaseModel;
use App\Models\Comercial\TabelaDeApoio\ProdutoServico;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class IntegracaoTokenProduto extends BaseModel
{
    protected $table = 'lancamento.integracao_token_produtos';

    protected $primaryKey = 'uuid';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'integracao_token_uuid',
        'produto_uuid',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model): void {
            if (blank($model->uuid)) {
                $model->uuid = (string) Str::uuid();
            }
        });
    }

    public function token(): BelongsTo
    {
        return $this->belongsTo(IntegracaoToken::class, 'integracao_token_uuid', 'uuid');
    }

    public function produto(): BelongsTo
    {
        return $this->belongsTo(ProdutoServico::class, 'produto_uuid', 'uuid');
    }
}
