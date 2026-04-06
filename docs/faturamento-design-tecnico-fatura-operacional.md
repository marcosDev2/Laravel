# Design Tecnico: `faturamento.fatura` e `faturamento.fatura_item`

## Entradas consideradas

- PRD base:
  - `docs/faturamento-prd-geracao-por-parametros.md`
- Tabelas atuais:
  - `faturamento.parametros_fatura`
  - `comercial.tipo_faturamento`
  - `lancamento.lancamento`
  - `lancamento.lancamento_item`
  - `lancamento.operacoes`
  - `controladoria.financeiro_fatura`
- Arquivos lidos:
  - `database/migrations/2026_03_03_120000_refactor_faturamento_lancamento_tables.php`
  - `app/Models/Faturamento/LancamentoItem.php`
  - `app/Repositories/Lancamento/OperacaoRepository.php`

## Objetivo

Definir a arquitetura tecnica da nova camada operacional de faturamento, separando:

- agrupamento operacional de cobranca em `faturamento.fatura`
- titulos financeiros em `controladoria.financeiro_fatura`

## Decisoes consolidadas

### 1. Separacao de dominios

- `faturamento.fatura` sera o agrupador operacional da cobranca
- `faturamento.fatura_item` sera a tabela de itens/fatos geradores da cobranca
- `controladoria.financeiro_fatura` continuara sendo o modulo financeiro de contas a pagar/receber

### 2. Duas pontas de cobranca

O sistema precisa faturar:

- ponta do lancamento
  - origem principal: `lancamento.lancamento_item`
- ponta do consumo
  - origem principal: `lancamento.operacoes`

### 3. Regra temporal por origem

- se `tipo_faturamento.origem = EMISSAO`
  - a ponta do lancamento pode ser faturada na emissao
  - a ponta do consumo continua faturando somente quando houver consumo
- se `tipo_faturamento.origem = CONSUMO`
  - a ponta do lancamento so pode ser faturada apos existir consumo
  - a ponta do consumo so pode ser faturada apos existir consumo

## Papel das tabelas atuais

### `faturamento.parametros_fatura`

Define a configuracao vigente por:

- `pessoa_uuid`
- `produto_servicos_uuid`
- `plano_pagamento_uuid`
- `tipo_faturamento_uuid`
- `taxa`

Essa tabela diz **como faturar**.

### `lancamento.lancamento_item`

Representa a ponta do lancamento e deve continuar como fonte para:

- valor-base de cobranca do lancamento
- data de emissao/lancamento
- empresa
- transportadora
- tipo_documento
- status e conferencia

Campos ja relevantes hoje:

- `uuid`
- `valor`
- `data`
- `saldo_residual`
- `conferido`
- `lancamento_status`
- `valor_taxa_posto_transp`
- `valor_taxa_transportadora`
- `tipo_documento_uuid`
- `empresa_uuid`
- `transportadora_uuid`
- `fatura_transportadora_uuid`
- `lancamento_uuid`

### `lancamento.operacoes`

Representa a ponta do consumo e deve continuar como fonte para:

- valor consumido
- taxa do beneficiario
- data de utilizacao
- beneficiario
- lancamento_item associado
- vinculo com fatura operacional

Campos ja relevantes hoje:

- `uuid`
- `valor_utilizado`
- `valor_taxa_beneficiario`
- `data_utilizacao`
- `beneficiario_uuid`
- `fatura_uuid`
- `lancamento_item_uuid`

### `controladoria.financeiro_fatura`

Nao deve ser usado como agrupador operacional da cobranca.

Ele deve receber o resultado financeiro posterior da cobranca consolidada em `faturamento.fatura`, em uma etapa de integracao.

## Modelo proposto

## Tabela principal: `faturamento.fatura`

### Responsabilidade

Agrupar uma cobranca operacional homogênea por:

- pessoa
- produto
- parametro vigente
- ponta faturada
- regra/origem de disparo
- periodo de referencia

### Colunas propostas

- `uuid` UUID PK
- `pessoa_uuid` UUID not null
- `produto_servicos_uuid` UUID not null
- `parametro_fatura_uuid` UUID not null
- `plano_pagamento_uuid` UUID not null
- `tipo_faturamento_uuid` UUID not null
- `data` date not null
  - data de geracao da fatura operacional
- `regra_origem` varchar(20) not null
  - valores: `EMISSAO`, `CONSUMO`
