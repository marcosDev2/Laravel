# Fluxo de Recepcao do Protocolo

Este documento descreve como a etapa de `recepcao` funciona hoje no backend do modulo `Protocolo`.

## Objetivo

Registrar a entrada de um protocolo na etapa de recepcao, salvar os dados basicos da entrega e mudar o status do protocolo para `RECEPCIONADO`.

## Rotas

- `GET /api/protocolo/recepcao`
- `POST /api/protocolo/recepcao`
- `GET /api/protocolo/recepcao/{uuid}`
- `PUT /api/protocolo/recepcao/{uuid}`

Todas exigem autenticacao.

## O que acontece ao criar

Quando o frontend envia `POST /api/protocolo/recepcao`:

1. O controller valida os campos enviados.
2. O service resolve os itens enviados em `envelopes_identificados` pelo `barcode`.
3. O service valida que todos os protocolos existem e estao enviados (`PRE_TRIAGEM`).
4. O backend grava ou atualiza um registro em `protocolo.recepcao_protocolo` para cada protocolo identificado.
5. O status dos protocolos vira `RECEPCIONADO`.
6. Os protocolos voltam na resposta com `data` contendo a lista de detalhes completos.

## Payload aceito

Campos validos no `POST` e `PUT`:

- `quantidade_total`
- `via_recebimento`
- `nome_entregador`
- `documento_entregador`
- `funcionario_responsavel_uuid`
- `observacoes`
- `envelopes_identificados`

No `PUT`, tambem existe:

- `identificado`

## Ponto importante sobre `envelopes_identificados`

Esse campo deve ser uma lista de barcodes de protocolos enviados que devem ser recepcionados.

Cada item deve ser o codigo de barras de 13 digitos. Exemplo: `"0000001000016"` resolve pelo campo `barcode`.

Todos os protocolos informados precisam existir e estar enviados (`PRE_TRIAGEM`). Se qualquer item falhar, nada e atualizado.

## Onde os dados ficam salvos

### Tabela `protocolo.protocolo`

O protocolo recebe:

- `status = RECEPCIONADO`
- `identificado`
- `quantidade_documentos`
- `funcionario_responsavel_uuid`
- `observacoes`
- `dados_envio.recepcao`
- timestamps do fluxo, conforme transicao

### Tabela `protocolo.recepcao_protocolo`

O registro de recepcao salva:

- `protocolo_uuid`
- `nome_entregador`
- `documento_entregador`
- `quantidade_total`
- `avariado`
- `obs_avaria`
- `via_recebimento`
- `numero_registro`
- `funcionario_responsavel_uuid`
- `observacoes`
- `envelopes_identificados`

Na tabela de recepcao, a coluna `envelopes_identificados` continua marcando `true`; a lista enviada fica registrada em `protocolo.protocolo.dados_envio.recepcao`.

## Como a listagem funciona

`GET /api/protocolo/recepcao` lista apenas protocolos com `status = RECEPCIONADO`.

A resposta e resumida e nao traz todos os dados internos da recepcao.

## Como o detalhe funciona

`GET /api/protocolo/recepcao/{uuid}` retorna o protocolo com:

- dados principais do protocolo
- `recepcao_protocolo`
- `protocolo_lancamentos`

## Como a edicao funciona

`PUT /api/protocolo/recepcao/{uuid}` atualiza:

- o registro da recepcao em `recepcao_protocolo`
- o protocolo principal
- o bloco `dados_envio.recepcao`

Se `identificado` vier no body, ele altera o campo do protocolo principal.

## Exemplo de body

```json
{
  "quantidade_total": 3,
  "via_recebimento": "coleta",
  "nome_entregador": "Felipe Valota",
  "documento_entregador": "",
  "funcionario_responsavel_uuid": "7b590c9f-eec0-44ba-b416-9bee70b7bf7c",
  "observacoes": "",
  "envelopes_identificados": ["0000001000016"]
}
```

Resposta desse modo:

```json
{
  "data": [
    {
      "uuid": "...",
      "codigo": "000001",
      "status": "RECEPCIONADO",
      "identificado": true
    }
  ]
}
```

## Resumo funcional

- A recepcao atualiza protocolos enviados informados por barcode.
- O status oficial vira `RECEPCIONADO`.
- O detalhamento da recepcao fica em `recepcao_protocolo` e em `dados_envio.recepcao`.
- `envelopes_identificados` deve ser array e retorna a lista atualizada.
