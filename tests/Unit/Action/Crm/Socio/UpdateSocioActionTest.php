<?php

namespace Tests\Unit\Action\Crm\Socio;

use App\Actions\Crm\Socio\UpdateSocioAction;
use App\Models\Crm\Pessoa;
use App\Models\Crm\Socio;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UpdateSocioActionTest extends TestCase
{
    use RefreshDatabase;

    private UpdateSocioAction $action;

    protected function setUp(): void
    {
        parent::setUp();
        $this->action = new UpdateSocioAction();
    }

    public function test_execute_updates_socio(): void
    {
        // Criar uma pessoa física e sócio
        $pessoa = Pessoa::factory()->create([
            'pf_pj' => 'PF',
            'socio' => true,
        ]);

        $socio = Socio::create([
            'pessoa_uuid' => $pessoa->uuid,
            'uuid' => $pessoa->uuid,
        ]);

        $payload = [
            'uuid' => 'new-uuid',
        ];

        $updatedSocio = $this->action->execute($socio->uuid, $payload);

        $this->assertInstanceOf(Socio::class, $updatedSocio);
        $this->assertEquals(
            mb_strtoupper($socio->uuid),
            mb_strtoupper($updatedSocio->uuid)
        );
    }

    public function test_execute_throws_exception_when_socio_not_found(): void
    {
        $payload = [
            'uuid' => '550e8400-e29b-41d4-a716-446655440004',
        ];

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Sócio não encontrado.');

        $this->action->execute('550e8400-e29b-41d4-a716-446655440005', $payload);
    }
}