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
        [$faturaRemanescente, $faturaOrigemUuid, $faturaOrigemSerial] = $this->resolveOrigemRemanescente($fatura->observacao);
        $faturaOrigemSerial = $faturaOrigemSerial ?? $this->resolveSerialFaturaOrigem($faturaOrigemUuid);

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
            'uuid_pessoa' => $fatura->uuid_pessoa ?: $fatura->empresa?->pessoa_uuid,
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
     * @return array{0: bool, 1: ?string, 2: ?int}
     */
    private function resolveOrigemRemanescente(?string $observacao): array
    {
        if (!is_string($observacao) || trim($observacao) === '') {
            return [false, null, null];
        }

        if (!preg_match('/\[REMANESCENTE_BAIXA_ORIGEM:([^\]]+)\]/i', $observacao, $matches)) {
            return [false, null, null];
        }

        $uuidOrigem = trim((string) ($matches[1] ?? ''));
        if ($uuidOrigem === '' || !Str::isUuid($uuidOrigem)) {
            return [false, null, null];
        }

        return [true, $uuidOrigem, $this->resolveOrigemRemanescenteSerial($observacao)];
    }

    private function resolveOrigemRemanescenteSerial(?string $observacao): ?int
    {
        if (!is_string($observacao) || trim($observacao) === '') {
            return null;
        }

        if (!preg_match('/\[REMANESCENTE_BAIXA_ORIGEM_SERIAL:(\d+)\]/i', $observacao, $matches)) {
            return null;
        }

        $serial = (int) ($matches[1] ?? 0);

        return $serial > 0 ? $serial : null;
    }

    private function resolveSerialFaturaOrigem(?string $uuidOrigem): ?int
    {
        if ($uuidOrigem === null) {
            return null;
        }

        $serials = $this->repository->getSerialsByUuids([$uuidOrigem]);

        return $serials[strtolower($uuidOrigem)] ?? null;
    }
}
