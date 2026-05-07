# RPD Frontend - Token de Consumo CIOT

## Objetivo

Implementar no frontend o fluxo de token de consumo para documentos digitais do tipo `CIOT`.

Este fluxo adiciona tres etapas ao consumo digital:

1. gerar token
2. validar token
3. finalizar consumo com token

O envio do token acontece por WhatsApp a partir do backend.

## Escopo

Este PRD vale apenas para:

- produto `CIOT`
- tela de documentos digitais do posto
- selecao de parcelas de um documento digital CIOT
- validacao de token antes da finalizacao do consumo

Fora de escopo neste corte:

- `FRETE_DIGITAL`
- token de estorno/contestacao
- exibicao do token na resposta para uso em producao

## Regra de Negocio

Nao ha mudanca de regra de negocio do CIOT neste ajuste.

As regras que continuam valendo:

- o documento digital e identificado por `lancamento_uuid`
- as parcelas sao identificadas por `lancamento_item_uuid`
- parcela `SD` exige `peso_chegada`
- parcelas nao `SD` exigem `valor` de consumo
- uma parcela so pode ser consumida dentro do documento ao qual pertence

O token e um mecanismo de autorizacao operacional do consumo, nao uma nova regra de dominio do CIOT.

## Relacao com `/posto/consulta-lancamento`

Depois que uma parcela de `CIOT` for consumida, ela pode aparecer na `GET /api/posto/consulta-lancamento` como item consumido, no mesmo modelo operacional usado para frete.

Regra:

- `/api/posto/documentos-digitais` continua sendo consulta de pendencias por documento
- `/api/posto/consulta-lancamento` passa a representar o consumido do posto, e o `CIOT` consumido entra por parcela/item

## Fluxo Esperado na UI

### 1. Buscar documento digital CIOT

O frontend lista documentos em:

```http
GET /api/posto/documentos-digitais
```

Seleciona um item `CIOT` usando `lancamento_uuid`.

### 2. Buscar parcelas do documento

O frontend carrega as parcelas em:

```http
GET /api/posto/documentos-digitais/{lancamento_uuid}/parcelas
```

Cada parcela retorna `lancamento_item_uuid` e `tipo_documento_sigla`.

Regra importante:

- essa rota retorna apenas parcelas ainda pendentes de consumo
- parcelas ja totalmente consumidas nao aparecem

### 3. Gerar token

Quando o usuario confirmar que deseja consumir o documento, o frontend chama:

```http
POST /api/posto/documentos-digitais/{lancamento_uuid}/gerar-token
```

Sem body.

O backend envia o token por WhatsApp.

Pre-condicao pratica:

- o documento precisa ainda ter saldo disponivel
- se todas as parcelas ja estiverem consumidas, o documento nao deve mais aparecer em `/api/posto/documentos-digitais`

### 4. Validar token

O frontend apresenta campo para digitar o codigo recebido e chama:

```http
POST /api/posto/documentos-digitais/validar-token
```

### 5. Finalizar consumo

Com token valido, o frontend chama:

```http
POST /api/posto/documentos-digitais/finalizar
```

Enviando:

- `documento_uuid` = `lancamento_uuid`
- `token`
- `documentos_uuid[]` = lista de `lancamento_item_uuid`
- `parcelas_consumo[]`
- `peso_chegada` quando houver `SD`
- `arquivos[]` opcional

## Contrato HTTP

### 1. Gerar token

### `POST /api/posto/documentos-digitais/{lancamento_uuid}/gerar-token`

Body:

```json
{}
```

Resposta de sucesso:

```json
{
  "data": {
    "token_id": "uuid-do-token",
    "expires_at": "2026-05-05 10:40:00",
    "message": "Token enviado com sucesso."
  }
}
```

Observacao:

- em ambiente de desenvolvimento pode existir `token` no payload quando o backend estiver configurado para isso
- o frontend nao deve depender desse campo para o fluxo normal

Erros esperados:

- `422`: `Aguarde antes de solicitar um novo token de consumo.`
- `422`: `Geracao de token disponivel apenas para documentos CIOT.`
- `422`: `Telefone do beneficiario nao disponivel para envio do token.`
- `503`: `Nao foi possivel enviar o token de consumo por WhatsApp.`

Comportamento esperado no front:

- mostrar toast de sucesso quando `message` vier com sucesso
- iniciar contador regressivo usando `expires_at`
- bloquear clique repetido no botao enquanto o lock de reenvio estiver vigente

### 2. Validar token

### `POST /api/posto/documentos-digitais/validar-token`

Body:

```json
{
  "documento_uuid": "lancamento_uuid",
  "token": "123456"
}
```

Resposta de sucesso:

