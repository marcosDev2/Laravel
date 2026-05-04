<?php

namespace Tests\Unit\Services\Lancamento\Ciot;

use App\DTOs\Lancamento\Ciot\CiotAuthContext;
use App\DTOs\Lancamento\Ciot\CiotRequestData;
use App\Services\Lancamento\Ciot\Support\AnttPayloadMapper;
use Tests\Feature\Lancamento\Ciot\Concerns\CreatesCiotDomainData;
use Tests\TestCase;

class AnttPayloadMapperTest extends TestCase
{
    use CreatesCiotDomainData;

    public function test_map_consultar_situacao_transportador_uses_expected_payload(): void
    {
        $mapper = new AnttPayloadMapper();
        $data = CiotRequestData::fromArray($this->basePayload([
            'contratado' => [
                'cpf_cnpj' => '33.759.036/0001-02',
                'rntrc' => '055.851.544',
            ],
        ]));
        $context = $this->makeContext();

        $payload = $mapper->mapConsultarSituacaoTransportador($data, $context);

        $this->assertSame([
            'CpfCnpjInteressado' => '10280806000199',
            'CpfCnpjTransportador' => '33759036000102',
            'RNTRCTransportador' => '055851544',
        ], $payload);
    }

    public function test_map_consultar_frota_transportador_collects_cavalo_and_carretas(): void
    {
        $mapper = new AnttPayloadMapper();
        $data = CiotRequestData::fromArray($this->basePayload([
            'veiculo' => [
                'placa' => 'lxj4j09',
                'rntrc' => '055.851.544',
                'carretas' => [
                    ['placa' => 'awj9e50', 'rntrc' => '055.851.544'],
                    ['placa' => 'bra1a11', 'rntrc' => '055851544'],
                ],
            ],
        ]));
        $context = $this->makeContext();

        $payload = $mapper->mapConsultarFrotaTransportador($data, $context);

        $this->assertSame([
            'CpfCnpjInteressado' => '10280806000199',
            'CpfCnpjTransportador' => '33759036000102',
            'RNTRCTransportador' => '055851544',
            'Placas' => ['LXJ4J09', 'AWJ9E50', 'BRA1A11'],
        ], $payload);
    }

    public function test_map_declaracao_operacao_transporte_for_tipo_um_normalizes_payload(): void
    {
        $mapper = new AnttPayloadMapper();
        $data = CiotRequestData::fromArray($this->basePayload([
            'mercadoria' => [
                'ncm' => '12012345',
                'peso_carga' => 90000.456,
                'valor' => 1000,
            ],
            'veiculo' => [
                'placa' => 'lxj4j09',
                'rntrc' => '055.851.544',
                'carretas' => [
                    ['placa' => 'awj9e50', 'rntrc' => '055.851.544'],
                ],
            ],
            'contratado' => [
                'cpf_cnpj' => '33.759.036/0001-02',
                'rntrc' => '055.851.544',
            ],
            'destinatario' => [
                'cpf_cnpj' => '29.316.596/0004-68',
                'nome' => 'DESTINATARIO TESTE',
            ],
        ]));
        $context = $this->makeContext();

        $payload = $mapper->mapDeclaracaoOperacaoTransporte($data, $context, '123456789123456789', '2026-04-22 12:00:00');

        $this->assertSame([
            'CpfCnpjContratado' => '33759036000102',
            'RNTRCContratado' => '055851544',
            'FlagContingencia' => 'false',
            'Veiculos' => [
                ['Placa' => 'LXJ4J09', 'RNTRC' => '055851544'],
                ['Placa' => 'AWJ9E50', 'RNTRC' => '055851544'],
            ],
            'CodigoIdentificacaoOperacao' => '123456789123456789',
            'CpfCnpjContratante' => '10280806000199',
            'CpfCnpjDestinatario' => '29316596000468',
            'CodigoMunicipioOrigem' => '5000609',
            'CodigoMunicipioDestino' => '5008305',
            'CodigoNaturezaCarga' => '1201',
            'PesoCarga' => 90000.46,
            'PesoCargaTotal' => 90000.46,
            'ValorFrete' => 8100.0,
            'FlagCliente' => 'false',
            'DataInicioViagem' => '2026-04-05',
            'DataFimViagem' => '2026-04-05',
            'DataDeclaracaoTransporte' => '2026-04-22 12:00:00',
            'TipoViagem' => 1,
            'RNTRCContratante' => null,
            'QuantidadeTarifas' => 0,
            'ValorTarifas' => 0,
        ], $payload);
    }

