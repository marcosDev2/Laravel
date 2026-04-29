# Rotas de Integracao de Lancamento CIOT

Este documento consolida as rotas ativas do modulo `lancamento` usadas para:

- cadastrar e gerenciar acessos de integracao
- gerar tokens de acesso legado por `integracao-acessos`
- criar e invalidar tokens centrais em `integracao-tokens`
- emitir CIOT em `POST /api/lancamento/ciot`

As rotas abaixo refletem o estado atual do backend em [api_lancamento.php](/home/vinao/api-laravel/routes/api/api_lancamento.php:1).

## Autenticacao

### Rotas internas de gestao

As rotas abaixo exigem `auth:sanctum`:

- `GET /api/lancamento/integracao-acessos`
- `POST /api/lancamento/integracao-acessos`
- `GET /api/lancamento/integracao-acessos/{uuid}`
- `PATCH /api/lancamento/integracao-acessos/{uuid}`
- `PUT /api/lancamento/integracao-acessos/{uuid}`
- `DELETE /api/lancamento/integracao-acessos/{uuid}`
- `POST /api/lancamento/integracao-acessos/{uuid}/gerar-token`
- `GET /api/lancamento/integracao-tokens`
- `POST /api/lancamento/integracao-tokens`
- `GET /api/lancamento/integracao-tokens/{uuid}`
- `DELETE /api/lancamento/integracao-tokens/{uuid}`

Header:

```http
Authorization: Bearer {sanctum_token}
Accept: application/json
```

### Rota externa de emissao

A rota abaixo usa o middleware `integracao.access:CIOT,lancamento.ciot.store`:

- `POST /api/lancamento/ciot`

Ela aceita:

- usuario interno autenticado por Sanctum
- token legado gerado por `integracao-acessos/{uuid}/gerar-token`
- token central criado em `integracao-tokens`

Header:

```http
Authorization: Bearer {sanctum_ou_integracao_token}
Accept: application/json
```

## 1. Integracao Acessos

### Objetivo

`integracao-acessos` representa o cadastro interno que vincula:

- a `transportadora` contratante por `pessoa_uuid`
- o produto liberado, como `CIOT`
- os emitentes autorizados
- os parametros do produto

Hoje o contrato canonico usa `pessoa_uuid`. O backend ainda aceita `transportadora_uuid` como alias de compatibilidade.

### Listar acessos

`GET /api/lancamento/integracao-acessos`

Query params suportados:

- `per_page`
- `pessoa_uuid`
- `transportadora_uuid`
- `produto_codigo`
- `ativo`

Exemplo:

```http
GET /api/lancamento/integracao-acessos?per_page=20&produto_codigo=CIOT&ativo=true
Authorization: Bearer {sanctum_token}
Accept: application/json
```

Resposta:

```json
{
  "data": [
    {
      "uuid": "8b9b6b2f-0d52-4da8-9c19-0f2b4b55a123",
      "pessoa_uuid": "5fd7af74-1e67-4dd2-83e9-73b7e1db1001",
      "transportadora_uuid": "5fd7af74-1e67-4dd2-83e9-73b7e1db1001",
      "transportadora_nome": "TRANSPORTADORA TOKEN",
      "produto_uuid": "9bd46774-7c34-4ef6-9ca9-1b56ce721111",
      "produto_codigo": "CIOT",
      "produto_nome": "CIOT",
      "ativo": true,
      "parametros": {
        "contratante_rntrc": "12345678"
      },
      "emitentes": [
        {
          "pessoa_uuid": "d6da9775-a36d-4f8a-8537-cf7420ab2002",
          "nome": "EMITENTE TOKEN",
          "cpf_cnpj": "10280806000134"
        }
      ]
    }
  ],
  "meta": {
    "current_page": 1,
    "from": 1,
    "last_page": 1,
    "per_page": 20,
    "to": 1,
    "total": 1
  },
  "links": {
    "first": "http://localhost/api/lancamento/integracao-acessos?page=1",
    "last": "http://localhost/api/lancamento/integracao-acessos?page=1",
    "prev": null,
    "next": null
  }
}
```

Erros comuns:

- `401 Unauthorized`: token Sanctum ausente ou invalido
- `422 Unprocessable Entity`: filtros com formato invalido, quando enviados fora do contrato esperado

