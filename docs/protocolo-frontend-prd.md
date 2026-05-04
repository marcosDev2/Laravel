# PRD: Frontend do Modulo de Protocolo

Este documento descreve o que o frontend precisa implementar para consumir o modulo de Protocolo ja entregue no backend.

## Objetivo

Permitir que o frontend navegue, crie, edite e acompanhe o fluxo completo de protocolos:

- lote
- recepcao
- pre-triagem
- triagem
- pre-expedicao
- expedicao
- finalizacao

## Escopo entregue pelo backend

O backend passou a expor rotas autenticadas em `/api/protocolo/*` para:

- consultar health do modulo
- gerenciar lotes
- gerenciar protocolos base
- executar as etapas do fluxo
- consultar contexto e detalhes do protocolo
- validar existencia de codigo de barras para selects
- finalizar protocolos e registrar chegada por codigo

## Regras gerais para o frontend

- todas as rotas exigem `auth:sanctum`
- `uuid` e o identificador visual e tecnico principal
- `codigo` e o identificador de negocio exibido na tela
- `barcode` e gerado no backend nos fluxos de criacao e deve ser tratado como string
- listas paginadas usam a resposta padrao do projeto com `data` e `meta`
- o frontend nao deve recalcular barcode ou status localmente
- `status` e a fonte oficial do estado do protocolo; flags booleanas antigas devem ser tratadas apenas como compatibilidade enquanto existirem
- o frontend deve recarregar o detalhe apos criar ou editar qualquer etapa

## Modulos e telas

### 1. Health do modulo

Rota:

- `GET /api/protocolo/health`

Uso:

- validacao rapida do modulo em ambiente de teste
- nao precisa de tela propria, pode alimentar um check tecnico

### 2. Consulta de Codigo de Barras

Rota:

- `GET /api/protocolo/codigos-barras/existe?codigo=7891234567890`

Resposta:

```json
{
  "data": {
    "codigo": "7891234567890",
    "exists": true
  }
}
```

Uso:

- validar no frontend se um codigo de barras informado ja existe em protocolo

### 3. Lotes

Rotas:

- `GET /api/protocolo/lotes`
- `POST /api/protocolo/lotes`
- `GET /api/protocolo/lotes/{uuid}`
- `PUT /api/protocolo/lotes/{uuid}`
- `PATCH /api/protocolo/lotes/{uuid}`
- `DELETE /api/protocolo/lotes/{uuid}`

Campos do lote:

- `codigo`

Regras:

- `codigo` e obrigatorio
- o backend normaliza o valor com `trim`
- `codigo` precisa ser unico

Tela sugerida:

- listagem de lotes
- formulario de criacao/edicao
- detalhe simples do lote com quantidade de protocolos vinculados

### 4. Protocolos base

Rotas:

- `GET /api/protocolo/protocolos`
- `POST /api/protocolo/protocolos`
- `GET /api/protocolo/protocolos/{uuid}`
- `PUT /api/protocolo/protocolos/{uuid}`
- `PATCH /api/protocolo/protocolos/{uuid}`
- `DELETE /api/protocolo/protocolos/{uuid}`

Campos relevantes:

- `lote_uuid`
- `codigo`
- `barcode`
- `status`
- `pessoa_remetente_uuid`
- `pessoa_destinatario_uuid`
- `data_criacao`
- `observacoes`

O que a listagem devolve:

- `uuid`
- `codigo`
- `lote_codigo`
- `barcode`
- `remetente`
- `dados_envio`
- `identificado`
- `status`
- `transportadora`
- `quantidade_documentos`
- `observacoes`
- `criado_em`
- `finalizado_em`
- `enviado_em`
- `recepcionado_em`
- `triado_em`
- `expedido_em`
- `chegou_em`
- `cancelado_em`

Observacao de contrato:

- `status` e a fonte oficial do estado. Campos booleanos legados como `cancelado`, `finalizado`, `recepcao`, `pre_triagem`, `triagem`, `expedicao` e `despacho` nao fazem parte do contrato novo.

Estados canonicos:

- `ABERTO`
- `RECEPCIONADO`
- `PRE_TRIAGEM`
- `TRIAGEM`
- `PRE_EXPEDICAO`
- `EXPEDICAO`
- `CHEGOU`
- `FINALIZADO`
- `CANCELADO`

Tela sugerida:

- lista geral de protocolos
- filtro por `codigo`, `barcode` e `lote_uuid`
- detalhe com abas por etapa

## Fluxo por etapa

### 5. Recepcao

Rotas:

- `GET /api/protocolo/recepcao`
- `POST /api/protocolo/recepcao`
- `GET /api/protocolo/recepcao/{uuid}`
- `PUT /api/protocolo/recepcao/{uuid}`

Filtro da listagem:

- protocolos com status `RECEPCIONADO`

Payload de criacao/edicao:

- `quantidade_total`
- `via_recebimento`
- `nome_entregador`
- `documento_entregador`
- `funcionario_responsavel_uuid`
- `observacoes`
- `envelopes_identificados`
- `identificado` apenas na edicao

`envelopes_identificados` deve ser `string[]` somente com barcodes de 13 digitos de protocolos enviados, como `["0000001000016"]`, para recepcionar protocolos existentes.

Todos os protocolos precisam existir e estar enviados (`PRE_TRIAGEM`). A resposta de criacao retorna `data` como lista dos protocolos atualizados.

Comportamento da tela:

- criar recepcao e, depois do sucesso, abrir o detalhe dos protocolos retornados
- exibir bloco de dados da recepcao no detalhe

