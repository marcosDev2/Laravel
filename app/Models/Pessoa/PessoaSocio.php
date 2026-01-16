<?php

namespace App\Models\Pessoa;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PessoaSocio extends BaseModel
{
    protected $table = 'pessoa.pessoa_socio';
    protected $primaryKey = 'pessoa_id';
    public $incrementing = false;
    protected $guarded = [];

    protected $casts = [
        'cota' => 'decimal:4',
    ];

    public function pessoa(): BelongsTo
    {
        return $this->belongsTo(Pessoa::class, 'pessoa_id');
    }

    public function pessoaJuridica(): BelongsTo
    {
        return $this->belongsTo(Pessoa::class, 'pessoa_juridica_id');
    }

    public function qualificacaoSocio(): BelongsTo
    {
        return $this->belongsTo(QualificacaoSocio::class, 'qualificacao_socio_id');
    }
}
