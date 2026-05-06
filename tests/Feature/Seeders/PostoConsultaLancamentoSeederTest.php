<?php

namespace Tests\Feature\Seeders;

use App\Actions\Lancamento\ListConsultaLancamentoAction;
use Database\Seeders\Crm\PostoConsultaLancamentoSeeder;
use Database\Seeders\Faturamento\CiotSeedHelper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PostoConsultaLancamentoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_exposes_ciot_launch_in_posto_consulta_lancamento(): void
    {
        $this->seed(PostoConsultaLancamentoSeeder::class);

        $postoPessoaUuid = DB::table('crm.pessoa')
            ->where('cpf_cnpj', '95711768518386')
            ->value('uuid');

        $response = app(ListConsultaLancamentoAction::class)->execute((string) $postoPessoaUuid, [
            'cpf_cnpj_motorista' => '07446758120',
            'cpf_cnpj_transportadora' => '12345678000199',
            'numero_documento' => 'NF-998877',
            'placa' => 'BRA2E19',
            'produto' => ['CIOT', 'FRETE_DIGITAL'],
            'per_page' => 10,
        ]);

        $doc = $response['data'][0]['transportadoras'][0]['docs'][0] ?? null;

        $this->assertSame(1, $response['meta']['total']);
        $this->assertNotNull($doc);
        $this->assertSame(CiotSeedHelper::LANCAMENTO_UUID, $doc['uuid']);
        $this->assertSame('CIOT', $doc['produto_codigo']);
        $this->assertSame('NF-998877', $doc['numero_documento']);
        $this->assertSame('07446758120', $doc['cpf_cnpj_motorista']);
        $this->assertSame('BRA2E19', $doc['placa']);
        $this->assertSame('COD-'.CiotSeedHelper::LANCAMENTO_NUMERO_UNICO, $doc['codigo']);
        $this->assertSame(3, $doc['parcelas_count']);
        $this->assertTrue($doc['tem_saldo']);

        $this->assertDatabaseHas('lancamento.lancamento_item', [
            'lancamento_uuid' => CiotSeedHelper::LANCAMENTO_UUID,
            'empresa_uuid' => 'b5e7b7c4-9a4a-4a7f-8c3a-1b7b3b7a2b9f',
            'transportadora_uuid' => '9d23f207-0b16-416b-a400-b470f4967add',
        ]);
    }
}
