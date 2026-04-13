<?php

namespace App\Services\Email\Throttle;

/**
 * Aplica políticas de throughput por domínio de destinatário.
 */
class DomainRateLimitService
{
    /**
     * Resolve o domínio a partir do e-mail.
     */
    public function resolveDomain(string $email): string
    {
        return '';
    }

    /**
     * Verifica se o domínio pode receber novo envio agora.
     */
    public function canSend(string $domain, array $context = []): bool
    {
        return false;
    }

    /**
     * Consome capacidade do domínio informado.
     */
    public function consume(string $domain, array $context = []): void
    {
    }
}
