# PRD: Frontend Mobile para Dados Bancarios e PIX

## Objetivo

Definir como o frontend mobile deve implementar o gerenciamento de:

- dados bancarios
- chaves PIX

no fluxo autenticado de `MobileRegisterInit`.

Este PRD cobre apenas o consumo das rotas autenticadas do proprio usuario em:

- `GET /api/mobile-register-init/me/dados-bancarios`
- `PATCH /api/mobile-register-init/me/dados-bancarios`
- `GET /api/mobile-register-init/me/pix`
- `PATCH /api/mobile-register-init/me/pix`

## Fora do escopo

- cadastro inicial PF/PJ
- envio e validacao de token
- revisao administrativa de cadastro
- edicao de dados bancarios e PIX de terceiros
- conciliacao financeira, pagamento, transferencia ou comprovantes
- persistencia offline

## Resumo executivo

O backend ja expoe um modulo simples para o app mobile autenticado gerenciar as proprias contas bancarias e chaves PIX.

Pontos de produto que o frontend precisa respeitar:

- a funcionalidade deve existir para usuarios mobile `PF` e `PJ` frotista
- rotas exigem autenticacao
- usuarios aptos no fluxo mobile continuam podendo acessar esse bloco
- o `PATCH` funciona como sincronizacao parcial, permitindo criar, editar e remover itens no mesmo envio
- o frontend nao deve depender do conceito de item `principal` nessa tela

## Publico-alvo

- app mobile do usuario final
- app mobile de frotistas
- QA do fluxo mobile autenticado
- time frontend mobile

## Fonte de verdade

Rotas:

- [api_mobile_register_init.php](/home/ubuntu/laravel-work/api-laravel/routes/api/api_mobile_register_init.php:17)
- [api_shared.php](/home/ubuntu/laravel-work/api-laravel/routes/api/api_shared.php:21)

Controller:

- [MobileRegisterInitController.php](/home/ubuntu/laravel-work/api-laravel/app/Http/Controllers/Auth/MobileRegisterInitController.php:147)
- [BancoController.php](/home/ubuntu/laravel-work/api-laravel/app/Http/Controllers/Shared/BancoController.php:18)

Regras e formato real do backend:

- [ListMyMobileRegisterBankAccountsAction.php](/home/ubuntu/laravel-work/api-laravel/app/Actions/Auth/MobileRegisterInit/ListMyMobileRegisterBankAccountsAction.php:17)
- [SyncMyMobileRegisterBankAccountsAction.php](/home/ubuntu/laravel-work/api-laravel/app/Actions/Auth/MobileRegisterInit/SyncMyMobileRegisterBankAccountsAction.php:17)
- [ListMyMobileRegisterPixKeysAction.php](/home/ubuntu/laravel-work/api-laravel/app/Actions/Auth/MobileRegisterInit/ListMyMobileRegisterPixKeysAction.php:15)
- [SyncMyMobileRegisterPixKeysAction.php](/home/ubuntu/laravel-work/api-laravel/app/Actions/Auth/MobileRegisterInit/SyncMyMobileRegisterPixKeysAction.php:17)
- [SyncMyBankAccountsRequest.php](/home/ubuntu/laravel-work/api-laravel/app/Http/Requests/Auth/MobileRegisterInit/SyncMyBankAccountsRequest.php:7)
- [SyncMyPixKeysRequest.php](/home/ubuntu/laravel-work/api-laravel/app/Http/Requests/Auth/MobileRegisterInit/SyncMyPixKeysRequest.php:8)

Cobertura de testes:

- [MobileRegisterInitTest.php](/home/ubuntu/laravel-work/api-laravel/tests/Feature/Auth/MobileRegisterInitTest.php:241)

Contrato consolidado:

- [mobile-register-init-api-contract.md](/home/ubuntu/laravel-work/api-laravel/docs/mobile-register-init-api-contract.md:198)

## Cenarios cobertos

### 1. Visualizar contas bancarias do proprio usuario

O app carrega a lista atual e mostra:

- banco
- agencia
- conta
- tipo da conta
- indicador de ativo

### 2. Criar nova conta bancaria

