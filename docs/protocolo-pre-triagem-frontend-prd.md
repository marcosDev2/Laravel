# PRD Frontend - Protocolo Pre-triagem

## Objetivo

Implementar a tela de Pre-triagem do modulo Protocolo para registrar, consultar e editar protocolos enviados para a APROMS antes da recepcao formal.

Esta etapa cria protocolos com status `PRE_TRIAGEM` e gera automaticamente:

- `codigo` sequencial visual no formato `000001`
- `barcode` numerico de 13 digitos
- `uuid` do protocolo

## Escopo

### Inclui

- Listagem de protocolos em Pre-triagem.
- Criacao manual de protocolo em Pre-triagem.
- Edicao de dados de Pre-triagem.
- Consulta de contexto por codigo, barcode, uuid selecionado ou item selecionado.
- Exibicao do detalhe do protocolo.
- Exibicao de anexos declarados no payload de Pre-triagem.

### Nao inclui

- Upload real de arquivos binarios.
- Recepcao APROMS.
- Triagem documental.
- Expedicao.
- Finalizacao.

## Rotas

Todas as rotas exigem autenticacao.

- `GET /api/protocolo/pre-triagem`
- `GET /api/protocolo/pre-triagem/contexto`
- `POST /api/protocolo/pre-triagem`
- `GET /api/protocolo/pre-triagem/{uuid}`
- `PUT /api/protocolo/pre-triagem/{uuid}`

## Listagem

### Endpoint

`GET /api/protocolo/pre-triagem`

### Comportamento backend

Lista protocolos com status:

- `RECEPCIONADO`
- `PRE_TRIAGEM`

### Query params suportados

- `search`: busca por `codigo`, `barcode` ou codigo do lote.
- `per_page`: quantidade por pagina, maximo 100.

### Uso no front

- Exibir tabela com protocolos enviados/pendentes.
- Permitir busca por codigo visual, barcode ou lote.
- Diferenciar visualmente `PRE_TRIAGEM` de `RECEPCIONADO`.
- Ao clicar em uma linha, abrir detalhe via `GET /api/protocolo/pre-triagem/{uuid}`.

### Campos principais esperados na resposta

- `uuid`
- `codigo`
- `barcode`
- `status`
- `lote_codigo`
- `remetente`
- `transportadora`
- `criado_em`

## Criacao

### Endpoint

`POST /api/protocolo/pre-triagem`

### Payload

Todos os campos sao opcionais no backend, mas o front deve orientar o usuario a preencher os dados operacionais minimos.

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

### Campos

- `item_uuid`: uuid de item/protocolo de apoio, quando a tela estiver reaproveitando selecao externa.
- `lote_codigo`: string ate 80 caracteres; se nao existir, o backend cria o lote.
- `origem`: string ate 100 caracteres.
- `entregador`: string ate 255 caracteres.
- `data_recebimento`: data aceita pelo Laravel.
- `envelopes_registrados`: inteiro maior ou igual a 0.
- `anexos`: array livre; hoje e salvo em `dados_envio.pre_triagem.anexos`.

### Comportamento backend

- Cria ou resolve o lote por `lote_codigo`.
- Cria um protocolo com status `PRE_TRIAGEM`.
- Gera `codigo` sequencial de 6 digitos.
- Gera `barcode` de 13 digitos.
- Salva o payload original em `dados_envio.pre_triagem`.

### Resposta de sucesso

Status HTTP: `201 Created`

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

## Edicao

### Endpoint

`PUT /api/protocolo/pre-triagem/{uuid}`

### Payload

Mesmos campos da criacao:

```json
{
  "lote_codigo": "LOTE-ATUALIZADO",
  "origem": "PORTAL",
  "entregador": "ENTREGADOR ATUALIZADO",
  "data_recebimento": "2026-04-30 11:00:00",
  "envelopes_registrados": 3,
  "anexos": []
}
```

### Comportamento backend