- `tipo` varchar(20) not null
  - representa a ponta faturada
  - valores: `LANCAMENTO`, `CONSUMO`
- `status` varchar(20) not null
  - valores sugeridos:
    - `ABERTA`
    - `AGRUPADA`
    - `ENVIADA`
    - `INTEGRADA_FINANCEIRO`
    - `CANCELADA`
- `periodo_inicio` date not null
- `periodo_fim` date not null
- `data_vencimento` date nullable
- `taxa_snapshot` numeric(15,2) not null
- `valor_bruto` numeric(15,2) not null default 0
- `valor_taxa` numeric(15,2) not null default 0
- `valor_final` numeric(15,2) not null default 0
- `envio_valor` numeric(15,2) not null default 0
- `financeiro_integrado` bool not null default false
- `financeiro_fatura_uuid` UUID nullable
- `created_at` timestamp
- `updated_at` timestamp

### Relacoes propostas

- `pessoa_uuid` -> `crm.pessoa.uuid`
- `parametro_fatura_uuid` -> `faturamento.parametros_fatura.uuid`
- `plano_pagamento_uuid` -> `comercial.plano_pagamento.uuid`
- `produto_servicos_uuid` -> `comercial.produto_servicos.uuid`
- `tipo_faturamento_uuid` -> `comercial.tipo_faturamento.uuid`
- `financeiro_fatura_uuid` -> `controladoria.financeiro_fatura.uuid` nullable

### Indices recomendados

- index `fatura_pessoa_status_idx` em (`pessoa_uuid`, `status`)
- index `fatura_parametro_idx` em (`parametro_fatura_uuid`)
- index `fatura_tipo_data_idx` em (`tipo`, `data`)
- index `fatura_regra_periodo_idx` em (`regra_origem`, `periodo_inicio`, `periodo_fim`)
- index `fatura_financeiro_integrado_idx` em (`financeiro_integrado`)

### Constraint recomendada

Para idempotencia do agrupamento:

- unique parcial ou composta por contexto de consolidacao, por exemplo:
  - `pessoa_uuid`
  - `produto_servicos_uuid`
  - `parametro_fatura_uuid`
  - `tipo`
  - `periodo_inicio`
  - `periodo_fim`
  - `status != CANCELADA`

A forma exata depende da regra final de reprocessamento.

## Tabela filha: `faturamento.fatura_item`

### Responsabilidade

Registrar os fatos geradores efetivamente incluidos em cada `faturamento.fatura`.

### Colunas propostas

- `uuid` UUID PK
- `fatura_uuid` UUID not null
- `fato_gerador_tipo` varchar(30) not null
  - valores: `LANCAMENTO_ITEM`, `OPERACAO`
- `lancamento_uuid` UUID nullable
- `lancamento_item_uuid` UUID nullable
- `operacao_uuid` UUID nullable
- `tipo_documento_uuid` UUID nullable
- `data_origem` date not null
- `valor_origem` numeric(15,2) not null default 0
- `valor_taxa` numeric(15,2) not null default 0
- `valor_total` numeric(15,2) not null default 0
- `metadata` jsonb nullable
- `created_at` timestamp
- `updated_at` timestamp

### Relacoes propostas

- `fatura_uuid` -> `faturamento.fatura.uuid`
- `lancamento_item_uuid` -> `lancamento.lancamento_item.uuid` nullable
- `operacao_uuid` -> `lancamento.operacoes.uuid` nullable
- `tipo_documento_uuid` -> `faturamento.tipo_documento.uuid` nullable

### Constraints recomendadas

#### 1. Uma unica origem por item

Adicionar check constraint para garantir:

- se `fato_gerador_tipo = LANCAMENTO_ITEM`
  - `lancamento_item_uuid` obrigatorio
  - `operacao_uuid` nulo
- se `fato_gerador_tipo = OPERACAO`
  - `operacao_uuid` obrigatorio
  - `lancamento_item_uuid` pode ficar nulo ou apenas referencial, conforme necessidade de auditoria

#### 2. Idempotencia

Unique recomendadas:

- unique em `lancamento_item_uuid` onde `lancamento_item_uuid is not null`
- unique em `operacao_uuid` onde `operacao_uuid is not null`

Isso impede que o mesmo fato gerador entre em duas faturas operacionais ativas.

### Indices recomendados

