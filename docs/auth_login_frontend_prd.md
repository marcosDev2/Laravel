# PRD: Login do App

## Objetivo

Definir como o app deve implementar a experiencia de login consumindo o backend atual, sem criar fluxos paralelos de autenticacao.

No estado atual do produto, o login mobile nao usa selecao de contexto. O app deve se identificar como cliente mobile e o backend passa a tratar a sessao sem exigir contexto ativo para navegacao operacional.

Este documento cobre:

- tela de login do app
- submissao de credenciais
- identificacao explicita do cliente mobile no login
- tratamento de sessao com cookies no cliente mobile
- restauracao de sessao
- refresh de sessao
- estados de erro
- restricoes de acesso enquanto o cadastro mobile nao esta aprovado

Documento tecnico complementar:

- [auth_login_frontend.md](/home/ubuntu/laravel-work/api-laravel/docs/auth_login_frontend.md)

## Problema

O app precisa consumir o mesmo backend de autenticacao sem herdar a experiencia de contexto obrigatorio usada em outros clientes. Sem um PRD explicito, o mobile corre risco de implementar um fluxo desatualizado e hoje incorreto.

Sem um PRD explicito, o app corre risco de:

- nao enviar `client_type=mobile`
- perder cookies entre requests
- perder sessao em reload
- implementar seletor de contexto que nao faz parte do fluxo mobile atual
- liberar menus que o backend ainda vai bloquear por status do cadastro mobile

## Objetivos do produto

- permitir login com CPF ou CNPJ no campo `cpf`
- enviar `client_type=mobile` em todo login do app
- usar cookies `HttpOnly` como mecanismo principal de sessao tambem no app
- restaurar sessao no bootstrap sem exigir novo login
- tratar expiracao de sessao com refresh automatico
- exibir mensagens claras de validacao e erro
- eliminar dependencia de contexto no fluxo mobile
- respeitar o bloqueio de funcionalidades quando `cadastro_app.status` nao permitir acesso total

## Nao objetivos

- redefinir contrato do backend
- criar autenticacao paralela por token salvo manualmente
- alterar regras de permissao
- criar seletor de contexto no app

## Persona principal

- usuario operacional que entra no sistema com documento e senha
- pode estar com cadastro do app em status `A`, `P`, `R` ou `I`

## Premissas do app

- o app deve usar um cliente HTTP com persistencia de cookies entre requests
- o app nao deve depender de `localStorage` ou equivalente para guardar token de acesso
- o app deve tratar o campo `cpf` como identificador legadado que aceita CPF ou CNPJ
- o app deve enviar `client_type=mobile` no login
- o app pode receber `contexto_login` na resposta, mas esse bloco nao controla a navegacao do mobile
- o app deve considerar `cadastro_app` parte obrigatoria da decisao de navegacao

## Fluxo principal

### 1. Login

Tela envia:

`POST /api/auth/login`

Body:

```json
{
  "cpf": "04369329000185",
  "password": "Senha@123",
  "client_type": "mobile"
}
```

Regras:

- o campo `cpf` aceita CPF ou CNPJ, com ou sem mascara
- o campo `client_type` deve ser enviado com valor `mobile`
- o app nao deve persistir token manualmente
- a requisicao deve usar um `cookie jar` ou mecanismo equivalente do cliente mobile

Exemplos de implementacao esperada no app:

- Flutter `dio` com `cookie_jar`
- cliente HTTP equivalente com persistencia automatica de cookies

### 2. Analise da resposta

Apos sucesso no login, o app deve ler `cadastro_app`. Tambem pode validar `client_type` e `contexto_login` para observabilidade, mas nao deve abrir seletor de contexto.

Comportamento esperado do backend para mobile:

- `client_type = mobile`
- `contexto_login.contexto_pendente = false`
- `contexto_login.contexto_tipo_pessoa = null`
- `contexto_login.contexto_pessoa_uuid = null`
- `contexto_login.opcoes_disponiveis.total_opcoes = 0`

Resultado:

- sessao foi criada
- nao existe etapa adicional de contexto no app
- o app deve seguir direto para a decisao de navegacao por `cadastro_app.status`

### 3. Restauracao de sessao

No bootstrap da aplicacao, o app deve chamar:

