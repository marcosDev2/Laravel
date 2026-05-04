<?php

namespace App\DTOs\Lancamento\Ciot;

final class CiotAuthContext
{
    public function __construct(
        public readonly string $integracaoTokenUuid,
        public readonly string $contratanteTransportadoraUuid,
        public readonly ?string $contratanteCpfCnpj,
        public readonly string $contratanteRntrc,
        public readonly ?string $userUuid = null,
        public readonly ?string $emitenteEmpresaUuid = null,
    ) {
    }

    public static function integration(
        string $integracaoTokenUuid,
        string $contratanteTransportadoraUuid,
        ?string $contratanteCpfCnpj,
        string $contratanteRntrc,
    ): self {
        return new self(
            integracaoTokenUuid: $integracaoTokenUuid,
            contratanteTransportadoraUuid: $contratanteTransportadoraUuid,
            contratanteCpfCnpj: $contratanteCpfCnpj,
            contratanteRntrc: $contratanteRntrc,
        );
    }

    public function withResolvedEntities(
        string $emitenteEmpresaUuid,
    ): self {
        return new self(
            integracaoTokenUuid: $this->integracaoTokenUuid,
            contratanteTransportadoraUuid: $this->contratanteTransportadoraUuid,
            contratanteCpfCnpj: $this->contratanteCpfCnpj,
            contratanteRntrc: $this->contratanteRntrc,
            userUuid: $this->userUuid,
            emitenteEmpresaUuid: $emitenteEmpresaUuid,
        );
    }
}
