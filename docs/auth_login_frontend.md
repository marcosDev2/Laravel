# Auth - Login para Frontend

## Objetivo

Este documento explica como o frontend deve consumir o fluxo de autenticacao da API.

O backend usa cookies `HttpOnly` para guardar `access_token` e `refresh_token`, entao o frontend nao precisa salvar token em `localStorage`, `sessionStorage` ou estado global.

## Resumo rapido

1. O frontend faz `POST /api/auth/login` com `cpf` e `password`.
2. O backend devolve `Set-Cookie` para `access_token` e `refresh_token`.
3. O frontend analisa `contexto_login`.
4. Se `contexto_login.contexto_pendente` for `true`, o frontend deve pedir ao usuario para escolher o contexto.
5. Se `contexto_login.contexto_pendente` for `false`, o usuario ja pode seguir para a aplicacao.
6. Em chamadas autenticadas, o frontend deve sempre enviar cookies.
7. Se o `access_token` expirar, o frontend chama `POST /api/auth/refresh`.

## Regra principal para o frontend

- Sempre enviar cookies nas requisicoes.
- Nao enviar `Authorization: Bearer` manualmente, a menos que exista um caso muito especifico.
- Nao armazenar os tokens no JavaScript.

O backend possui um middleware que le o cookie `access_token` e converte isso automaticamente para `Authorization: Bearer ...` quando necessario.

## Configuracao recomendada no frontend

### `fetch`

```ts
await fetch(`${API_URL}/auth/login`, {
  method: 'POST',
  credentials: 'include',
  headers: {
    'Content-Type': 'application/json',
    Accept: 'application/json',
  },
  body: JSON.stringify({
    cpf,
    password,
  }),
});
```

### `axios`

```ts
import axios from 'axios';

export const api = axios.create({
  baseURL: API_URL,
  withCredentials: true,
  headers: {
    Accept: 'application/json',
  },
});
```

## Endpoints do fluxo

### 1. Login

`POST /api/auth/login`

#### Body

```json
{
  "cpf": "11144477735",
  "password": "Senha@123"
}
```

Observacoes:

- O backend aceita CPF com ou sem mascara.
- Se o CPF for invalido no formato, a API responde `422`.
- Se as credenciais estiverem erradas, a API responde `401`.

#### Resposta de sucesso

```json
{
  "token_type": "Bearer",
  "expires_in": 900,
  "refresh_expires_in": 86400,
  "user": {
    "id": "5fdf18d9-e34f-42b2-83a3-5346efa9de6e",
    "uuid": "5fdf18d9-e34f-42b2-83a3-5346efa9de6e"
  },
  "contexto_login": {
    "contexto_pendente": true,
    "contexto_tipo_pessoa": null,
    "contexto_pessoa_uuid": null,
    "contexto_pessoa": null,
    "opcoes_disponiveis": {
      "grupos": [
        {
          "grupo_uuid": "5d6300ef-1e4f-4fcf-b18e-d5b5effaf9b3",
          "grupo_nome": "Transportadoras",
          "tipo_pessoa": "transportadora",
          "tipo_pessoa_permitido_uuid": "98c27f58-2168-4afd-8209-bb72ad16dc95",
          "pessoas": [
            {
              "pessoa_uuid": "3f2d134b-94b4-4b0a-bad1-d177b55f9702",
              "nome": "Transportadora Norte",
              "cpf_cnpj": "00111222000199"
            }
          ]
        }
      ],
      "total_opcoes": 2
    }
  }
}
```

#### O que o frontend faz depois do login

- Se `contexto_login.contexto_pendente` for `false`, seguir para a area autenticada.
- Se `contexto_login.contexto_pendente` for `true`, abrir a tela ou modal de selecao de contexto.

## 2. Consultar usuario autenticado

`GET /api/auth/me`

Use esta rota para restaurar a sessao quando a pagina recarregar.

#### Resposta de sucesso

```json
{
  "uuid": "5fdf18d9-e34f-42b2-83a3-5346efa9de6e",
  "cpf": "11144477735",
  "email": "user@example.com",
  "nome": "Usuario Exemplo",
  "permissoes": {
    "/usuarios": ["get", "post"]
  },
  "permissao_design": {
    "auth": ["dashboard"]
  },
  "ativo": true,
  "pessoa_uuid": null,
  "contexto_login": {
    "contexto_pendente": false,
    "contexto_tipo_pessoa": "empresa",
    "contexto_pessoa_uuid": "3f2d134b-94b4-4b0a-bad1-d177b55f9702",
    "contexto_pessoa": {
      "uuid": "3f2d134b-94b4-4b0a-bad1-d177b55f9702",
      "nome": "Cooperativa Azul",
      "cpf_cnpj": "00111222000199"
    },
    "opcoes_disponiveis": {
      "grupos": [],
      "total_opcoes": 1
    }
  }
}
```

