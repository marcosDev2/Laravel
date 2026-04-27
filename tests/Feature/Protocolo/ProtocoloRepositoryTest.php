<?php

namespace Tests\Feature\Protocolo;

use App\Repositories\Protocolo\ProtocoloRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProtocoloRepositoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_repository_creates_protocol_and_related_records(): void
    {
        $repository = app(ProtocoloRepository::class);

        $lote = $repository->createLote([
            'codigo' => 'LOTE-0001',
        ]);

        $protocolo = $repository->createProtocolo([
            'lote_uuid' => $lote->uuid,
            'codigo' => 'PROTO-0001',
            'barcode' => '7891234567890',
            'recepcao' => true,
            'pre_triagem' => false,
            'triagem' => false,
            'expedicao' => false,
            'cancelado' => false,
            'despacho' => false,
            'finalizado' => false,
            'observacao' => 'registro inicial',
        ]);

        $recepcao = $repository->createRecepcaoProtocolo([
            'protocolo_uuid' => $protocolo->uuid,
            'nome_entregador' => 'ENTREGADOR TESTE',
            'documento_entregador' => '12345678901',
            'avariado' => false,
            'obs_avaria' => null,
            'via_recebimento' => 'BALCAO',
            'numero_registro' => 'REG-0001',
        ]);

        $loaded = $repository->findByUuidOrFail($protocolo->uuid);

        $this->assertSame($lote->uuid, $loaded->lote_uuid);
        $this->assertSame('LOTE-0001', $loaded->lote->codigo);
        $this->assertSame('ENTREGADOR TESTE', $recepcao->nome_entregador);
        $this->assertSame('ENTREGADOR TESTE', $loaded->recepcaoProtocolo->nome_entregador);
        $this->assertTrue($loaded->recepcao);
    }
}
