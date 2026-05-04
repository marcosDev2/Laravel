<?php

namespace Database\Seeders\Faturamento;

final class CiotSeedHelper
{
    public const LANCAMENTO_UUID = '35374b31-2511-1552-0350-cc573d6510dd';
    public const LANCAMENTO_NUMERO_UNICO = 123;
    public const ITEM_SD_UUID = '6ffef504-53ae-4f2e-dfca-c1477f590a4d';
    public const ITEM_AD_UUID = '721924a0-97cc-e405-0a1e-d61683ca4bec';
    public const ITEM_AD1_UUID = '9225ad91-51bb-9c51-a5e4-0eb29f9a2ce8';
    public const VEICULO_CAVALO_UUID = 'c659b012-f31d-1f8e-b74b-65cd8e91f7f2';
    public const VEICULO_CARRETA_UUID = '3dfcc0f6-6b7c-4cec-e472-65796e43130c';
    public const DETALHE_VEICULO_CAVALO_UUID = '3e178de0-39dd-dedf-5d91-bfbff4f8c4a4';
    public const DETALHE_VEICULO_CARRETA_UUID = 'a387d58b-cd6f-d2d2-c275-f5704aa5b7c7';
    public const INTEGRACAO_UUID = '59372395-f9ff-32cf-662f-40a8c61fbc0b';
    public const DOCUMENTO_REFERENCIA_UUID = '31cde3f7-ee53-0e65-4f3f-dfe0a96f5de8';
    public const CIOT_REFERENCIA_UUID = '1d2900d0-371e-c3dd-bfd3-87bc4832ac96';
    public const CTE_REFERENCIA_UUID = 'a1544395-bf42-aec1-c1b7-4bfebcf5a7e4';
    public const NFE_REFERENCIA_UUID = '399e8ff8-d7f8-b801-d28e-f6c1bb8c3646';
    public const PRODUTO_ROW_UUID = '271fd391-4fd3-f6a9-2f39-af8fcb6b3f9c';

    public const CONTRATANTE_PESSOA_UUID = 'e239f90d-8cec-4ad1-97e6-c02df0de3275';
    public const CONTRATANTE_EMPRESA_UUID = '3adb9a9b-84a6-4973-9ad0-41b7426356ee';
    public const CONTRATANTE_CPF_CNPJ = '33333333000173';
    public const CONTRATANTE_RNTRC = '999000111';

    public const CIOT_NUMERO = '441000000123';
    public const PROTOCOLO_ANTT = 'PROTOCOLO-CIOT-SEED-001';
    public const DOCUMENTO_NUMERO = '12345';
    public const DOCUMENTO_SERIE = '1';
    public const TIPO_OPERACAO = 'PADRAO';
    public const ORIGEM_IBGE = 5002704;
    public const DESTINO_IBGE = 5003702;
    public const NCM = '12019000';
    public const CAVALO_PLACA = 'LXV4J09';
    public const CARRETA_PLACA = 'AWJ9E50';
    public const CREATED_AT = '2026-05-04 08:00:00';
    public const UPDATED_AT = '2026-05-04 08:00:00';
    public const DATA_INICIO = '2026-04-05';
    public const DATA_FIM = '2026-04-05';

    public const MOTORISTA_CPF = '08232942185';
    public const MOTORISTA_NOME = 'VINICIUS WILLIAN RAMIRES';
    public const MOTORISTA_CELULAR = '67999729033';

    /**
     * @return array<string, mixed>
     */
    public static function payloadEntrada(): array
    {
        return [
            'tipo_produto' => 'ciot',
            'tipo_viagem' => 1,
            'data_inicio' => self::DATA_INICIO,
            'data_fim' => self::DATA_FIM,
            'cpf_cnpj_emitente' => self::CONTRATANTE_CPF_CNPJ,
            'documento' => [
                'tipo' => 'CTE',
                'numero' => self::DOCUMENTO_NUMERO,
                'serie' => self::DOCUMENTO_SERIE,
            ],
            'cte' => [
                'numero' => self::DOCUMENTO_NUMERO,
                'serie' => self::DOCUMENTO_SERIE,
            ],
            'nfe' => [
                'numero' => self::DOCUMENTO_NUMERO,
                'serie' => self::DOCUMENTO_SERIE,
            ],
            'veiculo' => [
                'placa' => self::CAVALO_PLACA,
                'rntrc' => self::CONTRATANTE_RNTRC,
                'carretas' => [
                    [
                        'placa' => self::CARRETA_PLACA,
                        'rntrc' => self::CONTRATANTE_RNTRC,
                    ],
                ],
            ],
            'contratado' => [
                'cpf_cnpj' => '33759036000102',
                'nome' => 'FROTISTA TESTE',
                'rntrc' => '055851544',
                'categoria' => 'ETC',
                'celular' => '6798400153',
            ],
            'motorista' => [
                'cpf' => self::MOTORISTA_CPF,
                'nome' => self::MOTORISTA_NOME,
                'celular' => self::MOTORISTA_CELULAR,
            ],
            'remetente' => [
                'cpf_cnpj' => '72156267000183',
                'nome' => 'REMETENTE TESTE',
            ],
            'destinatario' => [
                'cpf_cnpj' => '29316596000468',
                'nome' => 'DESTINATARIO TESTE',
            ],
            'tomador' => [
                'cpf_cnpj' => '59542101000137',
                'nome' => 'TOMADOR TESTE',
                'endereco' => 'Rua Teste',
                'cep' => '79813030',
                'codigo_municipio' => (string) self::ORIGEM_IBGE,
            ],
            'codigo_municipio_origem' => (string) self::ORIGEM_IBGE,
            'codigo_municipio_destino' => (string) self::DESTINO_IBGE,
            'mercadoria' => [
                'ncm' => self::NCM,
                'peso_carga' => 90000,
                'valor' => 1000,
            ],
            'obs' => 'COMPROVANTES: TICKET BALANCA;',
            'pagamento' => [
                'aplicar_quebra' => true,
                'recalcular_frete' => true,
                'tolerancia' => 0.22,
                'tipo_quebra' => 'T',
                'ppt_motorista' => 100,
                'frete_empresa' => null,
                'valor_frete' => 8100,
                'valor_acrescimo' => 0,
                'gris' => 0,
                'irrf' => 0,
                'inss' => 0,
                'sest' => 0,
                'taxa' => 0,
                'outros' => 0,
                'icms' => 0,
                'valor_pedagio' => 63.7,
                'valor_estadia' => 0,
                'beneficiado' => 'M',
                'valores' => [
                    [
                        'tipo' => 'SD',
                        'valor' => 5600,
                        'data_liberacao' => self::DATA_FIM,
                    ],
                    [
                        'tipo' => 'AD',
                        'valor' => 2000,
                        'data_liberacao' => self::DATA_FIM,
                    ],
                    [
                        'tipo' => 'AD1',
                        'valor' => 563.7,
                        'data_liberacao' => self::DATA_FIM,
                    ],
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function payloadResposta(): array
    {
        return [
            'NumeroCIOT' => self::CIOT_NUMERO,
            'Protocolo' => self::PROTOCOLO_ANTT,
            'TipoOperacao' => self::TIPO_OPERACAO,
            'InteiroBase' => '441000000',
            'Situacao' => 'EMITIDO',
        ];
    }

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
}
