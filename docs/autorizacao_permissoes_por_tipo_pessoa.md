# Autorizacao - Permissoes Por Tipo De Pessoa

## Objetivo

Padronizar a exibicao, a administracao e o uso dos grupos de permissao de acordo com o contexto ativo da sessao do usuario.

A ideia pratica e simples:

- quando o contexto ativo for `posto`, o backend so considera grupos de permissao de `posto` e grupos globais
- quando o contexto ativo for `transportadora`, o backend so considera grupos de permissao de `transportadora` e grupos globais
- quando o contexto ativo for `empresa`, o backend so considera grupos de permissao de `empresa` e grupos globais

## O Que Foi Implementado

### 1. Vinculo direto no grupo de permissao

Foi adicionada a coluna `tipo_pessoa_permitido_uuid` em `autorizacao.permissao_grupo`.

Esse vinculo aponta para `autorizacao.grupo_empresarial_tipo_pessoa_permitido`.

Na pratica:

- o grupo de permissao pode declarar explicitamente qual tipo de pessoa ele atende
- se o campo estiver vazio, o grupo e tratado como global

### 2. Filtro de exibicao por contexto ativo

A listagem de grupos de permissao passou a respeitar o contexto ativo do token.

Isso afeta:

- `GET /api/autorizacao/grupos-permissoes`
- `GET /api/autorizacao/grupos-permissoes/select`
- `POST /api/autorizacao/grupos-permissoes/permissoes-preview`

Se o token estiver com contexto `posto`, por exemplo, grupos de `empresa` nao aparecem nessas rotas.

### 3. Enforcement real nas permissoes efetivas

O filtro nao ficou apenas na tela.

O backend tambem passou a usar o contexto ativo para:

- calcular permissões de acesso do usuario
- montar a arvore de permissoes em `GET /api/auth/me`
- validar acesso em rotas protegidas pelo middleware de permissao

Isso evita que um grupo de outro tipo conceda acesso de forma indevida, mesmo que esteja vinculado ao usuario.

### 4. Restricao no CRUD de usuario

O mesmo contexto ativo agora tambem limita o vinculo de `usuario_permissao_grupo`.

Isso vale para:

- `POST /api/usuarios`
- `PATCH /api/usuarios/{id}`
- `PUT /api/usuarios/{id}/grupos-permissao`

Resultado:

- um usuario operando em contexto `posto` pode vincular grupos globais ou de `posto`
- um usuario operando em contexto `posto` nao pode vincular grupos de `empresa` ou `transportadora`

## Como O Backend Decide

### Contexto usado

O backend le o `contexto_tipo_pessoa` do access token ativo.

O token continua sendo a fonte de verdade.

### Regra de aceite

Um grupo de permissao e aceito quando:

- o grupo nao tem tipo definido, ou
- o tipo do grupo bate com o `contexto_tipo_pessoa` do token, e
- o tipo relacionado esta ativo

### Regra de bloqueio

Um grupo e bloqueado quando:

- o grupo esta vinculado a outro tipo de pessoa
- o grupo esta soft deleted
- o tipo relacionado esta inativo

## Impacto Por Fluxo

### Fluxos de consulta

Os endpoints de grupos de permissao agora devolvem apenas o que faz sentido para o contexto ativo.

Isso melhora a experiencia do front e evita exibicao de opcoes invalidas.

### Fluxos de administracao

Ao criar, editar ou sincronizar grupos de permissao no usuario, o backend passa a impedir vinculos fora do contexto atual.

Isso fecha a regra no servidor, e nao apenas na interface.

### Fluxos de autorizacao

Mesmo que um vinculo antigo exista no banco, o backend nao deve mais tratar aquele grupo como valido para acesso quando o tipo nao bate com o contexto atual.

## Arquivos Alterados

### Modelagem e migration

- [`database/migrations/2026_04_07_090000_add_tipo_pessoa_permitido_uuid_to_autorizacao_permissao_grupo_table.php`](/home/dev8/api-laravel/database/migrations/2026_04_07_090000_add_tipo_pessoa_permitido_uuid_to_autorizacao_permissao_grupo_table.php)
- [`app/Models/Autorizacao/PermissaoGrupo.php`](/home/dev8/api-laravel/app/Models/Autorizacao/PermissaoGrupo.php)