- Atualiza o protocolo informado.
- Mantem o status da etapa como `PRE_TRIAGEM`.
- Mescla o payload em `dados_envio.pre_triagem`.
- Nao altera o `codigo` nem o `barcode`.

## Detalhe

### Endpoint

`GET /api/protocolo/pre-triagem/{uuid}`

### Uso no front

- Exibir dados principais do protocolo.
- Exibir `codigo` e `barcode` em destaque para leitura/conferencia.
- Exibir bloco `dados_envio.pre_triagem`.
- Exibir anexos declarados, quando existirem.

## Contexto

### Endpoint

`GET /api/protocolo/pre-triagem/contexto`

### Query params suportados

- `codigo`: codigo visual ou barcode.
- `item_uuid`: uuid de um protocolo especifico.
- `selected_ids`: lista de uuids selecionados.

### Regras

- Se `item_uuid` for enviado, o backend busca por `uuid`.
- Se `selected_ids` for enviado, o backend retorna a lista desses uuids.
- Se `codigo` for enviado, o backend busca por `codigo` ou `barcode`.
- Sem filtros, retorna ate 50 protocolos.

### Exemplo por barcode

`GET /api/protocolo/pre-triagem/contexto?codigo=0000000000017`

### Resposta

Com `codigo`, a resposta e um objeto ou `null`:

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

Com `selected_ids`, `item_uuid` ou sem filtro, a resposta e uma lista:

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

## Estados De UI

### Estado inicial

- Carregar listagem de `GET /api/protocolo/pre-triagem`.
- Mostrar loading enquanto a requisicao estiver em andamento.

### Estado vazio

- Mostrar mensagem: `Nenhum protocolo em pre-triagem encontrado.`
- Exibir acao primaria para criar novo protocolo.

### Criacao concluida

- Mostrar feedback de sucesso.
- Exibir `codigo` e `barcode` gerados.
- Permitir copiar `barcode`.
- Atualizar listagem.

### Erro 422

- Exibir mensagens por campo retornadas pelo backend.
- Campos mais provaveis:
  - `item_uuid`
  - `lote_codigo`
  - `origem`
  - `entregador`
  - `data_recebimento`
  - `envelopes_registrados`
  - `anexos`

## Validações Frontend Recomendadas

- `lote_codigo`: maximo 80 caracteres.
- `origem`: maximo 100 caracteres.
- `entregador`: maximo 255 caracteres.
- `data_recebimento`: data valida.
- `envelopes_registrados`: numero inteiro maior ou igual a 0.
- `anexos`: array de objetos; para o contrato atual, no minimo preservar `nome` quando existir.

## Fluxo Principal

1. Usuario acessa a tela de Pre-triagem.
2. Front carrega `GET /api/protocolo/pre-triagem`.
3. Usuario clica em `Novo protocolo`.
4. Front exibe formulario de Pre-triagem.
5. Usuario informa dados operacionais.
6. Front envia `POST /api/protocolo/pre-triagem`.
7. Backend retorna protocolo criado com `codigo` e `barcode`.
8. Front mostra sucesso e atualiza listagem.

## Fluxo De Consulta Por Codigo Ou Barcode

1. Usuario informa ou escaneia codigo/barcode.
2. Front chama `GET /api/protocolo/pre-triagem/contexto?codigo=<valor>`.
3. Se `data` vier preenchido, front abre o detalhe do protocolo.
4. Se `data` vier `null`, front mostra mensagem de nao encontrado.

## Observações Importantes

- O `codigo` e sequencial visual de 6 digitos e nao deve ser convertido para inteiro.
- O `barcode` e string numerica de 13 digitos e tambem nao deve ser convertido para inteiro.
- A tela de Pre-triagem nao recepciona protocolo; recepcao usa outro endpoint.
- Para recepcao posterior, o front deve usar `barcode`, nao `codigo`.
- `anexos` nesta etapa sao apenas dados enviados no payload; nao ha contrato de upload binario neste endpoint.
