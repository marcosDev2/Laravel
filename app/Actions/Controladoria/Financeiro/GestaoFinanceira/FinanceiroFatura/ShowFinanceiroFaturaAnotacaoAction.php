<?php

namespace App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura;

use App\Models\Controladoria\Financeiro\GestaoFinaceira\FinanceiroFaturaAnotacao;
use App\Repositories\Controladoria\Financeiro\FinanceiroFaturaRepository;
use Illuminate\Support\Carbon;

class ShowFinanceiroFaturaAnotacaoAction
{
    public function __construct(private readonly FinanceiroFaturaRepository $repository)
    {
    }

    public function execute(string $faturaUuid, string $anotacaoUuid): array
    {
        $fatura = $this->repository->findByUuidOrFail($faturaUuid);
        $anotacao = $this->repository->findAnotacaoForFatura($fatura, $anotacaoUuid);

        return [
            'data' => $this->formatAnotacao($anotacao),
        ];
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
