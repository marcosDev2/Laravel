# PRD Frontend - Protocolo Finalizacao

## Objetivo

Implementar a tela de Finalizacao do modulo Protocolo para registrar chegada de protocolos por codigo/barcode e finalizar protocolos selecionados.

O fluxo possui dois eventos principais:

- `registrar-chegada`: muda protocolo encontrado para `CHEGOU`.
- `finalizar`: muda protocolos por uuid para `FINALIZADO`.

## Escopo

### Inclui

- Listagem de protocolos em chegada/finalizacao.
- Busca por codigo ou barcode.
- Registro de chegada em lote.
- Finalizacao em lote por uuid.
- Exibicao de contadores retornados pelo backend.

### Nao inclui

- Criacao de protocolo.
- Edicao documental.
- Expedicao.
- Cancelamento.

## Rotas

Todas as rotas exigem autenticacao.

- `GET /api/protocolo/finalizacao`
- `GET /api/protocolo/finalizacao/por-codigo`
- `POST /api/protocolo/finalizacao/registrar-chegada`
- `POST /api/protocolo/finalizacao/finalizar`

## Listagem

### Endpoint

`GET /api/protocolo/finalizacao`

### Comportamento backend

Lista protocolos com status:

- `CHEGOU`
- `FINALIZADO`

### Query params suportados

- `search`: busca por `codigo`, `barcode` ou codigo do lote.
- `per_page`: quantidade por pagina, maximo 100.

### Campos principais esperados

- `uuid`
- `codigo`
- `barcode`
- `status`
- `lote_codigo`
- `remetente`
- `transportadora`
- `quantidade_documentos`
- `chegou_em`
- `finalizado_em`
- `criado_em`

## Busca Por Codigo Ou Barcode

### Endpoint

`GET /api/protocolo/finalizacao/por-codigo?codigo=<valor>`

### Validações Backend

- `codigo`: obrigatorio, string, maximo 80 caracteres.

### Comportamento backend

- Busca por `codigo` ou `barcode`.
- Retorna protocolo detalhado quando encontrado.
- Retorna `data: null` quando nao encontrado.

### Exemplo

`GET /api/protocolo/finalizacao/por-codigo?codigo=0000000000017`

### Resposta encontrada

```json
{
  "data": {
    "uuid": "...",
    "codigo": "000001",
    "barcode": "0000000000017",
    "status": "CHEGOU"
  }
}
```

### Resposta nao encontrada

```json
{
  "data": null
}
```

## Registrar Chegada

### Endpoint

`POST /api/protocolo/finalizacao/registrar-chegada`

### Payload

```json
{
  "codes": [
    "000001",
    "0000000000017"
  ]
}
```

### Validações Backend

- `codes`: obrigatorio, array, minimo 1 item.
- `codes.*`: obrigatorio, string.

### Comportamento backend

- Cada item pode ser `codigo` visual ou `barcode`.
- Se encontrar protocolo e ele nao estiver `CHEGOU`, altera status para `CHEGOU`.
- Se protocolo ja estiver `CHEGOU`, incrementa `alreadyProcessed`.
- Se nao encontrar, adiciona o valor em `missingCodes`.
- Retorna contadores.

### Resposta

```json
{
  "updated": 1,
  "alreadyProcessed": 0,
  "missingCodes": []
}
```

## Finalizar

### Endpoint

`POST /api/protocolo/finalizacao/finalizar`

### Payload

```json
{
  "uuids": [
    "2f4ef491-12a9-43e3-a02a-9b5890da7901"
  ]
}
```

### Validações Backend

- `uuids`: obrigatorio, array, minimo 1 item.
- `uuids.*`: obrigatorio, uuid valido.

### Comportamento backend

- Busca cada protocolo por uuid.
- Se encontrar, altera status para `FINALIZADO`.
- Salva `dados_envio.finalizacao.finalizado_em`.
- Inativa lancamentos vinculados ao protocolo.
- Se algum uuid valido nao existir, ele e ignorado e contado em `ignored`.

### Resposta

```json
{
  "updated": 1,
  "ignored": 0
}
```

## Fluxo De Chegada

1. Usuario escaneia ou digita um codigo/barcode.
2. Front adiciona valor em uma lista local de `codes`.
3. Usuario confirma chegada.
4. Front envia `POST /api/protocolo/finalizacao/registrar-chegada`.
5. Front exibe `updated`, `alreadyProcessed` e `missingCodes`.
6. Front atualiza listagem.

## Fluxo De Finalizacao

1. Usuario acessa listagem de Finalizacao.
2. Front carrega `GET /api/protocolo/finalizacao`.
3. Usuario seleciona protocolos com status `CHEGOU`.
4. Front envia `POST /api/protocolo/finalizacao/finalizar` com `uuids`.
5. Front exibe contadores `updated` e `ignored`.
6. Front atualiza listagem.

## Estados De UI

### Estado inicial

- Carregar listagem de finalizacao.

### Estado vazio

- Mostrar `Nenhum protocolo em finalizacao encontrado.`

### Registro de chegada concluido

- Mostrar quantidade atualizada.
- Mostrar ja processados.
- Mostrar nao encontrados, se houver.

### Finalizacao concluida

- Mostrar quantidade finalizada.
- Mostrar ignorados, se houver.

### Erro 422

- Em chegada, exibir erros de `codes`.
- Em finalizacao, exibir erros de `uuids`.

## Validações Frontend Recomendadas

- Nao enviar `codes` vazio.
- Nao enviar `uuids` vazio.
- Validar formato uuid no front para finalizacao.
- Preservar `codigo` e `barcode` como string.
- Para acao de finalizar, priorizar selecao de protocolos com status `CHEGOU`.

## Observações Importantes

- `registrar-chegada` aceita codigo visual ou barcode.
- `finalizar` usa uuid, nao codigo/barcode.
- O backend atual nao restringe explicitamente a finalizacao a status `CHEGOU`; o front deve restringir a UI para evitar finalizacao indevida.
- Protocolos finalizados ficam com status `FINALIZADO` e deixam de ser considerados ativos no dominio.
