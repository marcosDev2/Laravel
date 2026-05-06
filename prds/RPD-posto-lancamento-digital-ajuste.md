# RPD - Ajuste PostoLancamento e Documentos Digitais

## Objetivo

Alinhar frontend e backend do modulo `PostoLancamento` para separar corretamente:

- listagem geral de lancamentos do posto
- resumo da listagem geral
- busca/listagem de documentos digitais
- detalhe de documento digital
- selecao de parcelas de documento digital

Este ajuste remove a ambiguidade entre `lancamento_uuid` e `lancamento_item_uuid` e evita que `GET /posto/consulta-lancamento` seja usado para varias finalidades diferentes.

## Impacto em Regra de Negocio

Nao ha mudanca de regra de negocio neste ajuste.

Nao foram alteradas regras de:

- emissao de CIOT
- validacao de parcelas do CIOT
- formula financeira do CIOT
- cancelamento ou encerramento de CIOT
- criacao de lancamento manual
- criacao de pre-lancamento
- consumo/finalizacao/token digital
- faturamento ou operacao financeira

O que muda e o contrato de leitura e a separacao de responsabilidades das rotas.

Unica diferenca visivel esperada: a `consulta-lancamento` passa a retornar `CIOT` consumido por parcela/item, como acontece com frete, enquanto `/posto/documentos-digitais` continua por documento pendente.

## Conceitos Canonicos

### `lancamento_uuid`

Identifica o documento/operacao principal.

Para CIOT, representa a operacao CIOT inteira.

### `lancamento_item_uuid`

Identifica o item/parcela operacional.

Para CIOT, cada parcela e um `lancamento_item`.

### `uuid`

Campo legado mantido como alias para compatibilidade.

O frontend deve migrar para usar explicitamente:

- `lancamento_uuid` quando estiver tratando documento/operacao
- `lancamento_item_uuid` quando estiver tratando parcela/item

### `uuid_tipo`

Indica qual conceito o campo legado `uuid` representa na linha:

- `documento`: `uuid` representa `lancamento_uuid`
- `item`: `uuid` representa `lancamento_item_uuid`

### SALDO

O frontend nao deve mais identificar SALDO por UUID fixo.

Usar:

```ts
tipo_documento_sigla === "SD"
```

## Rotas e Responsabilidades

### GET `/posto/consulta-lancamento`

Uso exclusivo: tela principal `/posto/lancamentos`.

Nao usar esta rota para:

- busca de documentos digitais
- selecao de parcelas digitais
- consumo digital
- token de consumo
- token de contestacao/estorno

Regra de retorno:

- frete manual aparece normalmente na listagem
- `CIOT` aparece na listagem somente quando ja houver consumo registrado
- `FRETE_DIGITAL` aparece na listagem somente quando ja houver consumo registrado
- `CIOT` consumido entra por `lancamento_item`, uma linha por parcela consumida
- o payload continua trazendo `lancamento_uuid` para o front saber de qual documento digital o item veio

Regra tecnica de consumo neste corte:

- considera consumido quando existir registro em `lancamento.operacoes` para o item/parcela
- para `CIOT`, basta haver consumo em pelo menos uma parcela do `lancamento_uuid`

Campos novos/importantes por parcela consumida de CIOT:

```json
{
  "uuid": "lancamento_item_uuid",
  "uuid_tipo": "item",
  "lancamento_uuid": "uuid-do-documento",
  "lancamento_item_uuid": "uuid-do-item",
  "produto_codigo": "CIOT",
  "numero_documento": "DOC-98765",
  "valor": 500,
  "valor_pag": "500.00",
  "peso_chegada": null,
  "tipo_documento": "ADIANTAMENTO",
  "tipo_documento_uuid": "tipo-documento-uuid",
  "valor_total": 2000,
  "parcelas_count": 2,
  "tem_saldo": true
}
```

Campos novos/importantes por documento de frete normal:

```json
{
  "uuid": "uuid-do-item",
  "uuid_tipo": "item",
  "lancamento_uuid": "uuid-do-documento",
  "lancamento_item_uuid": "uuid-do-item",
  "produto_codigo": "FRETE",
  "valor": 1500.5,
  "peso_chegada": 32000,
  "tipo_documento": "Carta Frete",
  "tipo_documento_uuid": "tipo-documento-uuid"
}
```