### Criar acesso

`POST /api/lancamento/integracao-acessos`

Headers:

```http
Authorization: Bearer {sanctum_token}
Content-Type: application/json
Accept: application/json
```

Body minimo:

```json
{
  "pessoa_uuid": "5fd7af74-1e67-4dd2-83e9-73b7e1db1001",
  "produto_codigo": "CIOT",
  "emitente_uuids": [
    "d6da9775-a36d-4f8a-8537-cf7420ab2002"
  ],
  "parametros": {
    "contratante_rntrc": "12345678"
  },
  "ativo": true
}
```

Alias legado aceito:

```json
{
  "transportadora_uuid": "5fd7af74-1e67-4dd2-83e9-73b7e1db1001",
  "produto_codigo": "CIOT",
  "emitente_uuids": [
    "d6da9775-a36d-4f8a-8537-cf7420ab2002"
  ],
  "parametros": {
    "contratante_rntrc": "12345678"
  }
}
```

Regras relevantes:

- `pessoa_uuid` deve existir em `crm.transportadora.pessoa_uuid`
- `produto_codigo` deve apontar para produto ativo
- `emitente_uuids` deve conter exatamente 1 item
- `emitente_uuids.*` deve existir em `crm.empresa.pessoa_uuid`
- nao pode existir outro acesso com a mesma combinacao `pessoa_uuid + produto`

Resposta `201`:

```json
{
  "data": {
    "uuid": "8b9b6b2f-0d52-4da8-9c19-0f2b4b55a123",
    "pessoa_uuid": "5fd7af74-1e67-4dd2-83e9-73b7e1db1001",
    "transportadora_uuid": "5fd7af74-1e67-4dd2-83e9-73b7e1db1001",
    "transportadora_nome": "TRANSPORTADORA TOKEN",
    "produto_uuid": "9bd46774-7c34-4ef6-9ca9-1b56ce721111",
    "produto_codigo": "CIOT",
    "produto_nome": "CIOT",
    "ativo": true,
    "parametros": {
      "contratante_rntrc": "12345678"
    },
    "emitentes": [
      {
        "pessoa_uuid": "d6da9775-a36d-4f8a-8537-cf7420ab2002",
        "nome": "EMITENTE TOKEN",
        "cpf_cnpj": "10280806000134"
      }
    ],
    "token_type": "Bearer",
    "access_token": "1|plain-text-token",
    "abilities": [
      "lancamento.ciot.store"
    ]
  }
}
```

Observacao:

- `access_token` so aparece na criacao quando o acesso nasce ativo

Erros comuns:

- `401 Unauthorized`: token Sanctum ausente ou invalido
- `422 Unprocessable Entity`: `pessoa_uuid` ausente, nao UUID valido ou inexistente em `crm.transportadora.pessoa_uuid`
- `422 Unprocessable Entity`: `emitente_uuids` ausente, nao array ou com quantidade diferente de `1`
- `422 Unprocessable Entity`: `emitente_uuids.*` nao UUID valido ou inexistente em `crm.empresa.pessoa_uuid`
- `422 Unprocessable Entity`: `parametros` ausente ou nao array
- `422 Unprocessable Entity`: `Produto informado nao foi encontrado.`
- `422 Unprocessable Entity`: `Produto nao suportado para acesso de integracao.`
- `422 Unprocessable Entity`: `Ja existe acesso de integracao para a transportadora e produto informados.`
- `422 Unprocessable Entity`: `O parametro 'contratante_rntrc' e obrigatorio para o produto CIOT.`
- `422 Unprocessable Entity`: `O parametro 'contratante_rntrc' e invalido.`
- `422 Unprocessable Entity`: `Somente um emitente e permitido por produto e transportadora.`

### Detalhar acesso

`GET /api/lancamento/integracao-acessos/{uuid}`

Headers:

```http
Authorization: Bearer {sanctum_token}
Accept: application/json
```

Resposta `200`:

