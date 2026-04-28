<?php

namespace Tests\Unit\Model;

use App\Models\Protocolo\Protocolo;
use PHPUnit\Framework\TestCase;

class ProtocoloStatusTest extends TestCase
{
    public function test_status_helpers_reflect_canonical_business_rules(): void
    {
        $aberto = new Protocolo(['status' => Protocolo::STATUS_ABERTO]);
        $preTriagem = new Protocolo(['status' => Protocolo::STATUS_PRE_TRIAGEM]);
        $chegou = new Protocolo(['status' => Protocolo::STATUS_CHEGOU]);
        $finalizado = new Protocolo(['status' => Protocolo::STATUS_FINALIZADO]);
        $cancelado = new Protocolo(['status' => Protocolo::STATUS_CANCELADO]);

        $this->assertTrue($aberto->isAtivo());
        $this->assertTrue($aberto->isCancelavelPeloPosto());
        $this->assertTrue($preTriagem->isCancelavelPeloPosto());

        $this->assertTrue($chegou->isAtivo());
        $this->assertFalse($chegou->isCancelavelPeloPosto());

        $this->assertFalse($finalizado->isAtivo());
        $this->assertTrue($finalizado->isFinalizado());
        $this->assertFalse($finalizado->isCancelavelPeloPosto());

        $this->assertFalse($cancelado->isAtivo());
        $this->assertTrue($cancelado->isCancelado());
        $this->assertFalse($cancelado->isCancelavelPeloPosto());
    }

    public function test_timestamp_column_for_status_maps_flow_milestones(): void
    {
        $this->assertSame('enviado_em', Protocolo::timestampColumnForStatus(Protocolo::STATUS_PRE_TRIAGEM));
        $this->assertSame('recepcionado_em', Protocolo::timestampColumnForStatus(Protocolo::STATUS_RECEPCIONADO));
        $this->assertSame('triado_em', Protocolo::timestampColumnForStatus(Protocolo::STATUS_TRIAGEM));
        $this->assertSame('expedido_em', Protocolo::timestampColumnForStatus(Protocolo::STATUS_EXPEDICAO));
        $this->assertSame('chegou_em', Protocolo::timestampColumnForStatus(Protocolo::STATUS_CHEGOU));
        $this->assertSame('finalizado_em', Protocolo::timestampColumnForStatus(Protocolo::STATUS_FINALIZADO));
        $this->assertSame('cancelado_em', Protocolo::timestampColumnForStatus(Protocolo::STATUS_CANCELADO));
        $this->assertNull(Protocolo::timestampColumnForStatus(Protocolo::STATUS_ABERTO));
    }
}
