# Faturamento: Separacao Atual de Faturas

## Entradas consideradas

- Dominio principal: `faturamento`
- Endpoint relacionado: `POST /api/faturamento/faturas/gerar`
- Tabelas consideradas:
  - `faturamento.parametros_fatura`
  - `faturamento.fatura`
  - `faturamento.fatura_item`
  - `comercial.tipo_faturamento`
  - `comercial.tipo_faturamento_origem_documento`
  - `comercial.tipo_faturamento_dias`
  - `comercial.tipo_faturamento_execucao_dias`
  - `lancamento.lancamento`
  - `lancamento.lancamento_item`
  - `lancamento.operacoes`
- Arquivos lidos:
  - `app/Actions/Faturamento/Fatura/GenerateFaturaAction.php`
  - `app/Repositories/Faturamento/ParametroFaturaRepository.php`
  - `app/Repositories/Faturamento/LancamentoItemRepository.php`
  - `app/Repositories/Faturamento/OperacaoRepository.php`
  - `app/Repositories/Faturamento/FaturaRepository.php`

## Resumo executivo

No comportamento atual, a geracao de faturas parte sempre de um parametro ativo em `faturamento.parametros_fatura`.

Uma fatura operacional e separada principalmente por:

- `pessoa_uuid`
- `produto_servicos_uuid`
- `tipo`
- `regra_origem`

Essa separacao so acontece quando:

- existe um unico parametro ativo para a combinacao `pessoa_uuid + produto_servicos_uuid`
- o `tipo_faturamento` esta agendado para a `data_referencia`
- existem fatos geradores elegiveis para a combinacao

## Fonte de verdade da separacao

O ponto de partida e `faturamento.parametros_fatura`.

Cada parametro ativo define:

- quem sera faturado: `pessoa_uuid`
- qual produto entra na geracao: `produto_servicos_uuid`
- qual plano acompanha a fatura: `plano_pagamento_uuid`
- qual tipo de faturamento governa agenda e origem documental: `tipo_faturamento_uuid`
- qual taxa sera aplicada: `taxa`

O codigo considera inconsistente a existencia de mais de um parametro ativo para a mesma combinacao:

- `pessoa_uuid + produto_servicos_uuid`

Nessa situacao, a geracao nao separa em duas faturas diferentes. Ela registra erro e nao processa aquele contexto.

## Parametros usados na separacao

### 1. `pessoa_uuid`

Identifica a pessoa faturada.

E um dos componentes principais da chave operacional usada pela geracao.

### 2. `produto_servicos_uuid`

Identifica o produto vinculado ao faturamento.

Tambem faz parte da chave operacional base da geracao.

### 3. `data_referencia`

Nao define sozinha uma nova fatura, mas controla se a geracao pode acontecer naquele dia.

Ela e usada para:

- validar a agenda do `tipo_faturamento`
- limitar os fatos geradores elegiveis por data

### 4. `tipo_faturamento_uuid`

Nao cria sozinho uma subdivisao extra dentro do mesmo parametro ativo, mas define regras que impactam diretamente a separacao:

- agenda de execucao
- origem documental
- tipos de documento aceitos

### 5. `tipo`

O sistema sempre separa as faturas em duas naturezas operacionais:

- `LANCAMENTO`
- `CONSUMO`

Isso significa que, para o mesmo contexto de pessoa e produto, podem existir faturas diferentes por ponta faturada.

### 6. `regra_origem`

Define o marco operacional usado para disparar a cobranca daquela ponta.

Valores atuais:

- `EMISSAO`
- `CONSUMO`

Na implementacao atual:

- a fatura do tipo `LANCAMENTO` usa `EMISSAO` quando o tipo de faturamento possui origem `EMISSAO`
- a fatura do tipo `LANCAMENTO` usa `CONSUMO` quando o tipo de faturamento nao possui origem `EMISSAO`
- a fatura do tipo `CONSUMO` usa sempre `CONSUMO`

## Como o sistema monta as faturas hoje

### Etapa 1. Seleciona parametros ativos

O sistema lista os parametros ativos filtrando, quando informado no payload:

- `pessoa_uuid`
- `produto_servicos_uuid`

### Etapa 2. Valida unicidade operacional

O contexto base e agrupado por:

- `pessoa_uuid`
- `produto_servicos_uuid`

Se houver mais de um parametro ativo nessa combinacao, o processamento daquele contexto falha.

### Etapa 3. Valida agenda

