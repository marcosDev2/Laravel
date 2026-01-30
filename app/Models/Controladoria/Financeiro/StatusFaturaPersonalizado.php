<?php

namespace App\Models\Controladoria\Financeiro;

use App\Models\BaseModel;
use App\Models\Controladoria\Financeiro\GestaoFinaceira\FinanceiroFatura;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class StatusFaturaPersonalizado extends BaseModel
{
    protected $table = 'controladoria.status_fatura_personalizado';

    protected $primaryKey = 'uuid';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'descricao',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model) {
            if (empty($model->uuid)) {
                $model->uuid = Str::uuid()->toString();
            }
        });
    }

    public function faturas(): HasMany
    {
        return $this->hasMany(FinanceiroFatura::class, 'status_fatura_personalizado_uuid', 'uuid');
    }
}
