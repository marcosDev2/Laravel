<?php

namespace Tests\Unit\Action\Controladoria\PlanoDeContas;

use Tests\TestCase;
use App\Actions\Controladoria\PlanoDeContas\ListPlanoDeContasTreeAction;
use App\Repositories\Controladoria\PlanoDeContaRepository;

class ListPlanoDeContasTreeActionTest extends TestCase
{
    private function makePaginator(array $items)
    {
        return new \Illuminate\Pagination\LengthAwarePaginator(collect($items), count($items), count($items), 1, ['path' => '']);
    }

    public function test_it_groups_roots_by_natureza_da_conta_and_sorts_natureza_keys()
    {
        $repo = $this->createMock(PlanoDeContaRepository::class);

        $r1 = (object) ['indice' => '1', 'natureza_da_conta' => 2, 'uuid' => 'u1', 'descricao' => 'a', 'conta_sintetica' => false, 'conta_fluxo' => false, 'conta_bancaria' => false, 'ativo' => true];
        $r2 = (object) ['indice' => '2', 'natureza_da_conta' => 1, 'uuid' => 'u2', 'descricao' => 'b', 'conta_sintetica' => false, 'conta_fluxo' => false, 'conta_bancaria' => false, 'ativo' => true];

        $repo->method('paginateRaizes')->willReturn($this->makePaginator([$r1, $r2]));
        $repo->method('getSubContas')->willReturn(new \Illuminate\Database\Eloquent\Collection([]));
        $repo->method('getVinculosByIndice')->willReturn(new \Illuminate\Support\Collection([]));
        $repo->method('getDadosBancariosByPlanoUuids')->willReturn(new \Illuminate\Support\Collection([]));

        $action = new ListPlanoDeContasTreeAction($repo);
        $res = $action->execute(null, 15);

        $this->assertArrayHasKey('data', $res);
        $data = $res['data'];
        $this->assertCount(2, $data);
        // natureza keys sorted numericamente (derivadas do índice): 1 então 2
        $this->assertSame(1, $data[0]['natureza_da_conta']);
        $this->assertSame(2, $data[1]['natureza_da_conta']);
    }

    public function test_it_removes_duplicate_roots_by_indice_within_same_natureza()
    {
        $repo = $this->createMock(PlanoDeContaRepository::class);

        $r1 = (object) ['indice' => '2.1', 'natureza_da_conta' => 1, 'uuid' => 'a', 'descricao' => '', 'conta_sintetica' => false, 'conta_fluxo' => false, 'conta_bancaria' => false, 'ativo' => true];
        $r2 = (object) ['indice' => '2.1', 'natureza_da_conta' => 1, 'uuid' => 'b', 'descricao' => '', 'conta_sintetica' => false, 'conta_fluxo' => false, 'conta_bancaria' => false, 'ativo' => true]; // duplicate indice same natureza

        $repo->method('paginateRaizes')->willReturn($this->makePaginator([$r1, $r2]));
        $repo->method('getSubContas')->willReturn(new \Illuminate\Database\Eloquent\Collection([]));
        $repo->method('getVinculosByIndice')->willReturn(new \Illuminate\Support\Collection([]));
        $repo->method('getDadosBancariosByPlanoUuids')->willReturn(new \Illuminate\Support\Collection([]));

        $action = new ListPlanoDeContasTreeAction($repo);
        $res = $action->execute(null);

        $this->assertCount(1, $res['data'][0]['contas']);
    }

    public function test_it_builds_tree_for_each_root_and_includes_sub_contas()
    {
        $repo = $this->createMock(PlanoDeContaRepository::class);

        $root = (object) [
            'indice' => '1.1',
            'indice_cosif' => '1.01',
            'indice_contabilidade' => '100-1',
            'natureza_da_conta' => 1,
            'uuid' => 'r',
            'descricao' => 'root',
            'conta_sintetica' => false,
            'conta_fluxo' => false,
            'conta_bancaria' => false,
            'ativo' => true,
        ];
        $sub = (object) [
            'indice' => '1.1.1',
            'uuid' => 's1',
            'descricao' => 'sub',
            'natureza_da_conta' => 1,
            'conta_sintetica' => false,
            'conta_fluxo' => false,
            'conta_bancaria' => false,
            'ativo' => true,
        ];

        $repo->method('paginateRaizes')->willReturn($this->makePaginator([$root]));
        $repo->expects($this->once())->method('getSubContas')->with('1.1')->willReturn(new \Illuminate\Database\Eloquent\Collection([$sub]));
        $repo->method('getVinculosByIndice')->willReturn(new \Illuminate\Support\Collection([]));
        $repo->method('getDadosBancariosByPlanoUuids')->willReturn(new \Illuminate\Support\Collection([]));

        $action = new ListPlanoDeContasTreeAction($repo);
        $res = $action->execute(null);

        $conta = $res['data'][0]['contas'][0];
        $this->assertNotEmpty($conta['sub_contas']);
        $this->assertSame('1.01', $conta['indice_cosif']);
        $this->assertSame('100-1', $conta['indice_contabilidade']);
        $this->assertSame('1.1.1', $conta['sub_contas'][0]['indice']);
    }

