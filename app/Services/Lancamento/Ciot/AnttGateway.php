<?php

namespace App\Services\Lancamento\Ciot;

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

        $response = $this->client->post(
            'ConsultarSituacaoTransportador',
            $this->payloadMapper->mapConsultarSituacaoTransportador($data, $context)
        );

        $this->assertValidQueryResponse($response, 'O RNTRC do contratado precisa estar ativo na ANTT.');
    }

    public function validateFrota(CiotRequestData $data, CiotAuthContext $context): void
    {
        $this->assertContratanteConfigurado($context);

        $response = $this->client->post(
            'ConsultarFrotaTransportador',
            $this->payloadMapper->mapConsultarFrotaTransportador($data, $context)
        );

        $this->assertValidQueryResponse($response, 'O sistema consulta a frota na ANTT.');
    }

    private function assertContratanteConfigurado(CiotAuthContext $context): void
    {
        if (! filled($context->contratanteCpfCnpj)) {
            throw new HttpException(422, 'Transportadora contratante nao encontrada.');
        }
    }

    private function assertValidQueryResponse(AnttResponse $response, string $fallbackMessage): void
    {
        if ($response->isContingency()) {
            throw new HttpException(422, 'ANTT em contingencia. Tente novamente mais tarde.');
        }

        if (! $response->isQuerySuccess()) {
            throw new HttpException(422, $response->messageOr($fallbackMessage));
        }
    }
}
