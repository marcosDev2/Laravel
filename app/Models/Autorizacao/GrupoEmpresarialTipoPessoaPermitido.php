<?php

namespace App\Models\Autorizacao;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GrupoEmpresarialTipoPessoaPermitido extends BaseModel
{
    protected array $uppercaseIgnore = ['tipo', 'coluna_validacao'];

    protected $table = 'autorizacao.grupo_empresarial_tipo_pessoa_permitido';

    protected $primaryKey = 'uuid';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'uuid',
        'tipo',
        'descricao',
        'coluna_validacao',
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

    public function gruposEmpresariais(): HasMany
    {
        return $this->hasMany(GrupoEmpresarialGrupo::class, 'tipo_pessoa_permitido_uuid', 'uuid');
    }

    public static function findByUuid(string $uuid): ?self
    {
        return static::query()
            ->where('uuid', $uuid)
            ->first();
    }

    public static function findActiveByUuid(string $uuid): ?self
    {
        return static::query()
            ->where('uuid', $uuid)
            ->where('ativo', true)
            ->first();
    }

    public static function findAvailableByUuid(string $uuid, ?string $grupoUuid = null): ?self
    {
        if ($grupoUuid !== null) {
            $grupoTipoUuid = GrupoEmpresarialGrupo::query()
                ->where('uuid', $grupoUuid)
                ->value('tipo_pessoa_permitido_uuid');

            if ($grupoTipoUuid === $uuid) {
                return static::findByUuid($uuid);
            }
        }

        return static::findActiveByUuid($uuid);
    }

    /**
     * @return array<int, string>
     */
    public static function pessoaBooleanColumns(): array
    {
        return DB::table('information_schema.columns')
            ->where('table_schema', 'crm')
            ->where('table_name', 'pessoa')
            ->where('data_type', 'boolean')
            ->orderBy('ordinal_position')
            ->pluck('column_name')
            ->map(fn(mixed $column): string => (string) $column)
            ->values()
            ->all();
    }

    public static function isPessoaBooleanColumn(?string $columnName): bool
    {
        if ($columnName === null || $columnName === '') {
            return false;
        }

        return DB::table('information_schema.columns')
            ->where('table_schema', 'crm')
            ->where('table_name', 'pessoa')
            ->where('column_name', $columnName)
            ->where('data_type', 'boolean')
            ->exists();
    }
}
