# Comercial: contrato digital para o frontend

Esta documentacao descreve o que o frontend precisa implementar para consumir o fluxo de contrato digital da pipeline no modulo Comercial.

## Objetivo

Permitir que o frontend:

- envie o contrato para assinatura quando a pipeline estiver no funil `5`
- cadastre participantes do contrato antes do envio
- exiba o status atual do contrato no detalhe da pipeline
- atualize a interface apos o envio
- trate corretamente os estados do contrato sem implementar regra de DocuSign no frontend

## Escopo entregue pelo backend

O backend passou a expor:

- rota de preview do contrato em PDF
- rota unica de cadastro de participantes do contrato
- rota de envio de contrato para assinatura
- bloco `contrato` no `GET /api/comercial/pipelines/{uuid}`
- atualizacao automatica do status via webhook da DocuSign
- avanço automatico da pipeline para o funil `6` quando o contrato for concluido

## Regras que o frontend precisa respeitar

- o contrato so pode ser enviado quando a pipeline estiver no funil `5`
- o contrato nao usa `pipeline_documento`
- fiadores e representantes legais sao participantes exclusivos do contrato
- participantes do contrato sao vinculados a `crm.pessoa`, mas nao usam o fluxo de socios da pessoa da pipeline
- o frontend nao deve chamar webhook da DocuSign
- o frontend nao deve avancar manualmente a pipeline para o funil `6` por causa do contrato
- a mudanca para o funil `6` acontece no backend quando o contrato chegar em `completed`
- o frontend nao precisa calcular status do contrato localmente

## Mapa de funis relevante

- `5` = `Contrato`
- `6` = `Ativacao`

## Rotas envolvidas

### GET `/api/comercial/pipelines/{uuid}/contrato/preview`

Gera o preview do PDF do contrato antes do envio para a DocuSign.

#### Autenticacao

- exige `auth:sanctum`

#### Regras de negocio

- funciona apenas com pipeline ativa
- funciona apenas com pipeline no funil `5`
- nao envia nada para a DocuSign
- nao grava contrato
- nao altera status

#### Resposta de sucesso

- `200 OK`
- `Content-Type: application/pdf`
- `Content-Disposition: inline; filename="contrato-pipeline-{uuid}.pdf"`

#### O que o frontend deve fazer

- abrir em nova aba ou modal de preview
- usar esta rota antes do envio quando quiser permitir revisao visual do documento
- nao tratar o preview como envio real

#### Erros esperados

- `422` se a pipeline nao estiver ativa
- `422` se a pipeline nao estiver no funil `5`

#### Exemplo

```http
GET /api/comercial/pipelines/a2d8bd6c-efd6-44df-ab47-5f95cab4b922/contrato/preview
```

### POST `/api/comercial/pipelines/{uuid}/contrato/enviar`

Envia o contrato da pipeline atual para assinatura digital.

#### Autenticacao

- exige `auth:sanctum`

#### Body

Nao precisa body JSON.

O frontend deve fazer apenas:

```http
POST /api/comercial/pipelines/{uuid}/contrato/enviar
```

#### Regras de negocio

- funciona apenas com pipeline ativa
- funciona apenas com pipeline no funil `5`
- exige ao menos um participante cadastrado em `contrato/participantes`
- os signatarios sao somente os participantes cadastrados no contrato
- cliente e socios da pessoa da pipeline nao entram automaticamente como signatarios
- se ja existir contrato com status `sent` ou `delivered`, o backend bloqueia novo envio
- se o contrato ja estiver `completed`, o backend bloqueia novo envio

#### Resposta de sucesso

```json
{
  "data": {
    "pipeline_uuid": "a2d8bd6c-efd6-44df-ab47-5f95cab4b922",
    "contrato_uuid": "2d7a4251-d11d-4fe3-b8d2-8d4f210a5b4f",
    "envelope_id": "169228fa-7bbf-8d3e-80bc-ca29024e10d5",
    "status": "sent",
    "assinado_em": null
  }
}
```

#### O que o frontend deve fazer ao receber sucesso