Uso recomendado:

- Chamar no bootstrap da aplicacao.
- Popular store de sessao.
- Decidir se precisa exibir seletor de contexto.

## 3. Listar contextos disponiveis

`GET /api/auth/contextos-disponiveis`

Use quando `contexto_login.contexto_pendente` for `true`.

#### Resposta de sucesso

```json
{
  "grupos": [
    {
      "grupo_uuid": "5d6300ef-1e4f-4fcf-b18e-d5b5effaf9b3",
      "grupo_nome": "Transportadoras",
      "tipo_pessoa": "transportadora",
      "tipo_pessoa_permitido_uuid": "98c27f58-2168-4afd-8209-bb72ad16dc95",
      "pessoas": [
        {
          "pessoa_uuid": "3f2d134b-94b4-4b0a-bad1-d177b55f9702",
          "nome": "Transportadora Norte",
          "cpf_cnpj": "00111222000199"
        },
        {
          "pessoa_uuid": "7bc8f469-790e-4f4e-84f5-e6229ef3271a",
          "nome": "Transportadora Sul",
          "cpf_cnpj": "99888777000111"
        }
      ]
    }
  ],
  "total_opcoes": 2
}
```

Uso recomendado:

- Renderizar os grupos.
- Dentro de cada grupo, renderizar as pessoas disponiveis.
- Ao selecionar uma pessoa, enviar `grupo_uuid` + `pessoa_uuid` para a rota de ativacao.

## 4. Ativar contexto

`POST /api/auth/contexto-ativo`

#### Body

```json
{
  "grupo_uuid": "5d6300ef-1e4f-4fcf-b18e-d5b5effaf9b3",
  "pessoa_uuid": "3f2d134b-94b4-4b0a-bad1-d177b55f9702"
}
```

#### Comportamento importante

- O backend valida se a combinacao realmente pertence ao usuario.
- O backend revoga o token atual.
- O backend emite um novo `access_token`.
- O backend emite um novo `refresh_token`.
- O frontend nao precisa fazer nada com os cookies alem de continuar enviando `credentials: include`.

#### Resposta esperada

A resposta tem a mesma estrutura do login, incluindo `contexto_login`, mas agora com:

- `contexto_pendente = false`
- `contexto_tipo_pessoa` preenchido
- `contexto_pessoa_uuid` preenchido

#### Quando falha

Se a combinacao enviada nao estiver disponivel para o usuario:

```json
{
  "message": "The given data was invalid.",
  "errors": {
    "contexto_login": [
      "A combinacao de grupo e pessoa selecionada nao esta disponivel para este usuario."
    ]
  }
}
```

Status esperado: `422`

## 5. Refresh da sessao

`POST /api/auth/refresh`

O frontend nao envia body. O backend usa o cookie `refresh_token`.

#### Quando usar

- Quando uma request autenticada falhar por expiracao de sessao.
- Quando a aplicacao quiser renovar a sessao antes de expirar.

#### Comportamento

- O backend le o `refresh_token`.
- Se estiver valido, remove o token antigo.
- Emite novo `access_token`.
- Emite novo `refresh_token`.
- Mantem o contexto ativo, se ele ainda continuar valido.

#### Falhas comuns

Sem cookie de refresh:

```json
{
  "message": "Refresh token nao encontrado."
}
```

Status esperado: `401`

Refresh invalido, expirado, usuario inativo ou contexto indisponivel:

```json
{
  "message": "The given data was invalid.",
  "errors": {
    "refresh_token": [
      "Refresh token invalido."
    ]
  }
}
```

ou:

```json
{
  "message": "The given data was invalid.",
  "errors": {
    "contexto_login": [
      "O contexto de acesso selecionado nao esta mais disponivel."
    ]
  }
}
```

Status esperado: `422`

Se o refresh falhar por contexto invalido, o ideal no frontend e:

1. limpar estado local da tela atual
2. recarregar `GET /api/auth/me` se ainda houver sessao valida
3. se necessario, redirecionar para a escolha de contexto
4. se nao houver sessao, mandar para login

## 6. Logout

`POST /api/auth/logout`

