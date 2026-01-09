<?php

namespace App\Models\Pessoa;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ClassificacaoPosto extends Model
{
    use SoftDeletes;
    protected $table = 'pessoa.classificacao';

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }
}
