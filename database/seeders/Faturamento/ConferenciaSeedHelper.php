<?php

namespace Database\Seeders\Faturamento;

class ConferenciaSeedHelper
{
    public const TIPO_SD = 'e1616344-d559-4ee7-9363-501de9e934e8';
    public const TIPO_AD = '4e9b2ea3-d1b4-479c-a609-482ef70a2fbd';
    public const TIPO_AD1 = '2c2b5193-3091-496a-84f6-923682035fa4';
    public const TIPO_AD2 = '28a05147-d9ff-4966-bd93-ebfe3e0cb124';

    public const EMPRESA_A = '7f45edf1-8d21-4603-9ab6-0a181780fe7e';
    public const EMPRESA_B = '4d15719d-089c-474f-9c5a-6de7e704d504';

    public const TRANSPORTADORA_EMPRESA_A = 'e239f90d-8cec-4ad1-97e6-c02df0de3275';
    public const TRANSPORTADORA_EMPRESA_B = 'c554a3d2-ac43-48fe-9c80-d720525a23eb';
    public const TRANSPORTADORA_EMPRESA_C = 'aec67630-3226-4def-b579-a3fd754398a9';
    public const TRANSPORTADORA_EMPRESA_D = '4304e3fb-7ea9-470e-9552-7ffaea2775b9';

    public const BENEFICIARIO_A = 'a50cabf7-ecd6-4afd-81bd-c232026195f7';
    public const BENEFICIARIO_B = '093cbadf-2b28-44ea-a202-44b97e8ba4bb';

    public const CNPJ_A = '37168145000106';
    public const CNPJ_B = '04369329000185';

    public const PRODUTO_CIOT = '4bb65ad7-3beb-4b78-986c-8ee2d8d7018f';
    public const PRODUTO_FRETE_DIGITAL = 'fec992f7-42a8-479e-9d5c-d3a20009baa3';
    public const PRODUTO_DOC_FRETE = '44dbc15c-819a-4427-ac7c-c90fb652119e';

    public static function uuid(string $seed): string
    {
        $hash = md5($seed);

        return sprintf(
            '%s-%s-%s-%s-%s',
            substr($hash, 0, 8),
            substr($hash, 8, 4),
            substr($hash, 12, 4),
            substr($hash, 16, 4),
            substr($hash, 20, 12)
        );
    }

    public static function numeroDocs(int $count = 10): array
    {
        $docs = [];
        for ($i = 1; $i <= $count; $i++) {
            $docs[] = sprintf('DOC-%03d', $i);
        }

        return $docs;
    }

    public static function produtos(): array
    {
        return [
            self::PRODUTO_CIOT,
            self::PRODUTO_FRETE_DIGITAL,
            self::PRODUTO_DOC_FRETE,
        ];
    }

    public static function transportadoras(): array
    {
        return [
            self::TRANSPORTADORA_EMPRESA_A,
            self::TRANSPORTADORA_EMPRESA_B,
            self::TRANSPORTADORA_EMPRESA_C,
            self::TRANSPORTADORA_EMPRESA_D,
        ];
    }
}