```json
{
  "data": {
    "uuid": "8b9b6b2f-0d52-4da8-9c19-0f2b4b55a123",
    "pessoa_uuid": "5fd7af74-1e67-4dd2-83e9-73b7e1db1001",
    "transportadora_uuid": "5fd7af74-1e67-4dd2-83e9-73b7e1db1001",
    "transportadora_nome": "TRANSPORTADORA TOKEN",
    "produto_uuid": "9bd46774-7c34-4ef6-9ca9-1b56ce721111",
    "produto_codigo": "CIOT",
    "produto_nome": "CIOT",
    "ativo": true,
    "parametros": {
      "contratante_rntrc": "12345678"
    },
    "emitentes": [
      {
        "pessoa_uuid": "d6da9775-a36d-4f8a-8537-cf7420ab2002",
        "nome": "EMITENTE TOKEN",
        "cpf_cnpj": "10280806000134"
      }
    ]
  }
}
```

Erros comuns:

- `401 Unauthorized`: token Sanctum ausente ou invalido
- `404 Not Found`: acesso inexistente para o `uuid` informado

### Atualizar acesso

`PATCH /api/lancamento/integracao-acessos/{uuid}`

Headers:

```http
Authorization: Bearer {sanctum_token}
Content-Type: application/json
Accept: application/json
```

Campos atualizaveis:

- `ativo`
- `parametros`
- `emitente_uuids`

O backend nao permite alterar:

- `pessoa_uuid`
- `transportadora_uuid`
- `produto_codigo`

Exemplo:

```json
{
  "ativo": false,
  "parametros": {
    "contratante_rntrc": "87654321"
  },
  "emitente_uuids": [
    "0c3aaec6-5b1f-4c97-98c9-6377605d3003"
  ]
}
```

Resposta `200`:

```json
{
  "data": {
    "uuid": "8b9b6b2f-0d52-4da8-9c19-0f2b4b55a123",
    "pessoa_uuid": "5fd7af74-1e67-4dd2-83e9-73b7e1db1001",
    "transportadora_uuid": "5fd7af74-1e67-4dd2-83e9-73b7e1db1001",
    "transportadora_nome": "TRANSPORTADORA TOKEN",
    "produto_uuid": "9bd46774-7c34-4ef6-9ca9-1b56ce721111",
    "produto_codigo": "CIOT",
    "produto_nome": "CIOT",
    "ativo": false,
    "parametros": {
      "contratante_rntrc": "87654321"
    },
    "emitentes": [
      {
        "pessoa_uuid": "0c3aaec6-5b1f-4c97-98c9-6377605d3003",
        "nome": "EMITENTE B",
        "cpf_cnpj": "33759036000102"
      }
    ]
  }
}
```

Erros comuns:

- `401 Unauthorized`: token Sanctum ausente ou invalido
- `404 Not Found`: acesso inexistente para o `uuid` informado
- `422 Unprocessable Entity`: `pessoa_uuid` enviado diferente do ja gravado
- `422 Unprocessable Entity`: `Nao e permitido alterar a transportadora do acesso.`
- `422 Unprocessable Entity`: `produto_codigo` enviado diferente do produto atual
- `422 Unprocessable Entity`: `Nao e permitido alterar o produto do acesso.`
- `422 Unprocessable Entity`: `emitente_uuids` com quantidade diferente de `1`
- `422 Unprocessable Entity`: `emitente_uuids.*` nao UUID valido ou inexistente em `crm.empresa.pessoa_uuid`
- `422 Unprocessable Entity`: `parametros` fora do contrato esperado
- `422 Unprocessable Entity`: `Produto nao suportado para acesso de integracao.`
- `422 Unprocessable Entity`: `O parametro 'contratante_rntrc' e obrigatorio para o produto CIOT.`
- `422 Unprocessable Entity`: `O parametro 'contratante_rntrc' e invalido.`
- `422 Unprocessable Entity`: `Somente um emitente e permitido por produto e transportadora.`

### Gerar token legado do acesso

`POST /api/lancamento/integracao-acessos/{uuid}/gerar-token`

Sem body.

Headers:

```http
Authorization: Bearer {sanctum_token}
Accept: application/json
```

Resposta `201`:

```json
{
  "data": {
    "token_type": "Bearer",
    "access_token": "2|plain-text-token",
    "integracao_acesso_uuid": "8b9b6b2f-0d52-4da8-9c19-0f2b4b55a123",
    "produto_codigo": "CIOT",
    "abilities": [
      "lancamento.ciot.store"
    ]
  }
}
```

