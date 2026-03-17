<?php

namespace Tests\Unit\Rules\Autorizacao;

use App\Rules\Autorizacao\PessoaPodeVincularGrupoEmpresarial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Tests\TestCase;

class PessoaPodeVincularGrupoEmpresarialTest extends TestCase
{
    use RefreshDatabase;

    public function test_passes_when_pessoa_has_active_permitted_tipo(): void
    {
        $pessoaUuid = (string) Str::uuid();
        $now = now();

        DB::table('crm.pessoa')->insert([
            'uuid' => $pessoaUuid,
            'pf_pj' => 'PJ',
            'nome' => 'TRANSPORTADORA TESTE',
            'transportadora' => true,
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $validator = Validator::make(
            ['pessoa_uuids' => [$pessoaUuid]],
            ['pessoa_uuids.*' => [new PessoaPodeVincularGrupoEmpresarial()]]
        );

        $this->assertTrue($validator->passes());
    }

    public function test_fails_when_pessoa_is_pf_even_with_matching_tipo(): void
    {
        $pessoaUuid = (string) Str::uuid();
        $now = now();

        DB::table('crm.pessoa')->insert([
            'uuid' => $pessoaUuid,
            'pf_pj' => 'PF',
            'nome' => 'PESSOA FISICA TRANSPORTADORA',
            'transportadora' => true,
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $validator = Validator::make(
            ['pessoa_uuids' => [$pessoaUuid]],
            ['pessoa_uuids.*' => [new PessoaPodeVincularGrupoEmpresarial()]]
        );

        $this->assertTrue($validator->fails());
    }

    public function test_fails_when_pessoa_is_inactive_even_with_matching_tipo(): void
    {
        $pessoaUuid = (string) Str::uuid();
        $now = now();

        DB::table('crm.pessoa')->insert([
            'uuid' => $pessoaUuid,
            'pf_pj' => 'PJ',
            'nome' => 'EMPRESA INATIVA',
            'transportadora' => true,
            'ativo' => false,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $validator = Validator::make(
            ['pessoa_uuids' => [$pessoaUuid]],
            ['pessoa_uuids.*' => [new PessoaPodeVincularGrupoEmpresarial()]]
        );

        $this->assertTrue($validator->fails());
    }

    public function test_passes_when_group_uses_inactive_tipo_already_saved(): void
    {
        $tipoUuid = DB::table('autorizacao.grupo_empresarial_tipo_pessoa_permitido')
            ->where('tipo', 'transportadora')
            ->value('uuid');
        $grupoUuid = (string) Str::uuid();
        $pessoaUuid = (string) Str::uuid();
        $now = now();

        DB::table('autorizacao.grupo_empresarial_tipo_pessoa_permitido')
            ->where('uuid', $tipoUuid)
            ->update([
                'ativo' => false,
                'updated_at' => $now,
            ]);

        DB::table('autorizacao.grupo_empresarial_grupo')->insert([
            'uuid' => $grupoUuid,
            'nome' => 'GRUPO TRANSPORTADORAS',
            'tipo_pessoa_permitido_uuid' => $tipoUuid,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('crm.pessoa')->insert([
            'uuid' => $pessoaUuid,
            'pf_pj' => 'PJ',
            'nome' => 'TRANSPORTADORA VINCULADA',
            'transportadora' => true,
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $validator = Validator::make(
            ['pessoa_uuids' => [$pessoaUuid]],
            ['pessoa_uuids.*' => [new PessoaPodeVincularGrupoEmpresarial(grupoEmpresarialGrupoUuid: $grupoUuid)]]
        );

        $this->assertTrue($validator->passes());
    }

    public function test_passes_with_custom_tipo_defined_in_database(): void
    {
        $tipoUuid = (string) Str::uuid();
        $pessoaUuid = (string) Str::uuid();
        $now = now();

        DB::table('autorizacao.grupo_empresarial_tipo_pessoa_permitido')->insert([
            'uuid' => $tipoUuid,
            'tipo' => 'cliente_premium',
            'descricao' => 'Cliente premium',
            'coluna_validacao' => 'cliente',
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('crm.pessoa')->insert([
            'uuid' => $pessoaUuid,
            'pf_pj' => 'PJ',
            'nome' => 'CLIENTE PREMIUM',
            'cliente' => true,
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $validator = Validator::make(
            ['pessoa_uuids' => [$pessoaUuid]],
            ['pessoa_uuids.*' => [new PessoaPodeVincularGrupoEmpresarial($tipoUuid)]]
        );

        $this->assertTrue($validator->passes());
    }
}
