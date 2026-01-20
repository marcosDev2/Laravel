<?php

namespace App\Models\Crm;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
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
        return $this->hasMany(DadoBancario::class, 'banco_id');
    }
}
