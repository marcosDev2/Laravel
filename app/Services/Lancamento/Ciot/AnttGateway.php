<?php

namespace App\Services\Lancamento\Ciot;

use App\Exceptions\ExternalIntegrationException;
use App\DTOs\Lancamento\Ciot\CiotAuthContext;
use App\DTOs\Lancamento\Ciot\CiotRequestData;
use App\Services\Lancamento\Ciot\Contracts\AnttGatewayInterface;
use App\Services\Lancamento\Ciot\Support\AnttPayloadMapper;
use App\Services\Lancamento\Ciot\Support\AnttResponse;
use Symfony\Component\HttpKernel\Exception\HttpException;

class AnttGateway implements AnttGatewayInterface
{
    public function __construct(
        private readonly AnttHttpClient $client,
        private readonly AnttPayloadMapper $payloadMapper,
    ) {
    }

    public function validateTransportador(CiotRequestData $data, CiotAuthContext $context): void
    {
        $this->assertContratanteConfigurado($context);
        $payload = $this->payloadMapper->mapConsultarSituacaoTransportador($data, $context);

        $response = $this->client->post(
            'ConsultarSituacaoTransportador',
            $payload
        );

        $this->assertValidQueryResponse(
            $response,
            'O RNTRC do contratado precisa estar ativo na ANTT.',
            'ConsultarSituacaoTransportador',
            $payload,
        );
    }

    public function validateFrota(CiotRequestData $data, CiotAuthContext $context): void
    {
        $this->assertContratanteConfigurado($context);
        $payload = $this->payloadMapper->mapConsultarFrotaTransportador($data, $context);

        $response = $this->client->post(
            'ConsultarFrotaTransportador',
            $payload
        );

        $this->assertValidQueryResponse(
            $response,
            'O sistema consulta a frota na ANTT.',
            'ConsultarFrotaTransportador',
            $payload,
        );
    }

    private function assertContratanteConfigurado(CiotAuthContext $context): void
    {
        if (! filled($context->contratanteCpfCnpj)) {
            throw new HttpException(422, 'Transportadora contratante nao encontrada.');
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function assertValidQueryResponse(
        AnttResponse $response,
        string $fallbackMessage,
        string $operation,
        array $payload,
    ): void
    {
        if ($response->isContingency()) {
            throw new ExternalIntegrationException(
                422,
                'ANTT em contingencia. Tente novamente mais tarde.',
                $operation,
                $payload,
                $response->payload,
                $response->httpStatus,
            );
        }

        if (! $response->isQuerySuccess()) {
            throw new ExternalIntegrationException(
                422,
                $response->messageOr($fallbackMessage),
                $operation,
                $payload,
                $response->payload,
                $response->httpStatus,
            );
        }
    }
}
