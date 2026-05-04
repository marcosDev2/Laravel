# Rotas de Integracao de Lancamento CIOT

Este documento descreve apenas as rotas ativas do backend para a integracao de CIOT no modulo `lancamento`.

## Escopo atual

O fluxo ativo possui tres grupos de rotas:

- gestao de credenciais em `integracao-tokens`
- emissao externa de CIOT em `POST /api/lancamento/ciot`
- consulta, cancelamento e encerramento externo de CIOT em `GET /api/lancamento/ciot/{ciot_numero}`, `POST /api/lancamento/ciot/{ciot_numero}/cancelar` e `POST /api/lancamento/ciot/{ciot_numero}/encerrar`

O fluxo legado baseado em `integracao-acessos` foi removido do runtime e nao faz mais parte do contrato publico.

## Autenticacao

### Gestao de tokens

As rotas abaixo exigem `auth:sanctum`:

- `GET /api/lancamento/integracao-tokens`
- `POST /api/lancamento/integracao-tokens`
- `GET /api/lancamento/integracao-tokens/{uuid}`
- `DELETE /api/lancamento/integracao-tokens/{uuid}`

Headers:

```http
Authorization: Bearer {sanctum_token}
Accept: application/json
```

### Emissao externa de CIOT

A rota abaixo usa o middleware `integracao.access:CIOT,lancamento.ciot.store`:

- `POST /api/lancamento/ciot`

### Consulta e cancelamento externo de CIOT

As rotas abaixo usam `integracao.access` com abilities separadas:

- `GET /api/lancamento/ciot/{ciot_numero}`
  - middleware `integracao.access:CIOT,lancamento.ciot.read`
- `POST /api/lancamento/ciot/{ciot_numero}/cancelar`
  - middleware `integracao.access:CIOT,lancamento.ciot.cancel`
- `POST /api/lancamento/ciot/{ciot_numero}/encerrar`
  - middleware `integracao.access:CIOT,lancamento.ciot.close`

Headers:

```http
Authorization: Bearer {integracao_token}
Accept: application/json
Content-Type: application/json
```

Regras do token:

- deve existir em `lancamento.integracao_tokens`
- deve estar `ativo = true`
- nao pode estar invalidado
- deve estar vinculado ao produto `CIOT`
- a transportadora vinculada ao token deve possuir RNTRC valido

Observacao:

- emissao interna via usuario Sanctum esta fora de escopo nesta fase e retorna `403`
- cancelamento interno via usuario Sanctum tambem nao faz parte deste fluxo
- encerramento interno via usuario Sanctum tambem nao faz parte deste fluxo

## Integracao Tokens

### Listar tokens

`GET /api/lancamento/integracao-tokens`

Filtros suportados:

- `pessoa_uuid_transportadora`
- `tms_uuid`
- `produto_uuid`
- `ativo`
- `per_page`

Exemplo:

```http
GET /api/lancamento/integracao-tokens?per_page=20&ativo=true
Authorization: Bearer {sanctum_token}
Accept: application/json
```

### Criar token

`POST /api/lancamento/integracao-tokens`

Body minimo:

```json
{
  "pessoa_uuid_transportadora": "5fd7af74-1e67-4dd2-83e9-73b7e1db1001",
  "tms_uuid": "7b3d8a11-7a7f-46d6-86e5-93fd1b4d7001",
  "produto_uuids": [
    "9bd46774-7c34-4ef6-9ca9-1b56ce721111"
  ],
  "ativo": true
}
```

Resposta `201`:

```json
{
  "data": {
    "uuid": "a6f8d81b-6b67-4720-bf08-2a58d4f9540a",
    "pessoa_uuid_transportadora": "5fd7af74-1e67-4dd2-83e9-73b7e1db1001",
    "tms_uuid": "7b3d8a11-7a7f-46d6-86e5-93fd1b4d7001",
    "token_prefix": "it_xxxxxxxxx",
    "ativo": true,
    "produtos": [
      {
        "uuid": "9bd46774-7c34-4ef6-9ca9-1b56ce721111",
        "codigo": "CIOT",
        "nome": "CIOT"
      }
    ],
    "token_type": "Bearer",
    "access_token": "it_token_em_texto_plano"
  }
}
```

Notas:

- `access_token` so aparece na criacao
- o banco persiste apenas hash e prefixo do token
- varios tokens ativos podem coexistir para a mesma transportadora e TMS