- atualizar o bloco visual de contrato para `sent`
- desabilitar ou esconder o botao de reenviar enquanto o status estiver `sent` ou `delivered`
- recarregar o detalhe da pipeline logo apos o envio
- exibir mensagem de sucesso ao usuario

#### Erros esperados

- `422` com mensagem se a pipeline nao estiver ativa
- `422` com mensagem se a pipeline nao estiver no funil `5`
- `422` com mensagem se nao houver participante cadastrado
- `422` com mensagem se ja existir contrato em andamento
- `422` com mensagem se o contrato ja tiver sido concluido

#### Exemplos de mensagens que podem voltar

```json
{
  "message": "O contrato so pode ser enviado quando a pipeline estiver no funil 5."
}
```

```json
{
  "message": "Ja existe um contrato em andamento para esta pipeline."
}
```

```json
{
  "message": "O contrato desta pipeline ja foi concluido."
}
```

### GET `/api/comercial/pipelines/{uuid}/contrato/participantes`

Lista os participantes que serao usados como signatarios do contrato.

#### Resposta de sucesso

```json
{
  "data": {
    "pipeline_uuid": "a2d8bd6c-efd6-44df-ab47-5f95cab4b922",
    "participantes": [
      {
        "uuid": "uuid",
        "pessoa_uuid": "uuid",
        "tipo": "REPRESENTANTE_LEGAL",
        "nome": "JOAO SILVA",
        "cpf_cnpj": "12345678901",
        "email": "joao@example.com"
      }
    ]
  }
}
```

### PUT `/api/comercial/pipelines/{uuid}/contrato/participantes`

Substitui a lista inteira de participantes do contrato.

#### Body JSON

```json
{
  "participantes": [
    {
      "tipo": "REPRESENTANTE_LEGAL",
      "nome": "Joao Silva",
      "cpf_cnpj": "12345678901",
      "email": "joao@example.com"
    },
    {
      "tipo": "FIADOR",
      "nome": "Maria Souza",
      "cpf_cnpj": "98765432100",
      "email": "maria@example.com"
    }
  ]
}
```

#### Regras de negocio

- funciona apenas com pipeline ativa no funil `5`
- bloqueia alteracao se o contrato estiver `sent`, `delivered` ou `completed`
- permite alteracao se ainda nao houver contrato ou se o status estiver `declined`
- se o CPF/CNPJ ja existir em `crm.pessoa`, o backend reutiliza a pessoa e marca a flag do tipo
- se nao existir pessoa com o CPF/CNPJ, o backend cria a pessoa e um e-mail principal ativo
- tipos validos: `REPRESENTANTE_LEGAL` e `FIADOR`

### GET `/api/comercial/pipelines/{uuid}`

O detalhe da pipeline inclui o bloco `contrato`, mesmo antes do envio.

#### Exemplo

```json
{
  "data": {
    "uuid": "a2d8bd6c-efd6-44df-ab47-5f95cab4b922",
    "funil": 5,
    "funil_titulo": "Contrato",
    "contrato": {
      "status": "sent",
      "assinado_em": null,
      "cidade": "Cuiaba",
      "estado": "MT",
      "participantes": [
        {
          "uuid": "uuid",
          "pessoa_uuid": "uuid",
          "tipo": "FIADOR",
          "nome": "MARIA SOUZA",
          "cpf_cnpj": "98765432100",
          "email": "maria@example.com"
        }
      ]
    }
  }
}
```

#### Quando ainda nao existe contrato enviado

```json
{
  "data": {
    "uuid": "a2d8bd6c-efd6-44df-ab47-5f95cab4b922",
    "funil": 5,
    "funil_titulo": "Contrato",
    "contrato": {
      "status": null,
      "assinado_em": null,
      "cidade": "Cuiaba",
      "estado": "MT",
      "participantes": []
    }
  }
}
```

#### Regras do bloco `contrato`

- `cidade` e `estado` representam a cidade e a UF do endereco principal ativo da pessoa da pipeline
- se a pessoa da pipeline nao tiver endereco principal ativo, `cidade` e `estado` voltam `null`

