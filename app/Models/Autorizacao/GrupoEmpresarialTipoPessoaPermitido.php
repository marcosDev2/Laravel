<?php

namespace App\Models\Autorizacao;

use App\Models\BaseModel;
use Illuminate\Support\Str;

class GrupoEmpresarialTipoPessoaPermitido extends BaseModel
{
    protected array $uppercaseIgnore = ['tipo'];

    public const TIPOS_SUPORTADOS = [
        'transportadora',
        'posto',
        'empresa',
    ];

    protected $table = 'autorizacao.grupo_empresarial_tipo_pessoa_permitido';

    protected $primaryKey = 'uuid';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'uuid',
        'tipo',
        'descricao',
        'ativo',
    ];

    protected $casts = [
        'ativo' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model): void {
            if (empty($model->uuid)) {
                $model->uuid = (string) Str::uuid();
            }
        });
    }

    public static function tiposAtivos(): array
    {
        return static::query()
            ->where('ativo', true)
            ->pluck('tipo')
            ->map(fn(mixed $tipo): string => mb_strtolower((string) $tipo))
            ->filter(fn(string $tipo): bool => in_array($tipo, self::TIPOS_SUPORTADOS, true))
            ->unique()
            ->values()
            ->all();
    }

    public static function findAtivoByUuid(string $uuid): ?self
    {
        $tipo = static::query()
            ->where('uuid', $uuid)
            ->where('ativo', true)
            ->first();

        if ($tipo === null || !in_array(mb_strtolower($tipo->tipo), self::TIPOS_SUPORTADOS, true)) {
            return null;
        }

        return $tipo;
    }
}
