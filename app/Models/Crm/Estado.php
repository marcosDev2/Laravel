<?php

namespace App\Models\Crm;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Estado extends BaseModel
{
    use HasFactory, SoftDeletes;

    protected $table = 'public.estados';
    protected $guarded = [];

    protected $casts = [
        'ativo' => 'boolean',
    ];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    protected static function booted()
    {
        static::creating(function ($model) {
            if (empty($model->uuid)) {
                $model->uuid = (string) Str::uuid();
            }
        });
    }

    public function cidades(): HasMany
    {
        return $this->hasMany(Cidade::class, 'estado_id');
    }
}
