# Guia de teste da integracao CIOT no Postman

Este guia cobre o fluxo atual de emissao externa de CIOT usando apenas `integracao_tokens`.

## Objetivo

Validar no Postman:

- criacao e gestao de token central
- emissao externa de CIOT com Bearer token de integracao
- consulta externa de CIOT com Bearer token de integracao

## Rotas envolvidas

Rotas autenticadas com Sanctum:

- `GET /api/shared/produto-servicos?codigo=CIOT&ativo=true`
- `GET /api/crm/tms/ativos`
- `GET /api/shared/pessoas?tipo=transportadora&ativo=true&cpf_cnpj={cpf_cnpj}`
- `GET /api/lancamento/integracao-tokens`
- `POST /api/lancamento/integracao-tokens`
- `GET /api/lancamento/integracao-tokens/{uuid}`
- `DELETE /api/lancamento/integracao-tokens/{uuid}`

Rota de emissao:

- `POST /api/lancamento/ciot`

Rota de consulta:

- `GET /api/lancamento/ciot/{ciot_numero}`

Headers da emissao:

```http
Authorization: Bearer {{integracao_access_token}}
Accept: application/json
Content-Type: application/json
```

Headers da consulta:

```http
Authorization: Bearer {{integracao_access_token}}
Accept: application/json
```

## Regras atuais

- a emissao externa aceita apenas token central de `integracao_tokens`
- o token precisa estar ativo, nao invalidado e vinculado ao produto `CIOT`
- a transportadora do token precisa possuir RNTRC valido
- `cpf_cnpj_emitente` continua sendo um campo operacional do payload
- `cpf_cnpj_emitente` nao participa mais da autorizacao do token
- o fluxo interno via Sanctum para emissao de CIOT esta fora de escopo nesta fase

## Variaveis do Postman

Configure estas variaveis:

```text
url_api=http://localhost:8080/api
sanctum_token=
produto_ciot_uuid=
tms_uuid=
pessoa_uuid_transportadora=
cpf_cnpj_transportadora=
ciot_emitente_cpf_cnpj=
ciot_contratado_cpf_cnpj=
ciot_contratado_nome=
ciot_contratado_rntrc=
ciot_motorista_cpf=
ciot_motorista_nome=
ciot_motorista_celular=
integracao_token_uuid=
integracao_access_token=
ciot_documento_numero=
lancamento_uuid=
ciot_numero=
inteiro_base=
```

## Ordem recomendada

1. Obtenha um `sanctum_token` interno valido.
2. Consulte `produto_ciot_uuid`, `tms_uuid` e `pessoa_uuid_transportadora`.
3. Crie o token central em `POST /lancamento/integracao-tokens`.
4. Salve `data.uuid` em `integracao_token_uuid`.
5. Salve `data.access_token` em `integracao_access_token`.
6. Emita CIOT com `Authorization: Bearer {{integracao_access_token}}`.
7. Consulte o CIOT emitido em `GET /lancamento/ciot/{ciot_numero}`.

## Criar token central

```http
POST {{url_api}}/lancamento/integracao-tokens
Authorization: Bearer {{sanctum_token}}
Content-Type: application/json
Accept: application/json
```

Body:

```json
{
  "pessoa_uuid_transportadora": "{{pessoa_uuid_transportadora}}",
  "tms_uuid": "{{tms_uuid}}",
  "produto_uuids": [
    "{{produto_ciot_uuid}}"
  ],
  "ativo": true
}
```

Resposta esperada:

