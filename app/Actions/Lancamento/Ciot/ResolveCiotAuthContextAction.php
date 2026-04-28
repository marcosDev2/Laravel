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
        $emitente = $this->resolveEmitente($baseContext, $data);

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

            return $baseContext->withResolvedEntities(
                integracaoAcessoUuid: $baseContext->integracaoAcessoUuid,
                integracaoTokenUuid: $baseContext->integracaoTokenUuid,
                contratanteTransportadoraUuid: (string) $baseContext->contratanteTransportadoraUuid,
                contratanteCpfCnpj: $contratante?->cpf_cnpj,
                contratanteRntrc: (string) $baseContext->contratanteRntrc,
                emitenteUuids: $baseContext->emitenteUuids,
                emitenteEmpresaUuid: (string) $emitente->uuid,
                contratadoTransportadoraUuid: (string) $contratado->uuid,
            );
        }

        $acesso = $this->integracaoAcessoRepository->findActiveByProdutoAndEmitenteUuid('CIOT', (string) $emitente->pessoa_uuid);

        if ($acesso === null) {
            throw new HttpException(422, 'Transportadora não liberada para emissão de ciot.');
        }

        $emitenteUuids = $this->integracaoAcessoRepository->emitenteUuids($acesso->uuid);
        $contratante = $this->ciotRepository->findTransportadoraByUuid((string) $acesso->pessoa_uuid);

        return $baseContext->withResolvedEntities(
            integracaoAcessoUuid: $acesso->uuid,
            integracaoTokenUuid: null,
            contratanteTransportadoraUuid: $acesso->pessoa_uuid,
            contratanteCpfCnpj: $contratante?->cpf_cnpj,
            contratanteRntrc: (string) data_get($acesso->parametros ?? [], 'contratante_rntrc'),
            emitenteUuids: $emitenteUuids,
            emitenteEmpresaUuid: (string) $emitente->uuid,
            contratadoTransportadoraUuid: (string) $contratado->uuid,
        );
    }

    private function resolveEmitente(CiotAuthContext $baseContext, CiotRequestData $data): ?object
    {
        $emitente = $this->ciotRepository->findEmpresaByCpfCnpj($data->cpfCnpjEmitente);
        $emitenteUuids = array_values(array_filter(
            $baseContext->emitenteUuids,
            static fn (mixed $uuid) => filled($uuid)
        ));

        if ($emitenteUuids === []) {
            return $emitente;
        }

        if ($emitente !== null) {
            if (in_array((string) $emitente->pessoa_uuid, $emitenteUuids, true)) {
                return $emitente;
            }

            if ($baseContext->mode === 'integration') {
                throw new HttpException(403, 'Transportadora informada nao corresponde ao token de integracao.');
            }

            throw new HttpException(422, 'Emitente informado nao pertence ao acesso de integracao.');
        }

        foreach ($emitenteUuids as $emitenteUuid) {
            $emitente = $this->ciotRepository->findEmpresaByPessoaUuid((string) $emitenteUuid);

            if ($emitente !== null) {
                return $emitente;
            }
        }

        return null;
    }
}
