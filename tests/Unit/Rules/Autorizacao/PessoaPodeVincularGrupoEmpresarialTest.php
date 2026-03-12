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

    public function test_passes_when_pessoa_has_permitted_tipo(): void
    {
        $pessoaUuid = (string) Str::uuid();
        $now = now();

        DB::table('crm.pessoa')->insert([
            'uuid' => $pessoaUuid,
            'pf_pj' => 'PJ',
            'nome' => 'TRANSPORTADORA TESTE',
            'transportadora' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $validator = Validator::make(
            ['pessoa_uuids' => [$pessoaUuid]],
            ['pessoa_uuids.*' => [new PessoaPodeVincularGrupoEmpresarial()]]
        );

        $this->assertTrue($validator->passes());
    }

    public function test_fails_when_pessoa_has_no_permitted_tipo(): void
    {
        $pessoaUuid = (string) Str::uuid();
        $now = now();

        DB::table('crm.pessoa')->insert([
            'uuid' => $pessoaUuid,
            'pf_pj' => 'PJ',
            'nome' => 'PESSOA SEM TIPO PERMITIDO',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $validator = Validator::make(
            ['pessoa_uuids' => [$pessoaUuid]],
            ['pessoa_uuids.*' => [new PessoaPodeVincularGrupoEmpresarial()]]
        );

        $this->assertTrue($validator->fails());
        $this->assertStringContainsString(
            'A pessoa informada não pode ser vinculada.',
            $validator->errors()->first('pessoa_uuids.0')
        );
    }

    public function test_fails_when_tipo_is_disabled_in_support_table(): void
    {
        $pessoaUuid = (string) Str::uuid();
        $now = now();

        DB::table('autorizacao.grupo_empresarial_tipo_pessoa_permitido')
            ->where('tipo', 'transportadora')
            ->update([
                'ativo' => false,
                'updated_at' => $now,
            ]);

        DB::table('crm.pessoa')->insert([
            'uuid' => $pessoaUuid,
            'pf_pj' => 'PJ',
            'nome' => 'TRANSPORTADORA BLOQUEADA',
            'transportadora' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $validator = Validator::make(
            ['pessoa_uuids' => [$pessoaUuid]],
            ['pessoa_uuids.*' => [new PessoaPodeVincularGrupoEmpresarial()]]
        );

        $this->assertTrue($validator->fails());
    }
}