    public function test_map_declaracao_operacao_transporte_for_tipo_tres_keeps_rntrc_contratante(): void
    {
        $mapper = new AnttPayloadMapper();
        $data = CiotRequestData::fromArray($this->basePayload([
            'tipo_viagem' => 3,
            'data_inicio' => null,
            'destinatario' => [
                'cpf_cnpj' => null,
                'nome' => null,
            ],
            'codigo_municipio_origem' => null,
            'codigo_municipio_destino' => null,
            'mercadoria' => [
                'ncm' => null,
                'peso_carga' => null,
                'valor' => 1000,
            ],
            'contratado' => [
                'cpf_cnpj' => '33.759.036/0001-02',
                'categoria' => 'TAC',
                'rntrc' => '055.851.544',
            ],
        ]));
        $context = $this->makeContext();

        $payload = $mapper->mapDeclaracaoOperacaoTransporte($data, $context, '123456789123456789', '2026-04-22 12:00:00');

        $this->assertSame('12345678', $payload['RNTRCContratante']);
        $this->assertNull($payload['DataInicioViagem']);
        $this->assertNull($payload['CodigoMunicipioOrigem']);
        $this->assertNull($payload['CodigoNaturezaCarga']);
        $this->assertNull($payload['PesoCarga']);
    }

    public function test_map_cancelamento_operacao_transporte_normalizes_payload(): void
    {
        $mapper = new AnttPayloadMapper();

        $payload = $mapper->mapCancelamentoOperacaoTransporte(' 123456789012 ', '  Erro operacional  ');

        $this->assertSame([
            'CodigoIdentificacaoOperacao' => '123456789012',
            'MotivoCancelamento' => 'Erro operacional',
        ], $payload);
    }

    public function test_map_encerramento_operacao_transporte_for_tipo_um_normalizes_payload(): void
    {
        $mapper = new AnttPayloadMapper();

        $payload = $mapper->mapEncerramentoOperacaoTransporte(' 123456789012 ', 1, [
            'peso_carga_total' => ' 87500.556 ',
        ]);

        $this->assertSame([
            'CodigoIdentificacaoOperacao' => '123456789012',
            'PesoCargaTotal' => 87500.56,
        ], $payload);
    }

    public function test_map_encerramento_operacao_transporte_for_tipo_tres_normalizes_rotas(): void
    {
        $mapper = new AnttPayloadMapper();

        $payload = $mapper->mapEncerramentoOperacaoTransporte('123456789012', 3, [
            'rotas' => [
                [
                    'codigo_municipio_origem' => '5000609',
                    'codigo_municipio_destino' => '5008305',
                    'codigo_natureza_carga' => ' ab12 ',
                    'peso_carga' => '500.349',
                    'quantidade_viagens' => '2',
                ],
            ],
        ]);

        $this->assertSame([
            'CodigoIdentificacaoOperacao' => '123456789012',
            'Rotas' => [
                [
                    'CodigoMunicipioOrigem' => '5000609',
                    'CodigoMunicipioDestino' => '5008305',
                    'CodigoNaturezaCarga' => 'AB12',
                    'PesoCarga' => 500.35,
                    'QuantidadeViagens' => 2,
                ],
            ],
        ], $payload);
    }

    private function makeContext(): CiotAuthContext
    {
        return new CiotAuthContext(
            integracaoTokenUuid: 'token-1',
            contratanteTransportadoraUuid: 'transportadora-1',
            contratanteCpfCnpj: '10.280.806/0001-99',
            contratanteRntrc: '12345678',
        );
    }
}
