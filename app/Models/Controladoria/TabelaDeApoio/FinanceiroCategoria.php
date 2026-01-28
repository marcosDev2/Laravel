<?php

namespace App\Models\Controladoria\TabelaDeApoio;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Controladoria\Financeiro\GestaoFinaceira\FinanceiroFatura;

class FinanceiroCategoria extends BaseModel
{
    use HasFactory;
    protected $table = 'controladoria.financeiro_categoria';

    protected $fillable = [
        'uuid',
        'tipo',
        'descricao',
    ];

    public function faturas(): HasMany
    {
        return $this->hasMany(FinanceiroFatura::class, 'categoria_financeira_id');
    }
}
