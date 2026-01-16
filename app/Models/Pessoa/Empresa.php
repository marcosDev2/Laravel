<?php

namespace App\Models\Pessoa;

use App\Models\BaseModel;
use App\Models\Controladoria\PlanoDeContas;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Empresa extends BaseModel
{
    use SoftDeletes;

    // schema.tabela
    protected $table = 'pessoa.empresa';

    protected $fillable = [
        'pessoa_id',
        'uuid',
        'ativo',
    ];

    protected $casts = [
        'ativo' => 'boolean',
    ];

    /**
     * Relação com Plano de Contas
     */
    public function planosDeContas()
    {
        return $this->hasMany(
            PlanoDeContas::class,
            'empresa_id', // FK em plano_de_contas
            'id'         // PK aqui
        );
    }
}
