<?php

namespace App\Repositories\Autorizacao;

use App\Models\Autorizacao\PermissaoGrupo;
use App\Services\Autorizacao\PermissaoGrupoAccessService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class PermissaoGrupoRepository
{
    public function __construct(
        private readonly PermissaoGrupoAccessService $accessService,
    ) {
    }

    public function paginate(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        $grupoNome = $filters['grupo_nome'] ?? null;
        $contextoTipoPessoa = $filters['contexto_tipo_pessoa'] ?? null;
        $query = $this->accessService->visibleQuery(PermissaoGrupo::query());

        if (filled($contextoTipoPessoa)) {
            $query->forContextTipoPessoa($contextoTipoPessoa);
        }

        $paginator = $query
            ->with([
                'permissoes' => fn($query) => $query->select([
                    'autorizacao.permissao.uuid',
                    'autorizacao.permissao.base',
                ]),
                'tipoPessoaPermitido:uuid,tipo,descricao,coluna_validacao,ativo',
            ])
            ->when($grupoNome, fn($query) => $query->where('grupo_nome', 'ilike', "%{$grupoNome}%"))
            ->orderByDesc('nivel_acesso')
            ->orderBy('grupo_nome')
            ->paginate($perPage);

        $paginator->getCollection()->transform(function (PermissaoGrupo $grupo) {
            $rotasPais = $grupo->permissoes
                ->pluck('base')
                ->filter()
                ->map(function ($base) {
                    $segmentos = explode('/', (string) $base);
                    return $segmentos[0] ?? null;
                })
                ->filter()
                ->unique()
                ->sort()
                ->values()
                ->all();

            $grupo->setAttribute('rotas_pais', $rotasPais);
            $grupo->unsetRelation('permissoes');

            return $grupo;
        });

        return $paginator;
    }

    public function findByIdOrFail(string $id): PermissaoGrupo
    {
        return $this->accessService->visibleQuery(PermissaoGrupo::query())
            ->where('uuid', $id)
            ->firstOrFail();
    }


    public function findByIdWithPermissoes(string $id): PermissaoGrupo
    {
        return $this->accessService->visibleQuery(PermissaoGrupo::query())
            ->with(['permissoes', 'permissoesDesign', 'tipoPessoaPermitido'])
            ->where('uuid', $id)
            ->firstOrFail();
    }

    public function listOptions(array $filters = []): array
    {
        $query = PermissaoGrupo::query()->whereNull('deleted_at');
        $nivelAtual = $this->accessService->currentUserNivelMaximoReal();

        if ($nivelAtual >= 4) {
            if (filled($filters['contexto_tipo_pessoa'] ?? null)) {
                $query->forContextTipoPessoa($filters['contexto_tipo_pessoa']);
            }
        } elseif ($nivelAtual >= 3) {
            $query->where('nivel_acesso', '<=', 3);

            if (filled($filters['contexto_tipo_pessoa'] ?? null)) {
                $query->forContextTipoPessoa($filters['contexto_tipo_pessoa']);
            }
        } else {
            $query
                ->forNivelAcesso($this->accessService->currentUserNivelMaximo())
                ->forContextTipoPessoa($this->accessService->currentContextTipoPessoa());
        }

        return $query
            ->with([
                'tipoPessoaPermitido:uuid,tipo',
            ])
            ->orderByDesc('nivel_acesso')
            ->orderBy('grupo_nome')
            ->get(['uuid', 'grupo_nome', 'tipo_pessoa_permitido_uuid'])
            ->map(fn(PermissaoGrupo $grupo) => [
                'label' => $grupo->grupo_nome,
                'value' => $grupo->uuid,
                'tipo_pessoa_permitido_uuid' => $grupo->tipo_pessoa_permitido_uuid,
                'tipo_pessoa_permitido_tipo' => $grupo->tipoPessoaPermitido?->tipo,
            ])
            ->values()
            ->all();
    }
}
