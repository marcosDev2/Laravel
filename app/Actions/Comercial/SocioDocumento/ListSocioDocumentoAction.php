<?php

namespace App\Actions\Comercial\SocioDocumento;

use App\Actions\Comercial\SocioDocumento\Concerns\FormatsSocioDocumento;
use App\Repositories\Comercial\SocioDocumentoRepository;
use App\Repositories\Crm\SocioRepository;
use DomainException;

class ListSocioDocumentoAction
{
    use FormatsSocioDocumento;

    public function __construct(
        private readonly SocioRepository $socioRepository,
        private readonly SocioDocumentoRepository $repository
    ) {
    }

    public function execute(string $socioUuid): array
    {
        $socio = $this->socioRepository->findByPessoaUuid($socioUuid);

        if ($socio === null) {
            throw new DomainException('O socio informado nao foi encontrado.');
        }

        $socio->loadMissing('pessoa');

        return $this->formatSocioDocumentos(
            $socio,
            $this->repository->findActiveBySocioPessoaUuid($socio->pessoa_uuid)
        );
    }
}