    public function test_it_links_child_to_parent_by_indice_prefix_rule()
    {
        $repo = $this->createMock(PlanoDeContaRepository::class);

        $root = (object) ['indice' => '3.1', 'natureza_da_conta' => 1, 'uuid' => 'r3', 'descricao' => 'root', 'conta_sintetica' => false, 'conta_fluxo' => false, 'conta_bancaria' => false, 'ativo' => true];
        $child = (object) ['indice' => '3.1.2', 'uuid' => 'c1', 'descricao' => 'child', 'natureza_da_conta' => 1, 'conta_sintetica' => false, 'conta_fluxo' => false, 'conta_bancaria' => false, 'ativo' => true];

        $repo->method('paginateRaizes')->willReturn($this->makePaginator([$root]));
        $repo->method('getVinculosByIndice')->willReturn(new \Illuminate\Support\Collection([]));
        $repo->method('getSubContas')->willReturn(new \Illuminate\Database\Eloquent\Collection([$child]));
        $repo->method('getDadosBancariosByPlanoUuids')->willReturn(new \Illuminate\Support\Collection([]));

        $action = new ListPlanoDeContasTreeAction($repo);
        $res = $action->execute(null);

        $conta = $res['data'][0]['contas'][0];
        $this->assertCount(1, $conta['sub_contas']);
        $this->assertSame('3.1.2', $conta['sub_contas'][0]['indice']);
    }

    public function test_it_aggregates_uuid_empresa_uniquely_per_indice()
    {
        $repo = $this->createMock(PlanoDeContaRepository::class);

        $root = (object) ['indice' => '4.1', 'natureza_da_conta' => 1, 'uuid' => 'r4', 'descricao' => 'root', 'conta_sintetica' => false, 'conta_fluxo' => false, 'conta_bancaria' => false, 'ativo' => true];
        $v1 = (object) ['indice' => '4.1', 'uuid_empresa' => 'e1', 'saldo_inicial' => null, 'uuid' => null, 'descricao' => null, 'natureza_da_conta' => 1, 'conta_sintetica' => false, 'conta_fluxo' => false, 'conta_bancaria' => false, 'ativo' => true];
        $v2 = (object) ['indice' => '4.1', 'uuid_empresa' => 'e1', 'saldo_inicial' => null, 'uuid' => null, 'descricao' => null, 'natureza_da_conta' => 1, 'conta_sintetica' => false, 'conta_fluxo' => false, 'conta_bancaria' => false, 'ativo' => true];

        $repo->method('paginateRaizes')->willReturn($this->makePaginator([$root]));
        $repo->method('getVinculosByIndice')->willReturn(new \Illuminate\Support\Collection([$v1, $v2]));
        $repo->method('getSubContas')->willReturn(new \Illuminate\Database\Eloquent\Collection([]));
        $repo->method('getDadosBancariosByPlanoUuids')->willReturn(new \Illuminate\Support\Collection([]));

        $action = new ListPlanoDeContasTreeAction($repo);
        $res = $action->execute(null);

        $conta = $res['data'][0]['contas'][0];
        $this->assertEquals(['e1'], $conta['uuid_empresa']);
    }

    public function test_it_aggregates_saldos_iniciais_uniquely_per_empresa_and_indice_and_sets_defaults()
    {
        $repo = $this->createMock(PlanoDeContaRepository::class);

        $root = (object) ['indice' => '5.1', 'natureza_da_conta' => 1, 'uuid' => 'r5', 'descricao' => 'root', 'conta_sintetica' => false, 'conta_fluxo' => false, 'conta_bancaria' => false, 'ativo' => true];
        $v1 = (object) ['indice' => '5.1', 'uuid_empresa' => 'e1', 'saldo_inicial' => '100', 'data_saldo_inicial' => '2023-01-01', 'uuid' => null, 'descricao' => null, 'natureza_da_conta' => 1, 'conta_sintetica' => false, 'conta_fluxo' => false, 'conta_bancaria' => false, 'ativo' => true];
        $v2 = (object) ['indice' => '5.1', 'uuid_empresa' => 'e1', 'saldo_inicial' => null, 'data_saldo_inicial' => null, 'uuid' => null, 'descricao' => null, 'natureza_da_conta' => 1, 'conta_sintetica' => false, 'conta_fluxo' => false, 'conta_bancaria' => false, 'ativo' => true];

        $repo->method('paginateRaizes')->willReturn($this->makePaginator([$root]));
        $repo->method('getVinculosByIndice')->willReturn(new \Illuminate\Support\Collection([$v1, $v2]));
        $repo->method('getSubContas')->willReturn(new \Illuminate\Database\Eloquent\Collection([]));
        $repo->method('getDadosBancariosByPlanoUuids')->willReturn(new \Illuminate\Support\Collection([]));

        $action = new ListPlanoDeContasTreeAction($repo);
        $res = $action->execute(null);

        $saldos = $res['data'][0]['contas'][0]['saldos_iniciais'];
        $this->assertCount(1, $saldos);
        $this->assertSame(100.0, $saldos[0]['saldo_inicial']);
        $this->assertSame('2023-01-01', $saldos[0]['data_saldo_inicial']);
    }

