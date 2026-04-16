<?php

namespace App\Services\Comercial;

use App\Models\Comercial\Pipeline\Pipeline;
use DomainException;
use Illuminate\Support\Collection;

class PipelineContratoSignatarioService
{
    /**
     * @return array<int, array{name:string,email:string,recipient_id:string,anchor:string}>
     */
    public function resolveForEnvelope(Pipeline $pipeline): array
    {
        $signatarios = [];
        $recipientId = 1;

        $emailPrincipal = $this->resolvePrincipalEmail($pipeline->pessoa);
        if ($emailPrincipal === null) {
            throw new DomainException('Nenhum e-mail principal ativo foi encontrado para a pessoa da pipeline.');
        }

        $signatarios[] = [
            'name' => $this->displayName($pipeline),
            'email' => $emailPrincipal,
            'recipient_id' => (string) $recipientId,
            'anchor' => $this->anchorFor($recipientId),
        ];

        /** @var Collection<int, mixed> $socios */
        $socios = collect($pipeline->pessoa?->sociosVinculos ?? [])
            ->map(fn ($vinculo) => $vinculo->pessoaSocio)
            ->filter();

        foreach ($socios as $socio) {
            $email = $this->resolvePrincipalEmail($socio);
            if ($email === null) {
                continue;
            }

            $recipientId++;
            $signatarios[] = [
                'name' => (string) ($socio->nome ?? 'Socio'),
                'email' => $email,
                'recipient_id' => (string) $recipientId,
                'anchor' => $this->anchorFor($recipientId),
            ];
        }

        return $signatarios;
    }

    /**
     * @return array<int, array{name:string,email:string,recipient_id:string,anchor:string}>
     */
    public function resolveForPreview(Pipeline $pipeline): array
    {
        $signatarios = [];
        $recipientId = 1;

        $signatarios[] = [
            'name' => $this->displayName($pipeline),
            'email' => $this->resolvePrincipalEmail($pipeline->pessoa) ?? '-',
            'recipient_id' => (string) $recipientId,
            'anchor' => $this->anchorFor($recipientId),
        ];

        /** @var Collection<int, mixed> $socios */
        $socios = collect($pipeline->pessoa?->sociosVinculos ?? [])
            ->map(fn ($vinculo) => $vinculo->pessoaSocio)
            ->filter();

        foreach ($socios as $socio) {
            $recipientId++;
            $signatarios[] = [
                'name' => (string) ($socio->nome ?? 'Socio'),
                'email' => $this->resolvePrincipalEmail($socio) ?? '-',
                'recipient_id' => (string) $recipientId,
                'anchor' => $this->anchorFor($recipientId),
            ];
        }

        return $signatarios;
    }

    private function resolvePrincipalEmail(object|null $pessoa): ?string
    {
        if ($pessoa === null) {
            return null;
        }

        $email = collect($pessoa->emails ?? [])
            ->first(fn ($item): bool => (bool) ($item->ativo ?? false) && (bool) ($item->principal ?? false));

        return $email ? (string) $email->email : null;
    }

    private function displayName(Pipeline $pipeline): string
    {
        return (string) ($pipeline->pessoa?->juridica?->nome_fantasia
            ?: $pipeline->pessoa?->nome
            ?: $pipeline->nome_contato
            ?: 'cliente');
    }

    private function anchorFor(int $recipientId): string
    {
        return sprintf('/assinatura_%d/', $recipientId);
    }
}