## Status do contrato

Os status que o frontend deve considerar sao:

- `sent`
- `delivered`
- `completed`
- `declined`
- `null`

### Significado prático

- `null`
  - contrato ainda nao enviado; neste caso `contrato.status` vem `null`
- `sent`
  - contrato enviado para assinatura
- `delivered`
  - DocuSign registrou entrega para os signatarios
- `completed`
  - contrato concluido
  - backend define `assinado_em`
  - backend avanca a pipeline para o funil `6`
- `declined`
  - algum signatario recusou ou o envelope foi invalidado

## Comportamento esperado da interface

### 1. Quando `funil !== 5`

- nao exibir CTA principal de envio de contrato
- exibir apenas informacao se o bloco `contrato` vier preenchido

### 2. Quando `funil === 5` e `contrato.status === null`

- exibir acao `Visualizar contrato`
- permitir cadastrar participantes em `contrato/participantes`
- exibir botao `Enviar contrato para assinatura`
- ao clicar em visualizar, chamar `GET /contrato/preview`
- ao clicar, chamar `POST /contrato/enviar`
- mostrar loading durante o envio

### 3. Quando `funil === 5` e `contrato.status` for `sent` ou `delivered`

- exibir status atual
- nao permitir novo envio automatico
- recomendar polling ou refresh manual do detalhe

### 4. Quando `contrato.status === completed`

- exibir data/hora de assinatura em `assinado_em`
- apos atualizar os dados, a pipeline provavelmente ja vira no funil `6`
- o frontend deve confiar no retorno da API e nao tentar mover o funil por conta propria

### 5. Quando `contrato.status === declined`

- exibir status de falha ou recusa
- permitir ao usuario tentar novo envio apenas se a API liberar
- a forma correta de saber isso e tentar novamente a rota ou recarregar o detalhe da pipeline

## Polling ou atualizacao da tela

Como o status vem da DocuSign por webhook para o backend, o frontend pode escolher uma destas abordagens:

- atualizar manualmente quando o usuario reabrir o detalhe
- fazer polling do `GET /api/comercial/pipelines/{uuid}` enquanto a pipeline estiver no funil `5`
- atualizar ao voltar para a tela de detalhe

### Recomendacao simples

- apos `POST /contrato/enviar`, fazer refresh do detalhe
- enquanto `contrato.status` for `sent` ou `delivered`, consultar o detalhe periodicamente
- quando o funil mudar para `6`, encerrar o polling

## O que o frontend nao precisa fazer

- nao precisa integrar diretamente com a API da DocuSign
- nao precisa buscar signatarios em socios ou pessoa da pipeline
- nao precisa montar PDF
- nao precisa ouvir webhook
- nao precisa avancar a pipeline para `6`
- nao precisa persistir `envelope_id`
- nao precisa gerar preview localmente

## O que o backend faz internamente

- gera o PDF do contrato
- usa os participantes do contrato como signatarios
- cria o envelope na DocuSign
- salva `envelope_id`
- recebe o webhook de atualizacao
- altera `status`
- preenche `assinado_em`
- avanca a pipeline para o funil `6` quando o contrato estiver `completed`

## Checklist de implementacao no frontend

- exibir o bloco `contrato` no detalhe da pipeline
- implementar cadastro de participantes com `GET/PUT /api/comercial/pipelines/{uuid}/contrato/participantes`
- oferecer preview do contrato no funil `5`
- mostrar CTA de envio apenas no funil `5`
- chamar `GET /api/comercial/pipelines/{uuid}/contrato/preview` para abrir o PDF
- chamar `POST /api/comercial/pipelines/{uuid}/contrato/enviar`
- tratar `422` mostrando a mensagem da API
- fazer refresh do detalhe apos envio
- refletir visualmente os status `sent`, `delivered`, `completed` e `declined`
- parar de oferecer envio manual quando o contrato estiver em andamento
- confiar no funil retornado pela API quando a assinatura for concluida
