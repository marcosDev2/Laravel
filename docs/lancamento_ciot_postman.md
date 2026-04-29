# Guia de teste da integracao CIOT no Postman

Este documento descreve o fluxo pratico para testar a emissao de CIOT no Postman, incluindo a regra nova de token central em `lancamento.integracao_tokens`.

## Objetivo

Cobrir tres testes principais:

- gestao do token central de integracao
- emissao externa de CIOT com token central
- emissao interna de CIOT com token Sanctum

## Rotas envolvidas

Rotas autenticadas com Sanctum:

- `GET /api/shared/produto-servicos?codigo=CIOT&ativo=true`
- `GET /api/crm/tms/ativos`
- `GET /api/shared/pessoas?tipo=transportadora&ativo=true&cpf_cnpj={cpf_cnpj}`
- `GET /api/shared/empresas`
- `GET /api/lancamento/integracao-tokens`
- `POST /api/lancamento/integracao-tokens`
- `GET /api/lancamento/integracao-tokens/{uuid}`
- `DELETE /api/lancamento/integracao-tokens/{uuid}`
- `POST /api/lancamento/integracao-acessos`

Rota de emissao CIOT:

- `POST /api/lancamento/ciot`

A rota de emissao aceita:

- `Authorization: Bearer {{sanctum_token}}`
- `Authorization: Bearer {{integracao_access_token}}`
- `Accept: application/json`

Regra de vinculo interno na emissao:

- apenas a transportadora emitente vinculada ao token/acesso possui relacao obrigatoria com `crm.pessoa`
- `contratado`, `motorista`, `remetente`, `destinatario` e `tomador` sao tratados como dados declarados no payload
- o RNTRC do contratante e o RNTRC da transportadora emitente vinculada ao token/acesso

## Regra nova de token

O token externo recomendado agora e criado em:

```http
POST {{url_api}}/lancamento/integracao-tokens
Authorization: Bearer {{sanctum_token}}
Content-Type: application/json
Accept: application/json
```

Body:

