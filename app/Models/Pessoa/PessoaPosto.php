<?php

namespace App\Models\Pessoa;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PessoaPosto extends Model
{
    protected $table = 'pessoa.pessoa_posto';
    protected $primaryKey = 'pessoa_id';
    public $incrementing = false;
    protected $guarded = [];

    public function pessoa(): BelongsTo
    {
        return $this->belongsTo(Pessoa::class, 'pessoa_id');
    }

    public function rede(): BelongsTo
    {
        return $this->belongsTo(Rede::class, 'rede_id');
    }

    public function bandeira(): BelongsTo
    {
        return $this->belongsTo(Bandeira::class, 'bandeira_id');
    }
}
