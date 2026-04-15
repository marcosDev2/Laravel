<?php

namespace App\Repositories\Auth;

use App\Models\Autorizacao\GrupoEmpresarialGrupo;
use App\Models\Autorizacao\PermissaoGrupo;
use App\Models\Autorizacao\PessoaJuridicaNegada;
use App\Models\User;
use App\Services\Auth\UserEmpresarialScopeService;
use App\Services\Autorizacao\PermissaoGrupoAccessService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;

class UserRepository
{
    public function __construct(
        private readonly UserEmpresarialScopeService $scopeService,
        private readonly PermissaoGrupoAccessService $permissaoGrupoAccessService,
    ) {}

    public function paginate(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        $actor = $this->currentActor();
        $actorNivelMaximo = $this->currentActorNivelMaximo();

        if ($actor instanceof User && $actorNivelMaximo < 3) {
            return $this->paginateForEmpresarialScope($actor, $actorNivelMaximo, $perPage, $filters);
        }

        return $this->paginateForGlobalScope($actorNivelMaximo, $perPage, $filters);
    }

    public function paginateForEmpresarialScope(User $actor, int $actorNivelMaximo = 0, int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        if ($actorNivelMaximo >= 3) {
            return $this->paginateForGlobalScope($actorNivelMaximo, $perPage, $filters);
        }

        return $this->applyHierarchyScope(
            $this->scopeService->scopeUsersQuery($this->basePayloadQuery(), $actor),
            $actorNivelMaximo
        )
            ->when($filters['cpf'] ?? null, fn($query, $cpf) => $query->where('cpf', preg_replace('/\D/', '', $cpf)))
            ->when($filters['email'] ?? null, fn($query, $email) => $query->whereRaw('lower(email) = lower(?)', [$email]))
            ->when(!is_null($filters['ativo'] ?? null), fn($query) => $query->where('ativo', (bool) ($filters['ativo'] ?? null)))
            ->when($filters['nome'] ?? null, fn($query, $nome) => $query->where('nome', 'ilike', "%{$nome}%"))
            ->orderBy('nome')
            ->paginate($perPage)
            ->through(function (User $user) use ($actor) {
                $user = $this->filterUserForEmpresarialScope($actor, $user);

                return $this->formatPaginatedPayload($user);
            });
    }

    public function findByIdOrFail(string $id): User
    {
        $actor = $this->currentActor();
        $actorNivelMaximo = $this->currentActorNivelMaximo();

        if ($actor instanceof User && $actorNivelMaximo < 3) {
            return $this->findByIdOrFailForEmpresarialScope($actor, $actorNivelMaximo, $id);
        }

        return User::where('uuid', $id)->firstOrFail();
    }

    public function findByIdOrFailForEmpresarialScope(User $actor, int $actorNivelMaximo, string $id): User
    {
        if ($actorNivelMaximo >= 3) {
            return User::where('uuid', $id)->firstOrFail();
        }

        return $this->applyHierarchyScope(
            $this->scopeService->scopeUsersQuery(User::query(), $actor),
            $actorNivelMaximo
        )
            ->where('uuid', $id)
            ->firstOrFail();
    }

    public function findShowPayloadByIdOrFail(string $id): array
    {
        $actor = $this->currentActor();
        $actorNivelMaximo = $this->currentActorNivelMaximo();

        if ($actor instanceof User && $actorNivelMaximo < 3) {
            return $this->findShowPayloadByIdOrFailForEmpresarialScope($actor, $actorNivelMaximo, $id);
        }

        $user = $this->basePayloadQuery()
            ->where('uuid', $id)
            ->firstOrFail();

        return $this->formatShowPayload($user);
    }

