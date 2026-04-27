<?php

namespace Tests\Feature\Protocolo;

use Database\Seeders\Protocolo\ProtocoloFluxoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProtocoloFluxoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_fluxo_seeder_popula_os_estagios_principais(): void
    {
        $this->seed(ProtocoloFluxoSeeder::class);

        $this->assertSame(7, DB::table('protocolo.protocolo')->count());
        $this->assertSame(1, DB::table('protocolo.recepcao_protocolo')->count());
        $this->assertSame(2, DB::table('protocolo.protocolo_lancamento')->count());
        $this->assertSame(1, DB::table('protocolo.despacho_protocolo')->count());

        $expedicao = DB::table('protocolo.protocolo')->where('codigo', 'PROTO-100005')->first();

        $this->assertNotNull($expedicao);
        $this->assertSame('EXPEDICAO', $expedicao->status);
        $this->assertSame(13, strlen((string) $expedicao->barcode));

        $this->assertDatabaseHas('protocolo.recepcao_protocolo', [
            'protocolo_uuid' => DB::table('protocolo.protocolo')->where('codigo', 'PROTO-100001')->value('uuid'),
        ]);

        $this->assertDatabaseHas('protocolo.despacho_protocolo', [
            'protocolo_uuid' => $expedicao->uuid,
        ]);
    }
}
