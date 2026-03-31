<?php

namespace App\Actions\Lancamento\DTOs;

final class LancamentoData
{
    /**
     * @param  array<int, mixed>  $arquivos
     */
    public function __construct(
        public readonly string $produtoUuid,
        public readonly string $numeroDoc,
        public readonly ?string $empresaUuid = null,
        public readonly ?string $transportadoraUuid = null,
        public readonly ?string $tipoDocumentoUuid = null,
        public readonly ?float $valor = null,
        public readonly ?float $pesoChegada = null,
        public readonly array $arquivos = [],
        public readonly ?string $usuarioUuid = null,
        public readonly ?string $empresaCpfCnpj = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            produtoUuid: (string) $data['produto_uuid'],
            numeroDoc: (string) $data['numero_doc'],
            empresaUuid: isset($data['empresa_uuid']) && is_string($data['empresa_uuid']) ? $data['empresa_uuid'] : null,
            transportadoraUuid: isset($data['transportadora_uuid']) && is_string($data['transportadora_uuid']) ? $data['transportadora_uuid'] : null,
            tipoDocumentoUuid: isset($data['tipo_documento_uuid']) && is_string($data['tipo_documento_uuid']) ? $data['tipo_documento_uuid'] : null,
            valor: isset($data['valor']) && $data['valor'] !== null && $data['valor'] !== '' ? (float) $data['valor'] : null,
            pesoChegada: isset($data['peso_chegada']) && $data['peso_chegada'] !== null && $data['peso_chegada'] !== '' ? (float) $data['peso_chegada'] : null,
            arquivos: is_array($data['arquivos'] ?? null) ? $data['arquivos'] : [],
        );
    }

    /**
     * @param  array<int, mixed>  $arquivos
     */
    public function withResolvedContext(
        string $usuarioUuid,
        string $empresaUuid,
        string $empresaCpfCnpj,
        array $arquivos = [],
    ): self {
        return new self(
            produtoUuid: $this->produtoUuid,
            numeroDoc: $this->numeroDoc,
            empresaUuid: $empresaUuid,
            transportadoraUuid: $this->transportadoraUuid,
            tipoDocumentoUuid: $this->tipoDocumentoUuid,
            valor: $this->valor,
            pesoChegada: $this->pesoChegada,
            arquivos: $arquivos !== [] ? $arquivos : $this->arquivos,
            usuarioUuid: $usuarioUuid,
            empresaCpfCnpj: $empresaCpfCnpj,
        );
    }
}
