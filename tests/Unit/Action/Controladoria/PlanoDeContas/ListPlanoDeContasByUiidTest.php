<?php

namespace Tests\Unit\Action\Controladoria\PlanoDeContas;

use Tests\TestCase;
use App\Actions\Controladoria\PlanoDeContas\ListPlanoDeContasByUiid;
use App\Repositories\Controladoria\PlanoDeContaRepository;
use App\Models\Controladoria\PlanoDeContas;
use App\Models\Controladoria\PlanoDeContasDadosBancarios;
use DomainException;

class ListPlanoDeContasByUiidTest extends TestCase
{
    public function test_it_returns_404_when_plano_uuid_not_found()
    {
        $repo = $this->createMock(PlanoDeContaRepository::class);
        $repo->method('findByUuid')->with('missing-uuid')->willReturn(null);

        $action = new ListPlanoDeContasByUiid($repo);

        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $this->expectExceptionMessage('Plano de contas não encontrado');

        $action->execute('missing-uuid');
    }

    public function test_it_returns_plano_data_mapped_correctly()
    {
        $repo = $this->createMock(PlanoDeContaRepository::class);

        $plano = new PlanoDeContas();
        $plano->uuid = 'plano-uuid-1';
        $plano->indice = '1.1';
        $plano->indice_cosif = '1.01';
        $plano->indice_contabilidade = 'A-100';
        $plano->descricao = 'Descricao teste';
        $plano->natureza_da_conta = 2;
        $plano->conta_sintetica = 1;
        $plano->conta_fluxo = 0;
        $plano->conta_bancaria = 1;
        $plano->ativo = 1;

        $dado = new PlanoDeContasDadosBancarios();
        $dado->uuid = 'dados-uuid-1';
        $dado->banco_uuid = 'banco-uuid';
        $dado->agencia = '1234';
        $dado->agencia_digito = '5';
        $dado->conta = '98765';
        $dado->conta_digito = '0';
        $dado->data_saldo_inicial = '2024-01-01';
        $dado->saldo_inicial = 123.45;
        $plano->setRelation('dadosBancarios', collect([$dado]));

        $repo->method('findByUuid')->with('plano-uuid-1')->willReturn($plano);
        $repo->method('getVinculosByIndice')->with('1.1')->willReturn([]);

        $action = new ListPlanoDeContasByUiid($repo);
        $result = $action->execute('plano-uuid-1');

        $this->assertArrayHasKey('data', $result);
        $data = $result['data'];

        $this->assertSame('plano-uuid-1', $data['uuid']);
        $this->assertSame('1.1', $data['indice']);
        $this->assertSame('1.01', $data['indice_cosif']);
        $this->assertSame('A-100', $data['indice_contabilidade']);
        $this->assertSame('Descricao teste', $data['descricao']);
        $this->assertIsInt($data['natureza_da_conta']);
        $this->assertIsBool($data['conta_sintetica']);
        $this->assertIsBool($data['conta_fluxo']);
        $this->assertIsBool($data['conta_bancaria']);
        $this->assertIsBool($data['ativo']);
        $this->assertIsArray($data['uuid_empresa']);
        $this->assertIsArray($data['saldos_iniciais']);
        $this->assertIsArray($data['dados_bancarios']);
        $this->assertSame('banco-uuid', $data['dados_bancarios']['banco_uuid']);
        $this->assertSame('1234', $data['dados_bancarios']['agencia']);
        $this->assertSame(123.45, $data['dados_bancarios']['saldo_inicial']);
        $this->assertSame('dados-uuid-1', $data['dados_bancarios_uuid']);
        $this->assertSame('banco-uuid', $data['banco_uuid']);
        $this->assertSame('1234', $data['agencia']);
        $this->assertSame('5', $data['agencia_digito']);
        $this->assertSame('98765', $data['conta']);
        $this->assertSame('0', $data['conta_digito']);
        $this->assertSame('2024-01-01', $data['data_saldo_inicial']);
        $this->assertSame(123.45, $data['saldo_inicial']);
    }

    public function test_it_collects_unique_empresa_uuids_from_vinculos()
    {
        $repo = $this->createMock(PlanoDeContaRepository::class);

        $plano = new PlanoDeContas();
        $plano->uuid = 'p-2';
        $plano->indice = '2.1';
        $plano->setRelation('dadosBancarios', collect());

        $v1 = (object) ['uuid_empresa' => 'u-1'];
        $v2 = (object) ['uuid_empresa' => 'u-1'];
        $v3 = (object) ['uuid_empresa' => 'u-2'];

        $repo->method('findByUuid')->willReturn($plano);
        $repo->method('getVinculosByIndice')->willReturn([$v1, $v2, $v3]);

        $action = new ListPlanoDeContasByUiid($repo);
        $result = $action->execute('p-2');

        $this->assertEquals(['u-1', 'u-2'], $result['data']['uuid_empresa']);
    }

    public function test_it_includes_saldos_iniciais_only_when_uuid_empresa_exists_and_saldo_inicial_is_present()
    {
        $repo = $this->createMock(PlanoDeContaRepository::class);

        $plano = new PlanoDeContas();
        $plano->uuid = 'p-3';
        $plano->indice = '3.1';
        $plano->setRelation('dadosBancarios', collect());

        $vHasSaldo = (object) ['uuid_empresa' => 'eu1', 'saldo_inicial' => '1000', 'data_saldo_inicial' => '2023-01-01'];
        $vNoSaldo = (object) ['uuid_empresa' => 'eu2'];
        $vNoUuid = (object) ['saldo_inicial' => '200'];

        $repo->method('findByUuid')->willReturn($plano);
        $repo->method('getVinculosByIndice')->willReturn([$vHasSaldo, $vNoSaldo, $vNoUuid]);

        $action = new ListPlanoDeContasByUiid($repo);
        $result = $action->execute('p-3');

        $saldos = $result['data']['saldos_iniciais'];
        $this->assertCount(1, $saldos);
        $this->assertSame('eu1', $saldos[0]['uuid_empresa']);
        $this->assertIsFloat($saldos[0]['saldo_inicial']);
        $this->assertSame('2023-01-01', $saldos[0]['data_saldo_inicial']);
    }

    public function test_it_sets_data_saldo_inicial_null_when_missing()
    {
        $repo = $this->createMock(PlanoDeContaRepository::class);

        $plano = new PlanoDeContas();
        $plano->uuid = 'p-4';
        $plano->indice = '4.1';
        $plano->setRelation('dadosBancarios', collect());

        $v = (object) ['uuid_empresa' => 'eu1', 'saldo_inicial' => '123.45']; // no data_saldo_inicial

        $repo->method('findByUuid')->willReturn($plano);
        $repo->method('getVinculosByIndice')->willReturn([$v]);

        $action = new ListPlanoDeContasByUiid($repo);
        $result = $action->execute('p-4');

        $saldos = $result['data']['saldos_iniciais'];
        $this->assertCount(1, $saldos);
        $this->assertNull($saldos[0]['data_saldo_inicial']);
    }
}
