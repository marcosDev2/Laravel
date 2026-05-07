<?php

namespace Tests\Feature\Seeders;

use App\Actions\Lancamento\Consulta\ListConsultaLancamentoAction;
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

        $docs = $response['data'][0]['transportadoras'][0]['docs'] ?? [];
        $doc = $docs[0] ?? null;

        $this->assertSame(3, $response['meta']['total']);
        $this->assertNotNull($doc);
        $this->assertCount(3, $docs);
        $this->assertSame(CiotSeedHelper::LANCAMENTO_UUID, $doc['lancamento_uuid']);
        $this->assertSame('CIOT', $doc['produto_codigo']);
        $this->assertSame('NF-998877', $doc['numero_documento']);
        $this->assertSame('07446758120', $doc['cpf_cnpj_motorista']);
        $this->assertSame('BRA2E19', $doc['placa']);
        $this->assertSame('COD-'.CiotSeedHelper::LANCAMENTO_NUMERO_UNICO, $doc['codigo']);

        $this->assertDatabaseHas('lancamento.lancamento_item', [
            'lancamento_uuid' => CiotSeedHelper::LANCAMENTO_UUID,
            'empresa_uuid' => '3a7d6c41-d571-49d3-8db5-8e1045f3d1e7',
            'transportadora_uuid' => '9d23f207-0b16-416b-a400-b470f4967add',
        ]);
    }

    public function test_seeder_creates_open_and_partially_consumed_ciot_launches_for_posto(): void
    {
        $this->seed(PostoConsultaLancamentoSeeder::class);

        $ciotParcialUuid = DB::table('lancamento.lancamento')
            ->where('numero_doc', 'NF-998878')
            ->value('uuid');

        $ciotAbertoUuid = DB::table('lancamento.lancamento')
            ->where('numero_doc', 'NF-998879')
            ->value('uuid');

        $this->assertNotNull($ciotParcialUuid);
        $this->assertNotNull($ciotAbertoUuid);

        $this->assertSame(1, DB::table('lancamento.operacoes')
            ->whereIn('lancamento_item_uuid', DB::table('lancamento.lancamento_item')
                ->where('lancamento_uuid', $ciotParcialUuid)
                ->select('uuid'))
            ->count());

        $this->assertSame(0, DB::table('lancamento.operacoes')
            ->whereIn('lancamento_item_uuid', DB::table('lancamento.lancamento_item')
                ->where('lancamento_uuid', $ciotAbertoUuid)
                ->select('uuid'))
            ->count());
    }
}
