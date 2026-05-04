<?php

namespace App\Services\Lancamento\Ciot;

use App\Exceptions\ExternalIntegrationException;
use App\DTOs\Lancamento\Ciot\CiotAuthContext;
use App\DTOs\Lancamento\Ciot\CiotRequestData;
use App\Services\Lancamento\Ciot\Contracts\CiotGatewayInterface;
use App\Services\Lancamento\Ciot\Support\AnttOperationIdGenerator;
use App\Services\Lancamento\Ciot\Support\AnttPayloadMapper;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpKernel\Exception\HttpException;

class AnttCiotGateway implements CiotGatewayInterface
{
    public function __construct(
        private readonly AnttHttpClient $client,
        private readonly AnttPayloadMapper $payloadMapper,
        private readonly AnttOperationIdGenerator $operationIdGenerator,
    ) {
    }

    public function emitir(CiotRequestData $data, CiotAuthContext $context, int $numeroUnico): array
    {
        if (! filled($context->contratanteCpfCnpj)) {
            throw new HttpException(422, 'Transportadora contratante nao encontrada.');
        }

        $dataDeclaracao = Carbon::now('America/Sao_Paulo');
        $inteiroBase = $this->operationIdGenerator->generate($numeroUnico, $dataDeclaracao);
        $payload = $this->payloadMapper->mapDeclaracaoOperacaoTransporte(
            $data,
            $context,
            $inteiroBase,
            $dataDeclaracao->format('Y-m-d H:i:s')
        );
        $response = $this->client->post(
            'DeclaracaoOperacaoTransporte',
            $payload
        );

        if ($response->isContingency()) {
            throw new ExternalIntegrationException(
                422,
                'ANTT em contingencia para declaracao de CIOT.',
                'DeclaracaoOperacaoTransporte',
                $payload,
                $response->payload,
                $response->httpStatus,
            );
        }

        if (! $response->isDeclaracaoSuccess()) {
            throw new ExternalIntegrationException(
                422,
                $response->messageOr('Falha ao declarar CIOT na ANTT.'),
                'DeclaracaoOperacaoTransporte',
                $payload,
                $response->payload,
                $response->httpStatus,
            );
        }

        $codigoVerificador = $response->codigoVerificador();

        if (! filled($codigoVerificador)) {
            throw new ExternalIntegrationException(
                422,
                'Resposta da ANTT sem CodigoVerificador.',
                'DeclaracaoOperacaoTransporte',
                $payload,
                $response->payload,
                $response->httpStatus,
            );
        }

        return [
            'numero' => $inteiroBase.$codigoVerificador,
            'inteiro_base' => $inteiroBase,
            'protocolo_antt' => $response->protocolo(),
            'tipo_operacao' => $data->tipoViagem === 3 ? 'TAC_AGREGADO' : 'PADRAO',
            'payload_resposta' => $response->payload,
        ];
    }

    public function cancelar(string $ciotNumero, string $motivo): array
    {
        $payload = $this->payloadMapper->mapCancelamentoOperacaoTransporte($ciotNumero, $motivo);
        $response = $this->client->post(
            'CancelamentoOperacaoTransporte',
            $payload
        );

        if ($response->isContingency()) {
            throw new ExternalIntegrationException(
                422,
                'ANTT em contingencia para cancelamento de CIOT.',
                'CancelamentoOperacaoTransporte',
                $payload,
                $response->payload,
                $response->httpStatus,
            );
        }

        if (! $response->isCancelamentoSuccess()) {
            throw new ExternalIntegrationException(
                422,
                $response->messageOr('Falha ao cancelar CIOT na ANTT.'),
                'CancelamentoOperacaoTransporte',
                $payload,
                $response->payload,
                $response->httpStatus,
            );
        }

        return [
            'protocolo_antt' => $response->protocolo(),
            'payload_resposta' => $response->payload,
        ];
    }

    public function encerrar(string $ciotNumero, int $tipoViagem, array $payload): array
    {
        $payload = $this->payloadMapper->mapEncerramentoOperacaoTransporte($ciotNumero, $tipoViagem, $payload);
        $response = $this->client->post(
            'EncerramentoOperacaoTransporte',
            $payload
        );

        if ($response->isContingency()) {
            throw new ExternalIntegrationException(
                422,
                'ANTT em contingencia para encerramento de CIOT.',
                'EncerramentoOperacaoTransporte',
                $payload,
                $response->payload,
                $response->httpStatus,
            );
        }

        if (! $response->isEncerramentoSuccess()) {
            throw new ExternalIntegrationException(
                422,
                $response->messageOr('Falha ao encerrar CIOT na ANTT.'),
                'EncerramentoOperacaoTransporte',
                $payload,
                $response->payload,
                $response->httpStatus,
            );
        }

        return [
            'protocolo_antt' => $response->protocolo(),
            'payload_resposta' => $response->payload,
        ];
    }
}
