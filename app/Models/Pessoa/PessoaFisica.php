<?php

namespace App\Models\Pessoa;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PessoaFisica extends Model
{
    protected $table = 'pessoa.pessoa_fisica';
    protected $primaryKey = 'pessoa_id';
    public $incrementing = false;
    protected $guarded = [];

    protected $casts = [
        'data_emissao' => 'date',
        'data_nascimento' => 'date',
    ];

    public function pessoa(): BelongsTo
    {
        return $this->belongsTo(Pessoa::class, 'pessoa_id');
    }
}
