<?php

namespace App\Repositories\Autorizacao;

use App\Models\Autorizacao\GrupoEmpresarialGrupo;
use App\Models\Autorizacao\GrupoEmpresarialTipoPessoaPermitido;
use App\Models\Crm\Pessoa;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class GrupoEmpresarialGrupoRepository
{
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
        return GrupoEmpresarialGrupo::where('uuid', $id)->firstOrFail();
    }


    public function findByIdWithEmpresas(string $id): array
    {
        $grupo = GrupoEmpresarialGrupo::query()
            ->with([
                'empresas.pessoa' => fn($query) => $query->select('uuid', 'nome', 'cpf_cnpj'),
                'tipoPessoaPermitido' => fn($query) => $query->select('uuid', 'tipo', 'descricao', 'coluna_validacao', 'ativo'),
            ])
            ->where('uuid', $id)
            ->firstOrFail();

        return $this->formatGrupoWithEmpresas($grupo);
    }

    public function listOptions(): array
    {
        return GrupoEmpresarialGrupo::query()
            ->orderBy('nome')
            ->get(['uuid', 'nome'])
            ->map(fn(GrupoEmpresarialGrupo $grupo) => [
                'label' => $grupo->nome,
                'value' => $grupo->uuid,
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
            ->when($q, function ($query) use ($q) {
                $query->where(function ($subQuery) use ($q) {
                    $subQuery->where('nome', 'ilike', "%{$q}%")
                        ->orWhere('cpf_cnpj', 'ilike', "%{$q}%");
                });
            })
            ->where(function ($query) use ($grupoUuid) {
                $query->whereNotIn('uuid', function ($subQuery) {
                    $subQuery->from('autorizacao.grupo_empresarial')
                        ->select('pessoa_uuid');
                });

                if ($grupoUuid !== null) {
                    $query->orWhereIn('uuid', function ($subQuery) use ($grupoUuid) {
                        $subQuery->from('autorizacao.grupo_empresarial')
                            ->select('pessoa_uuid')
                            ->where('grupo_empresarial_uuid', $grupoUuid);
                    });
                }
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
}
