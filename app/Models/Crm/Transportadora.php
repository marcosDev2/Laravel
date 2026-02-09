<?php

namespace App\Models\Crm;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transportadora extends BaseModel
{
    protected $table = 'crm.transportadora';
    protected $primaryKey = 'pessoa_uuid';
    protected $keyType = 'string';
    public $incrementing = false;
    protected $guarded = [];

    protected $casts = [
        'separar_fatura' => 'boolean',
        'enviar_protocolo' => 'boolean',
        'tipo_validacao_link' => 'boolean',
        'tipo_validacao_telefone' => 'boolean',
        'tipo_validacao_email' => 'boolean',
    ];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function pessoa(): BelongsTo
    {
        return $this->belongsTo(Pessoa::class, 'pessoa_uuid', 'uuid');
    }

    public function tms(): BelongsTo
    {
        return $this->belongsTo(Tms::class, 'tms_uuid', 'uuid');
    }
}
