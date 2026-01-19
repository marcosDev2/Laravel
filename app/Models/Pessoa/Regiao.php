<?php

namespace App\Models\Pessoa;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class Regiao extends Model
{
    use SoftDeletes, HasFactory;

    protected $table = 'pessoa.regiao';
    protected $guarded = [];

    protected $casts = [
        'ativo' => 'boolean',
    ];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function pessoas()
    {
        return $this->hasMany(Pessoa::class, 'regiao_id');
    }
}
