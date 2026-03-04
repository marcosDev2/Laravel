#!/usr/bin/env bash
set -euo pipefail

usage() {
  cat <<'EOF'
Uso:
  scripts/generate_crm_module.sh NomeModulo rota-plural [opcoes]

Exemplos:
  scripts/generate_crm_module.sh Bandeira bandeiras
  scripts/generate_crm_module.sh GrupoEmpresarial grupo-empresariais --table=grupo_empresarial

Opcoes:
  --table=nome_tabela      Nome da tabela sem schema (padrao: snake_case do modulo)
  --schema=nome_schema     Schema da tabela (padrao: crm)
  --force                  Sobrescreve arquivos existentes
  --dry-run                Mostra os arquivos que seriam gerados sem escrever
  -h, --help               Exibe esta ajuda

Observacao:
  Nas relacoes do CRM, o vinculo deve usar pessoa_uuid.
EOF
}

if [[ ${1:-} == "-h" || ${1:-} == "--help" ]]; then
  usage
  exit 0
fi

if [[ $# -lt 2 ]]; then
  usage
  exit 1
fi

module="$1"
route_plural="$2"
shift 2

table=""
schema="crm"
force="false"
dry_run="false"

for arg in "$@"; do
  case "$arg" in
    --table=*)
      table="${arg#*=}"
      ;;
    --schema=*)
      schema="${arg#*=}"
      ;;
    --force)
      force="true"
      ;;
    --dry-run)
      dry_run="true"
      ;;
    -h|--help)
      usage
      exit 0
      ;;
    *)
      echo "Opcao invalida: $arg" >&2
      usage
      exit 1
      ;;
  esac
done

if [[ ! "$module" =~ ^[A-Z][A-Za-z0-9]*$ ]]; then
  echo "Erro: NomeModulo deve estar em StudlyCase (ex.: Bandeira, GrupoEmpresarial)." >&2
  exit 1
fi

studly_to_snake() {
  local input="$1"
  echo "$input" | sed -E 's/([a-z0-9])([A-Z])/\1_\2/g' | tr '[:upper:]' '[:lower:]'
}

snake_name="$(studly_to_snake "$module")"

if [[ -z "$table" ]]; then
  table="$snake_name"
fi

singular_label="${snake_name//_/ }"
plural_label="$route_plural"

model_file="app/Models/Crm/${module}.php"
repository_file="app/Repositories/Crm/${module}Repository.php"
validator_file="app/Services/Crm/${module}/${module}Validator.php"
create_action_file="app/Actions/Crm/${module}/Create${module}Action.php"
update_action_file="app/Actions/Crm/${module}/Update${module}Action.php"
controller_file="app/Http/Controllers/Crm/${module}Controller.php"
store_request_file="app/Http/Requests/Crm/${module}/Store${module}Request.php"
update_request_file="app/Http/Requests/Crm/${module}/Update${module}Request.php"
feature_test_file="tests/Feature/${module}CrudTest.php"

created_files=()

ensure_dir() {
  local dir="$1"
  if [[ "$dry_run" == "true" ]]; then
    return 0
  fi
  mkdir -p "$dir"
}

write_file() {
  local path="$1"
  local content="$2"

  if [[ -f "$path" && "$force" != "true" ]]; then
    echo "Pulando (ja existe): $path"
    return 0
  fi

  if [[ "$dry_run" == "true" ]]; then
    echo "[dry-run] geraria: $path"
    created_files+=("$path")
    return 0
  fi

  ensure_dir "$(dirname "$path")"
  printf "%s" "$content" > "$path"
  echo "Gerado: $path"
  created_files+=("$path")
}

model_content="<?php

namespace App\\Models\\Crm;

use App\\Models\\BaseModel;
use Illuminate\\Database\\Eloquent\\Factories\\HasFactory;
use Illuminate\\Database\\Eloquent\\SoftDeletes;

class ${module} extends BaseModel
{
    use SoftDeletes;
    use HasFactory;

