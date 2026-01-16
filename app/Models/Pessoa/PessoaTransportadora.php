<?php

namespace App\Models\Pessoa;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PessoaTransportadora extends BaseModel
{
    protected $table = 'pessoa.pessoa_transportadora';
    protected $primaryKey = 'pessoa_id';
    public $incrementing = false;
    protected $guarded = [];

    protected $casts = [
        'separar_fatura' => 'boolean',
        'enviar_protocolo' => 'boolean',
    ];

    public function pessoa(): BelongsTo
    {
        return $this->belongsTo(Pessoa::class, 'pessoa_id');
    }

    public function tms(): BelongsTo
    {
        return $this->belongsTo(Tms::class, 'tms_id');
    }
}
