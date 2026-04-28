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
            'codigo' => 'PROTO-200001',
            'status' => 'ABERTO',
            'quantidade_documentos' => 1,
        ]);

        $this->assertDatabaseHas('protocolo.protocolo', [
            'codigo' => 'PROTO-200002',
            'status' => 'PRE_TRIAGEM',
            'quantidade_documentos' => 1,
        ]);

        $this->assertDatabaseHas('protocolo.protocolo', [
            'codigo' => 'PROTO-200003',
            'status' => 'CHEGOU',
            'quantidade_documentos' => 1,
        ]);

        $this->assertDatabaseHas('protocolo.protocolo', [
            'codigo' => 'PROTO-200004',
            'status' => 'FINALIZADO',
            'quantidade_documentos' => 1,
        ]);
    }
}