    protected \$table = '${schema}.${table}';

    protected \$guarded = [];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }
}
"

repository_content="<?php

namespace App\\Repositories\\Crm;

use App\\Models\\Crm\${module};
use Illuminate\\Contracts\\Pagination\\LengthAwarePaginator;
use Illuminate\\Support\\Collection;

class ${module}Repository
{
    public function paginate(?string \$q, int \$perPage = 15): LengthAwarePaginator
    {
        return ${module}::query()
            ->when(\$q, fn(\$query) => \$query->where('nome', 'ilike', \"%{\$q}%\"))
            ->orderBy('nome')
            ->paginate(\$perPage);
    }

    public function ativos(): Collection
    {
        return ${module}::query()
            ->where('ativo', true)
            ->orderBy('nome')
            ->get(['uuid', 'nome']);
    }

    public function findByUuidOrFail(string \$uuid): ${module}
    {
        return ${module}::query()->where('uuid', \$uuid)->firstOrFail();
    }

    public function existsByNome(string \$nome, ?int \$ignoreId = null): bool
    {
        return ${module}::query()
            ->whereRaw('lower(nome) = lower(?)', [\$nome])
            ->when(\$ignoreId, fn(\$query) => \$query->where('id', '!=', \$ignoreId))
            ->exists();
    }
}
"

validator_content="<?php

namespace App\\Services\\Crm\${module};

use App\\Repositories\\Crm\${module}Repository;
use DomainException;

class ${module}Validator
{
    public function __construct(private ${module}Repository \$repository)
    {
    }

    public function validarNomeUnico(string \$nome, ?int \$ignoreId = null): void
    {
        if (\$this->repository->existsByNome(\$nome, \$ignoreId)) {
            throw new DomainException('Ja existe um(a) ${singular_label} com esse nome.');
        }
    }
}
"

create_action_content="<?php

namespace App\\Actions\\Crm\${module};

use App\\Models\\Crm\${module};
use App\\Services\\Crm\${module}\${module}Validator;
use Illuminate\\Support\\Str;

class Create${module}Action
{
    public function __construct(private ${module}Validator \$validator)
    {
    }

    public function execute(array \$data): ${module}
    {
        \$this->validator->validarNomeUnico(\$data['nome']);

        return ${module}::query()->create([
            'uuid' => (string) Str::uuid(),
            'nome' => \$data['nome'],
            'ativo' => \$data['ativo'] ?? true,
        ]);
    }
}
"

update_action_content="<?php

namespace App\\Actions\\Crm\${module};

use App\\Models\\Crm\${module};
use App\\Repositories\\Crm\${module}Repository;
use App\\Services\\Crm\${module}\${module}Validator;

class Update${module}Action
{
    public function __construct(
        private ${module}Repository \$repository,
        private ${module}Validator \$validator
    ) {
    }

    public function execute(string \$uuid, array \$data): ${module}
    {
        \$registro = \$this->repository->findByUuidOrFail(\$uuid);

        \$this->validator->validarNomeUnico(\$data['nome'], \$registro->id);

        \$registro->update([
            'nome' => \$data['nome'],
            'ativo' => \$data['ativo'],
        ]);

        return \$registro->fresh();
    }
}
"

controller_content="<?php

namespace App\\Http\\Controllers\\Crm;

use App\\Actions\\Crm\${module}\\Create${module}Action;
use App\\Actions\\Crm\${module}\\Update${module}Action;
use App\\Http\\Controllers\\Controller;
use App\\Http\\Requests\\Crm\${module}\\Store${module}Request;
use App\\Http\\Requests\\Crm\${module}\\Update${module}Request;
use App\\Http\\Responses\\DataResponse;
use App\\Http\\Responses\\PaginatedResponse;
use App\\Repositories\\Crm\${module}Repository;
use DomainException;
use Illuminate\\Http\\JsonResponse;
use Symfony\\Component\\HttpFoundation\\Response;

class ${module}Controller extends Controller
{
    public function __construct(
        private readonly ${module}Repository \$repository,
        private readonly Create${module}Action \$createAction,
        private readonly Update${module}Action \$updateAction
    ) {
    }

    public function index(): JsonResponse
    {
        \$q = request()->query('q');
        \$perPage = (int) request()->query('per_page', 15);

        return PaginatedResponse::make(\$this->repository->paginate(\$q, \$perPage));
    }

    public function ativos(): JsonResponse
    {
        return response()->json(\$this->repository->ativos());
    }

    public function show(string \$uuid): JsonResponse
    {
        return DataResponse::make(\$this->repository->findByUuidOrFail(\$uuid));
    }

    public function store(Store${module}Request \$request): JsonResponse
    {
        try {
            \$registro = \$this->createAction->execute(\$request->validated());

            return response()->json(\$registro, Response::HTTP_CREATED);
        } catch (DomainException \$exception) {
            return response()->json(['message' => \$exception->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function update(string \$uuid, Update${module}Request \$request): JsonResponse
    {
        try {
            \$registro = \$this->updateAction->execute(\$uuid, \$request->validated());

            return response()->json(\$registro);
        } catch (DomainException \$exception) {
            return response()->json(['message' => \$exception->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function destroy(string \$uuid): JsonResponse
    {
        \$registro = \$this->repository->findByUuidOrFail(\$uuid);
        \$registro->delete();

        return response()->json(null, Response::HTTP_NO_CONTENT);
    }
}
"

store_request_content="<?php

namespace App\\Http\\Requests\\Crm\${module};

use Illuminate\\Foundation\\Http\\FormRequest;

class Store${module}Request extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'max:100', 'unique:${table},nome'],
            'ativo' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'nome.required' => 'O nome e obrigatorio.',
            'nome.max' => 'O nome deve ter no maximo 100 caracteres.',
            'nome.unique' => 'Ja existe um registro com esse nome.',
            'ativo.required' => 'O campo ativo e obrigatorio.',
            'ativo.boolean' => 'O campo ativo deve ser verdadeiro ou falso.',
        ];
    }

    protected function prepareForValidation(): void
    {
        \$this->merge([
            'nome' => trim((string) \$this->input('nome', '')),
        ]);
    }
}
"

update_request_content="<?php

namespace App\\Http\\Requests\\Crm\${module};

use Illuminate\\Foundation\\Http\\FormRequest;
use Illuminate\\Validation\\Rule;

class Update${module}Request extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        \$uuid = (string) \$this->route('uuid');

        return [
            '${snake_name}' => ['required', 'uuid'],
            'nome' => ['required', 'string', 'max:100', Rule::unique('${table}', 'nome')->ignore(\$uuid, 'uuid')],
            'ativo' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            '${snake_name}.required' => 'O identificador e obrigatorio.',
            '${snake_name}.uuid' => 'O identificador deve ser um UUID valido.',
            'nome.required' => 'O nome e obrigatorio.',
            'nome.max' => 'O nome deve ter no maximo 100 caracteres.',
            'nome.unique' => 'Ja existe um registro com esse nome.',
            'ativo.required' => 'O campo ativo e obrigatorio.',
            'ativo.boolean' => 'O campo ativo deve ser verdadeiro ou falso.',
        ];
    }

    protected function prepareForValidation(): void
    {
        \$this->merge([
            'nome' => trim((string) \$this->input('nome', '')),
        ]);
    }

    public function validationData(): array
    {
        return array_merge(\$this->all(), [
            '${snake_name}' => \$this->route('uuid'),
        ]);
    }
}
"

feature_test_content="<?php

namespace Tests\\Feature;

use Illuminate\\Foundation\\Testing\\RefreshDatabase;
use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Support\\Str;
use Tests\\TestCase;

class ${module}CrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_returns_paginated_list(): void
    {
        \$now = now();

        DB::table('${schema}.${table}')->insert([
            ['uuid' => Str::uuid(), 'nome' => 'A1', 'ativo' => true, 'created_at' => \$now, 'updated_at' => \$now],
            ['uuid' => Str::uuid(), 'nome' => 'A2', 'ativo' => true, 'created_at' => \$now, 'updated_at' => \$now],
        ]);

        \$response = \$this->getJson('/api/crm/${route_plural}');

        \$response->assertStatus(200)->assertJsonStructure(['data', 'links', 'meta']);
    }

    public function test_show_returns_record(): void
    {
        \$uuid = (string) Str::uuid();
        \$now = now();

        DB::table('${schema}.${table}')->insert([
            'uuid' => \$uuid,
            'nome' => 'Registro X',
            'ativo' => true,
            'created_at' => \$now,
            'updated_at' => \$now,
        ]);

        \$response = \$this->getJson("/api/crm/${route_plural}/{\$uuid}");

        \$response->assertStatus(200)->assertJsonFragment(['nome' => 'Registro X']);
    }

    public function test_store_creates_record(): void
    {
        \$response = \$this->postJson('/api/crm/${route_plural}', [
            'nome' => 'Novo Registro',
            'ativo' => true,
        ]);

        \$response->assertStatus(201);

        \$this->assertDatabaseHas('${schema}.${table}', ['nome' => 'Novo Registro']);
    }

    public function test_update_updates_record(): void
    {
        \$uuid = (string) Str::uuid();
        \$now = now();

        DB::table('${schema}.${table}')->insert([
            'uuid' => \$uuid,
            'nome' => 'Antigo',
            'ativo' => true,
            'created_at' => \$now,
            'updated_at' => \$now,
        ]);

        \$response = \$this->putJson("/api/crm/${route_plural}/{\$uuid}", [
            'nome' => 'Atualizado',
            'ativo' => false,
        ]);

        \$response->assertStatus(200);

        \$this->assertDatabaseHas('${schema}.${table}', ['uuid' => \$uuid, 'nome' => 'Atualizado']);
    }

    public function test_destroy_soft_deletes_record(): void
    {
        \$uuid = (string) Str::uuid();
        \$now = now();

        DB::table('${schema}.${table}')->insert([
            'uuid' => \$uuid,
            'nome' => 'Remover',
            'ativo' => true,
            'created_at' => \$now,
            'updated_at' => \$now,
        ]);

        \$response = \$this->deleteJson("/api/crm/${route_plural}/{\$uuid}");

        \$response->assertStatus(204);

        \$this->assertSoftDeleted('${schema}.${table}', ['uuid' => \$uuid]);
    }
}
"

write_file "$model_file" "$model_content"
write_file "$repository_file" "$repository_content"
write_file "$validator_file" "$validator_content"
write_file "$create_action_file" "$create_action_content"
write_file "$update_action_file" "$update_action_content"
write_file "$controller_file" "$controller_content"
write_file "$store_request_file" "$store_request_content"
write_file "$update_request_file" "$update_request_content"
write_file "$feature_test_file" "$feature_test_content"

cat <<EOF

Rotas sugeridas para routes/api/api_crm.php:

use App\\Http\\Controllers\\Crm\\${module}Controller;

// ${module}
Route::get('${route_plural}', [${module}Controller::class, 'index']);
Route::get('${route_plural}/ativos', [${module}Controller::class, 'ativos']);
Route::post('${route_plural}', [${module}Controller::class, 'store']);
Route::get('${route_plural}/{uuid}', [${module}Controller::class, 'show']);
Route::put('${route_plural}/{uuid}', [${module}Controller::class, 'update']);
Route::delete('${route_plural}/{uuid}', [${module}Controller::class, 'destroy']);

Resumo:
- Modulo: ${module}
- Tabela: ${schema}.${table}
- Rota base: /api/crm/${route_plural}
- Arquivos processados: ${#created_files[@]}
EOF