#### Resposta

```json
{
  "message": "Logout realizado com sucesso."
}
```

#### Comportamento

- O backend remove os tokens do usuario.
- O backend devolve cookies expirados.
- O frontend deve limpar o estado de sessao e redirecionar para a tela de login.

## 7. Consultar permissoes detalhadas

`GET /api/auth/me/permissoes`

Esta rota pode ser usada depois do login para montar ACL, menus, botoes e regras de interface.

#### Resposta resumida

```json
{
  "permissoes": [
    {
      "uuid": "9fc0cd21-43d1-4709-ae01-b00954b99433",
      "base": "/usuarios",
      "metodo": "GET",
      "campo": null
    }
  ],
  "negadas": [],
  "designs": [
    {
      "uuid": "6660d38e-e9e2-43f5-bc4a-a8bf7020b51c",
      "slug": "dashboard",
      "modulo": "auth"
    }
  ],
  "designs_negadas": []
}
```

## 8. Atualizar perfil e senha

`PUT /api/auth/me` ou `PATCH /api/auth/me`

Use esta rota para atualizar dados do proprio usuario.

#### Atualizar senha

Quando o frontend enviar `password`, ele deve enviar junto `current_password`.

```json
{
  "current_password": "SenhaAntiga@123",
  "password": "NovaSenha@123",
  "password_confirmation": "NovaSenha@123"
}
```

Regras importantes:

- `current_password` e obrigatoria quando `password` vier no payload.
- Se a senha atual nao conferir, a API responde `422` com erro em `current_password`.
- Se a confirmacao nao bater, a API responde `422` com erro em `password`.
- O frontend nao deve tentar trocar senha sem pedir a senha atual do usuario.

#### Resposta de erro esperada

```json
{
  "message": "The given data was invalid.",
  "errors": {
    "current_password": [
      "A senha atual nao confere."
    ]
  }
}
```

## Fluxo completo recomendado

### Caso 1: login com contexto automatico

1. `POST /api/auth/login`
2. receber cookies + `contexto_pendente = false`
3. `GET /api/auth/me`
4. `GET /api/auth/me/permissoes`
5. entrar na aplicacao

### Caso 2: login com contexto pendente

1. `POST /api/auth/login`
2. receber cookies + `contexto_pendente = true`
3. `GET /api/auth/contextos-disponiveis`
4. usuario escolhe grupo e pessoa
5. `POST /api/auth/contexto-ativo`
6. `GET /api/auth/me`
7. `GET /api/auth/me/permissoes`
8. entrar na aplicacao

## Como tratar erro de contexto nas rotas protegidas

Algumas rotas da aplicacao exigem contexto ativo. Se o usuario tentar acessa-las sem contexto selecionado, a API responde:

```json
{
  "message": "Selecione um contexto de acesso antes de continuar.",
  "contexto_pendente": true
}
```

Status esperado: `403`

Se isso acontecer, o frontend deve:

1. interromper a navegacao da tela operacional
2. abrir o fluxo de selecao de contexto
3. chamar `GET /api/auth/contextos-disponiveis`

Se o contexto salvo deixou de ser valido:

```json
{
  "message": "O contexto de acesso selecionado nao esta mais disponivel.",
  "contexto_pendente": true
}
```

Status esperado: `403`

## Cookies usados pelo backend

Por padrao:

- `access_token`
- `refresh_token`

TTL padrao:

- `access_token`: 15 minutos
- `refresh_token`: 1440 minutos

Esses valores podem mudar por configuracao de ambiente, entao o frontend deve confiar primeiro em:

- `expires_in`
- `refresh_expires_in`

## Cuidados em ambiente local

- Se o frontend estiver em `http://localhost`, os cookies podem nao funcionar se a API estiver configurada com `Secure=true`.
- Nessa situacao, o login responde `200`, mas as chamadas seguintes podem parecer nao autenticadas.
- Se isso acontecer, o ambiente local precisa usar HTTPS ou ajustar a configuracao de cookie.

## Checklist de implementacao do frontend

- Configurar cliente HTTP com envio de cookies.
- Implementar login.
- Salvar dados do usuario em memoria a partir de `/auth/me`.
- Ler `contexto_login` apos login e apos `me`.
- Exibir seletor de contexto quando `contexto_pendente = true`.
- Implementar refresh de sessao.
- Tratar `401`, `403`, `422` e `429`.
- Implementar logout limpando o estado local.
- Ao permitir troca de senha, pedir a senha atual antes de enviar o formulario.
