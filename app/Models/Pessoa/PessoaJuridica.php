<?php

namespace App\Models\Pessoa;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PessoaJuridica extends BaseModel
{
    protected $table = 'pessoa.pessoa_juridica';
    protected $primaryKey = 'pessoa_id';
    public $incrementing = false;
    protected $guarded = [];

    protected $casts = [
        'data_fundacao' => 'date',
    ];

    public function pessoa(): BelongsTo
    {
        return $this->belongsTo(Pessoa::class, 'pessoa_id');
    }

    public function socios(): HasMany
    {
        return $this->hasMany(PessoaSocio::class, 'pessoa_juridica_id', 'pessoa_id');
    }
}