```json
{
  "pessoa_uuid_transportadora": "{{transportadora_pessoa_uuid}}",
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

Regras importantes:

- `access_token` so aparece na criacao do token. Guarde em `integracao_access_token` no Postman.
- O banco armazena apenas `token_hash` e `token_prefix`; o token em texto puro nao aparece em listagem/detalhe.
- O middleware valida o hash do Bearer, `ativo = true`, `invalidated_at = null` e vinculo com o produto `CIOT`.
- A transportadora do token precisa ter RNTRC cadastrado.
- Varios tokens ativos podem existir para a mesma transportadora e TMS.
- `DELETE /api/lancamento/integracao-tokens/{uuid}` invalida o token; nao remove o registro fisicamente.
- O endpoint legado `POST /api/lancamento/integracao-acessos/{uuid}/gerar-token` nao e o fluxo recomendado para testar a regra nova.

## Variaveis do Postman

Configure estas variaveis:

```text
url_api=http://localhost:8080/api
sanctum_token=
produto_ciot_uuid=
tms_uuid=
transportadora_uuid=
cpf_cnpj_transportadora=
ciot_contratante_rntrc=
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
```

Para localizar UUIDs:

```http
GET {{url_api}}/shared/produto-servicos?codigo=CIOT&ativo=true
GET {{url_api}}/crm/tms/ativos
GET {{url_api}}/shared/pessoas?tipo=transportadora&ativo=true&cpf_cnpj={{cpf_cnpj_transportadora}}
GET {{url_api}}/shared/empresas
```

Todas essas consultas usam:

- `Authorization: Bearer {{sanctum_token}}`
- `Accept: application/json`

## Ordem recomendada

1. Obtenha um `sanctum_token` interno valido.
2. Consulte `produto_ciot_uuid`, `tms_uuid` e `transportadora_uuid`.
3. Crie o token central em `POST /lancamento/integracao-tokens`.
4. Salve `data.uuid` em `integracao_token_uuid`.
5. Salve `data.access_token` em `integracao_access_token`.
6. Emita CIOT externo com `Authorization: Bearer {{integracao_access_token}}` e `Accept: application/json`.
7. Se quiser testar fluxo interno via Sanctum, crie tambem o acesso em `POST /lancamento/integracao-acessos`.

## Listar e consultar tokens

Listagem:

```http
GET {{url_api}}/lancamento/integracao-tokens?ativo=true&produto_uuid={{produto_ciot_uuid}}&per_page=20
Authorization: Bearer {{sanctum_token}}
Accept: application/json
```

Filtros aceitos:

- `pessoa_uuid_transportadora`
- `tms_uuid`
- `produto_uuid`
- `ativo`
- `per_page`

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

Resultado esperado da invalidacao: `204 No Content`.

## Criar acesso para teste interno via Sanctum

Este passo e necessario para emissao interna com `sanctum_token`, porque o backend resolve a transportadora contratante pelo acesso ativo do produto e emitente.
Quando o acesso for criado como ativo, a resposta ja devolve `token_type` e `access_token` em texto puro uma unica vez.

```http
POST {{url_api}}/lancamento/integracao-acessos
Authorization: Bearer {{sanctum_token}}
Content-Type: application/json
Accept: application/json
```

Body:

```json
{
  "transportadora_uuid": "{{transportadora_uuid}}",
  "produto_codigo": "CIOT",
  "parametros": {
    "contratante_rntrc": "{{ciot_contratante_rntrc}}"
  },
  "ativo": true
}
```

Resposta esperada:

```json
{
  "data": {
    "uuid": "uuid-do-acesso",
    "transportadora_uuid": "uuid-da-transportadora",
    "produto_uuid": "uuid-do-produto-ciot",
    "produto_codigo": "CIOT",
    "produto_nome": "CIOT",
    "ativo": true,
    "parametros": {
      "contratante_rntrc": "12345678"
    },
    "emitentes": [],
    "token_type": "Bearer",
    "access_token": "token_em_texto_plano",
    "abilities": [
      "lancamento.ciot.store"
    ]
  }
}
```

Regras importantes:

- `access_token` do acesso legacy so aparece na criacao ativa ou em `POST /api/lancamento/integracao-acessos/{uuid}/gerar-token`.
- `show`, `list` e `update` nao retornam o token em texto puro.
- O acesso e vinculado por `transportadora_uuid + produto_codigo`.
- `cpf_cnpj_emitente` na emissao do CIOT deve ser o CPF/CNPJ da propria transportadora vinculada ao acesso ou token.

## Emitir CIOT tipo 1

Use este body para `tipo_viagem = 1`.

Headers para teste externo:

```http
POST {{url_api}}/lancamento/ciot
Authorization: Bearer {{integracao_access_token}}
Content-Type: application/json
Accept: application/json
```

Headers para teste interno:

```http
POST {{url_api}}/lancamento/ciot
Authorization: Bearer {{sanctum_token}}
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

Observacoes sobre o payload:

- o bloco `contratado` permanece no contrato por compatibilidade, mas nao exige cadastro interno previo
- o bloco `motorista` tambem nao exige cadastro interno; o sistema persiste apenas os dados informados na emissao
- o item financeiro do lancamento fica vinculado a `transportadora_uuid` da emitente autorizada pelo token/acesso

Para evitar duplicidade, gere `ciot_documento_numero` novo antes de cada envio. Exemplo de pre-request script:

```javascript
const documento = Date.now().toString().slice(-10);
pm.collectionVariables.set('ciot_documento_numero', documento);
```

## Emitir CIOT tipo 3

Use este body para validar a regra de `tipo_viagem = 3`.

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

Status esperado: `201 Created`.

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

Na emissao externa com token central, o lancamento fica vinculado em `lancamento.lancamento_integracao.integracao_token_uuid`.

## Regras importantes do payload

- `tipo_produto` e normalizado para maiusculo.
- `tipo_viagem` aceita apenas `1` ou `3`.
- `veiculo.placa` e `veiculo.carretas.*.placa` devem estar no formato Mercosul/placa validado pela regex da API.
- `veiculo.carretas` aceita no maximo `3` registros.
- `pagamento.valores` precisa ter pelo menos um item com `tipo = "SD"`.
- `pagamento.valores.*.tipo` nao pode repetir.
- Cada `pagamento.valores.*.tipo` precisa existir em `faturamento.tipo_documento`.
- A soma das parcelas deve bater com a formula:

