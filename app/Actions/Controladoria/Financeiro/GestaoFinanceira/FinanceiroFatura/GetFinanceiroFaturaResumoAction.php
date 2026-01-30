<?php

namespace App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura;

use App\Models\Controladoria\Financeiro\GestaoFinaceira\FinanceiroFatura;
use App\Repositories\Controladoria\Financeiro\FinanceiroFaturaRepository;
use Illuminate\Support\Carbon;

class GetFinanceiroFaturaResumoAction
{
	public function __construct(private readonly FinanceiroFaturaRepository $repository)
	{
	}

	public function execute(string $uuid): array
	{
		$fatura = $this->repository->findByUuidOrFail($uuid, ['pessoa', 'empresa.pessoa', 'anotacoes']);

		$parcelas = FinanceiroFatura::query()
			->where('parcelamento_serial', $fatura->parcelamento_serial)
			->orderBy('numero_parcela')
			->get();

		$valorTotal = (float) $parcelas->sum('valor');

		return [
			'nome_pessoa' => $this->resolveNome($fatura),
			'id_fatura' => $fatura->parcelamento_serial,
			'valor_total_parcelas' => $valorTotal,
			'parcelas' => $parcelas->map(function (FinanceiroFatura $parcela) {
				return [
					'uuid' => $parcela->uuid,
					'valor_total' => (float) ($parcela->valor ?? 0),
					'status' => $parcela->status?->value ?? $parcela->status,
					'data_vencimento' => $parcela->vencimento
						? Carbon::parse($parcela->vencimento)->format('d-m-Y')
						: null,
					'numero_parcela' => $parcela->numero_parcela,
					'total_parcelas' => $parcela->total_parcelas,
				];
			})->all(),
			'anotacoes' => $fatura->anotacoes->map(function ($anotacao) {
				return [
					'uuid' => $anotacao->uuid,
					'documento' => $anotacao->documento,
					'parcelamento_serial' => $anotacao->parcelamento_serial,
					'usuario_anotacao' => $anotacao->usuario_anotacao,
					'anotacao' => $anotacao->anotacao,
					'created_at' => $anotacao->created_at,
					'updated_at' => $anotacao->updated_at,
				];
			})->all(),
		];
	}

	private function resolveNome(FinanceiroFatura $fatura): ?string
	{
		if ($fatura->relationLoaded('pessoa') && $fatura->pessoa) {
			return $fatura->pessoa->nome
				?? $fatura->pessoa->razao_social
				?? $fatura->pessoa->nome_fantasia;
		}

		if ($fatura->relationLoaded('empresa') && $fatura->empresa) {
			if ($fatura->empresa->relationLoaded('pessoa') && $fatura->empresa->pessoa) {
				return $fatura->empresa->pessoa->nome
					?? $fatura->empresa->pessoa->nome_fantasia
					?? $fatura->empresa->pessoa->razao_social;
			}

			return $fatura->empresa->nome
				?? $fatura->empresa->nome_fantasia
				?? $fatura->empresa->razao_social;
		}

		return null;
	}
}