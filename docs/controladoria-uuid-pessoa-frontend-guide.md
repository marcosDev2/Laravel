# Controladoria - Guia Frontend para `uuid_pessoa`

## Objetivo

Preparar o frontend para a troca do identificador externo de contexto empresarial na `controladoria`.

O contrato novo usa `uuid_pessoa` como chave canônica para representar a empresa no payload HTTP.

## Regra Geral

- `uuid_pessoa`: identificador externo canônico da empresa/contexto empresarial.
- `uuid_pessoas`: versão em lista do mesmo conceito.
- `pessoa_uuid`: continua existindo quando representa outra pessoa do domínio, como fornecedor, cliente ou beneficiário.
- `empresa_uuid`: não deve mais ser enviado pelo frontend como identificador de contexto empresarial.

## Escopo Desta Migração

Os fluxos abaixo já devem ser consumidos pelo frontend com `uuid_pessoa`:

- `historicos`
- `centro-de-custos`
- `plano-de-contas`
- `parametros-por-empresas`
- `operacoes-padrao`
- `operacoes-padrao-empresas`
- `contabilidade/gestao-contabil/lancamentos`
- `financeiro/previsoes-despesas`
- `financeiro/financeiro-faturas`

## Mapa de Mudanças

### Historicos

`GET /api/controladoria/historicos`

- query antiga:
  - `empresa_uuid`
  - `uuid_empresa`
- query nova:
  - `uuid_pessoa`
  - `uuid_pessoas`

`POST /api/controladoria/historicos`

- body antigo:
  - `empresa_uuid`
  - `uuid_empresa`
  - `empresa_uuids`
- body novo:
  - `uuid_pessoas`

`PUT|PATCH /api/controladoria/historicos/{uuid}`

- body antigo:
  - `empresa_uuid`
  - `uuid_empresa`
  - `empresa_uuids`
- body novo:
  - `uuid_pessoas`

Resposta:

- `empresa_uuids` -> `uuid_pessoas`

### Centro de Custos

`POST /api/controladoria/centro-de-custos`

- body antigo:
  - `empresa_uuid`
  - `uuid_empresa`
  - `empresa_uuids`
- body novo:
  - `uuid_pessoas`

`PUT|PATCH /api/controladoria/centro-de-custos/{uuid}`

- body antigo:
  - `empresa_uuid`
  - `uuid_empresa`
  - `empresa_uuids`
- body novo:
  - `uuid_pessoas`

Resposta:

- `empresa_uuids` -> `uuid_pessoas`

### Plano de Contas

`POST /api/controladoria/plano-de-contas`

- body antigo:
  - `uuid_empresa`
  - `empresa_uuid`
- body novo:
  - `uuid_pessoas`

- body antigo:
  - `saldos_iniciais[].uuid_empresa`
- body novo:
  - `saldos_iniciais[].uuid_pessoa`

`PUT|PATCH /api/controladoria/plano-de-contas/{uuid}`

- body antigo:
  - `uuid_empresa`
  - `empresa_uuid`
- body novo:
  - `uuid_pessoas`

- body antigo:
  - `saldos_iniciais[].uuid_empresa`
- body novo:
  - `saldos_iniciais[].uuid_pessoa`

`GET /api/controladoria/plano-de-contas`

- resposta antiga:
  - `uuid_empresa`
- resposta nova:
  - `uuid_pessoas`

- resposta antiga:
  - `saldos_iniciais[].uuid_empresa`
- resposta nova:
  - `saldos_iniciais[].uuid_pessoa`

`GET /api/controladoria/plano-de-contas/{uuid}`

- resposta antiga:
  - `uuid_empresa`
- resposta nova:
  - `uuid_pessoas`

- resposta antiga:
  - `saldos_iniciais[].uuid_empresa`
- resposta nova:
  - `saldos_iniciais[].uuid_pessoa`

### Parametros por Empresa

`POST /api/controladoria/parametros-por-empresas`

- body antigo:
  - `empresa_uuid`
- body novo:
  - `uuid_pessoa`

`PUT|PATCH /api/controladoria/parametros-por-empresas/{uuid}`

- body antigo:
  - `empresa_uuid`
- body novo:
  - `uuid_pessoa`

### Operacoes Padrao

`GET /api/controladoria/operacoes-padrao`

- query antiga:
  - `pessoa_uuid`
- query nova:
  - `uuid_pessoa`

`POST /api/controladoria/operacoes-padrao`