```json
{
  "valid": true,
  "message": "Token validado com sucesso."
}
```

Resposta de token invalido:

```json
{
  "valid": false,
  "message": "Token invalido ou expirado."
}
```

Comportamento esperado no front:

- considerar sucesso apenas quando `valid === true`
- se `valid === false`, manter usuario na etapa de digitacao do token
- permitir nova tentativa enquanto o token ainda estiver dentro da politica do backend

### 3. Finalizar consumo

### `POST /api/posto/documentos-digitais/finalizar`

Content-Type:

- `application/json` quando nao houver arquivo
- `multipart/form-data` quando houver `arquivos[]`

Body logico:

```json
{
  "documento_uuid": "lancamento_uuid",
  "token": "123456",
  "documentos_uuid": [
    "lancamento_item_uuid_1",
    "lancamento_item_uuid_2"
  ],
  "peso_chegada": 32000,
  "parcelas_consumo": [
    {
      "documento_uuid": "lancamento_item_uuid_1",
      "tipo_documento": "SALDO",
      "peso_chegada": 32000
    },
    {
      "documento_uuid": "lancamento_item_uuid_2",
      "tipo_documento": "ADIANTAMENTO",
      "valor": 200
    }
  ]
}
```

Resposta de sucesso:

```json
{
  "message": "Lancamento digital finalizado com sucesso.",
  "data": {
    "uuid": "lancamento_uuid"
  }
}
```

Erros esperados:

- `422`: `Token invalido ou expirado.`
- `422`: `Parcela informada nao pertence ao documento digital.`
- `422`: `Informe o peso de chegada para a parcela saldo.`
- `422`: `Informe o valor de consumo para a parcela selecionada.`
- `422`: `O valor informado excede o valor disponivel da parcela.`
- `422`: `A parcela informada nao possui valor disponivel para consumo.`
- `422`: `Finalizacao de consumo disponivel apenas para documentos CIOT.`

## Estrutura de Dados Relevante para o Front

### Documento digital

O frontend deve usar:

- `lancamento_uuid` como `documento_uuid`
- `produto_codigo`
- `numero_documento`
- `telefone_beneficiado`

### Parcela

O frontend deve usar:

- `lancamento_item_uuid` como id da parcela
- `tipo_documento_sigla`
- `tipo_documento`
- `valor`
- `valor_pago`
- `valor_disponivel`

## Regras de UI

### Identificacao de SALDO

Usar:

```ts
const isSaldo = parcela.tipo_documento_sigla === 'SD';
```

Nao usar UUID fixo de tipo de documento.

### Fluxo sugerido de componentes

1. usuario seleciona documento CIOT
2. abre modal de parcelas
3. usuario seleciona parcelas
4. usuario clica em `Enviar token`
5. frontend chama `gerar-token`
6. usuario informa codigo recebido
7. frontend chama `validar-token`
8. frontend habilita botao `Finalizar consumo`
9. frontend envia `finalizar`

### Estado recomendado na UI

Manter algo como:

```ts
type TokenState = {
  tokenSent: boolean;
  tokenValidated: boolean;
  expiresAt: string | null;
  tokenId: string | null;
}
```

### Reenvio

O backend possui lock de reenvio.

O frontend deve:

- desabilitar temporariamente o botao de reenvio apos sucesso
- ao receber `422` de reenvio, mostrar a mensagem retornada

### Finalizacao

Mesmo se o token tiver sido validado antes, o backend valida novamente no `finalizar`.

Entao o frontend deve sempre enviar o `token` tambem na chamada final.

## O Que o Front Nao Deve Assumir

- nao assumir que o token vira na resposta
- nao assumir numero de telefone no payload como fonte de verdade da UI
- nao assumir que token validado permanece valido para sempre
- nao assumir que uma parcela fora de `documentos_uuid` possa ser enviada em `parcelas_consumo`
- nao assumir que o fluxo vale para `FRETE_DIGITAL` neste corte

## Criterios de Aceite

- o frontend consegue disparar `gerar-token` para um documento CIOT
- o usuario consegue digitar o codigo recebido por WhatsApp
- o frontend valida o token via endpoint especifico
- o frontend finaliza o consumo enviando `documento_uuid`, `token`, parcelas e dados complementares
- parcelas `SD` exigem `peso_chegada`
- parcelas nao `SD` exigem `valor`
- o frontend trata erros de token invalido/expirado e de reenvio bloqueado

## Observacao de Implementacao Backend

O backend reutiliza o provider de WhatsApp existente (`MetaWebhookService`), mas neste momento ainda usa o mesmo template de envio de token ja existente no sistema.

Se no futuro existir template dedicado para consumo CIOT, o contrato HTTP pode permanecer igual; a mudanca ficara interna ao backend.
