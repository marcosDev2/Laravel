# Guia de teste da integracao CIOT no Postman

Este documento descreve como testar a integracao de emissao de CIOT no Postman usando a collection [postman/lancamento_ciot.postman_collection.json](/home/vinao/api-laravel/postman/lancamento_ciot.postman_collection.json).

## Importacao pronta local

Para testar diretamente no ambiente local atual, importe a collection [postman/lancamento_ciot_pronto_com_credenciais.postman_collection.json](/home/vinao/api-laravel/postman/lancamento_ciot_pronto_com_credenciais.postman_collection.json).

Essa collection ja vem com:

- `url_api = http://localhost:8080/api`
- token Bearer de integracao para o acesso `803e206c-1aee-4b32-8fcc-5404a1d9da8e`
- emitente autorizado `95711768518386`
- transportadora contratante `93416eb5-a325-4abe-8de8-15e37e3f5b15`
- contratado local valido `34785455916596`
- body tipo `1` com documento numerico, municipios existentes, parcelas `AD` e `SD`, CPF/CNPJ validos e formula de pagamento fechando em `1000`

O arquivo pronto contem credencial local e esta no `.gitignore`; use para teste local, nao para versionamento.

## Objetivo

Cobrir os dois fluxos suportados pela API:

1. emissao interna com token Sanctum
2. emissao externa com token de integracao

## Rotas envolvidas

- `POST /api/lancamento/integracao-acessos`
- `PATCH /api/lancamento/integracao-acessos/{uuid}`
- `POST /api/lancamento/integracao-acessos/{uuid}/gerar-token`
- `DELETE /api/lancamento/integracao-acessos/{uuid}`
- `POST /api/lancamento/ciot`

## Pre-requisitos

- A variavel `url_api` deve apontar para a API ja com o prefixo `/api`.
  Exemplo: `http://localhost/api`
- A variavel `sanctum_token` deve ser um Bearer token interno valido.
- O produto `CIOT` deve existir em `comercial.produto_servicos`.
- `transportadora_uuid` deve ser o `pessoa_uuid` da transportadora contratante.
- `emitente_uuid` deve ser o `uuid` da empresa permitida no acesso de integracao.
- O RNTRC informado em `ciot_contratante_rntrc` deve ser da transportadora contratante.
- Para emissao real, a configuracao `services.antt.*` precisa estar valida no ambiente.

## Variaveis da collection

Preencha pelo menos estas variaveis antes de executar a collection:

- `url_api`
- `sanctum_token`
- `transportadora_uuid`
- `emitente_uuid`
- `ciot_contratante_rntrc`
- `ciot_emitente_cpf_cnpj`
- `ciot_contratado_cpf_cnpj`
- `ciot_contratado_nome`
- `ciot_contratado_rntrc`
- `ciot_motorista_cpf`
- `ciot_motorista_nome`
- `ciot_motorista_celular`

A collection preenche automaticamente estas variaveis conforme as requisicoes executadas:

- `integracao_acesso_uuid`
- `integracao_access_token`
- `ciot_documento_numero`
- `lancamento_uuid`
- `ciot_numero`
- `inteiro_base`

## Ordem recomendada de execucao

1. Importe a collection `postman/lancamento_ciot.postman_collection.json`.
2. Configure as variaveis obrigatorias da collection.
3. Execute `Integracao Acessos (Sanctum) / Criar Acesso`.
4. Execute `Integracao Acessos (Sanctum) / Gerar Token`.
5. Teste `CIOT / Emitir Tipo 1 (Sanctum)` para fluxo interno.
6. Teste `CIOT / Emitir Tipo 1 (Token de Integracao)` para fluxo externo.

## 1. Criar acesso de integracao

Use a requisicao `Integracao Acessos (Sanctum) / Criar Acesso`.

Exemplo de body:

```json
{
  "transportadora_uuid": "{{transportadora_uuid}}",
  "produto_codigo": "CIOT",
  "emitente_uuids": [
    "{{emitente_uuid}}"
  ],
  "parametros": {
    "contratante_rntrc": "{{ciot_contratante_rntrc}}"
  },
  "ativo": true
}
```

Resultado esperado:

- status `201`
- `data.uuid` preenchido
- `data.produto_codigo = "CIOT"`
- `data.parametros.contratante_rntrc` preenchido com o RNTRC enviado

Observacoes:

- a API normaliza `produto_codigo` para maiusculo
- a API remove caracteres nao numericos de `parametros.contratante_rntrc`
- nao pode existir outro acesso ativo para a mesma `transportadora_uuid` e o mesmo produto

## 2. Gerar token de integracao

Use a requisicao `Integracao Acessos (Sanctum) / Gerar Token`.

