<?php

namespace App\Models\Shared;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\SoftDeletes;

class CampoPadrao extends BaseModel
{
    use SoftDeletes;

    protected array $uppercaseIgnore = [
        'email',
        'password',
        'dados_json_controladoria',
        'dados_json_crm',
    ];

    protected $table = 'public.campos_padroes';

    protected $primaryKey = 'uuid';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'dados_json_controladoria',
        'dados_json_crm',
    ];

    protected $casts = [
        'dados_json_controladoria' => 'array',
        'dados_json_crm' => 'array',
    ];

    protected function dadosJsonControladoria(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $this->normalizeJsonValue($value),
        );
    }

    protected function dadosJsonCrm(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $this->normalizeJsonValue($value),
        );
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    private function normalizeJsonValue(mixed $value): mixed
    {
        if (!is_string($value)) {
            return $value;
        }

        $decoded = json_decode($value, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            return $value;
        }

        // Handles legacy rows where jsonb stored a JSON string instead of object/array.
        if (is_string($decoded)) {
            $decodedTwice = json_decode($decoded, true);

            if (json_last_error() === JSON_ERROR_NONE) {
                return $decodedTwice;
            }
        }

        return $decoded;
    }
}