- index `fatura_item_fatura_idx` em (`fatura_uuid`)
- index `fatura_item_lancamento_item_idx` em (`lancamento_item_uuid`)
- index `fatura_item_operacao_idx` em (`operacao_uuid`)
- index `fatura_item_tipo_idx` em (`fato_gerador_tipo`)

## Estrategia de vinculo com tabelas atuais

### Ponta do lancamento

Usar `lancamento.lancamento_item.fatura_transportadora_uuid` como ponte de compatibilidade inicial com `faturamento.fatura.uuid`.

Leitura recomendada:

- curto prazo:
  - manter o campo atual
  - passar a referenciar `faturamento.fatura.uuid`
- medio prazo:
  - avaliar rename para um nome mais neutro, como `fatura_uuid_lancamento` ou `fatura_uuid`

### Ponta do consumo

Usar `lancamento.operacoes.fatura_uuid` apontando para `faturamento.fatura.uuid`.

Essa tabela ja esta mais aderente ao desenho novo e tende a exigir menos refatoracao semantica.

## Regras de elegibilidade por ponta

## Ponta `LANCAMENTO`

### Quando `regra_origem = EMISSAO`

Elegivel quando:

- existe parametro ativo
- `lancamento_item` pertence ao produto/pessoa corretos
- `tipo_documento_uuid` e permitido pelo tipo de faturamento
- item esta aprovado/conferido conforme regra final
- item ainda nao esta vinculado em `fatura_transportadora_uuid`

### Quando `regra_origem = CONSUMO`

Elegivel quando:

- todas as regras acima forem verdadeiras
- existir ao menos uma `operacao` para o `lancamento_item`

Observacao:
nesse caso, o fato gerador continua sendo o `lancamento_item`, mas o marco de liberacao e o consumo.

## Ponta `CONSUMO`

Elegivel quando:

- existe parametro ativo
- `operacao` pertence ao contexto correto
- `operacao` ainda nao tem `fatura_uuid`
- `operacao` esta dentro da janela de faturamento

Essa ponta sempre depende de consumo real, independentemente de `EMISSAO` ou `CONSUMO`.

## Regras de calculo sugeridas

### Ponta `LANCAMENTO`

Valor-base sugerido:

- `lancamento_item.valor`

Taxa sugerida:

- usar `parametros_fatura.taxa` como regra principal
- manter compatibilidade com campos ja existentes:
  - `valor_taxa_posto_transp`
  - `valor_taxa_transportadora`

Decisao pendente:

- definir se a taxa da fatura operacional sera recalculada do zero
- ou se os campos atuais do item serao tratados como snapshot oficial

### Ponta `CONSUMO`

Valor-base sugerido:

- `operacoes.valor_utilizado`

Taxa sugerida:

- `operacoes.valor_taxa_beneficiario`
  ou
- recalculo a partir de `parametros_fatura.taxa`

Decisao pendente:

- confirmar qual dos dois valores e o oficial para cobranca

## Migrations sugeridas

### Migration 1. Criar `faturamento.fatura`

Arquivo sugerido:

- `database/migrations/2026_xx_xx_xxxxxx_create_faturamento_fatura_table.php`

Responsabilidades:

- criar tabela principal
- criar FKs basicas
- criar indices de consulta

### Migration 2. Criar `faturamento.fatura_item`

Arquivo sugerido:

- `database/migrations/2026_xx_xx_xxxxxx_create_faturamento_fatura_item_table.php`

Responsabilidades:

- criar tabela de itens
- criar check constraint de origem unica
- criar uniques de idempotencia

### Migration 3. Ligar fontes atuais a `faturamento.fatura`

Arquivo sugerido:

- `database/migrations/2026_xx_xx_xxxxxx_link_lancamento_sources_to_faturamento_fatura.php`

Responsabilidades:

- adicionar FK de `lancamento.operacoes.fatura_uuid` para `faturamento.fatura.uuid`
- adicionar FK de `lancamento.lancamento_item.fatura_transportadora_uuid` para `faturamento.fatura.uuid`
- criar indices nessas colunas se ainda nao existirem

### Migration 4. Integracao futura com financeiro

Arquivo sugerido:

- `database/migrations/2026_xx_xx_xxxxxx_add_financeiro_link_to_faturamento_fatura.php`

Responsabilidades:

- adicionar `financeiro_fatura_uuid`
- adicionar `financeiro_integrado`

