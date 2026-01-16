<?php

namespace App\Models\Pessoa;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Banco extends BaseModel
{
    use SoftDeletes, HasFactory;

    protected $table = 'pessoa.banco';
    protected $guarded = [];

    protected $casts = [
        'ativo' => 'boolean',
    ];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function dadosBancarios()
    {
        return $this->hasMany(PessoaDadoBancario::class, 'banco_id');
    }
}
