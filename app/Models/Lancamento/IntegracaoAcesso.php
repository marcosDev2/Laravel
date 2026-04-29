<?php

namespace App\Models\Lancamento;

use App\Models\BaseModel;
use App\Models\Comercial\TabelaDeApoio\ProdutoServico;
use App\Models\Crm\Transportadora;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

class IntegracaoAcesso extends BaseModel
{
    use HasApiTokens;

    protected array $uppercaseIgnore = ['email', 'password', 'anexo', 'parametros'];

    protected $table = 'lancamento.integracao_acesso';

    protected $primaryKey = 'uuid';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'pessoa_uuid',
        'transportadora_uuid',
        'produto_uuid',
        'ativo',
        'parametros',
    ];

    protected $casts = [
        'ativo' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model): void {
            if (blank($model->uuid)) {
                $model->uuid = (string) Str::uuid();
            }
        });
    }

    public function transportadora(): BelongsTo
    {
        return $this->belongsTo(Transportadora::class, 'pessoa_uuid', 'pessoa_uuid');
    }

    public function produto(): BelongsTo
    {
        return $this->belongsTo(ProdutoServico::class, 'produto_uuid', 'uuid');
    }

    public function emitentes(): HasMany
    {
        return $this->hasMany(IntegracaoAcessoEmitente::class, 'integracao_acesso_uuid', 'uuid');
    }

    protected function parametros(): Attribute
    {
        return Attribute::make(
            get: fn (mixed $value): array => $this->normalizeParametros($value),
            set: fn (mixed $value): string => json_encode(
                $this->normalizeParametros($value),
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            ),
        );
    }

    protected function transportadoraUuid(): Attribute
    {
        return Attribute::make(
            get: fn (mixed $value, array $attributes): ?string => $attributes['pessoa_uuid'] ?? null,
            set: fn (mixed $value): array => ['pessoa_uuid' => $value],
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function normalizeParametros(mixed $value): array
    {
        while (is_string($value)) {
            $decoded = json_decode($value, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                return [];
            }

            $value = $decoded;
        }

        if (! is_array($value)) {
            return [];
        }

        return $this->normalizeArrayKeys($value);
    }

    /**
     * @param  array<mixed>  $value
     * @return array<string, mixed>
     */
    private function normalizeArrayKeys(array $value): array
    {
        $normalized = [];

        foreach ($value as $key => $item) {
            $normalizedKey = is_string($key) ? strtolower($key) : (string) $key;
            $normalized[$normalizedKey] = is_array($item)
                ? $this->normalizeArrayKeys($item)
                : $item;
        }

        return $normalized;
    }
}