```json
{
  "data": {
    "uuid": "uuid-do-token",
    "pessoa_uuid_transportadora": "uuid-da-pessoa-transportadora",
    "tms_uuid": "uuid-do-tms",
    "token_prefix": "it_xxxxxxxxx",
    "ativo": true,
    "produtos": [
      {
        "uuid": "uuid-do-produto-ciot",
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
- o banco persiste apenas `token_hash` e `token_prefix`
- `DELETE /api/lancamento/integracao-tokens/{uuid}` invalida o token

## Listar, detalhar e invalidar tokens

Listagem:

```http
GET {{url_api}}/lancamento/integracao-tokens?ativo=true&produto_uuid={{produto_ciot_uuid}}&per_page=20
Authorization: Bearer {{sanctum_token}}
Accept: application/json
```

Detalhe:

```http
GET {{url_api}}/lancamento/integracao-tokens/{{integracao_token_uuid}}
Authorization: Bearer {{sanctum_token}}
Accept: application/json
```

Invalidacao:

```http
DELETE {{url_api}}/lancamento/integracao-tokens/{{integracao_token_uuid}}
Authorization: Bearer {{sanctum_token}}
Accept: application/json
```

Resultado esperado:

- `204 No Content`

## Emitir CIOT tipo 1

Headers:

```http
POST {{url_api}}/lancamento/ciot
Authorization: Bearer {{integracao_access_token}}
Content-Type: application/json
Accept: application/json
```

Body valido:

```json
{
  "tipo_produto": "CIOT",
  "tipo_viagem": 1,
  "data_inicio": "2026-04-05",
  "data_fim": "2026-04-05",
  "cpf_cnpj_emitente": "{{ciot_emitente_cpf_cnpj}}",
  "documento": {
    "tipo": "CTE",
    "numero": "{{ciot_documento_numero}}",
    "serie": "1"
  },
  "cte": {
    "numero": "{{ciot_documento_numero}}",
    "serie": "1"
  },
  "nfe": {
    "numero": "{{ciot_documento_numero}}",
    "serie": "1"
  },
  "veiculo": {
    "placa": "LXJ4J09",
    "rntrc": "{{ciot_contratado_rntrc}}",
    "carretas": [
      {
        "placa": "AWJ9E50",
        "rntrc": "{{ciot_contratado_rntrc}}"
      }
    ]
  },
  "contratado": {
    "cpf_cnpj": "{{ciot_contratado_cpf_cnpj}}",
    "nome": "{{ciot_contratado_nome}}",
    "rntrc": "{{ciot_contratado_rntrc}}",
    "categoria": "ETC",
    "celular": "6798400153"
  },
  "motorista": {
    "cpf": "{{ciot_motorista_cpf}}",
    "nome": "{{ciot_motorista_nome}}",
    "celular": "{{ciot_motorista_celular}}"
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
        "valor": 6500,
        "data_liberacao": "2026-04-05"
      },
      {
        "tipo": "AD1",
        "valor": 600,
        "data_liberacao": "2026-04-05"
      }
    ]
  }
}
```

## Consultar CIOT emitido

```http
GET {{url_api}}/lancamento/ciot/{{ciot_numero}}
Authorization: Bearer {{integracao_access_token}}
Accept: application/json
```

Resposta esperada:

```json
{
  "data": {
    "lancamento_uuid": "uuid-do-lancamento",
    "ciot_numero": "numero-ciot",
    "status": "EMITIDO",
    "protocolo_antt": "PROTOCOLO-123",
    "tipo_operacao": "PADRAO",
    "documento": {
      "tipo": "CTE",
      "numero": "12345",
      "serie": "1"
    },
    "contratado": {
      "cpf_cnpj": "33759036000102",
      "nome": "FROTISTA TESTE"
    },
    "motorista": {
      "cpf": "08232942185",
      "nome": "VINICIUS WILLIAN RAMIRES",
      "celular": "67999729033"
    },
    "veiculos": [
      {
        "tipo": "CAVALO",
        "placa": "LXJ4J09",
        "rntrc": "055851544"
      }
    ],
    "datas": {
      "inicio": "2026-04-05",
      "fim_previsto": "2026-04-05",
      "fim_efetivo": null,
      "cancelamento": null
    },
    "pagamento": {
      "tipo_beneficiario": "M"
    }
  }
}
```

Regras:

- o token de integracao so consulta CIOT dentro do escopo da transportadora vinculada a ele
- se o `ciot_numero` nao existir nesse escopo, a API retorna `404`

Observacoes:

- `contratado` e `motorista` permanecem como dados declarados do payload
- `cpf_cnpj_emitente` continua no payload e tambem fica registrado em `payload_entrada_json`
- a persistencia do vinculo da credencial usada ocorre em `lancamento.lancamento_integracao.integracao_token_uuid`

Para evitar duplicidade, gere `ciot_documento_numero` novo antes de cada envio.

Exemplo de pre-request script:

```javascript
const documento = Date.now().toString().slice(-10);
pm.collectionVariables.set('ciot_documento_numero', documento);
```

## Emitir CIOT tipo 3

Body valido:

```json
{
  "tipo_produto": "CIOT",
  "tipo_viagem": 3,
  "data_fim": "2026-04-05",
  "cpf_cnpj_emitente": "{{ciot_emitente_cpf_cnpj}}",
  "documento": {
    "tipo": "CTE",
    "numero": "{{ciot_documento_numero}}",
    "serie": "1"
  },
  "cte": {
    "numero": "{{ciot_documento_numero}}",
    "serie": "1"
  },
  "veiculo": {
    "placa": "LXJ4J09",
    "rntrc": "{{ciot_contratado_rntrc}}",
    "carretas": []
  },
  "contratado": {
    "cpf_cnpj": "{{ciot_contratado_cpf_cnpj}}",
    "nome": "{{ciot_contratado_nome}}",
    "rntrc": "{{ciot_contratado_rntrc}}",
    "categoria": "TAC",
    "celular": "6798400153"
  },
  "motorista": {
    "cpf": "{{ciot_motorista_cpf}}",
    "nome": "{{ciot_motorista_nome}}",
    "celular": "{{ciot_motorista_celular}}"
  },
  "remetente": {
    "cpf_cnpj": "72156267000183",
    "nome": "REMETENTE TESTE"
  },
  "tomador": {
    "cpf_cnpj": "59542101000137",
    "nome": "TOMADOR TESTE",
    "endereco": "Rua Teste",
    "cep": "79813030"
  },
  "mercadoria": {
    "valor": 1000
  },
  "obs": "Teste CIOT tipo 3 via Postman",
  "pagamento": {
    "aplicar_quebra": false,
    "recalcular_frete": false,
    "tolerancia": 0,
    "tipo_quebra": "P",
    "ppt_motorista": 0,
    "frete_empresa": 0,
    "valor_frete": 1000,
    "valor_acrescimo": 0,
    "gris": 0,
    "irrf": 0,
    "inss": 0,
    "sest": 0,
    "taxa": 0,
    "outros": 0,
    "icms": 0,
    "valor_pedagio": 0,
    "valor_estadia": 0,
    "beneficiado": "M",
    "valores": [
      {
        "tipo": "SD",
        "valor": 1000,
        "data_liberacao": "2026-04-05"
      }
    ]
  }
}
```

No tipo 3, nao envie `data_inicio`, `destinatario.cpf_cnpj`, `codigo_municipio_origem`, `codigo_municipio_destino`, `mercadoria.ncm` nem `mercadoria.peso_carga`.

## Resposta esperada da emissao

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

## Erros comuns

Autenticacao:

- `401 Token invalido.`: Bearer ausente ou token inexistente
- `403 Acesso de integracao inativo.`: token inativo ou invalidado
- `403 Token sem acesso ao produto solicitado.`: token sem produto `CIOT`
- `403 Acesso de integracao invalido para o produto.`: transportadora do token sem RNTRC valido
- `403 Emissao interna de CIOT nao esta disponivel neste fluxo.`: tentativa de usar usuario Sanctum na rota de emissao

Dominio:

- `422 Campo 'cpf_cnpj_emitente' nao foi encontrado.`
- `422 Transportadora contratada nao encontrada.`
- `422 Ciot ja existente para o numero do CT-e.`
- `422 Existe conflito de veiculos em CIOTs abertos.`
- `422 Nao pode haver CIOT pendente anterior para o mesmo contratado + contratante.`

## Referencias

- Rotas: [api_lancamento.php](/home/vinao/api-laravel/routes/api/api_lancamento.php:1)
- Middleware: [IntegracaoAcessoAuthenticate.php](/home/vinao/api-laravel/app/Http/Middleware/IntegracaoAcessoAuthenticate.php:1)
- Request CIOT: [EmitCiotRequest.php](/home/vinao/api-laravel/app/Http/Requests/Lancamento/Ciot/EmitCiotRequest.php:1)
- Controller de tokens: [IntegracaoTokenController.php](/home/vinao/api-laravel/app/Http/Controllers/Lancamento/IntegracaoTokenController.php:1)
- Testes de CIOT: [CiotControllerTest.php](/home/vinao/api-laravel/tests/Feature/Lancamento/Ciot/CiotControllerTest.php:1)