```text
valor_frete + valor_acrescimo - (gris + irrf + inss + sest + taxa + outros + icms)
```

Para `tipo_viagem = 1`, estes campos sao obrigatorios:

- `data_inicio`
- `destinatario.cpf_cnpj`
- `mercadoria.ncm`
- `mercadoria.peso_carga`
- `codigo_municipio_origem`
- `codigo_municipio_destino`

Nao existe bloqueio por conflito de placa apenas porque outro CIOT aberto usa o mesmo veiculo.

Para `tipo_viagem = 3`, esses mesmos campos devem ficar ausentes ou nulos, e `contratado.categoria` deve ser `TAC` ou conter a ideia de `EQUIPAR...TAC`.

Para `tipo_viagem = 3`, a ANTT exige exclusividade do veiculo no vinculo `TAC-Agregado`:

- o mesmo veiculo nao pode ficar aberto para outro contratante
- a mesma relacao `contratante + contratado + veiculo` admite no maximo `2` CIOTs abertos simultaneos
- CIOT antigo vencido ha mais de `30` dias sem encerramento passa a bloquear nova emissao para o mesmo contratado

## Erros comuns

Autenticacao e token:

- `401 Token invalido.`: Bearer ausente, token inexistente, token Sanctum expirado ou token legado usado no fluxo novo.
- `403 Acesso de integracao inativo.`: token central inativo ou invalidado.
- `403 Token sem acesso ao produto solicitado.`: token central existe, mas nao esta vinculado ao produto `CIOT`.
- `403 Acesso de integracao invalido para o produto.`: transportadora do token nao possui RNTRC valido.

Validacao e dominio:

- `422 Campo 'cpf_cnpj_emitente' nao foi encontrado.`
- `422 Transportadora contratada nao encontrada.`
- `422 Transportadora nao liberada para emissao de ciot.`
- `422 Ciot ja existente para o numero do CT-e.`
- `422 Existe conflito de veiculos em CIOTs abertos.`
- `422 Nao pode haver CIOT pendente anterior para o mesmo contratado + contratante.`
- `422 Transportador invalido na ANTT.`
- `422 Frota invalida na ANTT.`
- `422 Erro de negocio ANTT.`

Validacao de payload:

- falta parcela `SD`
- tipos de parcela duplicados
- tipo de documento inexistente em `faturamento.tipo_documento`
- soma financeira inconsistente
- municipio inexistente em `public.cidades`
- campos proibidos enviados em `tipo_viagem = 3`

## Arquivos de referencia

- Rotas: [routes/api/api_lancamento.php](/home/vinao/api-laravel/routes/api/api_lancamento.php:1)
- Middleware de autenticacao da integracao: [app/Http/Middleware/IntegracaoAcessoAuthenticate.php](/home/vinao/api-laravel/app/Http/Middleware/IntegracaoAcessoAuthenticate.php:1)
- Request CIOT: [app/Http/Requests/Lancamento/Ciot/EmitCiotRequest.php](/home/vinao/api-laravel/app/Http/Requests/Lancamento/Ciot/EmitCiotRequest.php:1)
- Controller de tokens: [app/Http/Controllers/Lancamento/IntegracaoTokenController.php](/home/vinao/api-laravel/app/Http/Controllers/Lancamento/IntegracaoTokenController.php:1)
- Request de criacao de token: [app/Http/Requests/Lancamento/IntegracaoToken/StoreIntegracaoTokenRequest.php](/home/vinao/api-laravel/app/Http/Requests/Lancamento/IntegracaoToken/StoreIntegracaoTokenRequest.php:1)
- Testes de CIOT: [tests/Feature/Lancamento/Ciot/CiotControllerTest.php](/home/vinao/api-laravel/tests/Feature/Lancamento/Ciot/CiotControllerTest.php:1)
- Testes de token central: [tests/Feature/Lancamento/Ciot/IntegracaoTokenControllerTest.php](/home/vinao/api-laravel/tests/Feature/Lancamento/Ciot/IntegracaoTokenControllerTest.php:1)
