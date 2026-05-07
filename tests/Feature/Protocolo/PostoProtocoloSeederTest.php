<?php

namespace Tests\Feature\Protocolo;

use Database\Seeders\Protocolo\PostoProtocoloSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PostoProtocoloSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_posto_protocolo_seeder_popula_protocolos_listaveis(): void
    {
        $this->seed(PostoProtocoloSeeder::class);
        $this->seed(PostoProtocoloSeeder::class);

        $protocolos = DB::table('protocolo.protocolo')
            ->whereRaw("dados_envio->'posto'->>'posto_pessoa_uuid' = ?", [PostoProtocoloSeeder::POSTO_PESSOA_UUID])
            ->get();

        $this->assertCount(4, $protocolos);
        $this->assertSame(4, DB::table('protocolo.protocolo_lancamento')->count());

        $this->assertDatabaseHas('protocolo.protocolo', [
            'codigo' => '200001',
            'status' => 'ABERTO',
            'quantidade_documentos' => 1,
        ]);

        $this->assertDatabaseHas('protocolo.protocolo', [
            'codigo' => '200002',
            'status' => 'PRE_TRIAGEM',
            'quantidade_documentos' => 1,
        ]);

        $this->assertDatabaseHas('protocolo.protocolo', [
            'codigo' => '200003',
            'status' => 'CHEGOU',
            'quantidade_documentos' => 1,
        ]);

        $this->assertDatabaseHas('protocolo.protocolo', [
            'codigo' => '200004',
            'status' => 'FINALIZADO',
            'quantidade_documentos' => 1,
        ]);

        $dadosAbertos = json_decode((string) DB::table('protocolo.protocolo')
            ->where('codigo', '200001')
            ->value('dados_envio'), true, 512, JSON_THROW_ON_ERROR);

        $dadosFinalizados = json_decode((string) DB::table('protocolo.protocolo')
            ->where('codigo', '200004')
            ->value('dados_envio'), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame('00012347', data_get($dadosAbertos, 'posto.documentos.0.numero_doc'));
        $this->assertSame(1000, data_get($dadosAbertos, 'posto.documentos.0.valor'));
        $this->assertSame('00012350', data_get($dadosFinalizados, 'posto.documentos.0.numero_doc'));
        $this->assertSame(2500, data_get($dadosFinalizados, 'posto.documentos.0.valor'));
    }
}