O `tipo_faturamento` precisa ter compatibilidade com a `data_referencia`.

O sistema verifica o dia da semana da execucao contra `tipo_faturamento_dias` e `tipo_faturamento_execucao_dias`.

### Etapa 4. Resolve as regras efetivas

Para cada parametro valido, o sistema sempre tenta gerar ate duas linhas de faturamento:

1. uma para `tipo = LANCAMENTO`
2. uma para `tipo = CONSUMO`

As regras efetivas ficam assim:

| tipo | regra_origem |
| --- | --- |
| `LANCAMENTO` | `EMISSAO` ou `CONSUMO` |
| `CONSUMO` | `CONSUMO` |

### Etapa 5. Busca fatos geradores elegiveis

Para `LANCAMENTO`, os fatos geradores vem de:

- `lancamento.lancamento_item`

Filtros principais:

- `pessoa_uuid`
- `produto_servicos_uuid`
- `tipo_documento_uuids`
- `data_referencia`
- status do item
- conferencia
- marcacao de faturamento ainda nao realizada
- regra de consumo quando aplicavel

Para `CONSUMO`, os fatos geradores vem de:

- `lancamento.operacoes`

Filtros principais:

- `beneficiario_uuid`
- `produto_servicos_uuid`
- `tipo_documento_uuids`
- `data_referencia`
- status do item relacionado
- conferencia
- marcacao de faturamento ainda nao realizada

### Etapa 6. Consolida uma fatura por regra

Quando existem fatos geradores elegiveis, o sistema consolida uma fatura com:

- `pessoa_uuid`
- `produto_servicos_uuid`
- `parametro_fatura_uuid`
- `plano_pagamento_uuid`
- `tipo_faturamento_uuid`
- `tipo`
- `regra_origem`
- `periodo_inicio`
- `periodo_fim`

Os campos `periodo_inicio` e `periodo_fim` sao derivados das datas dos itens encontrados e representam o intervalo consolidado dentro daquela fatura.

## O que efetivamente separa uma fatura da outra

Na implementacao atual, a separacao pratica acontece por:

1. `pessoa_uuid`
2. `produto_servicos_uuid`
3. `tipo`
4. `regra_origem`

Em termos operacionais:

- pessoa diferente gera contexto diferente
- produto diferente gera contexto diferente
- `LANCAMENTO` e `CONSUMO` geram faturas diferentes
- a ponta `LANCAMENTO` muda entre `EMISSAO` e `CONSUMO` conforme o `tipo_faturamento`

## O que nao separa fatura hoje

Os campos abaixo influenciam filtro, exibicao ou calculo, mas nao criam uma nova subdivisao de fatura por si so:

- `serial`
- `numero_documento`
- `tipo_documento_uuid`
- `tipo_documento_nome`
- `plano_pagamento_uuid`
- `taxa`
- `nome da pessoa`
- `nome_fantasia`

Observacao:

- `tipo_documento_uuid` restringe quais documentos podem entrar
- `plano_pagamento_uuid` e `taxa` sao herdados do parametro vigente
- `serial` e apenas um identificador humano da fatura apos a persistencia
- `numero_documento` e apenas um atributo dos itens agregados

## Exemplo objetivo

Se existir um parametro ativo para:

- `pessoa_uuid = P1`
- `produto_servicos_uuid = PROD1`

E o tipo de faturamento permitir execucao no dia e possuir documentos elegiveis, o sistema pode gerar:

1. uma fatura `LANCAMENTO` com `regra_origem = EMISSAO` ou `CONSUMO`
2. uma fatura `CONSUMO` com `regra_origem = CONSUMO`

Os documentos elegiveis entram como itens dessas faturas, mas nao geram uma fatura por documento.

## Limitacoes atuais

- nao existe no codigo atual uma chave unica de banco explicitando formalmente toda a regra de separacao
- a consolidacao depende do lote encontrado na execucao do dia
- `periodo_inicio` e `periodo_fim` sao derivados dos itens encontrados, nao de uma janela de corte formal persistida antes da geracao

## Arquivos de referencia

- `app/Actions/Faturamento/Fatura/GenerateFaturaAction.php`
- `app/Repositories/Faturamento/ParametroFaturaRepository.php`
- `app/Repositories/Faturamento/LancamentoItemRepository.php`
- `app/Repositories/Faturamento/OperacaoRepository.php`
- `app/Repositories/Faturamento/FaturaRepository.php`
