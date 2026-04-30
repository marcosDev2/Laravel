<?php

namespace App\Actions\Lancamento\Ciot;

use App\DTOs\Lancamento\Ciot\CiotAuthContext;
use App\DTOs\Lancamento\Ciot\CiotRequestData;
use App\Repositories\Lancamento\Ciot\CiotAggregateRepository;
use App\Repositories\Lancamento\Ciot\CiotRepository;
use App\Repositories\Lancamento\LancamentoRepository;
use App\Services\Lancamento\Ciot\Contracts\AnttGatewayInterface;
use App\Services\Lancamento\Ciot\Contracts\CiotGatewayInterface;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

class EmitCiotAction
{
    public function __construct(
        private readonly ResolveCiotAuthContextAction $resolveAuthContextAction,
        private readonly CiotRepository $repository,
        private readonly CiotAggregateRepository $aggregateRepository,
        private readonly LancamentoRepository $lancamentoRepository,
        private readonly AnttGatewayInterface $anttGateway,
        private readonly CiotGatewayInterface $ciotGateway,
    ) {
    }

    public function execute(array $payload, CiotAuthContext $baseContext): array
    {
        $data = CiotRequestData::fromArray($payload);
        $context = $this->resolveAuthContextAction->execute($baseContext, $data);

        $produtoUuid = $this->validateBusinessRules($data, $context);

        return DB::transaction(function () use ($data, $context, $produtoUuid) {
            $lancamentoUuid = $this->lancamentoRepository->createLancamento([
                'numero_doc' => $data->documentoNumero,
                'produto_uuid' => $produtoUuid,
            ]);

            $numeroUnico = $this->lancamentoRepository->findNumeroUnicoByUuid($lancamentoUuid);

            if ($numeroUnico === null) {
                throw new HttpException(500, 'Numero unico do lancamento nao foi gerado.');
            }

            $integrationResponse = $this->ciotGateway->emitir($data, $context, $numeroUnico);
            $persisted = $this->aggregateRepository->persist($lancamentoUuid, $data, $context, $integrationResponse);

            return [
                'data' => [
                    'lancamento_uuid' => $persisted['lancamento_uuid'],
                    'lancamento_item_uuids' => $persisted['lancamento_item_uuids'],
                    'ciot_numero' => $integrationResponse['numero'],
                    'inteiro_base' => $integrationResponse['inteiro_base'],
                    'protocolo_antt' => $integrationResponse['protocolo_antt'],
                    'tipo_operacao' => $integrationResponse['tipo_operacao'],
                ],
            ];
        });
    }

    private function validateBusinessRules(CiotRequestData $data, CiotAuthContext $context): string
    {
        $produtoUuid = $this->repository->findProdutoUuidByCodigo($data->tipoProduto);

        if ($produtoUuid === null) {
            throw new HttpException(422, 'Produto de CIOT nao encontrado.');
        }

        if ($data->tipoViagem === 3 && $this->repository->hasTipo3Pendencia(
            (string) $context->contratanteTransportadoraUuid,
            (string) ($data->contratado['cpf_cnpj'] ?? ''),
            (string) ($data->contratado['rntrc'] ?? ''),
        )) {
            throw new HttpException(422, 'Nao pode haver CIOT pendente anterior para o mesmo contratado + contratante.');
        }

        $this->validateDocumentoDuplicado($data, $context);

        $this->anttGateway->validateTransportador($data, $context);

        $veiculos = [[
            'placa' => strtoupper((string) ($data->veiculo['placa'] ?? '')),
            'rntrc' => preg_replace('/\D/', '', (string) ($data->veiculo['rntrc'] ?? '')),
        ]];

        foreach ($data->carretas as $carreta) {
            $veiculos[] = [
                'placa' => strtoupper((string) ($carreta['placa'] ?? '')),
                'rntrc' => preg_replace('/\D/', '', (string) ($carreta['rntrc'] ?? '')),
            ];
        }

        $this->anttGateway->validateFrota($data, $context);

        if ($data->tipoViagem === 3) {
            $placas = array_map(static fn (array $veiculo) => $veiculo['placa'], $veiculos);
            $conflitos = $this->repository->placasEmConflitoTipo3(
                $placas,
                (string) $context->contratanteTransportadoraUuid,
                (string) ($data->contratado['cpf_cnpj'] ?? ''),
                (string) ($data->contratado['rntrc'] ?? ''),
            );

            if ($conflitos !== []) {
                throw new HttpException(422, 'Existe conflito de veiculos em CIOTs abertos.');
            }
        }

        return $produtoUuid;
    }

    private function validateDocumentoDuplicado(CiotRequestData $data, CiotAuthContext $context): void
    {
        $documentoDuplicado = $this->repository->documentoDuplicado(
            (string) $context->contratanteTransportadoraUuid,
            'DOCUMENTO',
            $data->documentoNumero,
            $data->documentoSerie !== '' ? $data->documentoSerie : null,
        );

        if ($documentoDuplicado && $data->documentoTipo === 'CTE') {
            throw new HttpException(422, 'Ciot já existente para o número do CT-e.');
        }

        if ($documentoDuplicado) {
            throw new HttpException(422, 'Documento já existente para o contratante informado.');
        }

        if ($data->cte === null || ! filled($data->cte['numero'] ?? null)) {
            return;
        }

        $duplicado = $this->repository->documentoDuplicado(
            (string) $context->contratanteTransportadoraUuid,
            'CTE',
            (string) $data->cte['numero'],
            filled($data->cte['serie'] ?? null) ? (string) $data->cte['serie'] : null,
        );

        if ($duplicado) {
            throw new HttpException(422, 'Ciot já existente para o número do CT-e.');
        }
    }
}