### GET `/posto/consulta-lancamento/resumo`

Uso: cards/totais da tela principal.

Regra:

- usa a mesma unidade da listagem principal
- `CIOT` consumido conta por parcela/item consumido
- valor total continua sendo a soma dos itens retornados no resumo

### GET `/posto/documentos-digitais`

Uso: busca/listagem plana de documentos digitais.

Substitui o uso digital de `GET /posto/consulta-lancamento`.

Objetivo operacional:

- consultar documentos digitais fora da listagem principal
- abrir detalhe digital
- abrir parcelas para consumo

Regra de exibicao:

- retornar apenas documentos com saldo disponivel para consumo
- se todas as parcelas do documento estiverem totalmente consumidas, o documento nao deve aparecer nessa rota

Observacao:

- a listagem principal do posto nao deve mais ser usada como fonte de busca de `CIOT` ou `FRETE_DIGITAL` nao consumidos

Query aceita:

- `codigo`
- `cpf_cnpj_motorista`
- `cpf_cnpj_transportadora`
- `numero_documento`
- `placa`
- `produto`
- `search`
- `page`
- `per_page`

Exemplo:

```http
GET /posto/documentos-digitais?produto=CIOT&numero_documento=DOC-98765
```

Resposta:

```json
{
  "data": [
    {
      "uuid": "lancamento_uuid",
      "lancamento_uuid": "lancamento_uuid",
      "lancamento_item_uuid": null,
      "codigo": "COD-1002",
      "numero_documento": "DOC-98765",
      "numero_doc": "DOC-98765",
      "tipo_documento": "CIOT",
      "valor": 2000,
      "valor_pag": 2000,
      "valor_pago": 0,
      "cpf_cnpj_motorista": "07446758120",
      "razao_social": "Lyzi LTDA",
      "telefone_beneficiado": "67999999999",
      "produto": "CIOT",
      "produto_codigo": "CIOT",
      "placa": "BRA2E19",
      "observacoes": "Documento com parcelas disponiveis",
      "rede": "POSTO LYZI",
      "permite_pre_lancamento": true,
      "valor_total": 2000,
      "parcelas_count": 2,
      "tem_saldo": true,
      "status": "L",
      "data_lancamento": "2026-04-08 10:30:40"
    }
  ],
  "meta": {
    "current_page": 1,
    "from": 1,
    "last_page": 1,
    "per_page": 30,
    "to": 1,
    "total": 1
  },
  "links": {
    "first": "...",
    "last": "...",
    "prev": null,
    "next": null
  }
}
```

### GET `/posto/documentos-digitais/{lancamento_uuid}`

Uso: detalhe/resumo de um documento digital.

Retorna o mesmo formato de um item de `/posto/documentos-digitais`, dentro de `data`.

Parametro da rota:

- usar `lancamento_uuid`

### GET `/posto/documentos-digitais/{lancamento_uuid}/parcelas`

Uso: modal de selecao de parcelas digitais.

Parametro da rota:

- usar `lancamento_uuid`
- nao usar `lancamento_item_uuid` na rota

Regra de exibicao:

- retornar apenas parcelas com `valor_disponivel > 0`
- parcelas totalmente consumidas nao devem aparecer nessa rota

Resposta:

```json
{
  "data": [
    {
      "uuid": "lancamento_item_uuid",
      "lancamento_item_uuid": "lancamento_item_uuid",
      "lancamento_uuid": "lancamento_uuid",
      "codigo": "COD-1002",
      "numero_documento": "DOC-98765",
      "tipo_documento_uuid": "tipo-documento-uuid",
      "tipo_documento": "ADIANTAMENTO",
      "tipo_documento_sigla": "AD",
      "valor": 500,
      "valor_pag": 500,
      "valor_pago": 0,
      "valor_disponivel": 500,
      "data_liberacao": "2026-04-08 10:30:40",
      "produto": "CIOT",
      "produto_codigo": "CIOT",
      "cpf_cnpj_motorista": "07446758120",
      "razao_social": "Lyzi LTDA",
      "telefone_beneficiado": "67999999999",
      "placa": "BRA2E19",
      "observacoes": "Documento com parcelas disponiveis",
      "rede": "POSTO LYZI",
      "permite_pre_lancamento": true,
      "status": "L",
      "liberado": false
    }
  ]
}
```

## Ajustes Necessarios no Frontend

