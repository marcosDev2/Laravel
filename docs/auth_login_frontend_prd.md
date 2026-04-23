# PRD: Login do App

## Objetivo

Definir como o app deve implementar a experiencia de login consumindo o backend atual, sem criar fluxos paralelos de autenticacao.

Este documento cobre:

- tela de login do app
- submissao de credenciais
- tratamento de sessao com cookies no cliente mobile
- selecao de contexto apos login
- restauracao de sessao
- refresh de sessao
- estados de erro
- restricoes de acesso enquanto o contexto nao foi escolhido
- restricoes de acesso enquanto o cadastro mobile nao esta aprovado

Documento tecnico complementar:

- [auth_login_frontend.md](/home/ubuntu/laravel-work/api-laravel/docs/auth_login_frontend.md)

## Problema

O login nao termina apenas em autenticar usuario e senha. O backend pode:

- autenticar e ja devolver contexto ativo
- autenticar e exigir selecao de contexto
- autenticar, mas bloquear navegacao operacional ate o contexto ser escolhido

Sem um PRD explicito, o app corre risco de:

- ignorar `contexto_login`
- perder cookies entre requests
- perder sessao em reload
- tratar erro de login e erro de contexto como a mesma coisa
- liberar telas operacionais sem contexto ativo
- liberar menus que o backend ainda vai bloquear por status do cadastro mobile

## Objetivos do produto

- permitir login com CPF ou CNPJ no campo `cpf`
- usar cookies `HttpOnly` como mecanismo principal de sessao tambem no app
- redirecionar o usuario corretamente conforme `contexto_login`
- restaurar sessao no bootstrap sem exigir novo login
- tratar expiracao de sessao com refresh automatico
- exibir mensagens claras de validacao e erro
- tratar o contexto como etapa obrigatoria do login quando existir mais de uma opcao
- respeitar o bloqueio de funcionalidades quando `cadastro_app.status` nao permitir acesso total

## Nao objetivos

- redefinir contrato do backend
- criar autenticacao paralela por token salvo manualmente
- alterar regras de permissao
- alterar criterio de contexto ativo

## Persona principal

- usuario operacional que entra no sistema com documento e senha
- pode ter uma ou varias pessoas/contextos disponiveis
- pode estar com cadastro do app em status `A`, `P`, `R` ou `I`

## Premissas do app

- o app deve usar um cliente HTTP com persistencia de cookies entre requests
- o app nao deve depender de `localStorage` ou equivalente para guardar token de acesso
- o app deve tratar o campo `cpf` como identificador legadado que aceita CPF ou CNPJ
- o app deve considerar `contexto_login` parte obrigatoria do fluxo de autenticacao
- o app deve considerar `cadastro_app` parte obrigatoria da decisao de navegacao

## Fluxo principal

### 1. Login

Tela envia:

`POST /api/auth/login`

Body:

```json
{
  "cpf": "04369329000185",
  "password": "Senha@123"
}
```

Regras:

- o campo `cpf` aceita CPF ou CNPJ, com ou sem mascara
- o app nao deve persistir token manualmente
- a requisicao deve usar um `cookie jar` ou mecanismo equivalente do cliente mobile

Exemplos de implementacao esperada no app:

- Flutter `dio` com `cookie_jar`
- cliente HTTP equivalente com persistencia automatica de cookies

### 2. Analise da resposta

Apos sucesso no login, o app deve ler `contexto_login` e `cadastro_app`.

Cenario A: `contexto_login.contexto_pendente = false`

- sessao esta pronta
- usuario segue para a area autenticada
- o app ainda deve observar `cadastro_app.status` para decidir quais modulos liberar

Cenario B: `contexto_login.contexto_pendente = true`

- sessao foi criada
- usuario ainda precisa escolher contexto
- o app deve abrir tela de selecao de contexto antes de qualquer rota operacional

### 3. Selecao de contexto

Quando houver contexto pendente, o app deve:

- usar os grupos/pessoas ja retornados no login ou chamar `GET /api/auth/contextos-disponiveis`
- renderizar opcoes agrupadas
- ao selecionar uma opcao, chamar `POST /api/auth/contexto-ativo`

Body:

```json
{
  "grupo_uuid": "uuid-do-grupo",
  "pessoa_uuid": "uuid-da-pessoa"
}
```

Resultado esperado:

- backend gira os cookies de sessao
- `contexto_login.contexto_pendente` passa para `false`
- usuario segue para a area autenticada permitida pelo `cadastro_app.status`

### 4. Restauracao de sessao

No bootstrap da aplicacao, o app deve chamar:

`GET /api/auth/me`

Objetivos:

- saber se existe sessao valida
- popular store de usuario
- decidir se precisa abrir seletor de contexto
- decidir se precisa restringir telas pelo `cadastro_app.status`

