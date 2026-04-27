<?php

namespace App\Services\Comercial;

use App\Models\Comercial\Pipeline\Pipeline;
use App\Models\Comercial\Pipeline\PipelineContratoParticipante;
use DomainException;

class PipelineContratoSignatarioService
{
    /**
     * @return array<int, array{name:string,email:string,recipient_id:string,anchor:string,tipo:string,cpf_cnpj:string}>
     */
    public function resolveForEnvelope(Pipeline $pipeline): array
    {
        $signatarios = $this->resolveFromParticipantes($pipeline);

        if ($signatarios === []) {
            throw new DomainException('Informe ao menos um participante do contrato para enviar para assinatura.');
        }

        return $signatarios;
    }

    /**
     * @return array<int, array{name:string,email:string,recipient_id:string,anchor:string,tipo:string,cpf_cnpj:string}>
     */
    public function resolveForPreview(Pipeline $pipeline): array
    {
        return $this->resolveFromParticipantes($pipeline);
    }

    /**
     * @return array<int, array{name:string,email:string,recipient_id:string,anchor:string,tipo:string,cpf_cnpj:string}>
     */
    private function resolveFromParticipantes(Pipeline $pipeline): array
    {
        $tipoOrder = [
            'REPRESENTANTE_LEGAL' => 0,
            'FIADOR' => 1,
        ];

        return collect($pipeline->contratoParticipantes ?? [])
            ->sortBy(fn (PipelineContratoParticipante $participante): string => sprintf(
                '%02d-%s',
                $tipoOrder[$participante->tipo] ?? 99,
                $participante->nome
            ))
            ->values()
            ->map(function (PipelineContratoParticipante $participante, int $index): array {
                $recipientId = $index + 1;

                return [
                    'name' => $participante->nome,
                    'email' => $participante->email,
                    'recipient_id' => (string) $recipientId,
                    'anchor' => $this->anchorFor($recipientId),
                    'tipo' => $participante->tipo,
                    'cpf_cnpj' => $participante->cpf_cnpj,
                ];
            })
            ->all();
    }

    private function anchorFor(int $recipientId): string
    {
        return sprintf('/assinatura_%d/', $recipientId);
    }
}