`GET /api/auth/me`

Objetivos:

- saber se existe sessao valida
- popular store de usuario
- decidir se precisa restringir telas pelo `cadastro_app.status`

Para sessao mobile valida, o backend deve continuar respondendo sem contexto pendente.

### 4. Refresh de sessao

Se uma chamada autenticada falhar por expiracao de `access_token`, o app deve tentar:

`POST /api/auth/refresh`

Sem body.

Se funcionar:

- repetir a chamada original

Se falhar:

- limpar estado local de sessao
- redirecionar para login

### 5. Decisao de navegacao no app

Depois do login e depois do bootstrap via `/api/auth/me`, o app deve decidir navegacao principalmente usando:

- `cadastro_app.status`

Regra:

- com `status = A`, acesso completo conforme permissoes
- com `status = P`, acesso limitado ao fluxo permitido pelo backend
- com `status = R`, acesso focado em correcao de cadastro
- com `status = I`, acesso praticamente bloqueado

### 6. Regras de acesso por status do cadastro app

O backend atualmente trabalha com estes status:

- `A`: acesso liberado
- `P`: acesso parcial
- `R`: acesso a fluxo de reenvio/correcao
- `I`: acesso minimo

Baseline conhecido das allowlists:

- `P`: `auth/me`, `auth/logout`, `mobile-register-init/*`, `notificacaoFirebase/*`
- `R`: `auth/me`, `auth/logout`, `mobile-register-init/cadastro-reprovado/*`, `mobile-register-init/documentos-requeridos*`, `notificacaoFirebase/*`
- `I`: `auth/me`, `auth/logout`, `notificacaoFirebase/*`

Implicacao para o app:

- nao basta estar logado
- o app precisa esconder ou bloquear atalhos para areas que serao negadas pelo backend
- se mesmo assim uma rota responder `403`, o app deve tratar isso como restricao de fluxo e nao como logout
- `403` por `contexto_pendente` nao faz parte do fluxo mobile esperado; se aparecer, o app deve registrar diagnostico e tratar como comportamento inesperado da sessao

## Requisitos funcionais

### RF-01: Campo de login

O app deve ter:

- campo `cpf`
- campo `password`
- botao de entrar

O label recomendado para o campo `cpf` e:

- `CPF ou CNPJ`

### RF-02: Validacao basica de formulario

Antes de enviar:

- bloquear envio com campos vazios
- permitir digitacao mascarada ou sem mascara
- enviar sempre o valor digitado no campo `cpf`
- enviar `client_type = mobile`

Observacao:

- o backend normaliza mascara; o app nao precisa limpar obrigatoriamente

### RF-03: Tratamento de sucesso

Ao receber `200` no login:

- armazenar dados do usuario em store local
- nunca armazenar `access_token` ou `refresh_token`
- validar que a resposta pertence ao fluxo mobile
- avaliar `cadastro_app`

### RF-04: Tratamento de validacao

Ao receber `422`:

- exibir erro de formulario
- mapear mensagens do backend no campo correto

Exemplos:

- `cpf` invalido
- `password` ausente

### RF-05: Tratamento de credenciais invalidas

Ao receber `401`:

- exibir mensagem global de login invalido
- nao limpar o campo `cpf` automaticamente
- permitir nova tentativa imediata

Mensagem esperada do backend:

- `Credenciais inválidas.`

### RF-06: Tratamento de rate limit

Ao receber `429`:

- exibir mensagem de excesso de tentativas
- manter usuario na tela de login

### RF-07: Contexto pendente

No fluxo mobile implementado, o app nao deve depender de contexto para navegar.

Se a resposta do login ou do `/api/auth/me` vier com:

- `client_type != mobile`
- ou `contexto_login.contexto_pendente = true`

o app deve:

- tratar como resposta inesperada para o cliente mobile
- registrar diagnostico
- manter usuario fora da area operacional ate nova autenticacao ou correcao de sessao

### RF-08: Bloqueio operacional sem contexto

Se usuario autenticado tentar acessar rota operacional e a API responder `403` com `contexto_pendente = true`, o app deve:

- tratar como anomalia de sessao
- nao abrir seletor de contexto
- nao assumir logout automatico
- orientar nova autenticacao ou fallback definido pelo produto

