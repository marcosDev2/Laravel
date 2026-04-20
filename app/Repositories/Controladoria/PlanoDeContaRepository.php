<?php

namespace App\Repositories\Controladoria;

use App\Models\Controladoria\PlanoDeContas;
use App\Models\Controladoria\PlanoDeContasDadosBancarios;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class PlanoDeContaRepository
{
    public function create(array $data): PlanoDeContas
    {
        return PlanoDeContas::query()->create($data);
    }

    public function findByIndice(string $indice): ?PlanoDeContas
    {
        return PlanoDeContas::query()->where('indice', $indice)->first();
    }

    public function paginateRaizes(?string $q, int $perPage = 15, array $uuidPessoas = []): LengthAwarePaginator
    {
        $uuidPessoas = $this->normalizeUuidPessoas($uuidPessoas);

        // pega somente as raizes (sem join) — evita perder/duplicar empresas aqui.
        return PlanoDeContas::query()
            ->whereRaw("controladoria.plano_de_contas.indice ~ '^[0-9]+(\\.[0-9]+)?$'")
            ->when($q, fn($qb) => $qb->where('controladoria.plano_de_contas.descricao', 'ilike', "%{$q}%"))
            ->when(
                $uuidPessoas !== [],
                fn ($query) => $query->whereRaw(
                    $this->matchingTreeUuidPessoasSql($uuidPessoas),
                    [...$uuidPessoas, count($uuidPessoas)]
                )
            )
            ->select('controladoria.plano_de_contas.*')
            ->orderBy('controladoria.plano_de_contas.indice')
            ->paginate($perPage);
    }

    public function firstOrCreateByUuid(string $uuid, array $payload): PlanoDeContas
    {
        return PlanoDeContas::query()->firstOrCreate(['uuid' => $uuid], $payload);
    }

    public function findByUuid(string $uuid): ?PlanoDeContas
    {
        return PlanoDeContas::query()
            ->with('dadosBancarios')
            ->where('uuid', $uuid)
            ->first();
    }

    public function getSubContas(string $indiceRaiz, array $uuidPessoas = []): Collection
    {
        $uuidPessoas = $this->normalizeUuidPessoas($uuidPessoas);

        return PlanoDeContas::query()
            ->leftJoin('controladoria.empresa_plano_de_contas as ep', function ($join) {
                $join->on('ep.plano_de_contas_uuid', '=', 'controladoria.plano_de_contas.uuid');
                $join->whereNull('ep.deleted_at');
                $join->where('ep.ativo', true);
            })
            ->leftJoin('crm.empresa as e', 'e.uuid', '=', 'ep.empresa_uuid')
            ->leftJoin('controladoria.saldo_inicial_conta as sic', function ($join) {
                $join->on('sic.empresa_plano_de_contas_uuid', '=', 'ep.uuid');
                $join->whereNull('sic.deleted_at');
            })
            ->where('controladoria.plano_de_contas.indice', 'like', $indiceRaiz . '.%')
            ->when(
                $uuidPessoas !== [],
                fn ($query) => $query->whereIn(DB::raw('coalesce(sic.uuid_pessoa, ep.uuid_pessoa, e.pessoa_uuid)'), $uuidPessoas)
            )
            ->select(
                'controladoria.plano_de_contas.*',
                DB::raw('coalesce(sic.uuid_pessoa, ep.uuid_pessoa, e.pessoa_uuid) as uuid_pessoa'),
                'ep.empresa_uuid',
                'sic.saldo as saldo_inicial',
                'sic.data_referencia as data_saldo_inicial'
            )
            ->orderBy('controladoria.plano_de_contas.indice')
            ->get();
    }

    public function hasSubContas(string $indiceRaiz): bool
    {
        return PlanoDeContas::query()
            ->where('indice', 'like', $indiceRaiz . '.%')
            ->exists();
    }

    /**
     * retorna vínculos (empresa + saldo) apenas para o índice exato informado
     * usado para agregar uuid_empresa/saldo na raiz antes de montar a árvore
     *
     * @param string $indice
     * @return Collection|\Illuminate\Support\Collection
     */
    public function getVinculosByIndice(string $indice, array $uuidPessoas = [])
    {
        $uuidPessoas = $this->normalizeUuidPessoas($uuidPessoas);

        return DB::table('controladoria.plano_de_contas as p')
            ->leftJoin('controladoria.empresa_plano_de_contas as ep', function ($join) {
                $join->on('ep.plano_de_contas_uuid', '=', 'p.uuid');
                $join->whereNull('ep.deleted_at');
                $join->where('ep.ativo', true);
            })
            ->leftJoin('crm.empresa as e', 'e.uuid', '=', 'ep.empresa_uuid')
            ->leftJoin('controladoria.saldo_inicial_conta as sic', function ($join) {
                $join->on('sic.empresa_plano_de_contas_uuid', '=', 'ep.uuid');
                $join->whereNull('sic.deleted_at');
            })
            ->where('p.indice', $indice)
            ->when(
                $uuidPessoas !== [],
                fn ($query) => $query->whereIn(DB::raw('coalesce(sic.uuid_pessoa, ep.uuid_pessoa, e.pessoa_uuid)'), $uuidPessoas)
            )
            ->select(
                'p.*',
                DB::raw('coalesce(sic.uuid_pessoa, ep.uuid_pessoa, e.pessoa_uuid) as uuid_pessoa'),
                'ep.empresa_uuid',
                'sic.saldo as saldo_inicial',
                'sic.data_referencia as data_saldo_inicial'
            )
            ->get();
    }

    public function rebaseIndice(string $oldIndice, string $newIndice): void
    {
        if ($oldIndice === $newIndice) {
            return;
        }

        $pattern = '/^' . preg_quote($oldIndice, '/') . '\./';

        $descendants = PlanoDeContas::query()
            ->where('indice', 'like', $oldIndice . '.%')
            ->get();

        foreach ($descendants as $descendant) {
            $descendant->update([
                'indice' => preg_replace($pattern, $newIndice . '.', $descendant->indice),
            ]);
        }
    }

    public function deleteByUuid(string $uuid): void
    {
        $model = $this->findByUuid($uuid);
        if ($model) {
            $model->delete(); // SoftDeletes => seta deleted_at and triggers events
        }
    }

    public function getDadosBancariosByPlanoUuids(array $uuids)
    {
        if (empty($uuids)) {
            return collect();
        }

        return PlanoDeContasDadosBancarios::query()
            ->whereIn('plano_de_contas_uuid', $uuids)
            ->orderBy('created_at')
            ->get();
    }

    /**
     * @param  array<int, string>  $uuidPessoas
     */
    public function supportsAllUuidPessoas(string $planoUuid, array $uuidPessoas, ?bool $requireContaFluxo = null): bool
    {
        $uuidPessoas = $this->normalizeUuidPessoas($uuidPessoas);
        if ($uuidPessoas === []) {
            return true;
        }

        $query = DB::table('controladoria.empresa_plano_de_contas as ep')
            ->join('controladoria.plano_de_contas as p', 'p.uuid', '=', 'ep.plano_de_contas_uuid')
            ->where('ep.plano_de_contas_uuid', $planoUuid)
            ->whereNull('ep.deleted_at')
            ->where('ep.ativo', true)
            ->whereIn('ep.uuid_pessoa', $uuidPessoas);

        if ($requireContaFluxo !== null) {
            $query->where('p.conta_fluxo', $requireContaFluxo);
        }

        return $query->selectRaw('count(distinct ep.uuid_pessoa) as total')->value('total') === count($uuidPessoas);
    }

    /**
     * @param  array<int, string>  $uuidPessoas
     */
    private function matchingTreeUuidPessoasSql(array $uuidPessoas): string
    {
        return '(select count(distinct ep.uuid_pessoa)
            from controladoria.plano_de_contas p2
            join controladoria.empresa_plano_de_contas ep
              on ep.plano_de_contas_uuid = p2.uuid
             and ep.deleted_at is null
             and ep.ativo = true
            where (p2.indice = controladoria.plano_de_contas.indice or p2.indice like controladoria.plano_de_contas.indice || \'.%\')
              and ep.uuid_pessoa in (' . implode(', ', array_fill(0, count($uuidPessoas), '?')) . ')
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
