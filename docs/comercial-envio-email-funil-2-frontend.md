# Comercial: envio de e-mail no funil 2

Esta documentacao descreve a integracao do frontend com a rota de envio manual de e-mail da pipeline Comercial no funil `2`.

## Objetivo

Permitir que o frontend dispare o envio de e-mail comercial para a pessoa da pipeline, escolhendo quais PDFs o backend deve anexar.

## Endpoint

`POST /api/comercial/pipelines/{uuid}/enviar-email`

- exige autenticacao
- exige `uuid` da pipeline na URL
- so funciona para pipeline `ativa` no funil `2`

## Preview dos PDFs

O frontend tambem pode abrir o preview inline dos PDFs antes do envio.

### Endpoint

`GET /api/comercial/pipelines/{uuid}/enviar-email/preview/{tipo}`

### Tipos aceitos

- `relacao-clientes`
- `apresentacao-comercial`

### Regras

- exige autenticacao
- exige `uuid` da pipeline na URL
- so funciona para pipeline `ativa` no funil `2`
- retorna o PDF com `Content-Type: application/pdf`
- retorna o PDF com `Content-Disposition: inline`

### Exemplos

Preview da relacao de clientes:

`GET /api/comercial/pipelines/{uuid}/enviar-email/preview/relacao-clientes`

Preview da relacao apenas com postos:

`GET /api/comercial/pipelines/{uuid}/enviar-email/preview/relacao-clientes?relacao_clientes_incluir_postos=1&relacao_clientes_incluir_transportadoras=0`

Preview da apresentacao comercial:

`GET /api/comercial/pipelines/{uuid}/enviar-email/preview/apresentacao-comercial`

## Payload

### Body `application/json`

```json
{
  "assunto": "Apresentacao Comercial - Cliente XPTO",
  "mensagem": "Segue o material comercial conforme alinhado.",
  "enviar_relacao_clientes_pdf": true,
  "enviar_apresentacao_comercial_pdf": true,
  "relacao_clientes_incluir_postos": true,
  "relacao_clientes_incluir_transportadoras": true
}
```

### Campos

- `assunto`
  - opcional
  - string
  - max `255`
- `mensagem`
  - opcional
  - string
  - max `5000`
- `enviar_relacao_clientes_pdf`
  - opcional
  - boolean
  - controla o anexo `relacao-clientes-ativos.pdf`
- `enviar_apresentacao_comercial_pdf`
  - opcional
  - boolean
  - controla o anexo `apresentacao-comercial-proposta.pdf`
- `relacao_clientes_incluir_postos`
  - opcional
  - boolean
  - controla se o PDF `relacao-clientes-ativos.pdf` inclui a secao `Postos ativos`
- `relacao_clientes_incluir_transportadoras`
  - opcional
  - boolean
  - controla se o PDF `relacao-clientes-ativos.pdf` inclui a secao `Transportadoras ativas`

## Comportamento padrão

- se `enviar_relacao_clientes_pdf` nao for informado, o backend assume `true`
- se `enviar_apresentacao_comercial_pdf` nao for informado, o backend assume `true`
- se `relacao_clientes_incluir_postos` nao for informado, o backend assume `true`
- se `relacao_clientes_incluir_transportadoras` nao for informado, o backend assume `true`
- se as duas flags forem omitidas, o backend envia os dois PDFs
- se as duas flags forem `false`, o backend retorna `422`
- se `enviar_relacao_clientes_pdf = true` e as duas flags de tipo da relacao forem `false`, o backend retorna `422`
- se `enviar_relacao_clientes_pdf = false`, as flags de tipo da relacao sao ignoradas

## PDFs gerados pelo backend

### 1. `relacao-clientes-ativos.pdf`

Pode incluir uma ou duas secoes, conforme as flags de tipo da relacao:

- `Postos ativos`
- `Transportadoras ativas`

Cada secao retorna:

- `Nome`
- `CNPJ`
- `Cidade`
- `Estado`

### 2. `apresentacao-comercial-proposta.pdf`

Inclui:

- apresentacao comercial gerada pelo backend
- proposta comercial no final do documento

## Destinatário

O frontend nao envia lista de e-mails nesta rota.

O backend resolve automaticamente:

- somente o e-mail `principal`
- somente se estiver `ativo`
- vinculado a `crm.email` da pessoa da pipeline

Se nao existir e-mail principal ativo, a rota retorna `422`.

## Assinatura do e-mail

O corpo do e-mail inclui, ao final, uma assinatura `Assinado por:` com os dados do `consultor_venda` vinculado a pipeline:

- `nome`
- `email`, quando cadastrado
- `telefone`, quando cadastrado

Essa assinatura aparece apenas no corpo HTML/texto do e-mail. O PDF `apresentacao-comercial-proposta.pdf` nao recebe dados do consultor.

## Exemplo de chamadas

