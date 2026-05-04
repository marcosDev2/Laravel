<?php

namespace App\Models\Crm;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class PessoaPix extends BaseModel
{
    use SoftDeletes, HasFactory;

    protected $table = 'crm.pessoa_pix';

    protected $guarded = [];

    protected array $uppercaseIgnore = [
        'email',
        'password',
        'anexo',
        'tipo_chave',
        'chave',
        'observacao',
    ];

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
}