    public function findShowPayloadByIdOrFailForEmpresarialScope(User $actor, int $actorNivelMaximo, string $id): array
    {
        if ($actorNivelMaximo >= 3) {
            $user = $this->basePayloadQuery()
                ->where('uuid', $id)
                ->firstOrFail();

            return $this->formatShowPayload($user);
        }

        $user = $this->applyHierarchyScope(
            $this->scopeService->scopeUsersQuery($this->basePayloadQuery(), $actor),
            $actorNivelMaximo
        )
            ->where('uuid', $id)
            ->firstOrFail();

        $user = $this->filterUserForEmpresarialScope($actor, $user);

        return $this->formatShowPayload($user);
    }

    public function makeMutationPayload(User $user): array
    {
        $this->loadPayloadRelations($user);

        return $this->formatMutationPayload($user);
    }

    public function makeEmpresarialPayload(User $user): array
    {
        $this->loadPayloadRelations($user);

        return [
            'usuario_empresarial_grupo' => $this->usuarioEmpresarialGrupoUuids($user),
            'usuario_empresarial_grupo_resumo' => $this->usuarioEmpresarialGrupoResumo($user),
            'pessoas_juridicas_negadas' => $this->pessoasJuridicasNegadasUuids($user),
            'pessoas_juridicas_negadas_resumo' => $this->pessoasJuridicasNegadasResumo($user),
        ];
    }

    public function makeEmpresarialPayloadForScope(User $actor, User $user): array
    {
        if ($this->currentActorNivelMaximo() >= 3) {
            $this->loadPayloadRelations($user);
            return [
                'usuario_empresarial_grupo' => $this->usuarioEmpresarialGrupoUuids($user),
                'usuario_empresarial_grupo_resumo' => $this->usuarioEmpresarialGrupoResumo($user),
                'pessoas_juridicas_negadas' => $this->pessoasJuridicasNegadasUuids($user),
                'pessoas_juridicas_negadas_resumo' => $this->pessoasJuridicasNegadasResumo($user),
            ];
        }

        return $this->makeEmpresarialPayload($this->filterUserForEmpresarialScope($actor, $user));
    }

    public function makeMutationPayloadForEmpresarialScope(User $actor, User $user): array
    {
        if ($this->currentActorNivelMaximo() >= 3) {
            $this->loadPayloadRelations($user);

            return $this->formatMutationPayload($user);
        }

        $user = $this->filterUserForEmpresarialScope($actor, $user);

        return $this->formatMutationPayload($user);
    }

    private function paginateForGlobalScope(int $actorNivelMaximo = 0, int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        return $this->applyHierarchyScope(
            $this->basePayloadQuery(),
            $actorNivelMaximo
        )
            ->when($filters['cpf'] ?? null, fn($query, $cpf) => $query->where('cpf', preg_replace('/\D/', '', $cpf)))
            ->when($filters['email'] ?? null, fn($query, $email) => $query->whereRaw('lower(email) = lower(?)', [$email]))
            ->when(!is_null($filters['ativo'] ?? null), fn($query) => $query->where('ativo', (bool) ($filters['ativo'] ?? null)))
            ->when($filters['nome'] ?? null, fn($query, $nome) => $query->where('nome', 'ilike', "%{$nome}%"))
            ->orderBy('nome')
            ->paginate($perPage)
            ->through(fn (User $user) => $this->formatPaginatedPayload($user));
    }

    private function formatDate(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof Carbon) {
            return $value->format('d/m/Y');
        }

