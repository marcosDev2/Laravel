<?php

namespace App\Models\Pessoa;

use Illuminate\Database\Eloquent\Model;

class BandeiraPosto extends Model
{
    protected $table = 'bandeira';
    
    protected $fillable = [
        'uuid',
        'nome_bandeira',
    ];
}
