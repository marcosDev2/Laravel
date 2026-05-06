<?php

namespace App\Models\Lancamento;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Lancamento extends BaseModel
{
    protected $table = 'lancamento.lancamento';

    protected $primaryKey = 'uuid';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'numero_unico',
        'numero_doc',
        'produto_uuid',
    ];

    protected $casts = [
        'numero_unico' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model) {
            if (empty($model->uuid)) {
                $model->uuid = Str::uuid()->toString();
            }
        });
    }

    public function anexos(): HasMany
    {
        return $this->hasMany(LancamentoAnexo::class, 'parcelamento_serial', 'numero_doc')
            ->orderBy('created_at');
    }
}
