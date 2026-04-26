<?php

namespace App\DTOs\Lancamento\Ciot;

final class CiotAuthContext
{
    /**
     * @param  array<int, string>  $emitenteUuids
     */
    public function __construct(
        public readonly string $mode,
        public readonly ?string $integracaoAcessoUuid = null,
        public readonly ?string $integracaoTokenUuid = null,
        public readonly ?string $contratanteTransportadoraUuid = null,
        public readonly ?string $contratanteCpfCnpj = null,
        public readonly ?string $contratanteRntrc = null,
        public readonly array $emitenteUuids = [],
        public readonly ?string $userUuid = null,
        public readonly ?string $emitenteEmpresaUuid = null,
        public readonly ?string $contratadoTransportadoraUuid = null,
    ) {
    }

    /**
     * @param  array<int, string>  $emitenteUuids
     */
    public static function sanctum(?string $userUuid): self
    {
        return new self(
            mode: 'sanctum',
            userUuid: $userUuid,
        );
    }

    /**
     * @param  array<int, string>  $emitenteUuids
     */
    public static function integration(
        ?string $integracaoAcessoUuid,
        ?string $integracaoTokenUuid,
        string $contratanteTransportadoraUuid,
        ?string $contratanteCpfCnpj,
        string $contratanteRntrc,
        array $emitenteUuids,
    ): self {
        return new self(
            mode: 'integration',
            integracaoAcessoUuid: $integracaoAcessoUuid,
            integracaoTokenUuid: $integracaoTokenUuid,
            contratanteTransportadoraUuid: $contratanteTransportadoraUuid,
            contratanteCpfCnpj: $contratanteCpfCnpj,
            contratanteRntrc: $contratanteRntrc,
            emitenteUuids: $emitenteUuids,
        );
    }

    /**
     * @param  array<int, string>  $emitenteUuids
     */
    public function withResolvedEntities(
        ?string $integracaoAcessoUuid,
        ?string $integracaoTokenUuid,
        string $contratanteTransportadoraUuid,
        ?string $contratanteCpfCnpj,
        string $contratanteRntrc,
        array $emitenteUuids,
        string $emitenteEmpresaUuid,
        string $contratadoTransportadoraUuid,
    ): self {
        return new self(
            mode: $this->mode,
            integracaoAcessoUuid: $integracaoAcessoUuid,
            integracaoTokenUuid: $integracaoTokenUuid,
            contratanteTransportadoraUuid: $contratanteTransportadoraUuid,
            contratanteCpfCnpj: $contratanteCpfCnpj,
            contratanteRntrc: $contratanteRntrc,
            emitenteUuids: $emitenteUuids,
            userUuid: $this->userUuid,
            emitenteEmpresaUuid: $emitenteEmpresaUuid,
            contratadoTransportadoraUuid: $contratadoTransportadoraUuid,
        );
    }
}
