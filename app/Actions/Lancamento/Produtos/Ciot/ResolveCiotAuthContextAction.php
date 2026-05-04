<?php

namespace App\Actions\Lancamento\Produtos\Ciot;

use App\DTOs\Lancamento\Ciot\CiotAuthContext;
use App\DTOs\Lancamento\Ciot\CiotRequestData;
use App\Repositories\Lancamento\Ciot\CiotRepository;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ResolveCiotAuthContextAction
{
    public function __construct(
        private readonly CiotRepository $ciotRepository,
    ) {
    }

    public function execute(CiotAuthContext $baseContext, CiotRequestData $data): CiotAuthContext
    {
        $emitente = $this->resolveEmitente($data);

        if ($emitente === null) {
            throw new HttpException(422, "Campo 'cpf_cnpj_emitente' não foi encontrado.");
        }

        return $baseContext->withResolvedEntities(
            emitenteEmpresaUuid: (string) $emitente->uuid,
        );
    }

    private function resolveEmitente(CiotRequestData $data): ?object
    {
        return $this->ciotRepository->findEmpresaByCpfCnpj($data->cpfCnpjEmitente);
    }
}
