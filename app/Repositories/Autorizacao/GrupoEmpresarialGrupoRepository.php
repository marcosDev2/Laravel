<?php

namespace App\Repositories\Autorizacao;

use App\Models\User;
use App\Models\Autorizacao\GrupoEmpresarialGrupo;
use App\Models\Autorizacao\GrupoEmpresarialTipoPessoaPermitido;
use App\Models\Crm\Pessoa;
use App\Services\Auth\UserEmpresarialScopeService;
use App\Services\Autorizacao\PermissaoGrupoAccessService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class GrupoEmpresarialGrupoRepository
{
    public function __construct(
        private readonly UserEmpresarialScopeService $scopeService,
        private readonly PermissaoGrupoAccessService $accessService,
    ) {}

    public function paginate(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        $nome = $filters['nome'] ?? null;

        $paginator = GrupoEmpresarialGrupo::query()
            ->with([
                'empresas.pessoa' => fn($query) => $query->select('uuid', 'nome', 'cpf_cnpj'),
                'tipoPessoaPermitido' => fn($query) => $query->select('uuid', 'tipo', 'descricao', 'coluna_validacao', 'ativo'),
            ])
            ->when($nome, fn($query) => $query->where('nome', 'ilike', "%{$nome}%"))
            ->orderBy('nome')
            ->paginate($perPage);

        $paginator->setCollection(
            $paginator->getCollection()->map(
                fn(GrupoEmpresarialGrupo $grupo) => $this->formatGrupoWithEmpresas($grupo)
            )
        );

        return $paginator;
    }

    public function findByIdOrFail(string $id): GrupoEmpresarialGrupo
    {
        return $this->makeBaseQuery()
            ->where('uuid', $id)
            ->first()
            ?? throw $this->makeGrupoNotFoundException($id);
    }


    public function findByIdWithEmpresas(string $id): array
    {
        $grupo = $this->makeBaseQuery()
            ->where('uuid', $id)
            ->first();

        if ($grupo === null) {
            throw $this->makeGrupoNotFoundException($id);
        }

        return $this->formatGrupoWithEmpresasDetail($grupo);
    }

    public function findByIdWithEmpresasForUser(string $id, ?User $user): array
    {
        if ($user instanceof User && ! $this->accessService->currentUserIsSuperAdmin()) {
            $allowedGrupoUuids = $this->scopeService->allowedGrupoEmpresarialUuids($user);

            if ($allowedGrupoUuids === [] || ! in_array($id, $allowedGrupoUuids, true)) {
                throw $this->makeGrupoNotFoundException($id);
            }
        }

        return $this->findByIdWithEmpresas($id);
    }

    public function listOptions(?User $user = null): array
    {
        $query = GrupoEmpresarialGrupo::query();
        $isSuperAdmin = $user instanceof User ? $this->accessService->currentUserIsSuperAdmin() : true;

        if ($user instanceof User && ! $isSuperAdmin) {
            $allowedGrupoUuids = $this->scopeService->allowedGrupoEmpresarialUuids($user);

            if ($allowedGrupoUuids === []) {
                return [];
            }

            $query->whereIn('uuid', $allowedGrupoUuids);
        }

        return $query
            ->with([
                'tipoPessoaPermitido:uuid,tipo',
            ])
            ->orderBy('nome')
            ->get(['uuid', 'nome', 'tipo_pessoa_permitido_uuid'])
            ->map(fn(GrupoEmpresarialGrupo $grupo) => [
                'label' => $grupo->nome,
                'value' => $grupo->uuid,
                'tipo_pessoa_permitido_uuid' => $grupo->tipo_pessoa_permitido_uuid,
                'tipo_pessoa_permitido_tipo' => $grupo->tipoPessoaPermitido?->tipo,
            ])
            ->values()
            ->all();
    }

    public function listTipoPessoaPermitidoOptions(): array
    {
        return GrupoEmpresarialTipoPessoaPermitido::query()
            ->where('ativo', true)
            ->orderBy('tipo')
            ->get(['uuid', 'tipo', 'descricao', 'coluna_validacao'])
            ->map(fn(GrupoEmpresarialTipoPessoaPermitido $tipo) => [
                'value' => $tipo->uuid,
                'label' => $tipo->descricao ?: $tipo->tipo,
                'uuid' => $tipo->uuid,
                'tipo' => $tipo->tipo,
                'descricao' => $tipo->descricao,
                'coluna_validacao' => $tipo->coluna_validacao,
            ])
            ->values()
            ->all();
    }

    public function listEmpresaOptionsByTipo(
        string $tipoPessoaPermitidoUuid,
        ?string $q = null,
        ?string $grupoUuid = null,
    ): array {
        $tipo = GrupoEmpresarialTipoPessoaPermitido::findAvailableByUuid($tipoPessoaPermitidoUuid, $grupoUuid);

        if ($tipo === null || !GrupoEmpresarialTipoPessoaPermitido::isPessoaBooleanColumn($tipo->coluna_validacao)) {
            return [];
        }

        return Pessoa::query()
            ->select('uuid', 'nome', 'cpf_cnpj')
            ->where('ativo', true)
            ->where('pf_pj', 'PJ')
            ->where($tipo->coluna_validacao, true)
            ->when(
                $this->requiresActiveEmpresa($tipo->tipo),
                fn ($query) => $query->whereHas('pessoaEmpresa', fn ($empresaQuery) => $empresaQuery->where('ativo', true))
            )
            ->when($q, function ($query) use ($q) {
                $query->where(function ($subQuery) use ($q) {
                    $subQuery->where('nome', 'ilike', "%{$q}%")
                        ->orWhere('cpf_cnpj', 'ilike', "%{$q}%");
                });
            })
            ->orderBy('nome')
            ->get()
            ->map(fn(Pessoa $pessoa) => [
                'value' => $pessoa->uuid,
                'label' => $pessoa->cpf_cnpj
                    ? "{$pessoa->nome} - {$pessoa->cpf_cnpj}"
                    : $pessoa->nome,
                'uuid' => $pessoa->uuid,
                'nome' => $pessoa->nome,
                'cpf_cnpj' => $pessoa->cpf_cnpj,
            ])
            ->values()
            ->all();
    }

    private function requiresActiveEmpresa(string $tipoPessoa): bool
    {
        return in_array(mb_strtolower($tipoPessoa), ['empresa', 'posto'], true);
    }

    private function formatGrupoWithEmpresas(GrupoEmpresarialGrupo $grupo): array
    {
        return [
            'uuid' => $grupo->uuid,
            'nome' => $grupo->nome,
            'tipo_pessoa_permitido_uuid' => $grupo->tipo_pessoa_permitido_uuid,
            'tipo_pessoa_permitido' => $grupo->tipoPessoaPermitido ? [
                'uuid' => $grupo->tipoPessoaPermitido->uuid,
                'tipo' => $grupo->tipoPessoaPermitido->tipo,
                'descricao' => $grupo->tipoPessoaPermitido->descricao,
                'coluna_validacao' => $grupo->tipoPessoaPermitido->coluna_validacao,
                'ativo' => (bool) $grupo->tipoPessoaPermitido->ativo,
            ] : null,
            'created_at' => $grupo->created_at,
            'updated_at' => $grupo->updated_at,
            'deleted_at' => $grupo->deleted_at,
            'empresas' => $grupo->empresas
                ->map(fn($empresa) => [
                    'uuid' => $empresa->pessoa?->uuid ?? $empresa->pessoa_uuid,
                    'nome' => $empresa->pessoa?->nome,
                    'cpf_cnpj' => $empresa->pessoa?->cpf_cnpj,
                ])
                ->values()
                ->all(),
        ];
    }

    private function formatGrupoWithEmpresasDetail(GrupoEmpresarialGrupo $grupo): array
    {
        return [
            'uuid' => $grupo->uuid,
            'nome' => $grupo->nome,
            'tipo_pessoa_permitido_uuid' => $grupo->tipo_pessoa_permitido_uuid,
            'empresas' => $grupo->empresas
                ->map(fn($empresa) => [
                    'uuid' => $empresa->pessoa?->uuid ?? $empresa->pessoa_uuid,
                    'nome' => $empresa->pessoa?->nome,
                    'cpf_cnpj' => $empresa->pessoa?->cpf_cnpj,
                ])
                ->values()
                ->all(),
        ];
    }

    private function makeBaseQuery()
    {
        return GrupoEmpresarialGrupo::query()
            ->with([
                'empresas.pessoa' => fn($query) => $query->select('uuid', 'nome', 'cpf_cnpj'),
                'tipoPessoaPermitido' => fn($query) => $query->select('uuid', 'tipo', 'descricao', 'coluna_validacao', 'ativo'),
            ]);
    }

    private function makeGrupoNotFoundException(string $id): NotFoundHttpException
    {
        if (GrupoEmpresarialTipoPessoaPermitido::query()->where('uuid', $id)->exists()) {
            return new NotFoundHttpException(
                'O UUID informado pertence a um tipo de pessoa permitido. Esta rota espera o UUID do grupo empresarial.'
            );
        }

        return new NotFoundHttpException('Grupo empresarial não encontrado.');
    }
}