- body antigo:
  - `empresas[].pessoa_uuid`
  - `empresas[].empresa_uuid`
- body novo:
  - `empresas[].uuid_pessoa`

`PUT|PATCH /api/controladoria/operacoes-padrao/{uuid}`

- body antigo:
  - `empresas[].pessoa_uuid`
  - `empresas[].empresa_uuid`
- body novo:
  - `empresas[].uuid_pessoa`

`GET /api/controladoria/operacoes-padrao/{uuid}`

- resposta antiga:
  - `empresas[].pessoa_uuid`
- resposta nova:
  - `empresas[].uuid_pessoa`

### Operacoes Padrao Empresas

`GET /api/controladoria/operacoes-padrao-empresas/resumo/{uuid_pessoa}`

- rota já padronizada

`POST /api/controladoria/operacoes-padrao-empresas`

- body antigo:
  - `empresa_uuid`
  - `pessoa_uuid`
- body novo:
  - `uuid_pessoa`

`POST /api/controladoria/operacoes-padrao-empresas/replicar`

- body antigo:
  - `empresa_base_uuid`
  - `empresa_destino_uuid`
- body novo:
  - `uuid_pessoa_base`
  - `uuid_pessoa_destino`

### Contabilidade - Lancamentos

`GET /api/controladoria/contabilidade/gestao-contabil/lancamentos`

- query antiga:
  - `empresa_uuid`
- query nova:
  - `uuid_pessoa`

Observação:

- `pessoa_uuid` continua válido no filtro quando a busca for pela pessoa do lançamento, não pela empresa-contexto.

`POST /api/controladoria/contabilidade/gestao-contabil/lancamentos/historico`

- body antigo:
  - `empresa_uuid`
- body novo:
  - `uuid_pessoa`

`POST /api/controladoria/contabilidade/gestao-contabil/lancamentos/conta`

- body antigo:
  - `empresa_uuid`
- body novo:
  - `uuid_pessoa`

`PUT|PATCH /api/controladoria/contabilidade/gestao-contabil/lancamentos/{uuid}`

- body antigo:
  - `empresa_uuid`
- body novo:
  - `uuid_pessoa`

`POST /api/controladoria/contabilidade/gestao-contabil/contabilizacao-teste`

- body antigo:
  - `empresa_uuid`
- body novo:
  - `uuid_pessoa`

Resposta:

- `empresa_uuid` -> `uuid_pessoa`
- `pessoa_uuid` continua com significado próprio do lançamento

### Previsoes de Despesas

`GET /api/controladoria/financeiro/previsoes-despesas`

- query antiga:
  - `empresa_uuid`
- query nova:
  - `uuid_pessoa`

`POST /api/controladoria/financeiro/previsoes-despesas`

- body antigo:
  - `empresa_uuid`
- body novo:
  - `uuid_pessoa`

`PUT|PATCH /api/controladoria/financeiro/previsoes-despesas/{uuid}`

- body antigo:
  - `empresa_uuid`
- body novo:
  - `uuid_pessoa`

`GET /api/controladoria/financeiro/previsoes-despesas/{uuid}`

- resposta antiga:
  - `empresa_uuid`
- resposta nova:
  - `uuid_pessoa`

Observação:

- `pessoa_uuid` continua sendo a pessoa do fornecedor/beneficiário da previsão.

### Financeiro Faturas

`GET /api/controladoria/financeiro/financeiro-faturas`

- query antiga:
  - `empresa_uuid`
- query nova:
  - `uuid_pessoa`

Observação:

- `pessoa_uuid` continua sendo filtro da pessoa da fatura.

`POST /api/controladoria/financeiro/financeiro-faturas`

- body antigo:
  - `empresa_uuid`
- body novo:
  - `uuid_pessoa`

`PUT|PATCH /api/controladoria/financeiro/financeiro-faturas/{uuid}`

- body antigo:
  - `empresa_uuid`
- body novo:
  - `uuid_pessoa`

`GET /api/controladoria/financeiro/financeiro-faturas/{uuid}`

- resposta antiga:
  - `empresa_uuid`
- resposta nova:
  - `uuid_pessoa`

Observação:

- `pessoa_uuid` continua sendo a outra pessoa vinculada à fatura.

## Exemplos

### Historico

Antes:

```json
{
  "descricao": "Transferencia",
  "empresa_uuid": "11111111-1111-1111-1111-111111111111"
}
```

Depois:

```json
{
  "descricao": "Transferencia",
  "uuid_pessoas": [
    "aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaaa"
  ]
}
```

### Plano de Contas

Antes:

```json
{
  "indice": "1.1.01",
  "descricao": "Caixa",
  "uuid_empresa": [
    "11111111-1111-1111-1111-111111111111"
  ],
  "saldos_iniciais": [
    {
      "uuid_empresa": "11111111-1111-1111-1111-111111111111",
      "saldo_inicial": 1000,
      "data_saldo_inicial": "2026-04-01"
    }
  ]
}
```

Depois:

```json
{
  "indice": "1.1.01",
  "descricao": "Caixa",
  "uuid_pessoas": [
    "aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaaa"
  ],
  "saldos_iniciais": [
    {
      "uuid_pessoa": "aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaaa",
      "saldo_inicial": 1000,
      "data_saldo_inicial": "2026-04-01"
    }
  ]
}
```

### Operacao Padrao

Antes:

```json
{
  "descricao": "Recebimento",
  "empresas": [
    {
      "pessoa_uuid": "aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaaa",
      "historico_uuid": "hist-uuid"
    }
  ]
}
```

Depois:

```json
{
  "descricao": "Recebimento",
  "empresas": [
    {
      "uuid_pessoa": "aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaaa",
      "historico_uuid": "hist-uuid"
    }
  ]
}
```

### Lancamento Contabil

Antes:

```json
{
  "empresa_uuid": "11111111-1111-1111-1111-111111111111",
  "pessoa_uuid": "fornecedor-uuid",
  "historico_uuid": "hist-uuid",
  "valor": 250,
  "data_lancamento": "2026-04-16"
}
```

Depois:

```json
{
  "uuid_pessoa": "aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaaa",
  "pessoa_uuid": "fornecedor-uuid",
  "historico_uuid": "hist-uuid",
  "valor": 250,
  "data_lancamento": "2026-04-16"
}
```

### Financeiro Fatura

Antes:

```json
{
  "empresa_uuid": "11111111-1111-1111-1111-111111111111",
  "pessoa_uuid": "fornecedor-uuid",
  "historico_uuid": "hist-uuid",
  "categoria_financeira_uuid": "cat-uuid",
  "centro_custo_uuid": "cc-uuid",
  "conta_fluxo_uuid": "conta-uuid",
  "data_emissao": "2026-04-16",
  "data_lancamento": "2026-04-16",
  "parcelas": [
    {
      "data_vencimento": "2026-04-30",
      "valor": 500
    }
  ]
}
```

Depois:

```json
{
  "uuid_pessoa": "aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaaa",
  "pessoa_uuid": "fornecedor-uuid",
  "historico_uuid": "hist-uuid",
  "categoria_financeira_uuid": "cat-uuid",
  "centro_custo_uuid": "cc-uuid",
  "conta_fluxo_uuid": "conta-uuid",
  "data_emissao": "2026-04-16",
  "data_lancamento": "2026-04-16",
  "parcelas": [
    {
      "data_vencimento": "2026-04-30",
      "valor": 500
    }
  ]
}
```

## Checklist para o Front

- Atualizar types/interfaces onde a empresa de contexto ainda entra como `empresa_uuid`.
- Trocar filtros de query string para `uuid_pessoa`.
- Trocar listas de empresas vinculadas para `uuid_pessoas`.
- Trocar `saldos_iniciais[].uuid_empresa` para `saldos_iniciais[].uuid_pessoa`.
- Ajustar telas de operação padrão para usar `empresas[].uuid_pessoa`.
- Ajustar telas de replicação para `uuid_pessoa_base` e `uuid_pessoa_destino`.
- Revisar mapeamentos de resposta onde o front ainda lê `empresa_uuid` como contexto empresarial.
- Não substituir cegamente todo `pessoa_uuid` do front: em vários endpoints ele continua com outro significado.

## Regra de Migração Segura

Use esta regra prática no frontend:

- Se o campo representa a empresa logada, empresa ativa, empresa do contexto, empresa do vínculo ou empresa do filtro principal do módulo, usar `uuid_pessoa`.
- Se o campo representa outra pessoa do processo, como fornecedor, cliente ou beneficiário, manter `pessoa_uuid`.

## Observação Importante

O módulo `Plano de Contas` já foi refatorado no código para esse padrão, mas ainda existem testes unitários antigos com o contrato legado. Para o frontend, considere `uuid_pessoa` e `uuid_pessoas` como o contrato correto.