O app permite adicionar uma nova conta e persistir via `PATCH`.

### 3. Editar conta bancaria existente

O app permite alterar os campos de uma conta existente usando o `uuid` retornado pelo backend.

### 4. Remover conta bancaria existente

O app remove visualmente a conta e envia o `uuid` em `dados_bancarios_deleted_uuids`.

### 5. Visualizar chaves PIX do proprio usuario

O app carrega a lista atual e mostra:

- tipo da chave
- valor da chave
- indicador de ativo
- observacao, quando houver

### 6. Criar, editar e remover chaves PIX

O fluxo segue a mesma logica de sincronizacao usada para dados bancarios.

## Endpoints envolvidos

### 1. Buscar bancos para o seletor

Endpoint:

- `GET /api/mobile-register-init/bancos`

Uso:

- alimentar autocomplete, select pesquisavel ou lista paginada de bancos

Query suportada:

- `q`: busca por nome ou codigo
- `per_page`: paginação

Observacao:

- a rota tambem exige `auth:sanctum`
- a rota nao exige permissao de rota para o app
- como a resposta e paginada, o frontend nao deve assumir que todos os bancos virao em uma unica pagina

Exemplo de item esperado no `data`:

```json
{
  "uuid": "uuid-do-banco",
  "codigo": "001",
  "nome": "BANCO DO BRASIL",
  "ativo": true
}
```

### 2. Listar dados bancarios

Endpoint:

- `GET /api/mobile-register-init/me/dados-bancarios`

Exemplo resumido de item:

```json
{
  "uuid": "uuid-da-conta",
  "banco_uuid": "uuid-do-banco",
  "banco": {
    "uuid": "uuid-do-banco",
    "codigo": "001",
    "nome": "BANCO DO BRASIL"
  },
  "agencia": "1234",
  "conta": "56789-0",
  "tipo_conta": "corrente",
  "ativo": true,
  "created_at": "2026-04-30T12:00:00Z",
  "updated_at": "2026-04-30T12:00:00Z"
}
```

Comportamento observado:

- o backend atual tende a ordenar por criacao mais recente
- `tipo_conta` volta em lowercase

### 3. Salvar dados bancarios

Endpoint:

- `PATCH /api/mobile-register-init/me/dados-bancarios`

Payload:

```json
{
  "dados_bancarios": [
    {
      "uuid": "opcional-para-edicao",
      "banco_uuid": "uuid-do-banco",
      "agencia": "1234",
      "conta": "56789-0",
      "tipo_conta": "corrente",
      "ativo": true
    }
  ],
  "dados_bancarios_deleted_uuids": [
    "uuid-removido"
  ]
}
```

Importante:

- `uuid` so deve ser enviado para itens ja existentes
- itens novos nao precisam de `uuid`
- itens removidos nao devem continuar na lista enviada em `dados_bancarios`
- itens nao alterados podem ser omitidos do `PATCH`; o backend nao apaga silenciosamente o que nao foi reenviado

### 4. Listar PIX

Endpoint:

- `GET /api/mobile-register-init/me/pix`

Exemplo resumido de item:

```json
{
  "uuid": "uuid-do-pix",
  "tipo_chave": "email",
  "chave": "pix@example.com",
  "ativo": true,
  "observacao": "Recebimento app",
  "created_at": "2026-04-30T12:00:00Z",
  "updated_at": "2026-04-30T12:00:00Z"
}
```

Comportamento observado:

- o backend atual tende a listar as mais recentes primeiro

### 5. Salvar PIX

Endpoint:

- `PATCH /api/mobile-register-init/me/pix`

Payload:

```json
{
  "pix": [
    {
      "uuid": "opcional-para-edicao",
      "tipo_chave": "cpf",
      "chave": "529.982.247-25",
      "ativo": true,
      "observacao": "Recebimento app"
    }
  ],
  "pix_deleted_uuids": [
    "uuid-removido"
  ]
}
```

Tipos aceitos em `tipo_chave`:

- `cpf`
- `cnpj`
- `email`
- `telefone`
- `aleatoria`

Importante:

