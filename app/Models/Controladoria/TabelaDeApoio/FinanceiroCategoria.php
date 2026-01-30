<?php

namespace App\Models\Controladoria\TabelaDeApoio;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Controladoria\Financeiro\GestaoFinaceira\FinanceiroFatura;
use Illuminate\Support\Str;

class FinanceiroCategoria extends BaseModel
{
    use HasFactory;
    protected $table = 'controladoria.financeiro_categoria';

    protected $primaryKey = 'uuid';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'tipo',
        'descricao',
    ];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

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
        return $this->hasMany(FinanceiroFatura::class, 'categoria_financeira_uuid', 'uuid');
    }
}
