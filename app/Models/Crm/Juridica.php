<?php

namespace App\Models\Crm;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Juridica extends BaseModel
{
    protected $table = 'pessoa.juridica';
    protected $primaryKey = 'pessoa_id';
    public $incrementing = false;
    protected $guarded = [];

    protected $casts = [
        'data_fundacao' => 'date',
        'capital_social' => 'decimal:2',
    ];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function pessoa(): BelongsTo
    {
        return $this->belongsTo(Pessoa::class, 'pessoa_id');
    }

    public function socios(): HasMany
    {
        return $this->hasMany(Socio::class, 'pessoa_juridica_id', 'pessoa_id');
    }
}
