<?php

namespace Tests\Unit\Action\Crm\Socio;

use App\Actions\Crm\Socio\CreateSocioAction;
use App\Models\Crm\Pessoa;
use App\Models\Crm\Socio;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Illuminate\Support\Str;

class CreateSocioActionTest extends TestCase
{
    use RefreshDatabase;

    private CreateSocioAction $action;

    protected function setUp(): void
    {
        parent::setUp();
        $this->action = new CreateSocioAction();
    }

    public function test_execute_creates_socio(): void
    {
        // Criar uma pessoa física
        $pessoa = Pessoa::factory()->create([
            'pf_pj' => 'PF',
            'socio' => false,
        ]);

        $payload = [
            'pessoa_uuid' => $pessoa->uuid,
        ];

        $socio = $this->action->execute($payload);

        $this->assertInstanceOf(Socio::class, $socio);
        $this->assertEquals($pessoa->id, $socio->pessoa_id);
        $this->assertEquals($pessoa->uuid, $socio->uuid);
        $this->assertDatabaseHas('pessoa.socio', ['pessoa_id' => $pessoa->id]);
        $this->assertDatabaseHas('pessoa.pessoa', ['id' => $pessoa->id, 'socio' => true]);
    }

    public function test_execute_throws_exception_when_person_already_is_socio(): void
    {
        // Criar uma pessoa que já é sócio
        $pessoa = Pessoa::factory()->create([
            'pf_pj' => 'PF',
            'socio' => true,
        ]);

        Socio::create([
            'pessoa_id' => $pessoa->id,
            'uuid' => $pessoa->uuid,
        ]);

        $payload = [
            'pessoa_uuid' => $pessoa->uuid,
        ];

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Esta pessoa já é um sócio.');

        $this->action->execute($payload);
    }

    public function test_execute_throws_exception_when_person_is_pj(): void
    {
        // Criar uma pessoa jurídica
        $pessoa = Pessoa::factory()->create([
            'pf_pj' => 'PJ',
            'socio' => false,
        ]);

        $payload = [
            'pessoa_uuid' => $pessoa->uuid,
        ];

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Somente pessoas físicas podem ser sócios.');

        $this->action->execute($payload);
    }
}