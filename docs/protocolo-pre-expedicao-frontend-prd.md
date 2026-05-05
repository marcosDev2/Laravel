# PRD Frontend - Protocolo Pre-expedicao

## Objetivo

Implementar a tela de Pre-expedicao do modulo Protocolo para selecionar protocolos triados, revisar um resumo e preparar a proxima etapa de Expedicao.

No backend atual, Pre-expedicao e uma tela de listagem/selecao/resumo. O endpoint disponivel para selecao por ids nao altera status e nao grava dados.

## Escopo

### Inclui

- Listagem de protocolos elegiveis para Pre-expedicao.
- Busca por codigo, barcode ou lote.
- Selecao multipla de protocolos.
- Consulta de resumo por uuids selecionados.
- Preparacao visual para enviar os protocolos para a tela de Expedicao.

### Nao inclui

- Criar protocolo.
- Editar protocolo.
- Alterar status para `PRE_EXPEDICAO`.
- Vincular transportadora.
- Finalizar envio.

## Rotas

Todas as rotas exigem autenticacao.

- `GET /api/protocolo/pre-expedicao`
- `POST /api/protocolo/pre-expedicao/por-ids`

## Listagem

### Endpoint

`GET /api/protocolo/pre-expedicao`

### Comportamento backend

Lista protocolos com status:

- `TRIAGEM`
- `PRE_EXPEDICAO`

### Query params suportados

- `search`: busca por `codigo`, `barcode` ou codigo do lote.
- `per_page`: quantidade por pagina, maximo 100.

### Uso no front

- Exibir tabela de protocolos elegiveis.
- Permitir selecionar multiplos protocolos.
- Diferenciar visualmente `TRIAGEM` de `PRE_EXPEDICAO`.
- Mostrar quantidade selecionada.
- Habilitar acao de `Revisar selecionados` apenas quando houver selecao.

### Campos principais esperados

- `uuid`
- `codigo`
- `barcode`
- `status`
- `lote_codigo`
- `remetente`
- `transportadora`
- `quantidade_documentos`
- `triado_em`
- `expedido_em`
- `criado_em`

## Consulta Por IDs

### Endpoint

`POST /api/protocolo/pre-expedicao/por-ids`

### Payload

```json
{
  "ids": [
    "2f4ef491-12a9-43e3-a02a-9b5890da7901",
    "4df73c4b-4379-4194-a5b1-152c13156b56"
  ]
}
```

### Validações Backend

- `ids`: obrigatorio, array, minimo 1 item.
- `ids.*`: obrigatorio, uuid valido.

### Comportamento backend

- Busca protocolos pelos uuids enviados.
- Retorna detalhes formatados.
- Nao altera status.
- Nao falha se algum uuid valido nao existir; simplesmente retorna os encontrados.

### Resposta

```json
{
  "data": [
    {
      "uuid": "2f4ef491-12a9-43e3-a02a-9b5890da7901",
      "codigo": "000001",
      "barcode": "0000000000017",
      "status": "TRIAGEM",
      "quantidade_documentos": 2
    }
  ]
}
```

## Fluxo Principal

1. Usuario acessa Pre-expedicao.
2. Front carrega `GET /api/protocolo/pre-expedicao`.
3. Usuario filtra ou seleciona protocolos.
4. Front envia `POST /api/protocolo/pre-expedicao/por-ids` com os uuids selecionados.
5. Front exibe resumo dos selecionados.
6. Usuario segue para Expedicao usando os dados selecionados.

## Estados De UI

### Estado inicial

- Carregar listagem.
- Mostrar loading.

### Estado vazio

- Mostrar `Nenhum protocolo disponivel para pre-expedicao.`

### Estado com selecao

- Mostrar total selecionado.
- Mostrar soma de `quantidade_documentos`, quando disponivel.
- Permitir revisar selecionados.

### Erro 422

- Exibir erro de `ids` quando o array estiver vazio ou algum item nao for uuid valido.

## Validações Frontend Recomendadas

- Nao permitir submit com selecao vazia.
- Enviar somente uuids validos.
- Preservar `codigo` e `barcode` como string.

## Observações Importantes

- Esta tela nao possui endpoint de criacao ou edicao.
- O endpoint `por-ids` e consulta/resumo, nao transicao de status.
- A proxima etapa operacional deve ser tratada no fluxo de Expedicao.
