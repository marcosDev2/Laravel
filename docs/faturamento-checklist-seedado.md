# Faturamento Seedado: O Que Pode Faturar e O Que Faturou

## Objetivo

Ter um checklist humano, estável e reproduzível para responder duas perguntas no módulo de faturamento:

- o que está apto a faturar
- o que efetivamente faturou

Este documento é baseado em:

- seeder: `Database\Seeders\Faturamento\FaturaOperacionalSeeder`
- teste de checklist: `tests/Feature/Faturamento/FaturaSeededBillingChecklistTest.php`

Data de referência usada no cenário:

- `2026-04-06`

## Como validar

Rodar:

```bash
./vendor/bin/sail test tests/Feature/Faturamento/FaturaSeededBillingChecklistTest.php
```

Se o teste passar, o comportamento abaixo continua verdadeiro para o cenário seedado.

## Endpoint interno de debug

Rota:

```bash
POST /api/faturamento/faturas/debug/checklist
```

Payload aceito:

```json
{
  "data_referencia": "2026-04-06",
  "pessoa_uuid": null,
  "produto_servicos_uuid": null
}
```

Leitura do retorno:

- `pode_faturar`: mostra o que está elegível naquele momento
- `faturado`: mostra o que já virou `faturamento.fatura` na `data_referencia`

Fluxo sugerido de uso:

1. chamar o endpoint antes da geração para ver a elegibilidade
2. executar `POST /api/faturamento/faturas/gerar`
3. chamar o endpoint de novo para comparar o antes/depois

## Regra de leitura

Para cada contexto seedado, ler nesta ordem:

1. qual parâmetro ativo governa a pessoa e o produto
2. quais documentos e operações estão aptos
3. quais registros viraram `faturamento.fatura`
4. quais registros ficaram de fora

## Cenário 1: Beneficiário A, Documento de Frete, Regra de Emissão

Configuração:

- pessoa: `BENEFICIARIO_A`
- produto: `PRODUTO_DOC_FRETE`
- parâmetro: `PARAMETRO_EMISSAO`
- taxa: `2.50%`
- tipo de faturamento: semanal emissão
- volume seedado:
  - `12` lançamentos elegíveis
  - `6` operações elegíveis

### O que pode faturar

| Registro | Tipo | Valor | Apto? | Motivo |
| --- | --- | ---: | --- | --- |
| `ITEM_EMISSAO_1` | `LANCAMENTO_ITEM` | `1200.00` | Sim | item conferido, ativo, documento permitido, ainda não faturado |
| `ITEM_EMISSAO_2` | `LANCAMENTO_ITEM` | `800.00` | Sim | item conferido, ativo, documento permitido, ainda não faturado |
| `ITEM_EMISSAO_3` até `ITEM_EMISSAO_12` | `LANCAMENTO_ITEM` | lote adicional | Sim | mesmos critérios do cenário de emissão |
| `OPERACAO_EMISSAO_1` | `OPERACAO` | `450.00` | Sim | consumo realizado até a data de referência e ainda não faturado |
| `OPERACAO_EMISSAO_2` até `OPERACAO_EMISSAO_6` | `OPERACAO` | lote adicional | Sim | operações elegíveis do mesmo contexto |

### O que faturou

| Fatura | Tipo | Regra | Itens incluídos | Valor bruto | Valor taxa | Valor final |
| --- | --- | --- | --- | ---: | ---: | ---: |
| Fatura A1 | `LANCAMENTO` | `EMISSAO` | `12` itens do contexto de emissão | `7750.00` | `193.75` | `7943.75` |
| Fatura A2 | `CONSUMO` | `CONSUMO` | `6` operações do contexto de emissão | `1450.00` | `36.26` | `1486.26` |

Períodos consolidados:

- Fatura A1: `2026-04-01` até `2026-04-05`
- Fatura A2: `2026-04-06` até `2026-04-06`

## Cenário 2: Beneficiário B, CIOT, Regra de Consumo

Configuração:

- pessoa: `BENEFICIARIO_B`
- produto: `PRODUTO_CIOT`
- parâmetro: `PARAMETRO_CONSUMO`
- taxa: `3.75%`
- tipo de faturamento: semanal consumo
- volume seedado:
  - `12` lançamentos no total
  - `7` lançamentos aptos para faturar
  - `5` lançamentos pendentes por falta de operação
  - `7` operações elegíveis

### O que pode faturar

| Registro | Tipo | Valor | Apto? | Motivo |
| --- | --- | ---: | --- | --- |
| `ITEM_CONSUMO_1` | `LANCAMENTO_ITEM` | `650.00` | Sim | item conferido, ativo, documento permitido e já possui consumo vinculado |
| `ITEM_CONSUMO_2` | `LANCAMENTO_ITEM` | `500.00` | Não | não possui operação vinculada até a data de referência |
| `ITEM_CONSUMO_3` até `ITEM_CONSUMO_8` | `LANCAMENTO_ITEM` | lote adicional | Sim | já possuem operação vinculada |
| `ITEM_CONSUMO_9` até `ITEM_CONSUMO_12` | `LANCAMENTO_ITEM` | lote adicional | Não | permanecem sem operação até a data de referência |
| `OPERACAO_CONSUMO_1` até `OPERACAO_CONSUMO_7` | `OPERACAO` | lote adicional | Sim | operações elegíveis do mesmo contexto |

### O que faturou

| Fatura | Tipo | Regra | Itens incluídos | Valor bruto | Valor taxa | Valor final |
| --- | --- | --- | --- | ---: | ---: | ---: |
| Fatura B1 | `LANCAMENTO` | `CONSUMO` | `7` itens elegíveis do contexto de consumo | `3050.00` | `114.38` | `3164.38` |
| Fatura B2 | `CONSUMO` | `CONSUMO` | `7` operações do contexto de consumo | `3050.00` | `114.38` | `3164.38` |

Períodos consolidados:

- Fatura B1: `2026-04-01` até `2026-04-05`
- Fatura B2: `2026-04-06` até `2026-04-06`

### O que ficou pendente

| Registro | Situação após geração | Motivo |
| --- | --- | --- |
| `ITEM_CONSUMO_2` | continua sem faturamento | a regra `CONSUMO` exige operação vinculada para liberar o lançamento |
| `ITEM_CONSUMO_9` até `ITEM_CONSUMO_12` | continuam sem faturamento | permanecem sem operação vinculada na data de referência |

## Resumo Executivo do Seed

| Métrica | Valor |
| --- | ---: |
| parâmetros considerados | `2` |
| parâmetros agendados | `2` |
| parâmetros com erro | `0` |
| faturas geradas | `4` |
| itens gerados | `32` |
| valor bruto total | `15300.00` |
| valor taxa total | `458.77` |
| valor final total | `15758.77` |

## Checklist Rápido

Antes de dizer que um registro “deveria faturar”, conferir:

- existe parâmetro ativo para a pessoa e o produto
- o tipo de faturamento está agendado para a data
- o documento do item é permitido
- o item está `conferido = true`
- o item está com `lancamento_status = 'A'`
- o item ou operação ainda não foram faturados
- se a regra for `CONSUMO`, o lançamento já possui operação vinculada

Antes de dizer que “faturou corretamente”, conferir:

- a fatura foi separada no tipo correto: `LANCAMENTO` ou `CONSUMO`
- a regra de origem está correta: `EMISSAO` ou `CONSUMO`
- os itens da fatura batem com os registros aptos
- os valores somados da fatura batem com a taxa do parâmetro
- os registros de origem ficaram marcados como faturados
