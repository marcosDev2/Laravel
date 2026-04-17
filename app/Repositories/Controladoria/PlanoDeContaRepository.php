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

    public function paginateRaizes(?string $q, int $perPage = 15): LengthAwarePaginator
    {
        // pega somente as raizes (sem join) — evita perder/duplicar empresas aqui.
        return PlanoDeContas::query()
            ->whereRaw("controladoria.plano_de_contas.indice ~ '^[0-9]+(\\.[0-9]+)?$'")
            ->when($q, fn($qb) => $qb->where('controladoria.plano_de_contas.descricao', 'ilike', "%{$q}%"))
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

    public function getSubContas(string $indiceRaiz): Collection
    {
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
    public function getVinculosByIndice(string $indice)
    {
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
}
