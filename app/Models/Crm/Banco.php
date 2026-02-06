<?php

namespace App\Models\Crm;

use App\Models\BaseModel;
use App\Models\Controladoria\PlanoDeContasDadosBancarios;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Banco extends BaseModel
{
    use SoftDeletes, HasFactory;

    protected $table = 'crm.banco';
    protected $guarded = [];

    protected $casts = [
        'ativo' => 'boolean',
    ];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function dadosBancarios(): HasMany
    {
        return $this->hasMany(DadoBancario::class, 'banco_uuid', 'uuid');
    }

    public function planosDeContasBancarios(): HasMany
    {
        return $this->hasMany(
            PlanoDeContasDadosBancarios::class,
            'banco_uuid',
            'uuid'
        );
    }
}
