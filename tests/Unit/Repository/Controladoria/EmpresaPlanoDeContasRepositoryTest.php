<?php

namespace Tests\Unit\Repository\Controladoria;

use App\Models\Controladoria\EmpresaPlanoDeContas;
use App\Repositories\Controladoria\EmpresaPlanoDeContasRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class EmpresaPlanoDeContasRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private EmpresaPlanoDeContasRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = app(EmpresaPlanoDeContasRepository::class);
    }

    public function test_first_or_create_restores_soft_deleted_vinculo(): void
    {
        [$empresaUuid, $pessoaUuid] = $this->seedEmpresa();
        $planoUuid = $this->seedPlanoDeContas();

        $vinculo = EmpresaPlanoDeContas::create([
            'uuid' => (string) Str::uuid(),
            'empresa_uuid' => $empresaUuid,
            'uuid_pessoa' => $pessoaUuid,
            'plano_de_contas_uuid' => $planoUuid,
            'ativo' => false,
        ]);

        $vinculo->delete();

        $restored = $this->repository->firstOrCreateByEmpresaAndPlano(
            $empresaUuid,
            $planoUuid,
            $pessoaUuid
        );

        $this->assertSame($vinculo->uuid, $restored->uuid);
        $this->assertNull($restored->deleted_at);
        $this->assertTrue($restored->ativo);
        $this->assertSame(1, EmpresaPlanoDeContas::withTrashed()->count());
    }

    public function test_sync_by_plano_uuid_restores_soft_deleted_vinculo_without_creating_duplicate(): void
    {
        [$empresaUuid, $pessoaUuid] = $this->seedEmpresa();
        $planoUuid = $this->seedPlanoDeContas('1.2');

        $vinculo = EmpresaPlanoDeContas::create([
            'uuid' => (string) Str::uuid(),
            'empresa_uuid' => $empresaUuid,
            'uuid_pessoa' => $pessoaUuid,
            'plano_de_contas_uuid' => $planoUuid,
            'ativo' => false,
        ]);

        $vinculo->delete();

        $removed = $this->repository->syncByPlanoUuid($planoUuid, [
            $empresaUuid => $pessoaUuid,
        ]);

        $this->assertSame([], $removed);

        $restored = EmpresaPlanoDeContas::withTrashed()->firstOrFail();

        $this->assertSame($vinculo->uuid, $restored->uuid);
        $this->assertNull($restored->deleted_at);
        $this->assertTrue($restored->ativo);
        $this->assertSame(1, EmpresaPlanoDeContas::withTrashed()->count());
    }

    private function seedEmpresa(): array
    {
        $pessoaUuid = (string) Str::uuid();
        $empresaUuid = (string) Str::uuid();
        $now = now();

        DB::table('crm.pessoa')->insert([
            'uuid' => $pessoaUuid,
            'pf_pj' => 'PJ',
            'nome' => 'EMPRESA TESTE',
            'cpf_cnpj' => (string) fake()->unique()->numerify('##############'),
            'empresa' => true,
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('crm.empresa')->insert([
            'uuid' => $empresaUuid,
            'pessoa_uuid' => $pessoaUuid,
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return [$empresaUuid, $pessoaUuid];
    }

    private function seedPlanoDeContas(string $indice = '1.1'): string
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('controladoria.plano_de_contas')->insert([
            'uuid' => $uuid,
            'natureza_da_conta' => 1,
            'indice' => $indice,
            'descricao' => 'PLANO TESTE',
            'conta_sintetica' => false,
            'conta_fluxo' => false,
            'conta_bancaria' => false,
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $uuid;
    }
}
