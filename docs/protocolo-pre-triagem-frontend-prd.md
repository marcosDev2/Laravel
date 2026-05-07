# PRD Frontend - Protocolo Pre-triagem

## Visao Geral

Este documento define o comportamento esperado da experiencia de frontend da etapa de Pre-triagem do modulo Protocolo.

A Pre-triagem e a etapa em que o usuario registra ou consulta protocolos enviados para a APROMS antes da recepcao formal. O backend cria protocolos com status `PRE_TRIAGEM` e gera automaticamente os identificadores operacionais usados no fluxo seguinte.

## Objetivo Do Produto

Permitir que o usuario:

- liste protocolos enviados e recepcionados visiveis na etapa de pre-triagem
- crie um novo protocolo em `PRE_TRIAGEM`
- consulte um protocolo por `codigo`, `barcode`, `uuid` ou selecao
- edite os dados operacionais da pre-triagem
- visualize os anexos declarados no payload da etapa

## Resultado Esperado

Ao concluir a implementacao, o frontend deve permitir operar a etapa sem depender de mocks locais para:

- cadastro manual de protocolo
- consulta de contexto por leitura ou digitacao de codigo
- visualizacao de detalhe
- manutencao dos dados da etapa

## Fora De Escopo

- upload binario real de arquivos
- recepcao APROMS
- triagem documental
- pre-expedicao
- expedicao
- finalizacao

## Usuarios

- operador interno que registra o envio/entrada inicial do protocolo
- operador que consulta protocolos enviados para seguir com recepcao posterior

## Regras De Negocio

- todas as rotas exigem autenticacao
- a criacao gera `uuid`, `codigo` e `barcode` automaticamente
- `codigo` e um identificador visual sequencial com 6 digitos
- `barcode` e uma string numerica com 13 digitos
- `codigo` e `barcode` devem ser tratados como string no frontend
- a listagem da pre-triagem exibe protocolos com status `PRE_TRIAGEM` e `RECEPCIONADO`
- a edicao da pre-triagem mantem o protocolo na etapa `PRE_TRIAGEM`
- os anexos da etapa sao apenas dados declarados em payload e hoje ficam em `dados_envio.pre_triagem.anexos`
- a recepcao posterior usa `barcode`, nao `codigo`

## Rotas Do Frontend

- `GET /api/protocolo/pre-triagem`
- `GET /api/protocolo/pre-triagem/contexto`
- `POST /api/protocolo/pre-triagem`
- `GET /api/protocolo/pre-triagem/{uuid}`
- `PUT /api/protocolo/pre-triagem/{uuid}`

## Jornada Principal

1. Usuario acessa a tela de Pre-triagem.
2. Front carrega a listagem inicial.
3. Usuario pode buscar um protocolo existente ou criar um novo.
4. Ao criar, o backend retorna `codigo` e `barcode` gerados.
5. Front exibe confirmacao e atualiza a lista.
6. Usuario pode abrir o detalhe e editar os dados operacionais.

## Requisitos Funcionais

### 1. Listagem

Endpoint: `GET /api/protocolo/pre-triagem`

Objetivo:

- mostrar protocolos disponiveis para acompanhamento na etapa

Query params suportados:

- `search`: busca por `codigo`, `barcode` ou codigo do lote
- `per_page`: quantidade por pagina, com maximo de 100

Comportamento esperado na UI:

- exibir tabela paginada
- permitir busca textual
- destacar visualmente o `status`
- permitir abrir o detalhe ao clicar em uma linha

Campos principais usados na lista:

- `uuid`
- `codigo`
- `barcode`
- `status`
- `lote_codigo`
- `remetente`
- `transportadora`
- `criado_em`
- `identificado`

### 2. Criacao De Protocolo

Endpoint: `POST /api/protocolo/pre-triagem`

Payload suportado:

```json
{
  "lote_codigo": "LOTE-TESTE",
  "origem": "PORTAL",
  "entregador": "ENTREGADOR TESTE",
  "data_recebimento": "2026-04-30 10:30:00",
  "envelopes_registrados": 2,
  "anexos": [
    {
      "nome": "arquivo-a.pdf"
    }
  ]
}
```

Campos aceitos:

- `item_uuid`: opcional, quando a tela reaproveitar uma selecao externa
- `lote_codigo`: string ate 80 caracteres
- `origem`: string ate 100 caracteres
- `entregador`: string ate 255 caracteres
- `data_recebimento`: data valida para o Laravel
- `envelopes_registrados`: inteiro maior ou igual a 0
- `anexos`: array livre

Comportamento esperado:

- o frontend deve permitir criacao mesmo com payload parcial
- o frontend deve orientar preenchimento dos dados operacionais minimos
- apos sucesso, exibir `codigo` e `barcode` gerados
- permitir copiar o `barcode`

Resposta de referencia:

