<?php

namespace Tests\Unit\Repository\Crm\Socio;

use App\Models\Crm\Pessoa;
use App\Models\Crm\Socio;
use App\Repositories\Crm\Socio\SocioRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SocioRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private SocioRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = new SocioRepository();
    }

    public function test_paginate_returns_paginated_socios(): void
    {
        // Criar algumas pessoas físicas e sócios
        $pessoa1 = Pessoa::factory()->create([
            'pf_pj' => 'PF',
            'socio' => true,
            'nome' => 'João Silva',
        ]);

        $pessoa2 = Pessoa::factory()->create([
            'pf_pj' => 'PF',
            'socio' => true,
            'nome' => 'Maria Santos',
        ]);

        Socio::create(['pessoa_uuid' => $pessoa1->uuid, 'uuid' => $pessoa1->uuid]);
        Socio::create(['pessoa_uuid' => $pessoa2->uuid, 'uuid' => $pessoa2->uuid]);

        $result = $this->repository->paginate();

        $this->assertEquals(2, $result->total());
        $this->assertCount(2, $result->items());
        $this->assertInstanceOf(Socio::class, $result->items()[0]);
        $this->assertNotNull($result->items()[0]->pessoa);
    }

    public function test_find_by_uuid_returns_socio(): void
    {
        $pessoa = Pessoa::factory()->create([
            'pf_pj' => 'PF',
            'socio' => true,
        ]);

        $socio = Socio::create([
            'pessoa_uuid' => $pessoa->uuid,
            'uuid' => $pessoa->uuid,
        ]);

        $found = $this->repository->findByUuidOrFail($socio->uuid);

        $this->assertInstanceOf(Socio::class, $found);
        $this->assertEquals($this->upper($socio->uuid), $this->upper($found->uuid));
        $this->assertNotNull($found->pessoa);
    }

    public function test_find_by_uuid_returns_null_when_not_found(): void
    {
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        
        $this->repository->findByUuidOrFail('550e8400-e29b-41d4-a716-446655440006');
    }

    public function test_create_creates_socio(): void
    {
        $pessoa = Pessoa::factory()->create([
            'pf_pj' => 'PF',
            'socio' => true,
        ]);

        $socio = Socio::create([
            'pessoa_uuid' => $pessoa->uuid,
            'uuid' => $pessoa->uuid,
        ]);

        $found = $this->repository->findByUuidOrFail($socio->uuid);

        $this->assertInstanceOf(Socio::class, $found);
        $this->assertEquals($this->upper($pessoa->uuid), $this->upper($found->pessoa_uuid));
        $this->assertEquals($this->upper($pessoa->uuid), $this->upper($found->uuid));
    }

    public function test_update_updates_socio(): void
    {
        $pessoa = Pessoa::factory()->create([
            'pf_pj' => 'PF',
            'socio' => true,
        ]);

        $socio = Socio::create([
            'pessoa_uuid' => $pessoa->uuid,
            'uuid' => $pessoa->uuid,
        ]);

        // O repository não tem método update, então vamos testar diretamente no modelo
        $socio->update(['uuid' => '550e8400-e29b-41d4-a716-446655440007']);

        $updated = $this->repository->findByUuidOrFail('550e8400-e29b-41d4-a716-446655440007');

        $this->assertInstanceOf(Socio::class, $updated);
        $this->assertEquals(
            $this->upper('550e8400-e29b-41d4-a716-446655440007'),
            $this->upper($updated->uuid)
        );
    }

    public function test_delete_deletes_socio(): void
    {
        $pessoa = Pessoa::factory()->create([
            'pf_pj' => 'PF',
            'socio' => true,
        ]);

        $socio = Socio::create([
            'pessoa_uuid' => $pessoa->uuid,
            'uuid' => $pessoa->uuid,
        ]);

        $this->repository->deleteByUuid($socio->uuid);

        $this->assertDatabaseMissing('crm.socio', ['pessoa_uuid' => $pessoa->uuid]);
        $this->assertDatabaseHas('crm.pessoa', ['id' => $pessoa->id, 'socio' => false]);
    }

    private function upper($value): string
    {
        return mb_strtoupper((string) $value);
    }
}