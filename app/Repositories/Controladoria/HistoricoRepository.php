<?php

namespace App\Repositories\Controladoria;

use App\Models\Controladoria\Historico;
use Illuminate\Support\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class HistoricoRepository
{
    public function create(array $data): Historico
    {
        return DB::transaction(function () use ($data) {
            return Historico::create($data);
        });
    }

    public function findById(int $id): ?Historico
    {
        return Historico::query()->find($id);
    }

    public function findByUuid(string $uuid): ?Historico
    {
        return Historico::query()->where('uuid', $uuid)->first();
    }

    public function listByEmpresa(string $uuidPessoa): Collection
    {
        return Historico::query()
            ->with(['empresas', 'contaDebito', 'contaCredito'])
            ->whereRaw($this->matchingUuidPessoasSql((new Historico())->getTable(), [$uuidPessoa]), [$uuidPessoa, 1])
            ->orderByDesc('created_at')
            ->get();
    }

    public function listByEmpresas(array $uuidPessoas): Collection
    {
        $uuidPessoas = $this->normalizeUuidPessoas($uuidPessoas);

        return Historico::query()
            ->with(['empresas', 'contaDebito', 'contaCredito'])
            ->when(
                $uuidPessoas !== [],
                fn ($query) => $query->whereRaw(
                    $this->matchingUuidPessoasSql((new Historico())->getTable(), $uuidPessoas),
                    [...$uuidPessoas, count($uuidPessoas)]
                )
            )
            ->orderByDesc('created_at')
            ->get();
    }

    public function listAll(): Collection
    {
        return Historico::query()
            ->with(['empresas', 'contaDebito', 'contaCredito'])
            ->orderByDesc('created_at')
            ->get();
    }

    public function paginate(
        ?array $uuidPessoas = null,
        int $perPage = 15,
        ?int $tipo = null,
        ?string $descricao = null,
        ?bool $ativo = null
    ): LengthAwarePaginator
    {
        $query = Historico::query()
            ->with(['empresas', 'contaDebito', 'contaCredito'])
            ->orderByDesc('created_at');

        $uuidPessoas = $this->normalizeUuidPessoas($uuidPessoas ?? []);
        if ($uuidPessoas !== []) {
            $query->whereRaw(
                $this->matchingUuidPessoasSql((new Historico())->getTable(), $uuidPessoas),
                [...$uuidPessoas, count($uuidPessoas)]
            );
        }

        if (!is_null($tipo)) {
            $query->where('tipo', $tipo);
        }

        if (!is_null($descricao)) {
            $term = addcslashes($descricao, '%_');
            $query->where('descricao', 'ilike', '%' . $term . '%');
        }

        if (!is_null($ativo)) {
            $query->where('ativo', $ativo);
        }

        return $query->paginate($perPage);
    }

    public function existsDuplicate(?string $uuidPessoa, ?string $descricao, ?string $contaDebitoUuid, ?string $contaCreditoUuid): bool
    {
        $query = Historico::query()->where('descricao', $descricao);

        if (is_null($uuidPessoa)) {
            $query->whereDoesntHave('empresas');
        } else {
            $historicoTable = (new Historico())->getTable();
            $query->whereExists(function ($q) use ($uuidPessoa, $historicoTable) {
                $q->select(DB::raw(1))
                  ->from('controladoria.empresa_historico')
                  ->whereColumn('controladoria.empresa_historico.historico_uuid', "{$historicoTable}.uuid")
                  ->where('controladoria.empresa_historico.uuid_pessoa', $uuidPessoa)
                  ->where('controladoria.empresa_historico.ativo', true);
            });
        }

        if (is_null($contaDebitoUuid)) {
            $query->whereNull('conta_debito_uuid');
        } else {
            $query->where('conta_debito_uuid', $contaDebitoUuid);
        }

        if (is_null($contaCreditoUuid)) {
            $query->whereNull('conta_credito_uuid');
        } else {
            $query->where('conta_credito_uuid', $contaCreditoUuid);
        }

        return $query->exists();
    }

    public function deleteByUuid(string $uuid): void
    {
        $model = $this->findByUuid($uuid);
        if ($model) {
            // detach empresas first to ensure pivot cleanup
            $model->empresas()->detach();
            $model->delete();
        }
    }

    public function updateByUuid(string $uuid, array $data): ?Historico
    {
        $historico = $this->findByUuid($uuid);
        if (!$historico) {
            return null;
        }
        $historico->fill($data);
        $historico->save();
        return $historico;
    }

    public function attachEmpresas(Historico $historico, array $empresaMap): void
    {
        if (empty($empresaMap)) {
            return;
        }
        $pairs = [];
        foreach ($empresaMap as $empresaUuid => $uuidPessoa) {
            $pairs[$empresaUuid] = [
                'ativo' => true,
                'uuid_pessoa' => $uuidPessoa,
            ];
        }
        $historico->empresas()->syncWithoutDetaching($pairs);
    }

    public function syncEmpresas(Historico $historico, array $empresaUuids): void
    {
        $historico->empresas()->sync($empresaUuids);
    }

    /**
     * Set pivot `ativo` per empresa according to provided list.
     * - empresas in $empresaIds: attach if missing and set ativo=true
     * - empresas attached but not in $empresaIds: set ativo=false
     */
    public function syncEmpresasAtivo(Historico $historico, array $empresaMap): void
    {
        $historico->loadMissing('empresas');
        $attached = $historico->empresas->pluck('uuid')->all();

        // activate or attach provided ids
        foreach ($empresaMap as $empresaUuid => $uuidPessoa) {
            if (in_array($empresaUuid, $attached, true)) {
                $historico->empresas()->updateExistingPivot($empresaUuid, [
                    'ativo' => true,
                    'uuid_pessoa' => $uuidPessoa,
                ]);
            } else {
                $historico->empresas()->attach($empresaUuid, [
                    'ativo' => true,
                    'uuid_pessoa' => $uuidPessoa,
                ]);
            }
        }

        // deactivate attachments not in provided list
        $toDeactivate = array_diff($attached, array_keys($empresaMap));
        foreach ($toDeactivate as $uuid) {
            $historico->empresas()->updateExistingPivot($uuid, ['ativo' => false]);
        }
    }

    public function detachAllEmpresas(Historico $historico): void
    {
        $historico->empresas()->detach();
    }

    /**
     * Verifica se existe algum histórico que referencia a conta (como débito ou crédito).
     */
    public function existsByContaUuid(string $planoUuid): bool
    {
        return Historico::query()
            ->where('conta_debito_uuid', $planoUuid)
            ->orWhere('conta_credito_uuid', $planoUuid)
            ->exists();
    }

    /**
     * @param  array<int, string>  $uuidPessoas
     */
    public function supportsAllUuidPessoas(string $historicoUuid, array $uuidPessoas): bool
    {
        $uuidPessoas = $this->normalizeUuidPessoas($uuidPessoas);
        if ($uuidPessoas === []) {
            return true;
        }

        $bindings = array_merge([$historicoUuid], $uuidPessoas, [count($uuidPessoas)]);

        return DB::table('controladoria.empresa_historico')
            ->whereRaw(
                'historico_uuid = ? and ativo = true and uuid_pessoa in (' . implode(', ', array_fill(0, count($uuidPessoas), '?')) . ')',
                array_slice($bindings, 0, count($uuidPessoas) + 1)
            )
            ->selectRaw('count(distinct uuid_pessoa) as total')
            ->value('total') === count($uuidPessoas);
    }

    /**
     * @param  array<int, string>  $uuidPessoas
     */
    private function matchingUuidPessoasSql(string $historicoTable, array $uuidPessoas): string
    {
        return '(select count(distinct eh.uuid_pessoa)
            from controladoria.empresa_historico eh
            where eh.historico_uuid = ' . $historicoTable . '.uuid
              and eh.ativo = true
              and eh.uuid_pessoa in (' . implode(', ', array_fill(0, count($uuidPessoas), '?')) . ')
        ) = ?';
    }

    /**
     * @param  array<int, string>|null  $uuidPessoas
     * @return array<int, string>
     */
    private function normalizeUuidPessoas(?array $uuidPessoas): array
    {
        return array_values(array_unique(array_filter(
            (array) $uuidPessoas,
            static fn ($uuid): bool => is_string($uuid) && trim($uuid) !== ''
        )));
    }
}