### RF-09: Restricao por status do cadastro app

Se o backend responder `403` com payload de `cadastro_app`, o app deve:

- manter a sessao
- identificar o status retornado
- levar o usuario para o fluxo permitido por aquele status

Exemplos:

- `P`: manter usuario no onboarding/aguardo
- `R`: abrir fluxo de corrigir cadastro
- `I`: mostrar tela informativa de acesso indisponivel

## Requisitos de UX do app

- mostrar loading no botao durante submissao
- desabilitar botao enquanto request estiver em andamento
- mostrar erro inline de validacao quando vier `422`
- mostrar erro geral quando vier `401` ou `429`
- se houver bloqueio por `cadastro_app.status`, mostrar claramente que a conta esta autenticada, mas ainda nao tem acesso total
- evitar loop entre splash, login e telas de restricao por `cadastro_app`

## Contratos de backend usados pelo app

### Login

- `POST /api/auth/login`

### Sessao atual

- `GET /api/auth/me`

### Refresh

- `POST /api/auth/refresh`

### Logout

- `POST /api/auth/logout`

### Fluxo de cadastro app

- `GET /api/mobile-register-init/cadastro-reprovado/me`
- `POST /api/mobile-register-init/cadastro-reprovado/documentos`
- `GET /api/mobile-register-init/documentos-requeridos`

## Estados de tela do app

### Estado 1: deslogado

- exibe formulario de login

### Estado 2: autenticando

- loading no submit

### Estado 3: autenticado

- segue para app conforme `cadastro_app.status`

### Estado 4: autenticado com acesso restrito por cadastro app

- exibe fluxo de aguardando analise, correcao ou bloqueio

### Estado 5: sessao expirada

- tenta refresh
- se refresh falhar, volta para login

## Criterios de aceite

### CA-01

Dado um usuario com CPF valido e senha correta, quando fizer login, entao o app deve entrar no sistema usando cookies sem salvar token manualmente.

### CA-02

Dado um usuario com CNPJ valido em `auth.usuario.cpf`, quando fizer login, entao o app deve autenticar normalmente usando o mesmo campo `cpf`.

### CA-03

Dado um login realizado pelo app, quando a requisicao enviar `client_type = mobile`, entao o backend deve responder sem contexto pendente e o app nao deve abrir seletor de contexto.

### CA-04

Dado uma abertura do app com sessao valida, quando o app chamar `/api/auth/me`, entao deve restaurar a sessao sem exigir novo login.

### CA-05

Dado `401` no login, quando o backend responder credenciais invalidas, entao o app deve mostrar erro global sem quebrar a tela.

### CA-06

Dado `429` no login, quando houver excesso de tentativas, entao o app deve mostrar a mensagem retornada pela API e permitir nova tentativa depois.

### CA-07

Dado uma sessao mobile valida, quando o app navegar para area autenticada, entao nao deve existir etapa de selecao de contexto no fluxo normal.

### CA-08

Dado `403` com payload de `cadastro_app`, quando o usuario estiver autenticado mas com acesso restrito pelo status do cadastro, entao o app deve abrir o fluxo compativel com esse status sem deslogar o usuario.

### CA-09

Dado uma resposta inesperada com `contexto_pendente = true` para o cliente mobile, quando isso ocorrer, entao o app nao deve abrir seletor de contexto e deve tratar o caso como anomalia de sessao.

## Riscos e observacoes

- o frontend precisa sempre enviar cookies
- o app precisa persistir cookies entre requests e reinicios de sessao enquanto a sessao for valida
- ambientes com dominio/porta diferentes exigem configuracao correta de CORS e cookies
- tratar `cpf` como nome de campo legado; semanticamente ele agora aceita CPF ou CNPJ
- o app deve enviar `client_type=mobile` em toda autenticacao de login
- o bloco `contexto_login` continua existindo na resposta por compatibilidade, mas nao define UX de contexto no app

## Recomendacao de implementacao

- criar um `authClient` central com persistencia de cookies
- centralizar interceptador de refresh
- separar claramente:
  - erro de autenticacao
  - erro de validacao
  - acesso restrito por `cadastro_app`
  - resposta inesperada de contexto em sessao mobile
  - sessao expirada
