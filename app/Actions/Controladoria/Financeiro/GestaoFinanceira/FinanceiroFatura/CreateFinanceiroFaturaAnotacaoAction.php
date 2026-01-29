<?php

namespace App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura;

use App\Models\Controladoria\Financeiro\GestaoFinaceira\FinanceiroFaturaAnotacao;
use App\Repositories\Controladoria\Financeiro\FinanceiroFaturaRepository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class CreateFinanceiroFaturaAnotacaoAction
{
    public function __construct(private readonly FinanceiroFaturaRepository $repository)
    {
    }

    public function execute(string $faturaUuid, array $attributes): array
    {
        $fatura = $this->repository->findByUuidOrFail($faturaUuid);

        $anotacao = $this->repository->createAnotacao($fatura, [
            'data_anotacao' => $attributes['data_anotacao'] ?? now()->toDateString(),
            'usuario_anotacao' => $attributes['usuario_anotacao'] ?? Auth::user()?->name,
            'anotacao' => $attributes['anotacao'],
        ]);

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
