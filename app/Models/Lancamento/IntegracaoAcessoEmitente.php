<?php

namespace App\Models\Lancamento;

use App\Models\BaseModel;
use App\Models\Crm\Empresa;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class IntegracaoAcessoEmitente extends BaseModel
{
    protected $table = 'lancamento.integracao_acesso_emitente';

    protected $primaryKey = 'uuid';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'integracao_acesso_uuid',
        'pessoa_uuid',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model): void {
            if (blank($model->uuid)) {
                $model->uuid = (string) Str::uuid();
            }
        });
    }

    public function acesso(): BelongsTo
    {
        return $this->belongsTo(IntegracaoAcesso::class, 'integracao_acesso_uuid', 'uuid');
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'pessoa_uuid', 'pessoa_uuid');
    }
}