- o backend normaliza o valor antes de salvar
- CPF e CNPJ voltam somente com digitos
- e-mail volta em lowercase
- telefone volta somente com digitos
- chaves duplicadas para a mesma pessoa e mesmo tipo sao rejeitadas

## Regras de produto

### RP-01: Disponivel para PF e PJ frotista

Regra de produto desta entrega:

- usuarios `PF` podem solicitar e gerenciar dados bancarios e PIX
- usuarios `PJ` do perfil frotista tambem podem solicitar e gerenciar dados bancarios e PIX

O frontend deve considerar esse modulo elegivel para ambos os perfis quando o produto identificar que se trata de usuario final do app ou frotista.

### RP-02: O modulo opera apenas sobre o proprio usuario autenticado

Nao existe parametro de `pessoa_uuid` na rota.

O backend sempre usa a `pessoa` vinculada ao usuario autenticado.

### RP-03: Usuario apto no fluxo mobile pode acessar

O frontend nao deve atrelar a exibicao desse bloco apenas a um subtipo de pessoa fisica.

Se o produto permitir uso antes da aprovacao final, o bloco deve continuar acessivel conforme a sessao autenticada e as regras de navegacao do app.

### RP-04: O frontend nao deve trabalhar com principal nessa tela

Para esta implementacao:

- nao exibir seletor, toggle ou badge de `principal`
- nao orientar o usuario a escolher item principal no cadastro da lista
- quando houver necessidade de escolher conta ou chave em fluxo posterior, essa escolha deve acontecer naquele fluxo especifico, nao aqui

### RP-04A: Consumo de documento liberado usa o meio de pagamento escolhido no fluxo posterior

Quando o app consumir um documento liberado do parceiro autenticado:

- deve consultar os meios aceitos com `GET /api/mobile-register-init/tipos-pagamento-consumo`
- deve consultar os parametros efetivos do documento com `GET /api/mobile-register-init/me/documentos-liberados/{lancamento_item_uuid}/parametros-consumo`
- deve listar as chaves disponiveis com `GET /api/mobile-register-init/me/pix`
- deve listar as contas disponiveis com `GET /api/mobile-register-init/me/dados-bancarios`
- deve enviar a chave escolhida em `POST /api/mobile-register-init/me/documentos-liberados/{lancamento_item_uuid}/consumir`
- o payload desse POST e JSON, sem anexo
- campo obrigatorio: `tipo_pagamento`
- quando `tipo_pagamento = pix`, enviar `pix_uuid`
- quando `tipo_pagamento = deposito_conta`, enviar `dado_bancario_uuid`
- quando o documento for `AD`, enviar obrigatoriamente `valor_consumo`
- no `AD`, `valor_consumo` pode ser parcial
- campo condicional: `peso_chegada`, apenas para documento `SD`
- se o documento `SD` ja tiver `peso_chegada` informado na liberacao da transportadora, o app pode omitir esse campo no consumo
- o app deve usar a rota de parametros para exibir:
  - taxa do usuario
  - quantidade maxima diaria de solicitacoes
  - quantidade ja realizada no dia
  - valor maximo por solicitacao

### RP-05: O backend aceita sincronizacao parcial

O `PATCH` nao exige envio da colecao inteira.

Fluxo recomendado:

- novas linhas: enviar sem `uuid`
- linhas editadas: enviar com `uuid`
- linhas removidas: enviar apenas em `*_deleted_uuids`
- linhas inalteradas: podem ficar fora do payload

### RP-06: `ativo` e `observacao` sao campos de contrato

Para esta entrega do front:

- `ativo` deve ser suportado em dados bancarios e PIX
- `observacao` deve ser suportado no PIX

Se o produto optar por nao exibir o toggle de ativo no MVP, o app deve ao menos enviar `ativo: true` nos novos registros.

## Requisitos funcionais

### RF-01: Carregar dados da tela autenticada

Ao abrir a tela, o frontend deve:

1. buscar bancos para o seletor de conta bancaria
2. buscar dados bancarios do usuario
3. buscar chaves PIX do usuario

Pode carregar os dois blocos de negocio em paralelo.

### RF-02: Exibir secao de dados bancarios

Cada item deve permitir visualizar e editar:

- banco
- agencia
- conta
- tipo_conta
- ativo

