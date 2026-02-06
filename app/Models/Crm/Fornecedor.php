<?php

namespace App\Models\Crm;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Controladoria\TabelaDeApoio\FinanceiroCategoria;

class Fornecedor extends BaseModel
{
    use HasFactory;

    protected $table = 'crm.fornecedor';
    protected $guarded = [];

    protected $casts = [
        'ativo' => 'boolean',
    ];

    public function pessoa(): BelongsTo
    {
        return $this->belongsTo(Pessoa::class, 'pessoa_uuid', 'uuid');
    }

    public function financeiroCategoria(): BelongsTo
    {
        return $this->belongsTo(FinanceiroCategoria::class, 'financeiro_categoria_uuid', 'uuid');
    }
}