Regras:

- o acesso precisa estar ativo
- o token anterior do mesmo acesso e revogado antes da emissao do novo
- o `access_token` em texto puro so aparece nessa resposta

Erros comuns:

- `401 Unauthorized`: token Sanctum ausente ou invalido
- `404 Not Found`: acesso inexistente para o `uuid` informado
- `422 Unprocessable Entity`: `Acesso de integracao inativo.`

### Inativar acesso

`DELETE /api/lancamento/integracao-acessos/{uuid}`

Sem body.

Headers:

```http
Authorization: Bearer {sanctum_token}
Accept: application/json
```

Resposta:

- `204 No Content`

Efeito:

- marca `ativo = false`
- revoga os tokens Sanctum do acesso

Erros comuns:

- `401 Unauthorized`: token Sanctum ausente ou invalido
- `404 Not Found`: acesso inexistente para o `uuid` informado

## 2. Integracao Tokens

### Objetivo

`integracao-tokens` representa o token central de integracao, voltado ao consumo externo.

Ele vincula:

- `pessoa_uuid_transportadora`
- `tms_uuid`
- um ou mais `produto_uuids`

### Listar tokens centrais

`GET /api/lancamento/integracao-tokens`

Query params suportados:

- `per_page`
- `pessoa_uuid_transportadora`
- `tms_uuid`
- `produto_uuid`
- `ativo`

Exemplo:

```http
GET /api/lancamento/integracao-tokens?ativo=true&per_page=20
Authorization: Bearer {sanctum_token}
Accept: application/json
```

Resposta:

```json
{
  "data": [
    {
      "uuid": "53e8190b-c49a-4807-8043-1dcd78c4a001",
      "pessoa_uuid_transportadora": "5fd7af74-1e67-4dd2-83e9-73b7e1db1001",
      "transportadora": {
        "cpf_cnpj": "10280806000199",
        "nome": "TRANSPORTADORA TOKEN",
        "rntrc": "12345678"
      },
      "tms_uuid": "bbac2996-a1d0-47a4-8bbf-4f1db588b002",
      "tms_nome": "TMS CIOT",
      "token_prefix": "it_abcd123456",
      "ativo": true,
      "created_by": "c7c0e3da-0b22-4cf1-b4b4-9a1290f74003",
      "invalidated_by": null,
      "invalidated_at": null,
      "last_used_at": null,
      "produtos": [
        {
          "uuid": "9bd46774-7c34-4ef6-9ca9-1b56ce721111",
          "codigo": "CIOT",
          "nome": "CIOT"
        }
      ],
      "created_at": "2026-04-27T12:00:00.000000Z",
      "updated_at": "2026-04-27T12:00:00.000000Z"
    }
  ],
  "meta": {
    "current_page": 1,
    "from": 1,
    "last_page": 1,
    "per_page": 20,
    "to": 1,
    "total": 1
  },
  "links": {
    "first": "http://localhost/api/lancamento/integracao-tokens?page=1",
    "last": "http://localhost/api/lancamento/integracao-tokens?page=1",
    "prev": null,
    "next": null
  }
}
```

### Criar token central

`POST /api/lancamento/integracao-tokens`

Headers:

```http
Authorization: Bearer {sanctum_token}
Content-Type: application/json
Accept: application/json
```

Body:

```json
{
  "pessoa_uuid_transportadora": "5fd7af74-1e67-4dd2-83e9-73b7e1db1001",
  "tms_uuid": "bbac2996-a1d0-47a4-8bbf-4f1db588b002",
  "produto_uuids": [
    "9bd46774-7c34-4ef6-9ca9-1b56ce721111"
  ],
  "ativo": true
}
```

Regras relevantes:

- `pessoa_uuid_transportadora` deve existir em `crm.transportadora.pessoa_uuid`
- a transportadora vinculada precisa estar ativa
- `tms_uuid` deve existir e estar ativo
- `produto_uuids` deve ter ao menos 1 produto ativo

Resposta `201`:

