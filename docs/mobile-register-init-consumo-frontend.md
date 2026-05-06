# Mobile Register Init - Consumo de Documentos Liberados

## Objetivo

Este documento concentra, em um unico lugar, tudo que o frontend mobile precisa para implementar o consumo de documentos liberados no modulo `MobileRegisterInit`.

Escopo deste arquivo:

- consulta de tipos de pagamento
- consulta de parametros do consumo
- listagem de documentos liberados
- consumo de documento liberado
- regras especificas de `SD` e `AD`

## Rotas Envolvidas

- `GET /api/mobile-register-init/tipos-pagamento-consumo`
- `GET /api/mobile-register-init/me/pix`
- `GET /api/mobile-register-init/me/dados-bancarios`
- `GET /api/mobile-register-init/me/max-consumo-dia`
- `GET /api/mobile-register-init/me/documentos-liberados`
- `GET /api/mobile-register-init/me/documentos-liberados/{lancamento_item_uuid}/parametros-consumo`
- `POST /api/mobile-register-init/me/documentos-liberados/{lancamento_item_uuid}/consumir`

## Fluxo Recomendado

Quando o app for consumir um documento liberado:

1. listar os documentos com `GET /api/mobile-register-init/me/documentos-liberados`
2. se a tela precisar apenas do limite diario global, buscar:
   - `GET /api/mobile-register-init/me/max-consumo-dia`
3. ao entrar no detalhe de um documento, buscar:
   - `GET /api/mobile-register-init/tipos-pagamento-consumo`
   - `GET /api/mobile-register-init/me/documentos-liberados/{lancamento_item_uuid}/parametros-consumo`
   - `GET /api/mobile-register-init/me/pix`
   - `GET /api/mobile-register-init/me/dados-bancarios`
4. exibir os parametros retornados para o usuario
5. montar o payload de consumo conforme o tipo do documento e o meio de pagamento escolhido
6. enviar `POST /api/mobile-register-init/me/documentos-liberados/{lancamento_item_uuid}/consumir`

## 1. Tipos de Pagamento

### `GET /api/mobile-register-init/tipos-pagamento-consumo`

Resposta:

```json
{
  "data": [
    {
      "value": "pix",
      "label": "PIX"
    },
    {
      "value": "deposito_conta",
      "label": "Depósito em conta"
    }
  ]
}
```

## 2. Documentos Liberados

### `GET /api/mobile-register-init/me/documentos-liberados`

Resposta por item:

- `lancamento_uuid`
- `lancamento_item_uuid`
- `tipo_documento_nome`
- `tipo_documento_sigla`
- `cte`
- `valor`

Exemplo:

```json
{
  "data": [
    {
      "lancamento_uuid": "uuid-do-lancamento",
      "lancamento_item_uuid": "uuid-do-item",
      "tipo_documento_nome": "ADIANTAMENTO",
      "tipo_documento_sigla": "AD",
      "cte": "CTE-12345",
      "valor": "900.00"
    }
  ]
}
```

## 3. Max Consumo Dia

### `GET /api/mobile-register-init/me/max-consumo-dia`

Objetivo:

- informar o limite diario global de consumo da pessoa autenticada
- informar quantas solicitacoes a pessoa ja fez no dia

Resposta:

```json
{
  "data": {
    "max_consumos_dia": 2,
    "qtd_solicitacoes_realizadas_hoje": 1
  }
}
```

### Quando usar

- quando a tela precisa apenas mostrar o limite diario total do usuario
- quando ainda nao existe um documento selecionado

### Regras atuais

- a rota considera sempre a pessoa vinculada ao usuario autenticado
- o valor e global por pessoa
- `qtd_solicitacoes_realizadas_hoje` considera todos os consumos feitos pela pessoa no dia
- o retorno nao depende de produto nem de documento liberado
- se nao houver configuracao ativa, o backend pode retornar `null`

## 4. Parametros do Consumo

### `GET /api/mobile-register-init/me/documentos-liberados/{lancamento_item_uuid}/parametros-consumo`

Objetivo:

- informar a taxa do usuario
- informar a quantidade maxima diaria de solicitacoes
- informar quantas solicitacoes ele ja fez no dia
- informar o valor maximo permitido por solicitacao para aquele documento

Resposta:

```json
{
  "data": {
    "taxa": "0.80",
    "qtd_maxima_solicitacoes_dia": 2,
    "qtd_solicitacoes_realizadas_hoje": 1,
    "valor_maximo_por_solicitacao": "35000.00"
  }
}
```

