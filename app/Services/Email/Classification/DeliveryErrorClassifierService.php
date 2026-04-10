<?php

namespace App\Services\Email\Classification;

use Throwable;

/**
 * Classifica falhas de entrega em temporárias ou permanentes.
 *
 * Heurísticas suportadas:
 * - códigos SMTP 4xx => temporário
 * - códigos SMTP 5xx => permanente
 * - timeout / conexão => temporário
 * - destinatário inválido / mailbox inexistente => permanente
 */
class DeliveryErrorClassifierService
{
    /**
     * Classifica uma exceção de entrega e devolve metadados operacionais.
     *
     * @return array{
     *     classification:string,
     *     smtp_code:?string,
     *     retryable:bool,
     *     suppression:bool,
     *     error_code:string,
     *     suppression_reason:?string
     * }
     */
    public function classify(Throwable $throwable, array $context = []): array
    {
        $message = mb_strtolower($throwable->getMessage());
        $smtpCode = $this->extractSmtpCode($throwable->getMessage(), $context);

        if ($this->isTemporary($message, $smtpCode)) {
            return [
                'classification' => 'temporary',
                'smtp_code' => $smtpCode,
                'retryable' => true,
                'suppression' => false,
                'error_code' => 'temporary_delivery_failure',
                'suppression_reason' => null,
            ];
        }

        if ($this->isPermanent($message, $smtpCode)) {
            return [
                'classification' => 'permanent',
                'smtp_code' => $smtpCode,
                'retryable' => false,
                'suppression' => true,
                'error_code' => 'permanent_delivery_failure',
                'suppression_reason' => 'hard_bounce',
            ];
        }

        return [
            'classification' => 'temporary',
            'smtp_code' => $smtpCode,
            'retryable' => true,
            'suppression' => false,
            'error_code' => 'unknown_delivery_failure',
            'suppression_reason' => null,
        ];
    }

    /**
     * Indica se a falha aceita retry.
     */
    public function shouldRetry(string $classification): bool
    {
        return $classification === 'temporary';
    }

    /**
     * Indica se a falha deve gerar supressão.
     */
    public function shouldSuppress(string $classification): bool
    {
        return $classification === 'permanent';
    }

    /**
     * Extrai o código SMTP do contexto ou da mensagem da exceção.
     */
    private function extractSmtpCode(string $message, array $context = []): ?string
    {
        if (isset($context['smtp_code']) && is_scalar($context['smtp_code'])) {
            $smtpCode = trim((string) $context['smtp_code']);

            if ($smtpCode !== '') {
                return $smtpCode;
            }
        }

        if (preg_match('/\b([245]\d{2})\b/', $message, $matches) === 1) {
            return $matches[1];
        }

        return null;
    }

    /**
     * Heurísticas para falhas temporárias.
     */
    private function isTemporary(string $message, ?string $smtpCode): bool
    {
        if ($smtpCode !== null && str_starts_with($smtpCode, '4')) {
            return true;
        }

        $patterns = [
            'timeout',
            'timed out',
            'connection timed out',
            'connection reset',
            'connection refused',
            'could not connect',
            'temporary failure',
            'temporarily unavailable',
            'try again later',
            'rate limit',
            'throttl',
        ];

        foreach ($patterns as $pattern) {
            if (str_contains($message, $pattern)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Heurísticas para falhas permanentes.
     */
    private function isPermanent(string $message, ?string $smtpCode): bool
    {
        if ($smtpCode !== null && str_starts_with($smtpCode, '5')) {
            return true;
        }

        $patterns = [
            'user unknown',
            'mailbox unavailable',
            'invalid recipient',
            'recipient address rejected',
            'no such user',
            'unknown user',
            'address rejected',
            'domain not found',
            'relay access denied',
            'mailbox not found',
        ];

        foreach ($patterns as $pattern) {
            if (str_contains($message, $pattern)) {
                return true;
            }
        }

        return false;
    }
}