```json
{
  "data": {
    "uuid": "...",
    "codigo": "000001",
    "barcode": "0000000000017",
    "status": "PRE_TRIAGEM",
    "dados_envio": {
      "pre_triagem": {
        "lote_codigo": "LOTE-TESTE",
        "origem": "PORTAL",
        "entregador": "ENTREGADOR TESTE",
        "envelopes_registrados": 2
      }
    }
  }
}
```

### 3. Edicao

Endpoint: `PUT /api/protocolo/pre-triagem/{uuid}`

Payload:

- mesmo contrato da criacao

Comportamento esperado:

- carregar o detalhe atual antes da edicao
- permitir alterar os campos operacionais da etapa
- manter `codigo` e `barcode` somente leitura
- atualizar a UI com o retorno do backend

### 4. Detalhe

Endpoint: `GET /api/protocolo/pre-triagem/{uuid}`

Comportamento esperado:

- exibir identificadores principais em destaque
- exibir `status`
- exibir `dados_envio.pre_triagem`
- exibir anexos declarados quando existirem
- exibir dados complementares retornados, como `recepcao_protocolo` ou `protocolo_lancamentos`, sem tornar esses blocos obrigatorios para a primeira entrega

### 5. Consulta De Contexto

Endpoint: `GET /api/protocolo/pre-triagem/contexto`

Filtros suportados:

- `codigo`: consulta por `codigo` visual ou `barcode`
- `item_uuid`: busca um item especifico por `uuid`
- `selected_ids`: retorna uma lista pelos uuids selecionados

Regras de resposta:

- com `codigo`, o backend retorna um objeto em `data` ou `null`
- com `item_uuid`, `selected_ids` ou sem filtro, o backend retorna uma lista em `data`
- sem filtros, o backend retorna ate 50 protocolos

Exemplo:

`GET /api/protocolo/pre-triagem/contexto?codigo=0000000000017`

Resposta com `codigo`:

```json
{
  "data": {
    "uuid": "...",
    "codigo": "000001",
    "barcode": "0000000000017",
    "status": "PRE_TRIAGEM"
  }
}
```

Resposta com lista:

```json
{
  "data": [
    {
      "uuid": "...",
      "codigo": "000001",
      "barcode": "0000000000017",
      "status": "PRE_TRIAGEM"
    }
  ]
}
```

## Requisitos De UX

- mostrar loading na carga inicial e nas acoes principais
- preservar busca e pagina atual quando fizer sentido apos fechar modal/detalhe
- evidenciar `codigo` e `barcode` no detalhe e no retorno de criacao
- permitir busca por leitura de codigo de barras ou digitacao manual
- diferenciar visualmente `PRE_TRIAGEM` e `RECEPCIONADO`
- exibir feedback de sucesso apos criar ou salvar

## Estados De Tela

### Estado Inicial

- carregar `GET /api/protocolo/pre-triagem`
- mostrar indicador de carregamento

### Estado Vazio

- mostrar mensagem `Nenhum protocolo em pre-triagem encontrado.`
- exibir acao primaria para criar novo protocolo

### Estado De Sucesso Na Criacao

- mostrar confirmacao visual
- exibir `codigo` e `barcode`
- atualizar a listagem

### Estado De Erro 422

- exibir mensagens por campo retornadas pelo backend
- mapear principalmente:
  - `item_uuid`
  - `lote_codigo`
  - `origem`
  - `entregador`
  - `data_recebimento`
  - `envelopes_registrados`
  - `anexos`

## Validacoes Recomendadas No Frontend

- `lote_codigo`: maximo de 80 caracteres
- `origem`: maximo de 100 caracteres
- `entregador`: maximo de 255 caracteres
- `data_recebimento`: data valida
- `envelopes_registrados`: inteiro maior ou igual a 0
- `anexos`: array de objetos; no contrato atual, preservar ao menos `nome` quando existir

## Criterios De Aceite

1. O frontend consegue listar protocolos da etapa via `GET /api/protocolo/pre-triagem`.
2. O frontend consegue buscar por `codigo`, `barcode` e lote na listagem.
3. O frontend consegue criar um protocolo em `PRE_TRIAGEM` via `POST /api/protocolo/pre-triagem`.
4. O frontend exibe `codigo` e `barcode` retornados sem converter esses valores para numero.
5. O frontend consegue abrir o detalhe via `GET /api/protocolo/pre-triagem/{uuid}`.
6. O frontend consegue editar dados da etapa via `PUT /api/protocolo/pre-triagem/{uuid}`.
7. O frontend consegue consultar contexto por `codigo`, `item_uuid` e `selected_ids`.
8. O frontend trata corretamente o caso em que `contexto` retorna objeto, lista ou `null`.
9. O frontend exibe mensagens de validacao de erro `422` por campo.

## Observacoes Tecnicas

- o contrato atual nao define upload binario nesta etapa
- `anexos` e persistido como parte de `dados_envio.pre_triagem`
- a listagem e o detalhe podem trazer protocolos ja `RECEPCIONADO` dentro do contexto da tela
- para a etapa posterior de recepcao, o frontend deve usar `barcode` com 13 digitos
