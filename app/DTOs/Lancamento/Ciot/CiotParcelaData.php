<?php

namespace App\DTOs\Lancamento\Ciot;

final class CiotParcelaData
{
    public function __construct(
        public readonly string $tipo,
        public readonly float $valor,
        public readonly ?string $dataLiberacao,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            tipo: strtoupper(trim((string) ($data['tipo'] ?? ''))),
            valor: (float) ($data['valor'] ?? 0),
            dataLiberacao: filled($data['data_liberacao'] ?? null)
                ? (string) $data['data_liberacao']
                : null,
        );
    }

    public function isSaldo(): bool
    {
        return $this->tipo === 'SD';
    }
}