### Regras de validacao

- [`app/Rules/Autorizacao/GrupoPermissaoDisponivelParaContexto.php`](/home/dev8/api-laravel/app/Rules/Autorizacao/GrupoPermissaoDisponivelParaContexto.php)
- [`app/Http/Requests/Auth/User/StoreUserRequest.php`](/home/dev8/api-laravel/app/Http/Requests/Auth/User/StoreUserRequest.php)
- [`app/Http/Requests/Auth/User/UpdateUserRequest.php`](/home/dev8/api-laravel/app/Http/Requests/Auth/User/UpdateUserRequest.php)
- [`app/Http/Requests/Auth/User/SyncGruposPermissaoRequest.php`](/home/dev8/api-laravel/app/Http/Requests/Auth/User/SyncGruposPermissaoRequest.php)
- [`app/Http/Requests/Autorizacao/PermissaoGrupo/StorePermissaoGrupoRequest.php`](/home/dev8/api-laravel/app/Http/Requests/Autorizacao/PermissaoGrupo/StorePermissaoGrupoRequest.php)
- [`app/Http/Requests/Autorizacao/PermissaoGrupo/UpdatePermissaoGrupoRequest.php`](/home/dev8/api-laravel/app/Http/Requests/Autorizacao/PermissaoGrupo/UpdatePermissaoGrupoRequest.php)

### Repositorio, controllers e middleware

- [`app/Repositories/Autorizacao/PermissaoGrupoRepository.php`](/home/dev8/api-laravel/app/Repositories/Autorizacao/PermissaoGrupoRepository.php)
- [`app/Actions/Autorizacao/PermissaoGrupo/PreviewPermissoesAction.php`](/home/dev8/api-laravel/app/Actions/Autorizacao/PermissaoGrupo/PreviewPermissoesAction.php)
- [`app/Http/Middleware/CheckPermissao.php`](/home/dev8/api-laravel/app/Http/Middleware/CheckPermissao.php)
- [`app/Repositories/Auth/AuthRepository.php`](/home/dev8/api-laravel/app/Repositories/Auth/AuthRepository.php)
- [`app/Http/Controllers/Auth/UserController.php`](/home/dev8/api-laravel/app/Http/Controllers/Auth/UserController.php)
- [`app/Http/Controllers/Auth/AuthController.php`](/home/dev8/api-laravel/app/Http/Controllers/Auth/AuthController.php)

### Testes

- [`tests/Feature/Autorizacao/PermissaoCatalogAndGrupoTest.php`](/home/dev8/api-laravel/tests/Feature/Autorizacao/PermissaoCatalogAndGrupoTest.php)
- [`tests/Feature/Autorizacao/PermissaoGrupoContextFilterTest.php`](/home/dev8/api-laravel/tests/Feature/Autorizacao/PermissaoGrupoContextFilterTest.php)
- [`tests/Feature/Auth/AuthSessionTest.php`](/home/dev8/api-laravel/tests/Feature/Auth/AuthSessionTest.php)
- [`tests/Feature/Auth/PermissionMiddlewareTest.php`](/home/dev8/api-laravel/tests/Feature/Auth/PermissionMiddlewareTest.php)
- [`tests/Feature/Auth/UserPermissionGroupContextRestrictionTest.php`](/home/dev8/api-laravel/tests/Feature/Auth/UserPermissionGroupContextRestrictionTest.php)

## Exemplos De Comportamento

### Caso permitido

Contexto ativo: `posto`

Grupos aceitos:

- grupo sem tipo definido
- grupo vinculado a `posto`

### Caso bloqueado

Contexto ativo: `posto`

Grupo bloqueado:

- grupo vinculado a `empresa`
- grupo vinculado a `transportadora`

## Observacao Importante

Esse comportamento foi implementado de forma conservadora.

Grupos sem tipo continuam funcionando como globais para nao quebrar o catalogo atual nem forcar uma migracao de dados mais agressiva.

## Validacao

Os cenarios principais foram validados com a suite de testes focada em:

- criacao e atualizacao de grupos de permissao
- filtro por contexto ativo
- aplicacao do filtro em `GET /api/auth/me`
- enforcement em middleware de permissao
- restricao de vinculo de grupos de permissao no usuario