Resultado esperado:

- status `201`
- `data.token_type = "Bearer"`
- `data.access_token` preenchido
- `data.abilities` contendo `lancamento.ciot.store`

Observacoes:

- o token em texto plano so e retornado nessa operacao
- ao gerar um novo token, o anterior e revogado
- a collection salva o token em `integracao_access_token`

## 3. Emitir CIOT com Sanctum

Use a requisicao `CIOT / Emitir Tipo 1 (Sanctum)`.

Cabecalho esperado:

```text
Authorization: Bearer {{sanctum_token}}
Content-Type: application/json
```

Exemplo de body:

```json
{
  "tipo_produto": "ciot",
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
    "rntrc": "055851544",
    "carretas": [
      {
        "placa": "AWJ9E50",
        "rntrc": "055851544"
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

Resultado esperado:

- status `201`
- `data.lancamento_uuid` preenchido
- `data.lancamento_item_uuids` com os itens gerados
- `data.ciot_numero` preenchido
- `data.inteiro_base` preenchido
- `data.protocolo_antt` preenchido quando a ANTT retornar protocolo
- `data.tipo_operacao` preenchido

## 4. Emitir CIOT com token de integracao

Use a requisicao `CIOT / Emitir Tipo 1 (Token de Integracao)`.

Cabecalho esperado:

```text
Authorization: Bearer {{integracao_access_token}}
Content-Type: application/json
```

Observacoes:

- essa rota e a mesma: `POST /api/lancamento/ciot`
- a diferenca esta apenas no token usado
- o token precisa ter a ability `lancamento.ciot.store`
- o acesso precisa estar ativo e vinculado ao produto `CIOT`

## Regras importantes do payload

- `tipo_viagem` aceita apenas `1` ou `3`
- para `tipo_viagem = 1`, estes campos passam a ser obrigatorios:
  - `data_inicio`
  - `destinatario.cpf_cnpj`
  - `mercadoria.ncm`
  - `mercadoria.peso_carga`
  - `codigo_municipio_origem`
  - `codigo_municipio_destino`
- para `tipo_viagem = 3`, esses mesmos campos devem ficar ausentes ou nulos
- `contratado.categoria` deve ser compativel com a regra do tipo 3
- `veiculo.carretas` aceita no maximo `3` registros
- `pagamento.valores` precisa ter pelo menos um item com `tipo = "SD"`
- os tipos em `pagamento.valores.*.tipo` nao podem repetir
- a soma das parcelas deve bater com a formula do frete validada pela API

## Erros comuns

### Autenticacao e autorizacao

- `401 Token invalido.`
  - token revogado, expirado, mal copiado ou inexistente
- `403 Acesso de integracao inativo.`
  - o acesso foi inativado ou removido logicamente
- `403 Token sem acesso permitido para esta rota.`
  - o token nao tem a ability `lancamento.ciot.store`
- `403 Token sem acesso ao produto solicitado.`
  - o token pertence a outro produto

### Regras de negocio

- `422 Transportador invalido na ANTT.`
- `422 Frota invalida na ANTT.`
- `422 Erro de negocio ANTT.`
- `422 Ciot ja existente para o numero do CT-e.`
- `422 Nao pode haver CIOT pendente anterior para o mesmo contratado + contratante.`

### Validacao de payload

- erro em `pagamento.valores`
  - falta parcela `SD`
  - tipos duplicados
  - formula financeira inconsistente
- erro em `veiculo.carretas`
  - mais de 3 carretas enviadas

## Dicas de uso no Postman

- execute primeiro as requisicoes de `Integracao Acessos (Sanctum)` para popular as variaveis automaticamente
- a collection gera um `ciot_documento_numero` novo antes da emissao para evitar repeticao simples
- se precisar testar um novo token, rode `Gerar Token` novamente antes de chamar a emissao externa
- se quiser invalidar o acesso, execute `Inativar Acesso`

## Arquivos de referencia

- Collection: [postman/lancamento_ciot.postman_collection.json](/home/vinao/api-laravel/postman/lancamento_ciot.postman_collection.json)
- Rota: [routes/api/api_lancamento.php](/home/vinao/api-laravel/routes/api/api_lancamento.php:8)
- Request de validacao: [app/Http/Requests/Lancamento/Ciot/EmitCiotRequest.php](/home/vinao/api-laravel/app/Http/Requests/Lancamento/Ciot/EmitCiotRequest.php:9)
- Testes do fluxo: [tests/Feature/Lancamento/Ciot/CiotControllerTest.php](/home/vinao/api-laravel/tests/Feature/Lancamento/Ciot/CiotControllerTest.php:29)
