<?php

namespace App\Models\Controladoria;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class OperacaoPadrao extends BaseModel
{
    use SoftDeletes;

    protected $table = 'controladoria.operacao_padrao';

    protected $fillable = [
        'uuid',
        'descricao',
        'precisa_fluxo',
        'ativo',
    ];

    protected $casts = [
        'precisa_fluxo' => 'boolean',
        'ativo' => 'boolean',
    ];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function empresas(): HasMany
    {
        return $this->hasMany(OperacaoPadraoEmpresa::class, 'operacao_padrao_uuid', 'uuid');
    }

}