### 5. Refresh de sessao

Se uma chamada autenticada falhar por expiracao de `access_token`, o app deve tentar:

`POST /api/auth/refresh`

Sem body.

Se funcionar:

- repetir a chamada original

Se falhar:

- limpar estado local de sessao
- redirecionar para login

### 6. Decisao de navegacao no app

Depois do login e depois do bootstrap via `/api/auth/me`, o app deve sempre decidir navegacao usando duas chaves:

- `contexto_login`
- `cadastro_app.status`

Regra:

- sem contexto ativo, nao entra em modulo operacional
- com contexto ativo e `status = A`, acesso completo conforme permissoes
- com contexto ativo e `status = P`, acesso limitado ao fluxo permitido pelo backend
- com contexto ativo e `status = R`, acesso focado em correcao de cadastro
- com contexto ativo e `status = I`, acesso praticamente bloqueado

### 7. Regras de acesso por status do cadastro app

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

Observacao:

- o backend normaliza mascara; o app nao precisa limpar obrigatoriamente

### RF-03: Tratamento de sucesso

Ao receber `200` no login:

- armazenar dados do usuario em store local
- nunca armazenar `access_token` ou `refresh_token`
- avaliar `contexto_login`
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

Se `contexto_login.contexto_pendente = true`, o app deve:

- impedir navegacao para paginas operacionais
- abrir fluxo de escolha de contexto
- repetir esse comportamento tambem no bootstrap via `/api/auth/me`

### RF-08: Bloqueio operacional sem contexto

Se usuario autenticado tentar acessar rota operacional sem contexto ativo e a API responder `403` com `contexto_pendente = true`, o app deve:

- redirecionar para seletor de contexto
- nao deslogar o usuario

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
- se houver contexto pendente, mostrar claramente que o login deu certo e falta apenas escolher o contexto
- se houver bloqueio por `cadastro_app.status`, mostrar claramente que a conta esta autenticada, mas ainda nao tem acesso total
- evitar loop entre splash, login e seletor de contexto

## Contratos de backend usados pelo app

### Login

- `POST /api/auth/login`

### Sessao atual

- `GET /api/auth/me`

### Contextos disponiveis

- `GET /api/auth/contextos-disponiveis`

### Ativar contexto

- `POST /api/auth/contexto-ativo`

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

### Estado 3: autenticado com contexto ativo

- segue para app conforme `cadastro_app.status`

### Estado 4: autenticado com contexto pendente

- exibe seletor de contexto

### Estado 5: autenticado com acesso restrito por cadastro app

- exibe fluxo de aguardando analise, correcao ou bloqueio

### Estado 6: sessao expirada

- tenta refresh
- se refresh falhar, volta para login

## Criterios de aceite

### CA-01

Dado um usuario com CPF valido e senha correta, quando fizer login, entao o app deve entrar no sistema usando cookies sem salvar token manualmente.

### CA-02

Dado um usuario com CNPJ valido em `auth.usuario.cpf`, quando fizer login, entao o app deve autenticar normalmente usando o mesmo campo `cpf`.

### CA-03

Dado um usuario com mais de um contexto disponivel, quando fizer login, entao o app deve exigir selecao de contexto antes de liberar a navegacao operacional.

### CA-04

Dado uma abertura do app com sessao valida, quando o app chamar `/api/auth/me`, entao deve restaurar a sessao sem exigir novo login.

### CA-05

Dado `401` no login, quando o backend responder credenciais invalidas, entao o app deve mostrar erro global sem quebrar a tela.

### CA-06

Dado `429` no login, quando houver excesso de tentativas, entao o app deve mostrar a mensagem retornada pela API e permitir nova tentativa depois.

### CA-07

Dado `403` com `contexto_pendente = true` em rota operacional, quando o usuario estiver autenticado sem contexto ativo, entao o app deve redirecionar para o seletor de contexto e manter a sessao.

### CA-08

Dado `403` com payload de `cadastro_app`, quando o usuario estiver autenticado mas com acesso restrito pelo status do cadastro, entao o app deve abrir o fluxo compativel com esse status sem deslogar o usuario.

## Riscos e observacoes

- o frontend precisa sempre enviar cookies
- o app precisa persistir cookies entre requests e reinicios de sessao enquanto a sessao for valida
- ambientes com dominio/porta diferentes exigem configuracao correta de CORS e cookies
- tratar `cpf` como nome de campo legado; semanticamente ele agora aceita CPF ou CNPJ
- contexto nao e opcional para o app quando houver mais de uma opcao disponivel

## Recomendacao de implementacao

- criar um `authClient` central com persistencia de cookies
- centralizar interceptador de refresh
- separar claramente:
  - erro de autenticacao
  - erro de validacao
  - contexto pendente
  - acesso restrito por `cadastro_app`
  - sessao expirada
