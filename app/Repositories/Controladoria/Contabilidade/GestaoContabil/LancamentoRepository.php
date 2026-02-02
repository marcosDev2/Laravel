<?php

namespace App\Repositories\Controladoria\Contabilidade\GestaoContabil;

use App\Models\Controladoria\Contabilidade\GestaoContabil\Lancamento;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class LancamentoRepository
{
    /**
     * Paginate lançamentos com filtros básicos.
     */
    public function paginate(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        return Lancamento::query()
            ->with([
                'empresa.pessoa',
                'pessoa',
                'detalhes.historico',
                'detalhes.contaDebito',
                'detalhes.contaCredito',
                'detalhes.centroDeCusto',
                'detalhes.contaFluxo',
            ])
            ->when($filters['empresa_uuid'] ?? null, fn($query, $empresaUuid) => $query->where('empresa_uuid', $empresaUuid))
            ->when($filters['pessoa_uuid'] ?? null, fn($query, $pessoaUuid) => $query->where('pessoa_uuid', $pessoaUuid))
            ->when($filters['data_inicio'] ?? null, fn($query, $dataInicio) => $query->whereDate('data_lancamento', '>=', $dataInicio))
            ->when($filters['data_fim'] ?? null, fn($query, $dataFim) => $query->whereDate('data_lancamento', '<=', $dataFim))
            ->when($filters['documento'] ?? null, fn($query, $documento) => $query->where('documento', 'ilike', "%{$documento}%"))
            ->orderByDesc('data_lancamento')
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    public function listRecent(int $limit = 10): Collection
    {
        return Lancamento::query()
            ->with([
                'empresa.pessoa',
                'pessoa',
                'detalhes.historico',
                'detalhes.contaDebito',
                'detalhes.contaCredito',
                'detalhes.centroDeCusto',
                'detalhes.contaFluxo',
            ])
            ->orderByDesc('data_lancamento')
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get();
    }

    public function findByUuid(string $uuid): ?Lancamento
    {
        return Lancamento::query()
            ->with([
                'empresa.pessoa',
                'pessoa',
                'detalhes.historico',
                'detalhes.contaDebito',
                'detalhes.contaCredito',
                'detalhes.centroDeCusto',
                'detalhes.contaFluxo',
            ])
            ->where('uuid', $uuid)
            ->first();
    }

    public function createWithDetalhes(array $lancamentoData, array $detalhes): Lancamento
    {
        return DB::transaction(function () use ($lancamentoData, $detalhes) {
            $lancamento = Lancamento::query()->create($lancamentoData);

            $lancamento->detalhes()->createMany($detalhes);

            return $lancamento->load([
                'empresa.pessoa',
                'pessoa',
                'detalhes.historico',
                'detalhes.contaDebito',
                'detalhes.contaCredito',
                'detalhes.centroDeCusto',
                'detalhes.contaFluxo',
            ]);
        });
    }

    public function updateWithDetalhes(Lancamento $lancamento, array $lancamentoData, array $detalhes): Lancamento
    {
        return DB::transaction(function () use ($lancamento, $lancamentoData, $detalhes) {
            $lancamento->fill($lancamentoData);
            $lancamento->save();

            if (!empty($detalhes)) {
                $lancamento->detalhes()->delete();
                $lancamento->detalhes()->createMany($detalhes);
            }

            return $lancamento->fresh([
                'empresa.pessoa',
                'pessoa',
                'detalhes.historico',
                'detalhes.contaDebito',
                'detalhes.contaCredito',
                'detalhes.centroDeCusto',
                'detalhes.contaFluxo',
            ]);
        });
    }

    public function deleteByUuid(string $uuid): void
    {
        $lancamento = Lancamento::query()->where('uuid', $uuid)->first();
        if ($lancamento) {
            $lancamento->delete();
        }
    }
}
