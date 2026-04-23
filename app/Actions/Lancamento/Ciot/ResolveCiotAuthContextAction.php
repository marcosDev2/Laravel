<?php

namespace App\Actions\Lancamento\Ciot;

use App\DTOs\Lancamento\Ciot\CiotAuthContext;
use App\DTOs\Lancamento\Ciot\CiotRequestData;
use App\Repositories\Lancamento\Ciot\CiotRepository;
use App\Repositories\Lancamento\IntegracaoAcessoRepository;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ResolveCiotAuthContextAction
{
    public function __construct(
        private readonly CiotRepository $ciotRepository,
        private readonly IntegracaoAcessoRepository $integracaoAcessoRepository,
    ) {
    }

    public function execute(CiotAuthContext $baseContext, CiotRequestData $data): CiotAuthContext
    {
        $emitente = $this->ciotRepository->findEmpresaByCpfCnpj($data->cpfCnpjEmitente);

        if ($emitente === null) {
            throw new HttpException(422, "Campo 'cpf_cnpj_emitente' não foi encontrado.");
        }

        $contratadoCpfCnpj = preg_replace('/\D/', '', (string) ($data->contratado['cpf_cnpj'] ?? ''));
        $contratado = $this->ciotRepository->findTransportadoraByCpfCnpj($contratadoCpfCnpj);

        if ($contratado === null) {
            throw new HttpException(422, 'Transportadora contratada não encontrada.');
        }

        if ($baseContext->mode === 'integration') {
            $contratanteUuid = (string) $baseContext->contratanteTransportadoraUuid;
            $contratante = $contratanteUuid !== ''
                ? $this->ciotRepository->findTransportadoraByUuid($contratanteUuid)
                : null;

            if (! in_array($emitente->uuid, $baseContext->emitenteUuids, true)) {
                throw new HttpException(422, "Campo 'cpf_cnpj_emitente' não foi encontrado.");
            }

            return $baseContext->withResolvedEntities(
                integracaoAcessoUuid: (string) $baseContext->integracaoAcessoUuid,
                contratanteTransportadoraUuid: (string) $baseContext->contratanteTransportadoraUuid,
                contratanteCpfCnpj: $contratante?->cpf_cnpj,
                contratanteRntrc: (string) $baseContext->contratanteRntrc,
                emitenteUuids: $baseContext->emitenteUuids,
                emitenteEmpresaUuid: (string) $emitente->uuid,
                contratadoTransportadoraUuid: (string) $contratado->uuid,
            );
        }

        $acesso = $this->integracaoAcessoRepository->findActiveByProdutoAndEmitenteUuid('CIOT', (string) $emitente->uuid);

        if ($acesso === null) {
            throw new HttpException(422, 'Transportadora não liberada para emissão de ciot.');
        }

        $emitenteUuids = $this->integracaoAcessoRepository->emitenteUuids($acesso->uuid);
        $contratante = $this->ciotRepository->findTransportadoraByUuid((string) $acesso->transportadora_uuid);

        return $baseContext->withResolvedEntities(
            integracaoAcessoUuid: $acesso->uuid,
            contratanteTransportadoraUuid: $acesso->transportadora_uuid,
            contratanteCpfCnpj: $contratante?->cpf_cnpj,
            contratanteRntrc: (string) data_get($acesso->parametros ?? [], 'contratante_rntrc'),
            emitenteUuids: $emitenteUuids,
            emitenteEmpresaUuid: (string) $emitente->uuid,
            contratadoTransportadoraUuid: (string) $contratado->uuid,
        );
    }
}