### Enviar os dois PDFs

```json
{}
```

### Enviar apenas relacao de clientes

```json
{
  "enviar_relacao_clientes_pdf": true,
  "enviar_apresentacao_comercial_pdf": false,
  "relacao_clientes_incluir_postos": true,
  "relacao_clientes_incluir_transportadoras": true
}
```

### Enviar apenas apresentacao comercial

```json
{
  "enviar_relacao_clientes_pdf": false,
  "enviar_apresentacao_comercial_pdf": true
}
```

### Enviar relacao apenas com postos

```json
{
  "enviar_relacao_clientes_pdf": true,
  "enviar_apresentacao_comercial_pdf": false,
  "relacao_clientes_incluir_postos": true,
  "relacao_clientes_incluir_transportadoras": false
}
```

### Enviar relacao apenas com transportadoras

```json
{
  "enviar_relacao_clientes_pdf": true,
  "enviar_apresentacao_comercial_pdf": false,
  "relacao_clientes_incluir_postos": false,
  "relacao_clientes_incluir_transportadoras": true
}
```

## Resposta de sucesso

### Status

`200 OK`

### Body

```json
{
  "data": {
    "pipeline_uuid": "uuid-da-pipeline",
    "pessoa_uuid": "uuid-da-pessoa",
    "pessoa_nome": "CLIENTE TESTE",
    "assunto": "Apresentacao Comercial - CLIENTE TESTE",
    "fila": "mail-transactional",
    "destinatarios": [
      {
        "email": "principal@example.com",
        "nome": "CLIENTE TESTE"
      }
    ],
    "anexos": {
      "enviar_relacao_clientes_pdf": true,
      "enviar_apresentacao_comercial_pdf": false,
      "relacao_clientes_incluir_postos": true,
      "relacao_clientes_incluir_transportadoras": true,
      "arquivos": [
        "relacao-clientes-ativos.pdf"
      ]
    },
    "envio": {
      "campaign_id": 1,
      "campaign_uuid": "uuid-da-campanha",
      "correlation_id": "uuid-de-correlacao",
      "queued": 1,
      "suppressed": 0,
      "total_recipients": 1
    }
  }
}
```

## Erros esperados

### Pipeline fora do funil 2

`422 Unprocessable Entity`

```json
{
  "message": "O e-mail comercial so pode ser enviado quando a pipeline estiver no funil 2."
}
```

### Preview fora do funil 2

`422 Unprocessable Entity`

```json
{
  "message": "O preview do e-mail comercial so pode ser gerado quando a pipeline estiver no funil 2."
}
```

### Pipeline inativa

`422 Unprocessable Entity`

```json
{
  "message": "O e-mail comercial so pode ser enviado para pipeline ativa."
}
```

### Nenhum PDF selecionado

`422 Unprocessable Entity`

```json
{
  "message": "Selecione ao menos um PDF para envio."
}
```

### Nenhum tipo selecionado na relacao de clientes

`422 Unprocessable Entity`

```json
{
  "message": "Selecione ao menos um tipo de cliente para a relacao de clientes."
}
```

### Sem e-mail principal ativo

`422 Unprocessable Entity`

```json
{
  "message": "Nenhum e-mail principal ativo foi encontrado para a pessoa da pipeline."
}
```

### Erros de validacao do payload

Exemplo:

```json
{
  "message": "The given data was invalid.",
  "errors": {
    "enviar_relacao_clientes_pdf": [
      "A flag de relacao de clientes deve ser verdadeira ou falsa."
    ]
  }
}
```

### Tipo de preview invalido

`422 Unprocessable Entity`

```json
{
  "message": "O tipo de preview informado e invalido."
}
```

## Recomendacoes para o frontend

- mostrar essa acao apenas quando a pipeline estiver no funil `2`
- se houver botao de preview, usar a rota GET de preview antes do submit final
- iniciar as duas flags como `true`
- impedir submit quando as duas flags estiverem `false`
- exibir ao usuario o e-mail principal resolvido na pessoa, quando essa informacao ja estiver disponivel na tela
- tratar `422` exibindo a mensagem retornada pelo backend
- apos sucesso, exibir confirmacao usando:
  - destinatario efetivo
  - assunto final
  - nomes dos anexos enviados

## Resumo rapido para implementacao

- rota: `POST /api/comercial/pipelines/{uuid}/enviar-email`
- preview:
  - `GET /api/comercial/pipelines/{uuid}/enviar-email/preview/relacao-clientes`
  - `GET /api/comercial/pipelines/{uuid}/enviar-email/preview/apresentacao-comercial`
- auth: obrigatoria
- funil valido: somente `2`
- flags:
  - `enviar_relacao_clientes_pdf`
  - `enviar_apresentacao_comercial_pdf`
- default das flags: ambas `true`
- erro se ambas `false`
- destinatario: e-mail principal ativo da pessoa da pipeline
