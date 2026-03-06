<?php

namespace App\Models\Faturamento\Conferencia;

use App\Models\BaseModel;
use App\Models\User;
use Illuminate\Support\Str;

class ConferenciaAnotacao extends BaseModel
{
    protected $table = 'conferencia_anotacoes';

    protected $primaryKey = 'uuid';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'lancamento_item_uuid',
        'data',
        'usuario_anotacao',
        'anotacao',
    ];

    protected $casts = [
        'data' => 'datetime',
    ];

    protected array $uppercaseIgnore = ['email', 'password', 'anexo', 'anotacao', 'usuario_anotacao'];

    protected static function booted(): void
    {
        static::creating(function (self $model) {
            if (empty($model->uuid)) {
                $model->uuid = Str::uuid()->toString();
            }
        });
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'usuario_anotacao', 'uuid');
    }
}
