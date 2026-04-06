<?php

namespace Tests\Unit\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura;

use App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura\ShowFinanceiroFaturaAction;
use App\Models\Controladoria\Financeiro\GestaoFinaceira\FinanceiroFatura;
use App\Repositories\Controladoria\Financeiro\FinanceiroFaturaRepository;
use PHPUnit\Framework\TestCase;

class ShowFinanceiroFaturaActionTest extends TestCase
{
    public function test_execute_returns_remanescente_fields_when_marker_is_valid(): void
    {
        $origemUuid = 'a47d1f60-6f1c-4e88-8eef-233451938f40';
        $origemSerial = 12345;

        $fatura = new FinanceiroFatura();
        $fatura->uuid = 'fddba992-7d1b-488f-b39b-5f80f8dd4fd9';
        $fatura->observacao = "Gerada por baixa parcial\n[REMANESCENTE_BAIXA_ORIGEM:{$origemUuid}]";
        $fatura->renegociada = false;
        $fatura->adiantamento = false;

        $repository = $this->createMock(FinanceiroFaturaRepository::class);
        $repository->expects($this->once())
            ->method('findByUuidOrFail')
            ->with(
                'fddba992-7d1b-488f-b39b-5f80f8dd4fd9',
                $this->callback(function (array $relations): bool {
                    return in_array('empresa', $relations, true)
                        && in_array('statusPersonalizado', $relations, true);
                })
            )
            ->willReturn($fatura);
        $repository->expects($this->once())
            ->method('getSerialsByUuids')
            ->with([$origemUuid])
            ->willReturn([$origemUuid => $origemSerial]);

        $action = new ShowFinanceiroFaturaAction($repository);
        $result = $action->execute('fddba992-7d1b-488f-b39b-5f80f8dd4fd9');

        $this->assertTrue($result['data']['fatura_remanescente']);
        $this->assertSame($origemUuid, $result['data']['fatura_origem_uuid']);
        $this->assertSame($origemSerial, $result['data']['fatura_origem_serial']);
    }

    public function test_execute_returns_non_remanescente_when_marker_is_missing_or_invalid(): void
    {
        $fatura = new FinanceiroFatura();
        $fatura->uuid = '44d75f34-34f4-4db4-bf0e-b95ec2ef5815';
        $fatura->observacao = 'Observacao com marcador invalido [REMANESCENTE_BAIXA_ORIGEM:nao-e-uuid]';
        $fatura->renegociada = false;
        $fatura->adiantamento = false;

        $repository = $this->createMock(FinanceiroFaturaRepository::class);
        $repository->expects($this->once())
            ->method('findByUuidOrFail')
            ->with(
                '44d75f34-34f4-4db4-bf0e-b95ec2ef5815',
                $this->callback(function (array $relations): bool {
                    return in_array('empresa', $relations, true)
                        && in_array('statusPersonalizado', $relations, true);
                })
            )
            ->willReturn($fatura);
        $repository->expects($this->never())
            ->method('getSerialsByUuids');

        $action = new ShowFinanceiroFaturaAction($repository);
        $result = $action->execute('44d75f34-34f4-4db4-bf0e-b95ec2ef5815');

        $this->assertFalse($result['data']['fatura_remanescente']);
        $this->assertNull($result['data']['fatura_origem_uuid']);
        $this->assertNull($result['data']['fatura_origem_serial']);
    }

    public function test_execute_uses_serial_from_marker_without_repository_lookup(): void
    {
        $origemUuid = '4d6f6cc5-3dd1-471e-8b7f-f23345ce0f69';
        $origemSerial = 54321;

        $fatura = new FinanceiroFatura();
        $fatura->uuid = '1df0a6f0-5fc7-4488-b509-6b6d4ab897c4';
        $fatura->observacao = "Gerada por baixa parcial\n[REMANESCENTE_BAIXA_ORIGEM:{$origemUuid}][REMANESCENTE_BAIXA_ORIGEM_SERIAL:{$origemSerial}]";
        $fatura->renegociada = false;
        $fatura->adiantamento = false;

        $repository = $this->createMock(FinanceiroFaturaRepository::class);
        $repository->expects($this->once())
            ->method('findByUuidOrFail')
            ->willReturn($fatura);
        $repository->expects($this->never())
            ->method('getSerialsByUuids');

        $action = new ShowFinanceiroFaturaAction($repository);
        $result = $action->execute('1df0a6f0-5fc7-4488-b509-6b6d4ab897c4');

        $this->assertTrue($result['data']['fatura_remanescente']);
        $this->assertSame($origemUuid, $result['data']['fatura_origem_uuid']);
        $this->assertSame($origemSerial, $result['data']['fatura_origem_serial']);
    }

    public function test_execute_resolves_serial_when_marker_uuid_is_uppercase(): void
    {
        $origemUuid = 'BC728BB4-6622-4164-8204-B1D194E63746';
        $origemSerial = 98765;

        $fatura = new FinanceiroFatura();
        $fatura->uuid = 'fddba992-7d1b-488f-b39b-5f80f8dd4fd9';
        $fatura->observacao = "Gerada por baixa parcial\n[REMANESCENTE_BAIXA_ORIGEM:{$origemUuid}]";
        $fatura->renegociada = false;
        $fatura->adiantamento = false;

        $repository = $this->createMock(FinanceiroFaturaRepository::class);
        $repository->expects($this->once())
            ->method('findByUuidOrFail')
            ->willReturn($fatura);
        $repository->expects($this->once())
            ->method('getSerialsByUuids')
            ->with([$origemUuid])
            ->willReturn([strtolower($origemUuid) => $origemSerial]);

        $action = new ShowFinanceiroFaturaAction($repository);
        $result = $action->execute('fddba992-7d1b-488f-b39b-5f80f8dd4fd9');

        $this->assertTrue($result['data']['fatura_remanescente']);
        $this->assertSame($origemUuid, $result['data']['fatura_origem_uuid']);
        $this->assertSame($origemSerial, $result['data']['fatura_origem_serial']);
    }
}