### Como o frontend deve usar

- exibir `taxa`
- exibir `qtd_maxima_solicitacoes_dia`
- exibir `qtd_solicitacoes_realizadas_hoje`
- exibir `valor_maximo_por_solicitacao`
- quando o documento for `AD`, usar esse retorno para orientar o preenchimento de `valor_consumo`

### Regras atuais

- a rota considera sempre a pessoa vinculada ao usuario autenticado
- o documento precisa estar disponivel para consumo para esse parceiro
- a `taxa` e o `max_consumos_total` sao resolvidos pela configuracao ativa do parceiro para o produto do documento
- `qtd_maxima_solicitacoes_dia` e global por pessoa
- `qtd_solicitacoes_realizadas_hoje` considera todos os consumos que a pessoa ja fez no dia, independente do produto
- `valor_maximo_por_solicitacao` nunca ultrapassa o valor do documento
- regra atual de teto por tipo:
  - `SD`: ate `25000.00`
  - demais tipos: ate `35000.00`

## 5. Consumo do Documento

### `POST /api/mobile-register-init/me/documentos-liberados/{lancamento_item_uuid}/consumir`

O payload e sempre JSON.

### Campos base

- `tipo_pagamento`: obrigatorio
- `pix_uuid`: obrigatorio quando `tipo_pagamento = pix`
- `dado_bancario_uuid`: obrigatorio quando `tipo_pagamento = deposito_conta`
- `peso_chegada`: condicional para `SD`
- `valor_consumo`: obrigatorio para `AD`

## 6. Exemplos de Payload

### 5.1. Documento `SD` com PIX

Use quando o documento for saldo e o app precisar informar o peso de chegada no consumo.

```json
{
  "tipo_pagamento": "pix",
  "pix_uuid": "uuid-da-chave-pix",
  "peso_chegada": 123.45
}
```

### 5.2. Documento `SD` com PIX sem reenviar peso

Use quando a transportadora ja informou `peso_chegada` na liberacao do documento.

```json
{
  "tipo_pagamento": "pix",
  "pix_uuid": "uuid-da-chave-pix"
}
```

### 5.3. Documento `AD` com PIX e consumo parcial

```json
{
  "tipo_pagamento": "pix",
  "pix_uuid": "uuid-da-chave-pix",
  "valor_consumo": 300.25
}
```

### 5.4. Documento `AD` com deposito em conta

```json
{
  "tipo_pagamento": "deposito_conta",
  "dado_bancario_uuid": "uuid-da-conta",
  "valor_consumo": 700.00
}
```

## 7. Regras de Validacao

### Meio de pagamento

- `tipo_pagamento` e obrigatorio
- quando `tipo_pagamento = pix`, enviar `pix_uuid`
- quando `tipo_pagamento = deposito_conta`, enviar `dado_bancario_uuid`
- nao enviar `pix_uuid` junto com `dado_bancario_uuid`
- a chave PIX precisa pertencer ao usuario autenticado e estar ativa
- a conta bancaria precisa pertencer ao usuario autenticado e estar ativa

### Regra para `SD`

- `peso_chegada` so faz sentido para documento `SD`
- se o documento `SD` ainda nao tiver `peso_chegada` salvo, o campo e obrigatorio no consumo
- se o documento `SD` ja tiver `peso_chegada` informado na liberacao da transportadora, o app pode omitir esse campo

### Regra para `AD`

- `valor_consumo` e obrigatorio
- `valor_consumo` pode ser parcial
- `valor_consumo` nao pode ser maior que o valor disponivel do documento
- para tipos diferentes de `AD`, nao enviar `valor_consumo`

## 8. Efeito do Consumo

### Quando o documento for `AD`

- o backend grava o valor realmente consumido
- o consumo pode ser parcial
- quando for parcial, o item preserva saldo residual internamente

### Quando o documento for `SD`

- o backend registra o consumo usando o valor total do documento
- o campo relevante adicional e `peso_chegada`

## 8. Resposta de Sucesso do Consumo

```json
{
  "data": {
    "sucesso": "Cadastro realizado com sucesso!"
  }
}
```

## 9. Resumo para Implementacao

- sempre buscar os parametros do documento antes de consumir
- sempre listar PIX e contas do proprio usuario autenticado
- em `AD`, sempre enviar `valor_consumo`
- em `SD`, enviar `peso_chegada` apenas quando ele ainda nao existir no documento
- exibir para o usuario:
  - taxa
  - quantidade maxima diaria
  - quantidade ja usada no dia
  - valor maximo por solicitacao