    public function test_it_sets_saldo_inicial_to_zero_when_missing_and_keeps_data_null()
    {
        $repo = $this->createMock(PlanoDeContaRepository::class);

        $root = (object) ['indice' => '6.1', 'natureza_da_conta' => 1, 'uuid' => 'r6', 'descricao' => null, 'conta_sintetica' => false, 'conta_fluxo' => false, 'conta_bancaria' => false, 'ativo' => true];
        $v = (object) ['indice' => '6.1', 'uuid_empresa' => 'e9', 'saldo_inicial' => null, 'uuid' => null, 'descricao' => null, 'natureza_da_conta' => 1, 'conta_sintetica' => false, 'conta_fluxo' => false, 'conta_bancaria' => false, 'ativo' => true];

        $repo->method('paginateRaizes')->willReturn($this->makePaginator([$root]));
        $repo->method('getVinculosByIndice')->willReturn(new \Illuminate\Support\Collection([$v]));
        $repo->method('getSubContas')->willReturn(new \Illuminate\Database\Eloquent\Collection([]));
        $repo->method('getDadosBancariosByPlanoUuids')->willReturn(new \Illuminate\Support\Collection([]));

        $action = new ListPlanoDeContasTreeAction($repo);
        $res = $action->execute(null);

        $saldos = $res['data'][0]['contas'][0]['saldos_iniciais'];
        $this->assertSame(0.0, $saldos[0]['saldo_inicial']);
        $this->assertNull($saldos[0]['data_saldo_inicial']);
    }

    

    public function test_it_calls_repo_get_subcontas_and_get_vinculos_only_for_each_root_indice()
    {
        $repo = $this->createMock(PlanoDeContaRepository::class);

        $r1 = (object) ['indice' => '7.1', 'natureza_da_conta' => 1, 'uuid' => 'x', 'descricao' => null, 'conta_sintetica' => false, 'conta_fluxo' => false, 'conta_bancaria' => false, 'ativo' => true];
        $r2 = (object) ['indice' => '7.1', 'natureza_da_conta' => 1, 'uuid' => 'y', 'descricao' => null, 'conta_sintetica' => false, 'conta_fluxo' => false, 'conta_bancaria' => false, 'ativo' => true]; // duplicate indice

        $repo->expects($this->once())->method('getSubContas')->with('7.1')->willReturn(new \Illuminate\Database\Eloquent\Collection([]));
        $repo->expects($this->once())->method('getVinculosByIndice')->with('7.1')->willReturn(new \Illuminate\Support\Collection([]));
        $repo->expects($this->once())->method('getDadosBancariosByPlanoUuids')->willReturn(new \Illuminate\Support\Collection([]));

        $repo->method('paginateRaizes')->willReturn($this->makePaginator([$r1, $r2]));

        $action = new ListPlanoDeContasTreeAction($repo);
        $action->execute(null);
    }

    public function test_it_populates_dados_bancarios_payload_on_nodes()
    {
        $repo = $this->createMock(PlanoDeContaRepository::class);

        $root = (object) [
            'indice' => '1.1',
            'natureza_da_conta' => 1,
            'uuid' => 'root-uuid',
            'descricao' => 'root',
            'conta_sintetica' => false,
            'conta_fluxo' => false,
            'conta_bancaria' => true,
            'ativo' => true,
        ];

        $repo->method('paginateRaizes')->willReturn($this->makePaginator([$root]));
        $repo->method('getSubContas')->willReturn(new \Illuminate\Database\Eloquent\Collection([]));
        $repo->method('getVinculosByIndice')->willReturn(new \Illuminate\Support\Collection([]));
        $repo->method('getDadosBancariosByPlanoUuids')->willReturn(new \Illuminate\Support\Collection([
            (object) [
                'plano_de_contas_uuid' => 'root-uuid',
                'banco_uuid' => '96154f9e-9c6f-4af8-b800-660d3791ca8c',
                'agencia' => '0001',
                'agencia_digito' => '1',
                'conta' => '123654',
                'conta_digito' => '1',
                'data_saldo_inicial' => '2026-02-19',
                'saldo_inicial' => '5000',
            ],
        ]));

        $action = new ListPlanoDeContasTreeAction($repo);
        $res = $action->execute(null);

        $dados = $res['data'][0]['contas'][0]['dados_bancarios'];
        $this->assertSame('96154f9e-9c6f-4af8-b800-660d3791ca8c', $dados['banco_uuid']);
        $this->assertSame('0001', $dados['agencia']);
        $this->assertSame(5000.0, $dados['saldo_inicial']);
    }
}
