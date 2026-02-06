<?php

namespace App\Models\Crm;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class Regiao extends BaseModel
{
    use SoftDeletes, HasFactory;

    protected $table = 'crm.regiao';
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
        return $this->hasMany(Pessoa::class, 'regiao_uuid', 'uuid');
    }
}