### Detalhar token

`GET /api/lancamento/integracao-tokens/{uuid}`

Retorna o registro do token sem expor o valor em texto puro.

### Invalidar token

`DELETE /api/lancamento/integracao-tokens/{uuid}`

Resultado esperado:

- `204 No Content`

Observacao:

- a invalidacao marca o token como inutilizavel; nao remove o registro fisicamente

## Emissao de CIOT

### Endpoint

`POST /api/lancamento/ciot`

Exemplo de body para `tipo_viagem = 1`:

```json
{
  "tipo_produto": "CIOT",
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

## Cancelamento de CIOT

### Endpoint

`POST /api/lancamento/ciot/{ciot_numero}/cancelar`

Body:

```json
{
  "motivo": "Erro operacional"
}
```

Resposta `200`:

```json
{
  "data": {
    "ciot_numero": "1234567890124321",
    "status": "CANCELADO",
    "protocolo_antt": "PROTOCOLO-CANCEL-123",
    "cancelado_em": "2026-04-05T02:00:00-04:00"
  }
}
```

Regras atuais:

- o CIOT precisa existir dentro do escopo da transportadora vinculada ao token
- o motivo e obrigatorio e passa por normalizacao com `trim`
- o backend rejeita motivos genericos como `-`, `.`, `n/a`, `na` e `null`
- o cancelamento so persiste localmente apos aceite da ANTT
- o `GET /api/lancamento/ciot/{ciot_numero}` passa a refletir `status = CANCELADO` e o bloco `cancelamento`

## Encerramento de CIOT

### Endpoint

`POST /api/lancamento/ciot/{ciot_numero}/encerrar`

Body tipo `1`:

```json
{
  "peso_carga_total": 87500.55
}
```

Body tipo `3`:

```json
{
  "rotas": [
    {
      "codigo_municipio_origem": "5000609",
      "codigo_municipio_destino": "5008305",
      "codigo_natureza_carga": "0001",
      "peso_carga": 500,
      "quantidade_viagens": 1
    }
  ]
}
```

Resposta `200`:

```json
{
  "data": {
    "ciot_numero": "1234567890124321",
    "status": "ENCERRADO",
    "protocolo_antt": "PROTOCOLO-CLOSE-123",
    "encerrado_em": "2026-04-05T03:00:00-04:00"
  }
}
```

Regras atuais:

- o CIOT precisa existir dentro do escopo da transportadora vinculada ao token
- o CIOT deve estar `EMITIDO`
- nao e permitido encerrar CIOT `CANCELADO` nem `ENCERRADO`
- tipo `1` exige `peso_carga_total` e rejeita `rotas`
- tipo `3` exige `rotas` e rejeita `peso_carga_total`
- `rotas.*.codigo_municipio_origem` e `rotas.*.codigo_municipio_destino` sao validados localmente contra `public.cidades`
- o encerramento so persiste localmente apos aceite da ANTT
- o `GET /api/lancamento/ciot/{ciot_numero}` passa a refletir `status = ENCERRADO`, `datas.encerramento` e o bloco `encerramento`

### Regras de autorizacao

- `cpf_cnpj_emitente` continua sendo validado como campo de payload
- `cpf_cnpj_emitente` nao participa mais da autorizacao do token
- nao existe mais whitelist por emitente

### Persistencia atual

O resultado da emissao continua sendo gravado em `lancamento.lancamento_integracao`, com `integracao_token_uuid` como referencia canonica da credencial usada.

### Resposta de sucesso

Status esperado:

- `201 Created`

Formato principal:

```json
{
  "data": {
    "lancamento_uuid": "uuid",
    "lancamento_item_uuids": [
      "uuid"
    ],
    "ciot_numero": "numero-ciot",
    "inteiro_base": "base",
    "protocolo_antt": "protocolo",
    "tipo_operacao": "PADRAO"
  }
}
```

## Rotas removidas

As rotas abaixo nao fazem mais parte do contrato:

- `GET /api/lancamento/integracao-acessos`
- `POST /api/lancamento/integracao-acessos`
- `GET /api/lancamento/integracao-acessos/{uuid}`
- `PATCH /api/lancamento/integracao-acessos/{uuid}`
- `POST /api/lancamento/integracao-acessos/{uuid}/gerar-token`
- `DELETE /api/lancamento/integracao-acessos/{uuid}`

No runtime atual, essas chamadas retornam `404`.