Recomendacao de UX:

- `banco` como autocomplete/select pesquisavel
- `tipo_conta` como select fechado

Valores recomendados para `tipo_conta`:

- `corrente`
- `poupanca`

Se o backend retornar outro valor historico, o frontend deve exibir esse valor sem quebrar a tela.

### RF-03: Exibir secao de PIX

Cada item deve permitir visualizar e editar:

- tipo_chave
- chave
- ativo
- observacao

### RF-04: Aplicar mascara e validacao de UX por tipo de chave PIX

O frontend deve ajudar a entrada, mas sem divergir da regra do backend.

Comportamento recomendado:

- `cpf`: mascara visual de CPF
- `cnpj`: mascara visual de CNPJ
- `email`: teclado/e validacao de e-mail
- `telefone`: mascara visual de telefone
- `aleatoria`: campo livre

Mesmo com mascara, o frontend deve aceitar colagem e deixar o backend normalizar no envio.

### RF-05: Salvar dados bancarios com feedback de linha

Ao salvar contas bancarias, o frontend deve:

- enviar apenas inclusoes, alteracoes e exclusoes pendentes
- mostrar loading durante o request
- desabilitar o CTA enquanto a sincronizacao estiver em andamento
- reconciliar a lista local com o retorno da API, que ja devolve a lista consolidada

### RF-06: Salvar PIX com feedback de linha

Mesmo comportamento de sincronizacao dos dados bancarios.

Adicionalmente, o frontend deve evitar duas chaves iguais do mesmo tipo na UI antes do submit, embora a validacao final continue no backend.

### RF-07: Ignorar `principal` como criterio de interface

O frontend nao deve:

- exibir controle visual para editar `principal`
- tratar `principal` como obrigatorio para salvar
- depender desse atributo para ordenar a lista

### RF-08: Permitir lista vazia

Se o backend retornar `data: []`, a tela deve:

- mostrar estado vazio amigavel
- oferecer CTA para adicionar primeira conta bancaria
- oferecer CTA para adicionar primeira chave PIX

## Estados de erro

### `401`

- sessao expirada ou invalida
- seguir o tratamento padrao de autenticacao do app

### `422` em dados bancarios

Casos esperados:

- `banco_uuid`, `agencia`, `conta` ou `tipo_conta` invalidos
- tentativa de editar/remover conta que nao pertence ao usuario

O frontend deve exibir os erros inline quando vierem em formato de validacao.

### `422` em PIX

Casos esperados:

- tipo de chave invalido
- CPF invalido
- CNPJ invalido
- e-mail invalido
- telefone invalido
- chave duplicada para o mesmo usuario
- tentativa de editar/remover chave que nao pertence ao usuario

O frontend deve priorizar erro por campo quando existir caminho como:

- `pix.0.chave`
- `pix.0.tipo_chave`
- `dados_bancarios.0.agencia`

## UX recomendada

- separar a tela em dois blocos: `Dados bancarios` e `PIX`
- permitir adicionar multiplos itens em cada bloco
- usar componente de lista com card ou accordion por item
- exibir o nome do banco junto com o codigo quando houver
- para chaves PIX sensiveis, permitir copiar o valor apos salvo

## Criterios de aceite

- usuario mobile `PF` autenticado consegue listar, criar, editar e remover os proprios dados bancarios
- usuario mobile `PF` autenticado consegue listar, criar, editar e remover as proprias chaves PIX
- usuario mobile `PJ` frotista tambem e considerado elegivel para esse modulo no fluxo de produto
- o front nao exibe o conceito de item principal em dados bancarios nem em PIX
- o app usa `GET /api/mobile-register-init/bancos` para alimentar o seletor de banco
- o app reaproveita a resposta do `PATCH` para atualizar o estado local sem recarregar obrigatoriamente a tela

## Pendencias de produto a alinhar fora deste PRD

- definir se `ativo` sera exibido como toggle no MVP ou sempre fixo em `true`
- definir se `observacao` do PIX sera campo expandido/opcional ou visivel por padrao
- definir em qual area do app essa tela ficara: onboarding autenticado, perfil, financeiro ou configuracoes
