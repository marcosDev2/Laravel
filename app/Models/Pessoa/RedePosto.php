<?php

namespace App\Models\Pessoa;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class RedePosto extends Model
{
    use SoftDeletes;
    protected $table = 'pessoa.rede';

    // protected $fillable = [
    //     'uuid',
    //     'nome',
    // ];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }
}