Para selects de responsavel interno da APROMS, usar `GET /api/protocolo/usuarios-internos`.

### 6. Pre-triagem

Rotas:

- `GET /api/protocolo/pre-triagem`
- `GET /api/protocolo/pre-triagem/contexto`
- `POST /api/protocolo/pre-triagem`
- `GET /api/protocolo/pre-triagem/{uuid}`
- `PUT /api/protocolo/pre-triagem/{uuid}`

Filtro da listagem:

- protocolos com status `RECEPCIONADO` e `PRE_TRIAGEM`

Payload:

- `item_uuid`
- `lote_codigo`
- `origem`
- `entregador`
- `data_recebimento`
- `envelopes_registrados`
- `anexos`

Comportamento da tela:

- usar `contexto` para buscar um protocolo por `codigo`, `item_uuid` ou selecao
- permitir visualizacao dos anexos extras quando existirem em `dados_envio`

### 7. Triagem

Rotas:

- `GET /api/protocolo/triagem`
- `GET /api/protocolo/triagem/contexto`
- `GET /api/protocolo/triagem/documentos-extras`
- `POST /api/protocolo/triagem`
- `GET /api/protocolo/triagem/{uuid}`
- `PUT /api/protocolo/triagem/{uuid}`

Filtro da listagem:

- protocolos com status `TRIAGEM`

Payload:

- `codigo`
- `barcode`
- `remetente`
- `documents`

Comportamento da tela:

- permitir leitura por barcode ou codigo
- exibir os documentos extras a partir do retorno do backend

### 8. Pre-expedicao

Rotas:

- `GET /api/protocolo/pre-expedicao`
- `POST /api/protocolo/pre-expedicao/por-ids`

Filtro da listagem:

- protocolos com status `TRIAGEM` e `PRE_EXPEDICAO`

Payload do endpoint por ids:

- `ids: string[]`

Comportamento da tela:

- selecionar varios protocolos para compor a pre-expedicao
- mostrar resumo antes de enviar para a expedicao

### 9. Expedicao

Rotas:

- `GET /api/protocolo/expedicao`
- `GET /api/protocolo/expedicao/contexto`
- `GET /api/protocolo/expedicao/contexto/por-codigo`
- `GET /api/protocolo/expedicao/documentos-extras`
- `POST /api/protocolo/expedicao`
- `POST /api/protocolo/expedicao/sem-identificacao`
- `GET /api/protocolo/expedicao/{uuid}`
- `PUT /api/protocolo/expedicao/{uuid}`

Filtro da listagem:

- protocolos com status `EXPEDICAO` e `PRE_EXPEDICAO`

Payload de criacao/edicao:

- `codigo`
- `barcode`
- `documents`
- `transportadora_uuid`
- `quantidade_documentos`

Payload sem identificacao:

- `remetente`
- `observacoes`

Comportamento da tela:

- permitir busca por codigo ou barcode
- usar o contexto para preencher os dados do protocolo antes de expedir
- exibir a transportadora vinculada quando houver

### 10. Finalizacao

Rotas:

- `GET /api/protocolo/finalizacao`
- `GET /api/protocolo/finalizacao/por-codigo`
- `POST /api/protocolo/finalizacao/finalizar`
- `POST /api/protocolo/finalizacao/registrar-chegada`

Filtro da listagem:

- protocolos com status `CHEGOU` e `FINALIZADO`

Payloads:

- finalizar: `uuids: string[]`
- registrar chegada: `codes: string[]`

Comportamento da tela:

- permitir localizar protocolo por codigo
- exibir acao de registrar chegada em lote
- exibir acao de finalizar em lote

## Detalhe do protocolo

O detalhe do protocolo deve exibir:

- `uuid`
- `codigo`
- `barcode`
- `status`
- `lote_codigo`
- `remetente`
- `transportadora`
- `quantidade_documentos`
- `observacoes`
- `dados_envio`
- `recepcao_protocolo`
- `protocolo_lancamentos`
- datas de evento: `criado_em`, `enviado_em`, `recepcionado_em`, `triado_em`, `expedido_em`, `chegou_em`, `finalizado_em`, `cancelado_em`

Regras de UI:

- se `recepcao_protocolo` existir, renderizar bloco expandido da recepcao
- se `protocolo_lancamentos` existir, renderizar tabela de itens vinculados
- se `dados_envio` estiver vazio, mostrar estado neutro, nao erro

## Estados visuais sugeridos

- `RECEPCIONADO`
- `PRE_TRIAGEM`
- `TRIAGEM`
- `PRE_EXPEDICAO`
- `EXPEDICAO`
- `CHEGOU`
- `FINALIZADO`

## Resposta esperada pelo frontend

### Criacao/edicao

O backend responde no formato:

```json
{
  "data": {
    "uuid": "...",
    "codigo": "000001",
    "barcode": "0000000000012",
    "status": "RECEPCIONADO"
  }
}
```

### Listagem

Retorna paginacao padrao do projeto com `data` e `meta`.

## Ambiente de teste

O banco pode ser populado com seeds do fluxo inteiro do protocolo.

Isso deixa disponiveis dados para testar:

- recepcao
- pre-triagem
- triagem
- pre-expedicao
- expedicao
- chegada
- finalizacao

## Critérios de aceite

1. O frontend consegue listar lotes e protocolos.
2. O frontend consegue criar e editar recepcao, pre-triagem, triagem e expedicao.
3. O frontend consegue executar finalizacao e registrar chegada em lote.
4. O frontend exibe detalhe completo do protocolo com dados de relacionamento.
5. O frontend nao depende de calculo local de barcode ou status.
