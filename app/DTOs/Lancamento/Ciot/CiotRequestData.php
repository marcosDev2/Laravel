<?php

namespace App\DTOs\Lancamento\Ciot;

final class CiotRequestData
{
    /**
     * @param  array<int, CiotParcelaData>  $parcelas
     */
    public function __construct(
        public readonly array $payload,
        public readonly string $tipoProduto,
        public readonly int $tipoViagem,
        public readonly string $dataFim,
        public readonly ?string $dataInicio,
        public readonly string $cpfCnpjEmitente,
        public readonly string $documentoTipo,
        public readonly string $documentoNumero,
        public readonly string $documentoSerie,
        public readonly ?array $cte,
        public readonly ?array $nfe,
        public readonly array $veiculo,
        public readonly array $carretas,
        public readonly array $contratado,
        public readonly array $motorista,
        public readonly ?array $remetente,
        public readonly ?array $destinatario,
        public readonly ?array $tomador,
        public readonly ?string $codigoMunicipioOrigem,
        public readonly ?string $codigoMunicipioDestino,
        public readonly ?array $mercadoria,
        public readonly array $pagamento,
        public readonly array $parcelas,
        public readonly ?string $obs,
    ) {
    }

    public static function fromArray(array $payload): self
    {
        $parcelas = array_map(
            static fn (array $item) => CiotParcelaData::fromArray($item),
            array_values(array_filter($payload['pagamento']['valores'] ?? [], 'is_array'))
        );

        return new self(
            payload: $payload,
            tipoProduto: strtoupper(trim((string) ($payload['tipo_produto'] ?? ''))),
            tipoViagem: (int) ($payload['tipo_viagem'] ?? 0),
            dataFim: (string) ($payload['data_fim'] ?? ''),
            dataInicio: filled($payload['data_inicio'] ?? null) ? (string) $payload['data_inicio'] : null,
            cpfCnpjEmitente: preg_replace('/\D/', '', (string) ($payload['cpf_cnpj_emitente'] ?? '')) ?: '',
            documentoTipo: strtoupper(trim((string) ($payload['documento']['tipo'] ?? ''))),
            documentoNumero: trim((string) ($payload['documento']['numero'] ?? '')),
            documentoSerie: trim((string) ($payload['documento']['serie'] ?? '')),
            cte: is_array($payload['cte'] ?? null) ? $payload['cte'] : null,
            nfe: is_array($payload['nfe'] ?? null) ? $payload['nfe'] : null,
            veiculo: is_array($payload['veiculo'] ?? null) ? $payload['veiculo'] : [],
            carretas: array_values(array_filter($payload['veiculo']['carretas'] ?? [], 'is_array')),
            contratado: is_array($payload['contratado'] ?? null) ? $payload['contratado'] : [],
            motorista: is_array($payload['motorista'] ?? null) ? $payload['motorista'] : [],
            remetente: is_array($payload['remetente'] ?? null) ? $payload['remetente'] : null,
            destinatario: is_array($payload['destinatario'] ?? null) ? $payload['destinatario'] : null,
            tomador: is_array($payload['tomador'] ?? null) ? $payload['tomador'] : null,
            codigoMunicipioOrigem: filled($payload['codigo_municipio_origem'] ?? null)
                ? (string) $payload['codigo_municipio_origem']
                : null,
            codigoMunicipioDestino: filled($payload['codigo_municipio_destino'] ?? null)
                ? (string) $payload['codigo_municipio_destino']
                : null,
            mercadoria: is_array($payload['mercadoria'] ?? null) ? $payload['mercadoria'] : null,
            pagamento: is_array($payload['pagamento'] ?? null) ? $payload['pagamento'] : [],
            parcelas: $parcelas,
            obs: filled($payload['obs'] ?? null) ? (string) $payload['obs'] : null,
        );
    }

    public function pagamentoNumero(string $key, float $default = 0): float
    {
        $value = $this->pagamento[$key] ?? null;

        return is_numeric($value) ? (float) $value : $default;
    }

    public function mercadoriaNumero(string $key, ?float $default = null): ?float
    {
        $value = $this->mercadoria[$key] ?? null;

        return is_numeric($value) ? (float) $value : $default;
    }

    public function somaParcelas(): float
    {
        return round(array_reduce(
            $this->parcelas,
            static fn (float $carry, CiotParcelaData $parcela) => $carry + $parcela->valor,
            0.0
        ), 2);
    }

    public function somaAdiantamentos(): float
    {
        return round(array_reduce(
            $this->parcelas,
            static fn (float $carry, CiotParcelaData $parcela) => $carry + ($parcela->isSaldo() ? 0 : $parcela->valor),
            0.0
        ), 2);
    }

    public function possuiParcelaSaldo(): bool
    {
        foreach ($this->parcelas as $parcela) {
            if ($parcela->isSaldo()) {
                return true;
            }
        }

        return false;
    }
}
