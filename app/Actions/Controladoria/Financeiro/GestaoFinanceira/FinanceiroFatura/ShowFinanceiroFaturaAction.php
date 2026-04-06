<?php

namespace App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura;

use App\Repositories\Controladoria\Financeiro\FinanceiroFaturaRepository;
use Illuminate\Support\Str;

class ShowFinanceiroFaturaAction
{
    private const DEFAULT_RELATIONS = [
        'empresa',
        'pessoa',
        'historico',
        'categoriaFinanceira',
        'centroDeCusto',
        'contaFluxo',
        'statusPersonalizado',
    ];

    public function __construct(private readonly FinanceiroFaturaRepository $repository)
    {
    }

    public function execute(string $uuid): array
    {
        $fatura = $this->repository->findByUuidOrFail($uuid, self::DEFAULT_RELATIONS);

        return [
            'data' => $this->transform($fatura),
        ];
    }

    private function transform($fatura): array
    {
        [$faturaRemanescente, $faturaOrigemUuid] = $this->resolveOrigemRemanescente($fatura->observacao);
        $faturaOrigemSerial = $this->resolveSerialFaturaOrigem($faturaOrigemUuid);

        return [
            'uuid' => $fatura->uuid,
            'serial' => $fatura->serial !== null ? (int) $fatura->serial : null,
            'parcelamento_serial' => $fatura->parcelamento_serial,
            'documento' => $fatura->documento,
            'serie' => $fatura->serie ?? '',
            'emissao' => $fatura->emissao,
            'lancamento' => $fatura->lancamento,
            'vencimento' => $fatura->vencimento,
            'numero_parcela' => $fatura->numero_parcela,
            'total_parcelas' => $fatura->total_parcelas,
            'valor' => $fatura->valor,
            'observacao' => $fatura->observacao ?? '',
            'status' => $fatura->status,
            'created_at' => $fatura->created_at,
            'updated_at' => $fatura->updated_at,
            'adiantamento' => (bool) $fatura->adiantamento,
            'renegociada' => (bool) $fatura->renegociada,
            'fatura_remanescente' => $faturaRemanescente,
            'fatura_origem_uuid' => $faturaOrigemUuid,
            'fatura_origem_serial' => $faturaOrigemSerial,
            'empresa_uuid' => $fatura->empresa?->uuid,
            'pessoa_uuid' => $fatura->pessoa?->uuid,
            'historico_uuid' => $fatura->historico?->uuid,
            'categoria_financeira_uuid' => $fatura->categoriaFinanceira?->uuid,
            'centro_de_custo_uuid' => $fatura->centroDeCusto?->uuid,
            'conta_fluxo_uuid' => $fatura->contaFluxo?->uuid,
            'status_fatura_personalizado_uuid' => $fatura->statusPersonalizado?->uuid,
            'status_fatura_personalizado' => $fatura->statusPersonalizado?->descricao,
        ];
    }

    /**
     * @return array{0: bool, 1: ?string}
     */
    private function resolveOrigemRemanescente(?string $observacao): array
    {
        if (!is_string($observacao) || trim($observacao) === '') {
            return [false, null];
        }

        if (!preg_match('/\[REMANESCENTE_BAIXA_ORIGEM:([^\]]+)\]/i', $observacao, $matches)) {
            return [false, null];
        }

        $uuidOrigem = trim((string) ($matches[1] ?? ''));
        if ($uuidOrigem === '' || !Str::isUuid($uuidOrigem)) {
            return [false, null];
        }

        return [true, $uuidOrigem];
    }

    private function resolveSerialFaturaOrigem(?string $uuidOrigem): ?int
    {
        if ($uuidOrigem === null) {
            return null;
        }

        return $this->repository->getSerialsByUuids([$uuidOrigem])[$uuidOrigem] ?? null;
    }
}