        try {
            return Carbon::parse((string) $value)->format('d/m/Y');
        } catch (\Throwable) {
            return null;
        }
    }

    private function loadPayloadRelations(User $user): void
    {
        $user->loadMissing([
            'gruposEmpresariais:uuid,nome,tipo_pessoa_permitido_uuid',
            'gruposEmpresariais.tipoPessoaPermitido:uuid,tipo,descricao,coluna_validacao,ativo',
            'gruposEmpresariais.empresas:uuid,pessoa_uuid,grupo_empresarial_uuid',
            'gruposEmpresariais.empresas.pessoa:uuid,nome,cpf_cnpj',
            'gruposPermissao:uuid,grupo_nome,nivel_acesso',
            'pessoasJuridicasNegadas:uuid,usuario_uuid,pessoa_uuid',
            'pessoasJuridicasNegadas.pessoa:uuid,nome,cpf_cnpj',
        ]);
    }

    private function basePayloadQuery()
    {
        return User::query()
            ->with([
                'gruposEmpresariais:uuid,nome,tipo_pessoa_permitido_uuid',
                'gruposEmpresariais.tipoPessoaPermitido:uuid,tipo,descricao,coluna_validacao,ativo',
                'gruposEmpresariais.empresas:uuid,pessoa_uuid,grupo_empresarial_uuid',
                'gruposEmpresariais.empresas.pessoa:uuid,nome,cpf_cnpj',
                'gruposPermissao:uuid,grupo_nome,nivel_acesso',
                'pessoasJuridicasNegadas:uuid,usuario_uuid,pessoa_uuid',
                'pessoasJuridicasNegadas.pessoa:uuid,nome,cpf_cnpj',
            ]);
    }

    private function currentActor(): ?User
    {
        $user = request()->user();

        return $user instanceof User ? $user : null;
    }

    private function currentActorNivelMaximo(): int
    {
        return $this->permissaoGrupoAccessService->currentUserNivelMaximo();
    }

    private function applyHierarchyScope($query, int $actorNivelMaximo)
    {
        if ($actorNivelMaximo >= 4) {
            return $query;
        }

        return $query->whereRaw(
            'COALESCE((SELECT MAX(pg.nivel_acesso) FROM autorizacao.usuario_permissao_grupo upg INNER JOIN autorizacao.permissao_grupo pg ON pg.uuid = upg.grupo_uuid AND pg.deleted_at IS NULL WHERE upg.usuario_uuid = auth.usuario.uuid), 0) <= ?',
            [$actorNivelMaximo]
        );
    }

    private function filterUserForEmpresarialScope(User $actor, User $user): User
    {
        $this->loadPayloadRelations($user);

        $allowedGrupoUuids = $this->scopeService->allowedGrupoEmpresarialUuids($actor);
        $allowedPessoaUuids = $this->scopeService->allowedPessoaUuids($actor);

        $user->setRelation(
            'gruposEmpresariais',
            $user->gruposEmpresariais
                ->whereIn('uuid', $allowedGrupoUuids)
                ->values()
                ->map(function (GrupoEmpresarialGrupo $grupo) use ($allowedPessoaUuids) {
                    $grupo->setRelation(
                        'empresas',
                        $grupo->empresas
                            ->filter(fn ($empresa) => in_array($empresa->pessoa?->uuid ?? $empresa->pessoa_uuid, $allowedPessoaUuids, true))
                            ->values()
                    );

                    return $grupo;
                })
        );

        $user->setRelation(
            'pessoasJuridicasNegadas',
            $user->pessoasJuridicasNegadas
                ->filter(fn (PessoaJuridicaNegada $negada) => in_array($negada->pessoa?->uuid ?? $negada->pessoa_uuid, $allowedPessoaUuids, true))
                ->values()
        );

        return $user;
    }

    private function formatPaginatedPayload(User $user): array
    {
        return [
            'uuid' => $user->uuid,
            'pessoa_uuid' => $user->pessoa_uuid,
            'usuario_empresarial_grupo' => $this->usuarioEmpresarialGrupoNomes($user),
            'usuario_permissao_grupo' => $user->gruposPermissao
                ->pluck('grupo_nome')
                ->values()
                ->all(),
            'email' => $user->email,
            'nome' => $user->nome,
            'cpf' => $user->cpf,
            'ativo' => (bool) $user->ativo,
            'created_at' => $this->formatDate($user->created_at),
        ];
    }

    private function formatShowPayload(User $user): array
    {
        return [
            'uuid' => $user->uuid,
            'pessoa_uuid' => $user->pessoa_uuid,
            'usuario_empresarial_grupo' => $this->usuarioEmpresarialGrupoUuids($user),
            'usuario_empresarial_grupo_resumo' => $this->usuarioEmpresarialGrupoResumo($user),
            'usuario_permissao_grupo' => $user->gruposPermissao
                ->pluck('uuid')
                ->values()
                ->all(),
            'pessoas_juridicas_negadas' => $this->pessoasJuridicasNegadasUuids($user),
            'pessoas_juridicas_negadas_resumo' => $this->pessoasJuridicasNegadasResumo($user),
            'email' => $user->email,
            'nome' => $user->nome,
            'cpf' => $user->cpf,
            'ativo' => (bool) $user->ativo,
            'created_at' => $this->formatDate($user->created_at),
            'deleted_at' => $this->formatDate($user->deleted_at),
        ];
    }

    private function formatMutationPayload(User $user): array
    {
        return [
            'uuid' => $user->uuid,
            'pessoa_uuid' => $user->pessoa_uuid,
            'usuario_empresarial_grupo' => $this->usuarioEmpresarialGrupoUuids($user),
            'usuario_empresarial_grupo_resumo' => $this->usuarioEmpresarialGrupoResumo($user),
            'usuario_permissao_grupo' => $user->gruposPermissao
                ->pluck('grupo_nome')
                ->values()
                ->all(),
            'pessoas_juridicas_negadas' => $this->pessoasJuridicasNegadasUuids($user),
            'pessoas_juridicas_negadas_resumo' => $this->pessoasJuridicasNegadasResumo($user),
            'email' => $user->email,
            'nome' => $user->nome,
            'cpf' => $user->cpf,
            'ativo' => (bool) $user->ativo,
            'created_at' => $this->formatDate($user->created_at),
            'deleted_at' => $this->formatDate($user->deleted_at),
        ];
    }

    private function usuarioEmpresarialGrupoUuids(User $user): array
    {
        return $user->gruposEmpresariais
            ->pluck('uuid')
            ->values()
            ->all();
    }

    private function usuarioEmpresarialGrupoNomes(User $user): array
    {
        return $user->gruposEmpresariais
            ->pluck('nome')
            ->filter()
            ->values()
            ->all();
    }

    private function usuarioEmpresarialGrupoResumo(User $user): array
    {
        return $user->gruposEmpresariais
            ->map(function (GrupoEmpresarialGrupo $grupo): array {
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
                    'empresas' => $this->empresasDoGrupoEmpresarial($grupo),
                ];
            })
            ->values()
            ->all();
    }

    private function empresasDoGrupoEmpresarial(GrupoEmpresarialGrupo $grupo): array
    {
        return $grupo->empresas
            ->map(fn ($empresa) => [
                'uuid' => $empresa->pessoa?->uuid ?? $empresa->pessoa_uuid,
                'nome' => $empresa->pessoa?->nome,
                'cpf_cnpj' => $empresa->pessoa?->cpf_cnpj,
            ])
            ->values()
            ->all();
    }

    private function pessoasJuridicasNegadasUuids(User $user): array
    {
        return $user->pessoasJuridicasNegadas
            ->map(fn(PessoaJuridicaNegada $negada) => $negada->pessoa?->uuid ?? $negada->pessoa_uuid)
            ->filter()
            ->values()
            ->all();
    }

    private function pessoasJuridicasNegadasResumo(User $user): array
    {
        return $user->pessoasJuridicasNegadas
            ->map(fn(PessoaJuridicaNegada $negada) => [
                'uuid' => $negada->pessoa?->uuid ?? $negada->pessoa_uuid,
                'nome' => $negada->pessoa?->nome,
                'cpf_cnpj' => $negada->pessoa?->cpf_cnpj,
            ])
            ->filter(fn(array $pessoa) => !empty($pessoa['uuid']))
            ->values()
            ->all();
    }
}
