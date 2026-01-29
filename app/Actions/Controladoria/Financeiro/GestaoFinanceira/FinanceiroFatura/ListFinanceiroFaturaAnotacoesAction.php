<?php

namespace App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura;

use App\Models\Controladoria\Financeiro\GestaoFinaceira\FinanceiroFaturaAnotacao;
use App\Repositories\Controladoria\Financeiro\FinanceiroFaturaRepository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class ListFinanceiroFaturaAnotacoesAction
{
    public function __construct(private readonly FinanceiroFaturaRepository $repository)
    {
    }

    public function execute(string $uuid): array
    {
        $fatura = $this->repository->findByUuidOrFail($uuid, ['anotacoes']);

        return [
            'data' => $this->formatCollection($fatura->anotacoes),
        ];
    }

    private function formatCollection(Collection $anotacoes): array
    {
        return $anotacoes->map(fn (FinanceiroFaturaAnotacao $anotacao) => $this->formatAnotacao($anotacao))->all();
    }

    private function formatAnotacao(FinanceiroFaturaAnotacao $anotacao): array
    {
        return [
            'uuid' => $anotacao->uuid,
            'documento' => $anotacao->documento,
            'parcelamento_serial' => $anotacao->parcelamento_serial,
            'data_anotacao' => $this->formatDate($anotacao->data_anotacao),
            'usuario_anotacao' => $anotacao->usuario_anotacao,
            'anotacao' => $anotacao->anotacao,
            'created_at' => $anotacao->created_at?->toISOString(),
            'updated_at' => $anotacao->updated_at?->toISOString(),
        ];
    }

    private function formatDate(mixed $value): ?string
    {
        if (empty($value)) {
            return null;
        }

        return Carbon::parse($value)->format('Y-m-d');
    }
}