```json
{
  "data": {
    "uuid": "53e8190b-c49a-4807-8043-1dcd78c4a001",
    "pessoa_uuid_transportadora": "5fd7af74-1e67-4dd2-83e9-73b7e1db1001",
    "transportadora": {
      "cpf_cnpj": "10280806000199",
      "nome": "TRANSPORTADORA TOKEN",
      "rntrc": "12345678"
    },
    "tms_uuid": "bbac2996-a1d0-47a4-8bbf-4f1db588b002",
    "tms_nome": "TMS CIOT",
    "token_prefix": "it_abcd123456",
    "ativo": true,
    "created_by": "c7c0e3da-0b22-4cf1-b4b4-9a1290f74003",
    "invalidated_by": null,
    "invalidated_at": null,
    "last_used_at": null,
    "produtos": [
      {
        "uuid": "9bd46774-7c34-4ef6-9ca9-1b56ce721111",
        "codigo": "CIOT",
        "nome": "CIOT"
      }
    ],
    "created_at": "2026-04-27T12:00:00.000000Z",
    "updated_at": "2026-04-27T12:00:00.000000Z",
    "token_type": "Bearer",
    "access_token": "it_xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"
  }
}
```

Observacao:

- `access_token` em texto puro so aparece na criacao

### Detalhar token central

`GET /api/lancamento/integracao-tokens/{uuid}`

Headers:

```http
Authorization: Bearer {sanctum_token}
Accept: application/json
```

Resposta `200`:

```json
{
  "data": {
    "uuid": "53e8190b-c49a-4807-8043-1dcd78c4a001",
    "pessoa_uuid_transportadora": "5fd7af74-1e67-4dd2-83e9-73b7e1db1001",
    "transportadora": {
      "cpf_cnpj": "10280806000199",
      "nome": "TRANSPORTADORA TOKEN",
      "rntrc": "12345678"
    },
    "tms_uuid": "bbac2996-a1d0-47a4-8bbf-4f1db588b002",
    "tms_nome": "TMS CIOT",
    "token_prefix": "it_abcd123456",
    "ativo": true,
    "created_by": "c7c0e3da-0b22-4cf1-b4b4-9a1290f74003",
    "invalidated_by": null,
    "invalidated_at": null,
    "last_used_at": "2026-04-27T12:30:00.000000Z",
    "produtos": [
      {
        "uuid": "9bd46774-7c34-4ef6-9ca9-1b56ce721111",
        "codigo": "CIOT",
        "nome": "CIOT"
      }
    ],
    "created_at": "2026-04-27T12:00:00.000000Z",
    "updated_at": "2026-04-27T12:30:00.000000Z"
  }
}
```

### Invalidar token central

`DELETE /api/lancamento/integracao-tokens/{uuid}`

Sem body.

Headers:

```http
Authorization: Bearer {sanctum_token}
Accept: application/json
```

Resposta:

- `204 No Content`

Efeito:

- marca `ativo = false`
- preenche `invalidated_at`
- preenche `invalidated_by` quando houver usuario autenticado

## 3. Emissao de CIOT

### Rota

`POST /api/lancamento/ciot`

Headers base:

```http
Authorization: Bearer {sanctum_ou_integracao_token}
Content-Type: application/json
Accept: application/json
```

### Quem pode chamar

- usuario interno via Sanctum
- token legado emitido por `integracao-acessos/{uuid}/gerar-token`
- token central emitido por `integracao-tokens`

### Regras de autorizacao

- o produto precisa ser `CIOT`
- o token precisa ter a ability `lancamento.ciot.store`
- o acesso/token precisa estar ativo
- no fluxo legado, o emitente do payload precisa pertencer ao acesso de integracao
- no fluxo central, a transportadora do token precisa possuir RNTRC valido

### Body de exemplo

