<?php

namespace App\Exceptions;

use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

class ExternalIntegrationException extends HttpException
{
    /**
     * @param  array<string, mixed>  $integrationRequestPayload
     * @param  array<string, mixed>|null  $integrationResponsePayload
     */
    public function __construct(
        int $statusCode,
        string $message,
        public readonly string $operation,
        public readonly array $integrationRequestPayload = [],
        public readonly ?array $integrationResponsePayload = null,
        public readonly ?int $integrationHttpStatus = null,
        public readonly ?string $endpoint = null,
        ?Throwable $previous = null,
        array $headers = [],
        int $code = 0,
    ) {
        parent::__construct($statusCode, $message, $previous, $headers, $code);
    }
}