## Modelos sugeridos

- `app/Models/Faturamento/Fatura.php`
- `app/Models/Faturamento/FaturaItem.php`

### Relacoes sugeridas em `Fatura`

- `belongsTo` pessoa
- `belongsTo` parametroFatura
- `belongsTo` produtoServico
- `belongsTo` planoPagamento
- `belongsTo` tipoFaturamento
- `belongsTo` financeiroFatura nullable
- `hasMany` itens

### Relacoes sugeridas em `FaturaItem`

- `belongsTo` fatura
- `belongsTo` lancamentoItem nullable
- `belongsTo` operacao nullable

## Repositories sugeridos

- `app/Repositories/Faturamento/FaturaRepository.php`
- `app/Repositories/Faturamento/FaturaItemRepository.php`
- `app/Repositories/Faturamento/GeracaoFaturaRepository.php`

### Operacoes minimas

- criar fatura
- criar itens da fatura
- listar por filtros
- detalhar por UUID
- verificar existencia de fatura para fatos geradores
- marcar integracao financeira

## Actions sugeridas

### Geracao

- `GerarFaturasAction`
  - orquestra o processo completo
- `ResolverParametrosFaturaElegiveisAction`
- `ResolverFatosGeradoresLancamentoAction`
- `ResolverFatosGeradoresConsumoAction`
- `CriarFaturaLancamentoAction`
- `CriarFaturaConsumoAction`

### Consulta

- `ListFaturaAction`
- `ShowFaturaAction`

### Integracao

- `IntegrarFaturaAoFinanceiroAction`

## Contrato HTTP sugerido

### `POST /api/faturamento/faturas/gerar`

Body:

```json
{
  "data_referencia": "2026-04-06",
  "pessoa_uuid": null,
  "produto_servicos_uuid": null,
  "simular": false
}
```

Resposta resumida:

```json
{
  "data": {
    "geradas": 12,
    "ignoradas": 3,
    "faturas": [
      {
        "uuid": "uuid",
        "pessoa_uuid": "uuid",
        "tipo": "LANCAMENTO",
        "regra_origem": "EMISSAO",
        "valor_final": "150.00",
        "status": "ABERTA"
      }
    ]
  }
}
```

### `GET /api/faturamento/faturas`

Filtros:

- `pessoa_uuid`
- `produto_servicos_uuid`
- `tipo`
- `regra_origem`
- `status`
- `data_inicio`
- `data_fim`
- `financeiro_integrado`

### `GET /api/faturamento/faturas/{uuid}`

Retorna:

- cabecalho da fatura
- itens/fatos geradores
- snapshot de parametro
- status de integracao com financeiro

## Ordem recomendada de implementacao

### Etapa 1. Persistencia e consulta

- criar `faturamento.fatura`
- criar `faturamento.fatura_item`
- criar models e repositories
- expor listagem e detalhe

### Etapa 2. Geracao por ponta

- implementar geracao da ponta `LANCAMENTO`
- implementar geracao da ponta `CONSUMO`
- aplicar regra temporal de `EMISSAO` e `CONSUMO`

### Etapa 3. Integridade e idempotencia

- travar duplicidade por unique
- atualizar vinculos nas tabelas de origem
- criar logs de execucao

### Etapa 4. Integracao financeira

- transformar `faturamento.fatura` em `controladoria.financeiro_fatura`
- controlar status de integracao

## Riscos e pontos abertos

- o nome `fatura_transportadora_uuid` em `lancamento_item` pode ficar semanticamente pobre para a nova fase
- precisa confirmar se `tipo` na tabela `fatura` sera suficiente ou se vale manter `tipo` + `regra_origem`
- precisa fechar a regra oficial de calculo da taxa nas duas pontas
- precisa confirmar se uma fatura operacional pode misturar multiplos documentos/tipos ou deve ser homogênea por tipo documental
- precisa confirmar se a integracao com `controladoria.financeiro_fatura` sera 1:1 ou 1:N

## Resultado esperado

Ao final desse desenho:

- `faturamento.fatura` passa a ser o agrupador operacional da cobranca
- `faturamento.fatura_item` passa a ser a trilha auditavel dos fatos geradores incluidos
- `lancamento_item` e `operacoes` continuam como fontes de verdade das pontas
- `controladoria.financeiro_fatura` permanece desacoplada como titulo financeiro posterior
