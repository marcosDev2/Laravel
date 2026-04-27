<?php

namespace App\Models\Lancamento;

use App\Models\BaseModel;
use App\Models\Comercial\TabelaDeApoio\ProdutoServico;
use App\Models\Crm\Tms;
use App\Models\Crm\Transportadora;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class IntegracaoToken extends BaseModel
{
    protected array $uppercaseIgnore = ['email', 'password', 'anexo', 'token_hash', 'token_prefix'];

    protected $table = 'lancamento.integracao_tokens';

    protected $primaryKey = 'uuid';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'pessoa_uuid_transportadora',
        'tms_uuid',
        'token_hash',
        'token_prefix',
        'ativo',
        'created_by',
        'invalidated_by',
        'invalidated_at',
        'last_used_at',
    ];

    protected $hidden = [
        'token_hash',
    ];

    protected $casts = [
        'ativo' => 'boolean',
        'invalidated_at' => 'datetime',
        'last_used_at' => 'datetime',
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
        return $this->belongsTo(Transportadora::class, 'pessoa_uuid_transportadora', 'pessoa_uuid');
    }

    public function tms(): BelongsTo
    {
        return $this->belongsTo(Tms::class, 'tms_uuid', 'uuid');
    }

    public function produtos(): BelongsToMany
    {
        return $this->belongsToMany(
            ProdutoServico::class,
            'lancamento.integracao_token_produtos',
            'integracao_token_uuid',
            'produto_uuid',
            'uuid',
            'uuid'
        )->withTimestamps();
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'uuid');
    }

    public function invalidatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invalidated_by', 'uuid');
    }
}
