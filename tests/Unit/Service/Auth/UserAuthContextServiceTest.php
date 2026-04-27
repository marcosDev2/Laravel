<?php

namespace Tests\Unit\Service\Auth;

use App\Models\Autorizacao\GrupoEmpresarial;
use App\Models\Autorizacao\GrupoEmpresarialGrupo;
use App\Models\Autorizacao\GrupoEmpresarialTipoPessoaPermitido;
use App\Models\Crm\Empresa;
use App\Models\Crm\Pessoa;
use App\Models\User;
use App\Services\Auth\UserAuthContextService;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Str;
use Tests\TestCase;

class UserAuthContextServiceTest extends TestCase
{
    public function test_available_contexts_excludes_posto_without_active_empresa(): void
    {
        [$user, $pessoaUuid] = $this->makeUserWithContext('posto', false);
        $service = new UserAuthContextService();

        $payload = $service->availableContextsPayload($user);

        $this->assertSame(0, $payload['total_opcoes']);
        $this->assertSame([], $payload['grupos']);
        $this->assertFalse($service->hasValidContext($user, 'posto', $pessoaUuid));
    }

    public function test_available_contexts_excludes_empresa_without_active_empresa(): void
    {
        [$user, $pessoaUuid] = $this->makeUserWithContext('empresa', false);
        $service = new UserAuthContextService();

        $payload = $service->availableContextsPayload($user);

        $this->assertSame(0, $payload['total_opcoes']);
        $this->assertSame([], $payload['grupos']);
        $this->assertFalse($service->hasValidContext($user, 'empresa', $pessoaUuid));
    }

    public function test_available_contexts_keeps_transportadora_without_empresa_specialization(): void
    {
        [$user, $pessoaUuid] = $this->makeUserWithContext('transportadora', null);
        $service = new UserAuthContextService();

        $payload = $service->availableContextsPayload($user);

        $this->assertSame(1, $payload['total_opcoes']);
        $this->assertCount(1, $payload['grupos']);
        $this->assertSame($pessoaUuid, $payload['grupos'][0]['pessoas'][0]['pessoa_uuid']);
        $this->assertTrue($service->hasValidContext($user, 'transportadora', $pessoaUuid));
    }

    /**
     * @return array{0:User,1:string}
     */
    private function makeUserWithContext(string $tipoPessoa, ?bool $empresaAtiva): array
    {
        $pessoaUuid = (string) Str::uuid();
        $empresaUuid = (string) Str::uuid();
        $grupoUuid = (string) Str::uuid();
        $grupoVinculoUuid = (string) Str::uuid();
        $tipoPessoaPermitidoUuid = (string) Str::uuid();
        $userUuid = (string) Str::uuid();

        $flags = [
            'empresa' => false,
            'posto' => false,
            'transportadora' => false,
        ];

        if (array_key_exists($tipoPessoa, $flags)) {
            $flags[$tipoPessoa] = true;
        }

        $pessoa = new Pessoa(array_merge([
            'uuid' => $pessoaUuid,
            'pf_pj' => 'PJ',
            'nome' => 'Pessoa Contexto',
            'cpf_cnpj' => '00111222000199',
            'ativo' => true,
        ], $flags));
        $pessoa->setRelation('juridica', null);

        if ($empresaAtiva !== null) {
            $pessoa->setRelation('pessoaEmpresa', new Empresa([
                'uuid' => $empresaUuid,
                'pessoa_uuid' => $pessoaUuid,
                'ativo' => $empresaAtiva,
            ]));
        } else {
            $pessoa->setRelation('pessoaEmpresa', null);
        }

        $grupoEmpresa = new GrupoEmpresarial([
            'uuid' => $grupoVinculoUuid,
            'grupo_empresarial_uuid' => $grupoUuid,
            'pessoa_uuid' => $pessoaUuid,
        ]);
        $grupoEmpresa->setRelation('pessoa', $pessoa);

        $tipoPessoaPermitido = new GrupoEmpresarialTipoPessoaPermitido([
            'uuid' => $tipoPessoaPermitidoUuid,
            'tipo' => $tipoPessoa,
            'descricao' => ucfirst($tipoPessoa),
            'coluna_validacao' => $tipoPessoa,
            'ativo' => true,
        ]);

        $grupo = new GrupoEmpresarialGrupo([
            'uuid' => $grupoUuid,
            'nome' => 'Grupo '.ucfirst($tipoPessoa),
            'tipo_pessoa_permitido_uuid' => (string) $tipoPessoaPermitido->uuid,
        ]);
        $grupo->setRelation('tipoPessoaPermitido', $tipoPessoaPermitido);
        $grupo->setRelation('empresas', new EloquentCollection([$grupoEmpresa]));

        $user = new User([
            'uuid' => $userUuid,
            'cpf' => '11144477735',
            'nome' => 'Usuario Contexto',
            'email' => 'context@example.com',
            'ativo' => true,
        ]);
        $user->setRelation('gruposEmpresariais', new EloquentCollection([$grupo]));
        $user->setRelation('pessoasJuridicasNegadas', new EloquentCollection());

        return [$user, $pessoaUuid];
    }
}
