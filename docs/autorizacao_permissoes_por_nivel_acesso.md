# Autorizacao - Permissoes Por Nivel De Acesso

## Objetivo

Implementar uma hierarquia de acesso para `autorizacao.permissao_grupo`, permitindo que o backend diferencie grupos como `superAdmin`, `admin` e niveis inferiores.

## Regra de negocio

- cada grupo de permissao tem um `nivel_acesso`
- niveis maiores significam mais privilegio
- `Nível 5 - SuperAdmin` fica no topo da hierarquia
- um usuario so pode ver, selecionar e vincular grupos com nivel menor ou igual ao nivel permitido para ele
- o filtro por `tipo_pessoa` continua existindo e trabalha em conjunto com o nivel de acesso

## Modelagem aplicada

Foi adicionada a coluna `nivel_acesso` em `autorizacao.permissao_grupo`.

Caracteristicas:

- tipo `integer`
- default `1`
- indice para consulta
- sem uso de `migrate:fresh`

### Niveis padrao semeados

- `1` -> `Nível 1 - Base`
- `2` -> `Nível 2 - Operacional`
- `3` -> `Nível 3 - Supervisão`
- `4` -> `Nível 4 - Gestão`
- `5` -> `Nível 5 - SuperAdmin`

## Como o backend decide o nivel permitido

O backend resolve o nivel maximo do usuario autenticado a partir dos grupos de permissao vinculados a ele.

Regras:

- o contexto ativo do token continua sendo considerado
- o nivel maximo do usuario e calculado a partir dos grupos visiveis no contexto atual
- quando o usuario nao tem grupos ou nao ha contexto util, o sistema mantem compatibilidade e trabalha com o nivel maximo padrao `5`

## Fluxos afetados

### Listagem e selecao de grupos

Foram filtrados por contexto e nivel:

- `GET /api/autorizacao/grupos-permissoes`
- `GET /api/autorizacao/grupos-permissoes/select`
- `POST /api/autorizacao/grupos-permissoes/permissoes-preview`

### Cadastro e edicao de grupos

Agora aceitam `nivel_acesso`:

- `POST /api/autorizacao/grupos-permissoes`
- `PUT /api/autorizacao/grupos-permissoes/{id}`

Se o valor informado estiver acima do nivel permitido para o usuario autenticado, a validacao falha.

### Vinculo de grupos a usuarios

Foram validados para impedir vinculo de grupo acima do nivel permitido:

- `POST /api/usuarios`
- `PATCH /api/usuarios/{id}`
- `PUT /api/usuarios/{id}/grupos-permissao`
- `PUT /api/autorizacao/grupos-permissoes/{id}` via preview e sync de grupos relacionados

## Regras implementadas no backend

### Servico de visibilidade

Foi criado `PermissaoGrupoAccessService` para centralizar:

- contexto ativo
- nivel maximo do usuario
- query de grupos visiveis

### Validacao de contexto e nivel

`GrupoPermissaoDisponivelParaContexto` passou a validar:

- tipo de pessoa permitido, quando ha contexto ativo
- nivel de acesso do grupo contra o nivel maximo do usuario

### Validacao do nivel ao criar/editar grupo

Foi criada a regra `NivelAcessoPermitidoParaUsuario` para impedir que o usuario grave um grupo com nivel acima do permitido.

## Impacto no payload de usuario

O backend passou a filtrar os grupos de permissao expostos em:

- listagem de usuarios
- detalhe de usuario
- payload de mutacao de usuario
- rota de arvore de permissoes do usuario

Assim, grupos acima do nivel visivel nao vazam no payload.

## Arquivos principais alterados

- `database/migrations/2026_04_07_100000_add_nivel_acesso_to_autorizacao_permissao_grupo_table.php`
- `app/Models/Autorizacao/PermissaoGrupo.php`
- `app/Services/Autorizacao/PermissaoGrupoAccessService.php`
- `app/Rules/Autorizacao/GrupoPermissaoDisponivelParaContexto.php`
- `app/Rules/Autorizacao/NivelAcessoPermitidoParaUsuario.php`
- `app/Http/Requests/Autorizacao/PermissaoGrupo/StorePermissaoGrupoRequest.php`
- `app/Http/Requests/Autorizacao/PermissaoGrupo/UpdatePermissaoGrupoRequest.php`
- `app/Http/Requests/Autorizacao/PermissaoGrupo/PreviewPermissoesRequest.php`
- `app/Http/Requests/Autorizacao/PermissaoDesign/SyncGruposPermissaoDesignRequest.php`
- `app/Http/Requests/Auth/User/StoreUserRequest.php`
- `app/Http/Requests/Auth/User/UpdateUserRequest.php`
- `app/Http/Requests/Auth/User/SyncGruposPermissaoRequest.php`
- `app/Actions/Autorizacao/PermissaoGrupo/CreatePermissaoGrupoAction.php`
- `app/Actions/Autorizacao/PermissaoGrupo/UpdatePermissaoGrupoAction.php`
- `app/Actions/Autorizacao/PermissaoGrupo/PreviewPermissoesAction.php`
- `app/Repositories/Autorizacao/PermissaoGrupoRepository.php`
- `app/Repositories/Auth/UserRepository.php`
- `app/Http/Controllers/Auth/UserController.php`

## Testes executados

- `tests/Feature/Autorizacao/PermissaoCatalogAndGrupoTest.php`
- `tests/Feature/Autorizacao/PermissaoGrupoNivelAcessoTest.php`
- `tests/Feature/Auth/UserPermissionGroupContextRestrictionTest.php`
- `tests/Feature/Autorizacao/PermissaoGrupoContextFilterTest.php`
- `tests/Feature/Auth/UserCrudTest.php`
- `tests/Feature/Auth/AuthSessionTest.php`
- `tests/Feature/Auth/PermissionMiddlewareTest.php`
- `tests/Unit/Auth/UserRepositoryTest.php`

Resultado:

- 37 testes de regressao passaram nos fluxos executados

## Observacao importante

Esta implementacao separa duas coisas:

- `tipo_pessoa` define onde o grupo vale
- `nivel_acesso` define o quanto ele e privilegiado

Os dois filtros atuam juntos, mas nao substituem um ao outro.