### 1. Tela `/posto/lancamentos`

Continuar usando:

```http
GET /posto/consulta-lancamento
```

Atualizar tipagem para aceitar:

- `uuid_tipo`
- `lancamento_uuid`
- `lancamento_item_uuid`
- `tipo_documento`
- `tipo_documento_uuid`
- `valor`
- `peso_chegada`

### 2. Busca de documentos digitais

Trocar chamadas digitais de:

```http
GET /posto/consulta-lancamento?produto=CIOT,FRETE_DIGITAL
```

Para:

```http
GET /posto/documentos-digitais?produto=CIOT,FRETE_DIGITAL
```

### 3. Modal de selecao de parcelas

Trocar chamada antiga de parcelas, se existir:

```http
GET /posto/consulta-lancamento/documentos-digitais/parcelas
```

Para:

```http
GET /posto/documentos-digitais/{lancamento_uuid}/parcelas
```

### 4. Selecao de parcelas

Ao selecionar parcelas para consumo futuro, armazenar `lancamento_item_uuid`.

Nao usar `lancamento_uuid` para identificar uma parcela especifica.

### 5. Regra de peso de chegada para SALDO

Trocar validacao baseada em UUID fixo por sigla:

```ts
const isSaldo = parcela.tipo_documento_sigla === "SD";
```

Quando houver pelo menos uma parcela SALDO selecionada, o front deve pedir `peso_chegada` conforme regra ja existente.

### 6. Compatibilidade com `uuid`

O campo `uuid` continua vindo, mas deve ser tratado como alias legado.

Recomendacao:

```ts
const documentoUuid = item.lancamento_uuid;
const parcelaUuid = item.lancamento_item_uuid;
```

## Implementacao Backend Feita Neste Corte

Rotas adicionadas:

```text
GET /posto/documentos-digitais
GET /posto/documentos-digitais/{lancamento_uuid}
GET /posto/documentos-digitais/{lancamento_uuid}/parcelas
```

Consulta geral ajustada:

- `GET /posto/consulta-lancamento` retorna identificadores explicitos.
- `GET /posto/consulta-lancamento/resumo` conta CIOT como documento.

Arquivos backend principais:

- `routes/api/api_posto.php`
- `app/Http/Controllers/Posto/DocumentoDigitalController.php`
- `app/Http/Requests/Posto/DocumentoDigitalRequest.php`
- `app/Actions/Posto/ListDocumentosDigitaisAction.php`
- `app/Actions/Posto/ShowDocumentoDigitalAction.php`
- `app/Actions/Posto/ListDocumentoDigitalParcelasAction.php`
- `app/Repositories/Posto/DocumentoDigitalRepository.php`
- `app/Repositories/Lancamento/ConsultaLancamentoRepository.php`
- `app/Actions/Lancamento/ListConsultaLancamentoAction.php`

## Rotas Fora Deste Corte

As rotas abaixo ainda nao fazem parte deste ajuste backend e precisam de alinhamento funcional antes da implementacao:

```text
POST /posto/documentos-digitais/{lancamento_uuid}/gerar-token
POST /posto/documentos-digitais/validar-token
POST /posto/documentos-digitais/finalizar
POST /posto/documentos-digitais/gerar-token-estorno
```

Enquanto elas nao forem implementadas, o front nao deve migrar token/finalizacao para essas rotas novas sem novo alinhamento.

## Criterios de Aceite

- A tela `/posto/lancamentos` continua listando lancamentos normalmente.
- `CIOT` aparece na listagem principal somente quando consumido.
- `FRETE_DIGITAL` aparece na listagem principal somente quando consumido.
- CIOT aparece uma vez na listagem principal, mesmo com varias parcelas.
- O resumo da tela principal conta CIOT como um documento.
- A tela de documentos digitais usa `/posto/documentos-digitais`.
- O modal de parcelas usa `/posto/documentos-digitais/{lancamento_uuid}/parcelas`.
- O front usa `lancamento_item_uuid` para selecionar parcelas.
- O front usa `tipo_documento_sigla === "SD"` para detectar SALDO.
- Nenhuma regra visual deve depender de UUID fixo do tipo SALDO.

## Validacao Backend

Testes relacionados executados:

```bash
./vendor/bin/sail test --filter=ConsultaLancamentoTest
```

Resultado esperado:

```text
17 passed
```
