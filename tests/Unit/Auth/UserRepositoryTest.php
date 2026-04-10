<?php

namespace Tests\Unit\Auth;

use App\Models\Autorizacao\GrupoEmpresarialGrupo;
use App\Models\Autorizacao\PermissaoGrupo;
use App\Models\User;
use App\Repositories\Auth\UserRepository;
use App\Services\Autorizacao\PermissaoGrupoAccessService;
use App\Services\Auth\UserEmpresarialScopeService;
use Illuminate\Database\Eloquent\Collection;
use PHPUnit\Framework\TestCase;

class UserRepositoryTest extends TestCase
{
    public function test_paginated_payload_returns_empresarial_group_names(): void
    {
        $user = new User();
        $user->uuid = 'user-uuid';
        $user->pessoa_uuid = null;
        $user->email = 'user@example.com';
        $user->nome = 'Usuario Teste';
        $user->cpf = '11144477735';
        $user->ativo = true;
        $user->created_at = null;
        $user->deleted_at = null;

        $grupoEmpresarial = new GrupoEmpresarialGrupo();
        $grupoEmpresarial->uuid = 'grupo-uuid';
        $grupoEmpresarial->nome = 'ADMIN';
        $grupoEmpresarial->tipo_pessoa_permitido_uuid = null;
        $grupoEmpresarial->setRelation('tipoPessoaPermitido', null);

        $grupoPermissao = new PermissaoGrupo();
        $grupoPermissao->uuid = 'permissao-uuid';
        $grupoPermissao->grupo_nome = 'GESTOR';

        $user->setRelation('gruposEmpresariais', new Collection([$grupoEmpresarial]));
        $user->setRelation('gruposPermissao', new Collection([$grupoPermissao]));
        $user->setRelation('pessoasJuridicasNegadas', new Collection());

        $repository = new UserRepository(
            $this->createMock(UserEmpresarialScopeService::class),
            $this->createMock(PermissaoGrupoAccessService::class),
        );
        $method = new \ReflectionMethod($repository, 'formatPaginatedPayload');

        $payload = $method->invoke($repository, $user);

        $this->assertSame(['ADMIN'], $payload['usuario_empresarial_grupo']);
        $this->assertSame(['GESTOR'], $payload['usuario_permissao_grupo']);
        $this->assertSame('grupo-uuid', $payload['usuario_empresarial_grupo_resumo'][0]['uuid']);
    }
}
