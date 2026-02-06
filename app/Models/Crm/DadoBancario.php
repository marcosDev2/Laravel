<?php

namespace App\Models\Crm;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DadoBancario extends BaseModel
{
    use SoftDeletes, HasFactory;

    protected $table = 'crm.dado_bancario';
    protected $guarded = [];

    protected $casts = [
        'principal' => 'boolean',
        'ativo' => 'boolean',
    ];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function pessoa(): BelongsTo
    {
        return $this->belongsTo(Pessoa::class, 'pessoa_uuid', 'uuid');
    }

    public function banco(): BelongsTo
    {
        return $this->belongsTo(Banco::class, 'banco_uuid', 'uuid');
    }
}
