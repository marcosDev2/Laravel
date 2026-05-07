# PRD Frontend - Protocolo Triagem

## Objetivo

Implementar a tela de Triagem do modulo Protocolo para consultar, registrar e editar informacoes documentais de protocolos em status `TRIAGEM`.

Nesta etapa o front trabalha principalmente com codigo/barcode, remetente e documentos associados ao protocolo.

## Escopo

### Inclui

- Listagem de protocolos em Triagem.
- Criacao manual de protocolo em Triagem.
- Edicao de dados de Triagem.
- Consulta de contexto por codigo, barcode, uuid selecionado ou lista de uuids.
- Consulta de documentos extras.
- Detalhe do protocolo.

### Nao inclui

- Recepcao APROMS.
- Selecao de pre-expedicao.
- Expedicao com transportadora.
- Finalizacao.
- Upload binario de documentos.

## Rotas

Todas as rotas exigem autenticacao.

- `GET /api/protocolo/triagem`
- `GET /api/protocolo/triagem/contexto`
- `GET /api/protocolo/triagem/documentos-extras`
- `POST /api/protocolo/triagem`
- `GET /api/protocolo/triagem/{uuid}`
- `PUT /api/protocolo/triagem/{uuid}`

## Listagem

### Endpoint

`GET /api/protocolo/triagem`

### Comportamento backend

Lista protocolos com status `TRIAGEM`.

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
- `dados_envio`
- `triado_em`
- `criado_em`

## Criacao

### Endpoint

`POST /api/protocolo/triagem`

### Payload

```json
{
  "codigo": "TRIAGEM",
  "barcode": "7891234567890",
  "remetente": "REMETENTE TESTE",
  "documents": [
    {
      "numero": "DOC-1"
    }
  ]
}
```

### Campos

- `codigo`: string ate 80 caracteres. O backend aceita, mas para protocolos novos ele gera o codigo sequencial final automaticamente.
- `barcode`: string ate 20 caracteres. O backend aceita, mas para protocolos novos ele gera o barcode final automaticamente.
- `remetente`: string ate 255 caracteres.
- `documents`: array livre com os documentos da triagem.

### Comportamento backend

- Cria protocolo com status `TRIAGEM`.
- Gera `codigo` sequencial visual de 6 digitos.
- Gera `barcode` numerico de 13 digitos.
- Salva o payload em `dados_envio.triagem`.
- Preenche `triado_em` na transicao de status.

### Resposta de sucesso

Status HTTP: `201 Created`

```json
{
  "data": {
    "uuid": "...",
    "codigo": "000001",
    "barcode": "0000000000017",
    "status": "TRIAGEM",
    "remetente": "REMETENTE TESTE",
    "dados_envio": {
      "triagem": {
        "documents": [
          {
            "numero": "DOC-1"
          }
        ]
      }
    }
  }
}
```

## Edicao

### Endpoint

`PUT /api/protocolo/triagem/{uuid}`

### Payload

```json
{
  "codigo": "TRIAGEM",
  "barcode": "7891234567890",
  "remetente": "REMETENTE ATUALIZADO",
  "documents": [
    {
      "numero": "DOC-1",
      "status": "VALIDADO"
    }
  ]
}
```

### Comportamento backend

- Atualiza o protocolo informado.
- Mantem/aplica status `TRIAGEM`.
- Mescla o payload em `dados_envio.triagem`.
- Atualiza `triado_em` se ainda nao existir.

## Contexto

### Endpoint

`GET /api/protocolo/triagem/contexto`

### Query params suportados

- `codigo`: codigo visual ou barcode.
- `item_uuid`: uuid de um protocolo especifico.
- `selected_ids`: lista de uuids selecionados.

### Regras

- Com `codigo`, retorna objeto unico ou `null`.
- Com `item_uuid`, `selected_ids` ou sem filtro, retorna lista.
- Sem filtros, retorna ate 50 protocolos.

### Exemplo

`GET /api/protocolo/triagem/contexto?codigo=0000000000017`

## Documentos Extras

### Endpoint

`GET /api/protocolo/triagem/documentos-extras`

### Query params suportados

- `codigo`: codigo visual ou barcode.
- `item_uuid`: uuid do protocolo.

### Comportamento backend

Busca documentos em `dados_envio.triagem.documents` ou `dados_envio.triagem.anexos`.

### Resposta

```json
{
  "data": [
    {
      "numero": "DOC-1"
    }
  ]
}
```

## Detalhe

### Endpoint

`GET /api/protocolo/triagem/{uuid}`

### Uso no front

- Exibir dados principais do protocolo.
- Exibir `codigo` e `barcode` sem converter para numero.
- Exibir documentos de `dados_envio.triagem.documents`.
- Exibir `recepcao_protocolo`, quando existir.
- Exibir `protocolo_lancamentos`, quando existir.

## Estados De UI

- Estado inicial: carregar `GET /api/protocolo/triagem`.
- Estado vazio: mostrar `Nenhum protocolo em triagem encontrado.`
- Criacao concluida: mostrar `codigo`, `barcode` e documentos registrados.
- Erro 422: exibir mensagens por campo.

## Validações Frontend Recomendadas

- `codigo`: maximo 80 caracteres.
- `barcode`: maximo 20 caracteres.
- `remetente`: maximo 255 caracteres.
- `documents`: array de objetos.

## Observações Importantes

- O backend atual aceita `codigo` e `barcode` no payload, mas protocolos novos recebem valores gerados automaticamente.
- Para consulta, o campo `codigo` da query pode receber codigo visual ou barcode.
- `documents` e um contrato JSON flexivel; o front deve preservar os dados que enviar.
