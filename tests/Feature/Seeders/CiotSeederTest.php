<?php

namespace Tests\Feature\Seeders;

use App\Repositories\Lancamento\Ciot\CiotRepository;
use Database\Seeders\Faturamento\CiotSeedHelper;
use Database\Seeders\Faturamento\CiotSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CiotSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_ciot_seeder_is_idempotent_and_populates_emitted_ciot_aggregate(): void
    {
        $this->seed(CiotSeeder::class);
        $this->seed(CiotSeeder::class);

        $this->assertDatabaseHas('lancamento.lancamento', [
            'uuid' => CiotSeedHelper::LANCAMENTO_UUID,
            'numero_unico' => CiotSeedHelper::LANCAMENTO_NUMERO_UNICO,
            'numero_doc' => CiotSeedHelper::DOCUMENTO_NUMERO,
        ]);

        $this->assertSame(1, DB::table('lancamento.lancamento')
            ->where('uuid', CiotSeedHelper::LANCAMENTO_UUID)
            ->count());

        $this->assertSame(3, DB::table('lancamento.lancamento_item')
            ->where('lancamento_uuid', CiotSeedHelper::LANCAMENTO_UUID)
            ->count());

        $this->assertSame(4, DB::table('lancamento.lancamento_detalhado_documentos')
            ->where('lancamento_uuid', CiotSeedHelper::LANCAMENTO_UUID)
            ->count());

        $this->assertDatabaseHas('lancamento.lancamento_detalhado_documentos', [
            'lancamento_uuid' => CiotSeedHelper::LANCAMENTO_UUID,
            'tipo_referencia' => 'CIOT',
            'numero' => CiotSeedHelper::CIOT_NUMERO,
        ]);

        $this->assertDatabaseHas('lancamento.lancamento_detalhado_contratante', [
            'lancamento_uuid' => CiotSeedHelper::LANCAMENTO_UUID,
            'pessoa_uuid_transportadora' => CiotSeedHelper::CONTRATANTE_PESSOA_UUID,
        ]);

        $this->assertDatabaseHas('lancamento.lancamento_integracao', [
            'lancamento_uuid' => CiotSeedHelper::LANCAMENTO_UUID,
            'protocolo_integracao' => CiotSeedHelper::PROTOCOLO_ANTT,
            'tipo_operacao_integracao' => CiotSeedHelper::TIPO_OPERACAO,
            'status_operacional' => 'EMITIDO',
        ]);

        $repository = app(CiotRepository::class);

        $resumo = $repository->findResumoByCiotNumero(
            CiotSeedHelper::CIOT_NUMERO,
            CiotSeedHelper::CONTRATANTE_PESSOA_UUID
        );

        $this->assertNotNull($resumo);
        $this->assertSame(CiotSeedHelper::LANCAMENTO_UUID, $resumo['lancamento_uuid']);
        $this->assertSame(CiotSeedHelper::CIOT_NUMERO, $resumo['ciot_numero']);
        $this->assertSame('EMITIDO', $resumo['status']);
        $this->assertSame(CiotSeedHelper::PROTOCOLO_ANTT, $resumo['protocolo_antt']);
        $this->assertSame(CiotSeedHelper::TIPO_OPERACAO, $resumo['tipo_operacao']);
        $this->assertSame(CiotSeedHelper::DOCUMENTO_NUMERO, $resumo['documento']['numero']);
        $this->assertSame(CiotSeedHelper::MOTORISTA_CPF, $resumo['motorista']['cpf']);
        $this->assertCount(2, $resumo['veiculos']);

        $cancelData = $repository->findForCancelByCiotNumero(
            CiotSeedHelper::CIOT_NUMERO,
            CiotSeedHelper::CONTRATANTE_PESSOA_UUID
        );
        $closeData = $repository->findForCloseByCiotNumero(
            CiotSeedHelper::CIOT_NUMERO,
            CiotSeedHelper::CONTRATANTE_PESSOA_UUID
        );

        $this->assertNotNull($cancelData);
        $this->assertSame('EMITIDO', $cancelData['status']);
        $this->assertSame(1, $cancelData['tipo_viagem']);
        $this->assertNotNull($cancelData['emitido_em']);

        $this->assertNotNull($closeData);
        $this->assertSame('EMITIDO', $closeData['status']);
        $this->assertSame(1, $closeData['tipo_viagem']);
    }

    public function test_ciot_seeder_syncs_numero_unico_sequence(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Sequence validation is specific to PostgreSQL.');
        }

        $this->seed(CiotSeeder::class);

        $sequence = DB::selectOne(
            "SELECT last_value, is_called FROM lancamento.lancamento_numero_unico_seq"
        );

        $this->assertNotNull($sequence);
        $this->assertSame(CiotSeedHelper::LANCAMENTO_NUMERO_UNICO + 1, (int) $sequence->last_value);
        $this->assertFalse((bool) $sequence->is_called);
    }
}