```json
{
  "tipo_produto": "ciot",
  "tipo_viagem": 1,
  "data_inicio": "2026-04-05",
  "data_fim": "2026-04-05",
  "cpf_cnpj_emitente": "10280806000134",
  "documento": {
    "tipo": "CTE",
    "numero": "12345",
    "serie": "1"
  },
  "cte": {
    "numero": "12345",
    "serie": "1"
  },
  "nfe": {
    "numero": "12345",
    "serie": "1"
  },
  "veiculo": {
    "placa": "LXJ4J09",
    "rntrc": "055851544",
    "carretas": [
      {
        "placa": "AWJ9E50",
        "rntrc": "055851544"
      }
    ]
  },
  "contratado": {
    "cpf_cnpj": "33759036000102",
    "nome": "FROTISTA TESTE",
    "rntrc": "055851544",
    "categoria": "ETC",
    "celular": "6798400153"
  },
  "motorista": {
    "cpf": "08232942185",
    "nome": "VINICIUS WILLIAN RAMIRES",
    "celular": "67999729033"
  },
  "remetente": {
    "cpf_cnpj": "72156267000183",
    "nome": "REMETENTE TESTE"
  },
  "destinatario": {
    "cpf_cnpj": "29316596000468",
    "nome": "DESTINATARIO TESTE"
  },
  "tomador": {
    "cpf_cnpj": "59542101000137",
    "nome": "TOMADOR TESTE",
    "endereco": "Rua Teste",
    "cep": "79813030",
    "codigo_municipio": "5000609"
  },
  "codigo_municipio_origem": "5000609",
  "codigo_municipio_destino": "5008305",
  "mercadoria": {
    "ncm": "1201",
    "peso_carga": 90000,
    "valor": 1000
  },
  "obs": "COMPROVANTES: TICKET BALANCA;",
  "pagamento": {
    "aplicar_quebra": true,
    "recalcular_frete": true,
    "tolerancia": 0.22,
    "tipo_quebra": "T",
    "ppt_motorista": 100,
    "frete_empresa": null,
    "valor_frete": 8100,
    "valor_acrescimo": 0,
    "gris": 0,
    "irrf": 0,
    "inss": 0,
    "sest": 0,
    "taxa": 0,
    "outros": 0,
    "icms": 0,
    "valor_pedagio": 63.7,
    "valor_estadia": 0,
    "beneficiado": "M",
    "valores": [
      {
        "tipo": "SD",
        "valor": 1000,
        "data_liberacao": "2026-04-05"
      },
      {
        "tipo": "AD",
        "valor": 7000,
        "data_liberacao": "2026-04-05"
      },
      {
        "tipo": "AD1",
        "valor": 100,
        "data_liberacao": "2026-04-05"
      }
    ]
  }
}
```

### Resposta de sucesso

`201 Created`

```json
{
  "data": {
    "lancamento_uuid": "7a4436d7-4e89-4c11-9d21-9224d0a6f001",
    "lancamento_item_uuids": [
      "8f418537-7fe0-4a7e-bd1a-aeb0f764d101",
      "f8b5900f-4b99-46ee-9e25-0a07efb7c102",
      "0739888c-3df3-4282-b0dd-50d39e4c7103"
    ],
    "ciot_numero": "1234567894321",
    "inteiro_base": "123456789",
    "protocolo_antt": "PROTOCOLO-123",
    "tipo_operacao": "PADRAO"
  }
}
```

### Erros esperados

- `401 Token invalido.`
- `403 Token sem acesso ao produto solicitado.`
- `403 Acesso de integracao inativo.`
- `403 Acesso de integracao invalido para o produto.`
- `403 Transportadora informada nao corresponde ao token de integracao.`
- `422 Campo 'cpf_cnpj_emitente' não foi encontrado.`
- `422 Transportadora não liberada para emissão de ciot.`
- `422 Ciot já existente para o número do CT-e.`
- `422 Existe conflito de veiculos em CIOTs abertos.`
- `422 Nao pode haver CIOT pendente anterior para o mesmo contratado + contratante.`

## Observacoes importantes

- A rota de emissao implementada hoje e apenas `POST /api/lancamento/ciot`.
- Apenas a transportadora emitente vinculada ao token/acesso exige vinculo interno; `contratado`, `motorista` e demais participantes sao aceitos como dados declarados no payload.
- Rotas como consulta, cancelamento e encerramento de CIOT aparecem em documentos de produto, mas nao estao expostas em [api_lancamento.php](/home/vinao/api-laravel/routes/api/api_lancamento.php:1) neste momento.
- Para guia operacional no Postman, ver [lancamento_ciot_postman.md](/home/vinao/api-laravel/docs/lancamento_ciot_postman.md:1).
