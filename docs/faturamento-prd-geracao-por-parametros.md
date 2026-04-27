# PRD: Faturamento Baseado em `parametros_fatura`

## Entradas consideradas

- Documento tecnico complementar:
  - `docs/faturamento-design-tecnico-fatura-operacional.md`
- Dominio principal: `faturamento`
- Dominios relacionados:
  - `comercial` para origem dos parametros de faturamento
  - `lancamento` para documentos elegiveis a faturar
- Tabelas e estruturas consideradas:
  - `faturamento.parametros_fatura`
  - `faturamento.fatura` (nova)
  - `faturamento.fatura_item` (nova)
  - `comercial.tipo_faturamento`
  - `comercial.tipo_faturamento_origem_documento`
  - `comercial.tipo_faturamento_dias`
  - `comercial.tipo_faturamento_execucao_dias`
  - `lancamento.lancamento`
  - `lancamento.lancamento_item`
  - `lancamento.operacoes`
- Arquivos-base usados:
  - `database/migrations/2026_03_22_100000_create_faturamento_parametros_fatura_table.php`
  - `app/Repositories/Faturamento/ParametroFaturaRepository.php`
  - `app/Actions/Comercial/Pipeline/UpsertPipelineParecerAltaDirecaoAction.php`
  - `docs/comercial_integracao_frontend.md`
  - `tests/Feature/Comercial/PipelineCrudTest.php`
  - `app/Actions/Faturamento/Conferencia/ListConferenciaAction.php`

## Resumo executivo

O modulo de Faturamento deve usar `faturamento.parametros_fatura` como fonte de verdade para decidir **como** cada pessoa/beneficiario deve ser faturada por produto. Esses parametros ja sao efetivados automaticamente quando uma pipeline comercial e aprovada no funil 4 e guardam:

- quem sera faturado (`pessoa_uuid`)
- qual produto esta habilitado (`produto_servicos_uuid`)
- qual tipo de faturamento governa a agenda e a origem documental (`tipo_faturamento_uuid`)
- qual taxa comercial sera usada (`taxa`)

O `plano_pagamento_uuid` deixa de ser persistido no parametro e passa a ser resolvido a partir do `tipo_faturamento_dia` casado na execucao do faturamento.

O produto a ser construido agora e a camada de geracao de faturamento que consulta esses parametros ativos, encontra fatos geradores elegiveis no dominio de lancamentos e gera registros em `faturamento.fatura` de forma auditavel e idempotente.

## Contexto atual

### 1. Como os parametros nascem hoje

Hoje `parametros_fatura` e criado no fluxo de aprovacao da analise da alta direcao em `comercial.pipeline`.

Regras observadas no codigo:

- somente pipelines ativas no funil 4 podem receber parecer
- quando o parecer e `APROVADO`, os produtos da proposta sao efetivados
- cada produto ativo precisa ter:
  - `tipo_faturamento_uuid`
  - `taxa`
- o `tipo_faturamento_uuid` precisa ter `plano_pagamento_uuid` configurado em todos os itens de `dias`
- para cada combinacao `pessoa_uuid + produto_servicos_uuid`, o sistema:
  - desativa o parametro ativo anterior
  - cria um novo parametro ativo com os dados aprovados
- se a efetivacao falhar, a transacao inteira e revertida

### 2. O que `parametros_fatura` representa

`faturamento.parametros_fatura` e uma configuracao operacional vigente por pessoa e produto. A tabela atual possui:

- `uuid`
- `pessoa_uuid`
- `produto_servicos_uuid`
- `tipo_faturamento_uuid`
- `taxa`
- `ativo`

Existe indice para busca por `pessoa_uuid + produto_servicos_uuid + ativo`, reforcando que a consulta principal do modulo deve partir dessa chave.

### 3. O que `tipo_faturamento` ja entrega

O tipo de faturamento, mantido em `comercial`, ja define duas dimensoes essenciais para a geracao:

- **origem documental**
  - `EMISSAO` e/ou `CONSUMO`
  - documentos permitidos por tipo (`documentos_uuid`)
- **agenda de faturamento**
  - `dias`: dia principal de faturamento
  - `plano_pagamento_uuid`: plano aplicado quando aquele dia for o dia casado
  - `execucao_dias`: quais dias da semana disparam aquela regra

Exemplo real existente em seed:

- `SEMANAL EMISSAO`
  - origem: `EMISSAO`
  - dias de faturamento: `2` e `5`
- `SEMANAL CONSUMO`
  - origem: `CONSUMO`
  - dias de faturamento: `3` e `6`

### 4. Leitura de negocio para o dominio financeiro

Neste contexto, a instituicao atua em duas pontas:

- antecipa ou disponibiliza recurso para pagamento
- cobra taxa e precisa receber de quem lanca
- cobra taxa tambem no uso/consumo desse recurso

Por isso, o faturamento nao deve ser lido como um unico evento. O sistema precisa suportar faturamento em duas pontas do ciclo operacional:

- **ponta do lancamento**
  - representa a cobranca associada a quem lanca
  - o `lancamento_item` e o fato gerador principal
- **ponta do consumo**
  - representa a cobranca associada a quem consome/utiliza
  - a `operacao` e o fato gerador principal

Leitura funcional recomendada:

- `parametros_fatura` define **como faturar**
- `lancamento_item` define o fato gerador da ponta do lancamento
- `operacao` define o fato gerador da ponta do consumo
- `faturamento.fatura` agrupa a cobranca operacional
- `controladoria.financeiro_fatura` nao e a fatura operacional; ele representa o contas a pagar/receber posterior
- `tipo_faturamento` define **quando** a ponta do lancamento sera faturada:
  - `EMISSAO`: a ponta do lancamento fatura na emissao
  - `CONSUMO`: a ponta do lancamento fatura apenas apos consumo
- a ponta do consumo continua vinculada ao consumo efetivo

## Problema

Hoje o projeto ja possui:

- configuracao comercial efetivada em `parametros_fatura`
- tipos de faturamento com agenda e origem
- modulo de conferencia de lancamentos
- fatos geradores em duas pontas:
  - `lancamento_item` para a ponta do lancamento
  - `operacoes` para a ponta do consumo
- marcacoes de itens faturados e operacoes com `fatura_uuid`
- modulo financeiro separado em `controladoria.financeiro_fatura`, que deve ser tratado como etapa posterior

Mas ainda nao existe um fluxo fechado de faturamento que:

1. leia os parametros ativos
2. descubra quais fatos geradores podem ser faturados
3. diferencie faturamento por ponta de lancamento e por ponta de consumo
4. aplique a regra temporal da origem `EMISSAO` e `CONSUMO`
4. aplique a agenda do tipo de faturamento
5. calcule valores e taxa
6. gere uma `faturamento.fatura` rastreavel
7. marque os itens/operacoes como faturados

## Objetivo do produto

Construir um fluxo de faturamento que gere registros em `faturamento.fatura` a partir de fatos geradores elegiveis, usando `parametros_fatura` como configuracao obrigatoria por pessoa e produto.

## Objetivos detalhados

- usar somente parametros ativos como fonte de configuracao
- respeitar o `tipo_faturamento` para agenda e origem
- suportar faturamento na ponta do lancamento e na ponta do consumo
- respeitar a mudanca de momento de cobranca conforme a flag `EMISSAO` ou `CONSUMO`
- gerar faturamento apenas para fatos geradores aptos e ainda nao faturados
- preservar rastreabilidade entre parametro, documentos de origem e fatura gerada
- suportar reprocessamento seguro sem duplicidade
- preparar a base para integracao posterior com `controladoria.financeiro_fatura`

## Nao objetivos nesta primeira fase

- refazer o processo comercial de aprovacao
- alterar o contrato atual de `tipo_faturamento`
- substituir o modulo de conferencia
- substituir ou reutilizar diretamente `controladoria.financeiro_fatura` como agrupador operacional
- definir toda a jornada financeira posterior ao faturamento sem validacao do negocio

## Usuarios e atores

- Operacao/Faturamento
  - deseja gerar faturamento com seguranca e previsibilidade
- Backoffice/Comercial
  - deseja que a configuracao aprovada no comercial seja refletida automaticamente no faturamento
- Financeiro/Controladoria
  - precisa de rastreabilidade entre origem, taxa aplicada e documentos faturados
- Engenharia/QA
  - precisa de regras objetivas para implementar e testar

## Fonte de verdade funcional

### Parametro ativo por pessoa e produto

O sistema deve considerar valido apenas o registro em `faturamento.parametros_fatura` com:

- `ativo = true`
- correspondente a uma combinacao de `pessoa_uuid + produto_servicos_uuid`

Se houver mais de um registro ativo para a mesma chave, o sistema deve tratar como inconsistencia operacional.

### Agenda de faturamento

A agenda deve ser derivada de `comercial.tipo_faturamento`:

- `dias` informa o dia principal de faturamento
- `execucao_dias` informa quando aquela regra pode rodar

Interpretacao inicial recomendada para o MVP:

- o job/processo de faturamento roda diariamente
- no dia corrente, o sistema identifica quais tipos de faturamento possuem `execucao_dias` compativel com o dia da semana atual
- para esses tipos, o sistema calcula a janela de documentos elegiveis conforme o `dia` de referencia

Observacao:
o calculo exato da janela temporal ainda precisa de validacao do negocio, porque o codigo atual define a agenda semanal, mas nao materializa ainda a regra de corte em um servico de faturamento.

### Origem documental

Os fatos geradores elegiveis devem respeitar a configuracao de origem do `tipo_faturamento`.

Interpretacao funcional validada:

- `EMISSAO`
  - a ponta do lancamento fatura na emissao
  - a ponta do consumo continua faturando apenas quando houver consumo
- `CONSUMO`
  - a ponta do lancamento passa a faturar apenas apos consumo
  - a ponta do consumo tambem fatura apos consumo
- `documentos_uuid` restringe quais tipos documentais entram na geracao

Leitura operacional recomendada:

- a origem `EMISSAO` nao elimina a ponta do consumo; ela apenas antecipa a cobranca da ponta do lancamento
- a origem `CONSUMO` sincroniza as duas pontas para faturar somente apos o consumo
- a implementacao deve manter regras separadas de elegibilidade, calculo e agrupamento para cada ponta, mesmo quando o disparo ocorrer no mesmo marco temporal

## Escopo funcional do MVP

### 1. Consulta de parametros aptos

O motor de faturamento deve listar parametros ativos e, para cada um:

- identificar a pessoa/beneficiario
- identificar o produto
- carregar o tipo de faturamento com origem e dias
- carregar a taxa comercial
- resolver o plano de pagamento pelo `tipo_faturamento_dia` casado

### 2. Descoberta de fatos geradores elegiveis

Para cada parametro ativo, o sistema deve buscar fatos geradores no dominio `lancamento` que:

- pertencam a mesma pessoa/beneficiario do parametro
- pertencam ao mesmo produto do parametro
- tenham tipo documental permitido pelo `tipo_faturamento`
- estejam dentro da janela temporal elegivel
- estejam aprovados/conferidos quando essa validacao fizer parte do fluxo
- ainda nao tenham sido faturados

O sistema deve suportar duas trilhas:

- **trilha da ponta do lancamento**
  - usa `lancamento_item` como origem principal
  - representa a cobranca para quem lanca
- **trilha da ponta do consumo**
  - usa `operacoes` como origem principal
  - representa a cobranca para quem consome/utiliza

Regra temporal por origem:

- quando a origem for `EMISSAO`
  - a trilha da ponta do lancamento pode gerar cobranca na emissao
  - a trilha da ponta do consumo continua aguardando consumo
- quando a origem for `CONSUMO`
  - a trilha da ponta do lancamento aguarda consumo
  - a trilha da ponta do consumo aguarda consumo

Sinais existentes hoje no codigo que podem ser usados como filtro:

- `lancamento_item.conferido`
- `lancamento_item.lancamento_status`
- `lancamento_item.faturado_transportadora`
- `lancamento.operacoes.faturado`
- `lancamento.operacoes.fatura_uuid`

### 3. Geracao da fatura/lote

Para cada conjunto elegivel, o sistema deve gerar uma entidade `faturamento.fatura` contendo no minimo:

- identificador da fatura/lote
- pessoa faturada
- produto
- parametro de origem utilizado
- plano de pagamento aplicado
- tipo de faturamento aplicado
- taxa aplicada
- periodo/janela de faturamento
- itens/documentos consolidados
- valor bruto
- valor da taxa
- valor liquido ou valor final faturado
- status inicial

### 4. Vinculacao e travamento de duplicidade

Ao concluir a geracao:

- os fatos geradores usados devem ficar vinculados a `faturamento.fatura` gerada
- o sistema deve preencher a referencia de faturamento nas operacoes/itens elegiveis
- uma nova execucao com os mesmos documentos nao pode gerar duplicidade

### 5. Consulta operacional

O modulo deve disponibilizar, no minimo:

- listagem de faturamentos gerados
- detalhe de uma fatura com seus documentos de origem
- filtros por pessoa, produto, periodo, status e tipo de faturamento

### 6. Integracao posterior com o financeiro

Nesta etapa, `faturamento.fatura` deve ser o agrupador principal do modulo.

Integracao futura esperada:

- uma `faturamento.fatura` pode originar um ou mais registros em `controladoria.financeiro_fatura`
- essa integracao deve acontecer depois da consolidacao da cobranca operacional
- o modulo financeiro continua responsavel por contas a pagar/receber, baixa, renegociacao, remanescente e demais eventos financeiros

## Regras de negocio

### Regras obrigatorias

- faturamento so pode usar `parametros_fatura` com `ativo = true`
- faturamento sem parametro ativo nao deve ser gerado
- um produto sem `tipo_faturamento_uuid` ou `taxa` nao pode entrar em faturamento
- um `tipo_faturamento` sem `plano_pagamento_uuid` configurado em todos os dias nao pode entrar em faturamento
- quando um novo parametro substituir o anterior, apenas o parametro novo deve valer para geracoes futuras
- o tipo de faturamento define os tipos documentais, a agenda e a regra temporal de cada ponta
- o sistema deve suportar cobranca na ponta do lancamento e na ponta do consumo
- com `EMISSAO`, apenas a ponta do lancamento pode faturar na emissao
- com `CONSUMO`, tanto a ponta do lancamento quanto a ponta do consumo faturam apenas apos consumo
- fatos geradores ja faturados nao podem ser reutilizados
- `controladoria.financeiro_fatura` nao deve ser usado como tabela principal de agrupamento operacional
- a geracao deve ser transacional

### Regras recomendadas para o MVP

- se o parametro ativo mudar, a mudanca afeta apenas documentos ainda nao faturados
- a taxa usada na fatura deve ser copiada do parametro no momento da geracao, para manter historico
- a fatura deve guardar snapshot do plano e do tipo de faturamento usados, evitando dependencia de leitura futura do cadastro mutavel

### Regras de erro

- se houver inconsistencia em `parametros_fatura` para a mesma pessoa/produto, bloquear a geracao e registrar erro operacional
- se o `tipo_faturamento` nao tiver origem ou agenda valida, bloquear a geracao
- se nao houver documentos elegiveis para um parametro, o processo nao gera fatura e registra resultado vazio

## Fluxo proposto

1. Processo diario/manual inicia geracao de faturamento.
2. Sistema carrega parametros ativos.
3. Para cada parametro:
   - carrega `tipo_faturamento`
   - valida agenda do dia
   - resolve origem permitida
   - avalia as duas pontas:
     - ponta do lancamento
     - ponta do consumo
   - aplica a regra temporal:
     - `EMISSAO` -> lancamento pode faturar na emissao; consumo so apos consumo
     - `CONSUMO` -> as duas pontas faturam so apos consumo
   - busca fatos geradores elegiveis
4. Sistema agrupa fatos geradores conforme a regra do lote/fatura.
5. Sistema calcula valores e taxa.
6. Sistema persiste `faturamento.fatura`.
7. Sistema vincula fatos geradores a `fatura_uuid`.
8. Sistema retorna resumo de geracao.

## Requisitos funcionais

### RF01. Geracao por parametro ativo

O sistema deve gerar faturamento somente a partir de `parametros_fatura` ativos.

### RF02. Busca por pessoa e produto

O sistema deve usar `pessoa_uuid + produto_servicos_uuid` como eixo de configuracao do faturamento.

### RF03. Respeito ao tipo de faturamento

O sistema deve usar o `tipo_faturamento_uuid` do parametro para:

- determinar origem documental
- determinar agenda/janela de execucao

### RF04. Suporte a duas pontas de faturamento

O sistema deve suportar geracao de faturamento:

- na ponta do lancamento
- na ponta do consumo

com regras independentes de elegibilidade e rastreabilidade.

### RF05. Regra temporal por origem

O sistema deve aplicar a seguinte regra:

- `EMISSAO`
  - faturar a ponta do lancamento na emissao
  - faturar a ponta do consumo apenas quando houver consumo
- `CONSUMO`
  - faturar a ponta do lancamento apenas quando houver consumo
  - faturar a ponta do consumo apenas quando houver consumo

### RF06. Aplicacao da taxa

O sistema deve aplicar a `taxa` do parametro na composicao da fatura.

### RF07. Respeito ao plano de pagamento

O sistema deve transportar para a fatura o `plano_pagamento_uuid` resolvido no `tipo_faturamento_dia` casado, para orientar vencimentos/parcelamento em etapas posteriores.

### RF08. Bloqueio de duplicidade

O sistema deve impedir que um mesmo documento ou operacao seja faturado mais de uma vez.

### RF09. Rastreabilidade

O sistema deve permitir saber:

- qual parametro originou a fatura
- qual ponta da cobranca esta sendo faturada
- quais fatos geradores foram usados
- qual taxa foi aplicada
- em qual execucao a fatura foi gerada
- se a fatura operacional ja foi ou nao integrada ao financeiro

### RF10. Reprocessamento seguro

O sistema deve suportar reexecucao sem gerar duplicidade quando nenhuma mudanca funcional ocorreu na base elegivel.

## Requisitos nao funcionais

- consultas principais devem usar filtros indexados por pessoa/produto/status
- geracao deve ser transacional por lote
- o processo deve registrar logs operacionais e erros por parametro
- a arquitetura deve seguir o padrao do projeto:
  - `Controller -> Action -> Repository -> Model`
- regras de negocio devem ficar nas `Actions/Services`

## Contrato minimo de dados da fatura gerada

Este fluxo deve criar uma entidade propria em `faturamento`, separada de `controladoria.financeiro_fatura`.

### Tabela principal sugerida: `faturamento.fatura`

Como base para implementacao, o registro principal deve conter pelo menos:

- `uuid`
- `pessoa_uuid`
- `produto_servicos_uuid`
- `parametro_fatura_uuid`
- `plano_pagamento_uuid`
- `tipo_faturamento_uuid`
- `taxa_snapshot`
- `origem_faturamento` (`EMISSAO` ou `CONSUMO`)
- `ponta_faturamento` (`LANCAMENTO` ou `CONSUMO`)
- `periodo_inicio`
- `periodo_fim`
- `valor_bruto`
- `valor_taxa`
- `valor_final`
- `envio_valor`
- `status`
- `financeiro_integrado` (bool)
- `financeiro_fatura_uuid` nullable
- `created_at`
- `updated_at`

### Tabela filha sugerida: `faturamento.fatura_item`

Itens vinculados devem conter pelo menos:

- `fatura_uuid`
- `fato_gerador_tipo` (`LANCAMENTO_ITEM` ou `OPERACAO`)
- `lancamento_uuid` ou `lancamento_item_uuid` ou `operacao_uuid`
- `tipo_documento_uuid`
- `valor_origem`
- `data_origem`

Regra estrutural recomendada:

- `faturamento.fatura` representa o agrupamento da cobranca
- `faturamento.fatura_item` representa os fatos geradores incluidos
- `controladoria.financeiro_fatura` fica desacoplada como titulo financeiro posterior

## API sugerida para o MVP

### Gerar faturamento

- `POST /api/faturamento/faturas/gerar`

Body sugerido:

```json
{
  "data_referencia": "2026-04-06",
  "pessoa_uuid": null,
  "produto_servicos_uuid": null,
  "simular": false
}
```

### Listar faturamentos

- `GET /api/faturamento/faturas`

Filtros sugeridos:

- `pessoa_uuid`
- `produto_servicos_uuid`
- `tipo_faturamento_uuid`
- `status`
- `data_inicio`
- `data_fim`
- `per_page`

### Detalhar faturamento

- `GET /api/faturamento/faturas/{uuid}`

### Integrar ao financeiro

Opcional em fase posterior:

- `POST /api/faturamento/faturas/{uuid}/integrar-financeiro`

### Reprocessar ou cancelar

Definir em etapa posterior, conforme fechamento das regras de reversao.

## Criterios de aceite do MVP

- dado um parametro ativo por pessoa/produto, o sistema encontra fatos geradores elegiveis e gera faturamento
- dado um parametro inativo, o sistema nao gera faturamento
- dado um parametro substituido, apenas o novo parametro e usado em novas geracoes
- dado um fato gerador ja faturado, ele nao entra novamente
- dado um tipo com origem `EMISSAO`, a ponta do lancamento pode faturar na emissao
- dado um tipo com origem `EMISSAO`, a ponta do consumo continua faturando apenas quando houver consumo
- dado um tipo com origem `CONSUMO`, as duas pontas faturam apenas apos consumo
- dado um tipo de faturamento sem agenda/origem valida, a geracao e bloqueada
- dado um erro na persistencia da fatura, nenhuma vinculacao parcial permanece gravada
- a consulta do faturamento detalha claramente parametro, taxa e fatos geradores de origem
- a fatura operacional e persistida em `faturamento.fatura`, nao em `controladoria.financeiro_fatura`

## Metricas de sucesso

- percentual de fatos geradores elegiveis efetivamente faturados por execucao
- quantidade de falhas por inconsistencia de parametro
- tempo medio de geracao por lote
- quantidade de duplicidades evitadas
- tempo medio entre aprovacao comercial e primeira geracao de faturamento

## Dependencias

- leitura de `parametros_fatura`
- leitura de `tipo_faturamento` com `origem` e `dias`
- leitura do dominio `lancamento`
- criacao da entidade `faturamento.fatura`
- criacao da entidade `faturamento.fatura_item`
- definicao do vinculo definitivo com `lancamento.operacoes.fatura_uuid`
- definicao da integracao posterior com `controladoria.financeiro_fatura`

## Riscos e perguntas abertas

- A janela do tipo de faturamento deve considerar dia de emissao, dia de consumo ou ambos conforme `nome_origem`?
- O agrupamento da fatura sera por pessoa, por produto, por transportadora ou por combinacao desses campos?
- O plano de pagamento gera parcelas automaticamente no faturamento ou apenas referencia contratual?
- A taxa representa percentual sobre valor bruto, valor liquido do beneficiario ou outra base?
- E permitido faturamento manual fora da agenda do tipo?
- Como tratar fatos geradores aprovados antes da troca de parametro, mas ainda nao faturados?
- A ponta do lancamento e a ponta do consumo geram faturas separadas ou podem coexistir no mesmo lote?
- O sistema cobrara atores distintos em cada ponta ou a mesma pessoa com naturezas de cobranca diferentes?
- Uma `faturamento.fatura` deve gerar um unico titulo em `controladoria.financeiro_fatura` ou pode desdobrar em varios?

## Recomendacao de implementacao em etapas

### Fase 1. Leitura e simulacao

- criar consulta de parametros ativos
- resolver agenda e origem
- separar ponta de lancamento e ponta de consumo
- aplicar regra temporal de `EMISSAO` e `CONSUMO`
- listar fatos geradores elegiveis sem persistir fatura

### Fase 2. Persistencia da fatura

- criar `faturamento.fatura`
- criar `faturamento.fatura_item`
- persistir cabecalho e itens
- vincular fatos geradores

### Fase 3. Operacao e auditoria

- disponibilizar listagem e detalhe
- adicionar logs de execucao
- suportar simulacao, rerun e rastreabilidade

### Fase 4. Integracao financeira

- transformar `faturamento.fatura` em titulo(s) financeiro(s) quando aplicavel
- integrar com `controladoria.financeiro_fatura`
- controlar status de integracao

## Resultado esperado

Ao final desse produto, o faturamento passa a ser uma extensao natural da aprovacao comercial:

- Comercial define configuracao
- `parametros_fatura` efetiva a configuracao
- Faturamento consulta a configuracao ativa
- O sistema reconhece as duas pontas de cobranca:
  - lancamento
  - consumo
- O sistema aplica o marco temporal correto:
  - `EMISSAO` antecipa apenas a ponta do lancamento
  - `CONSUMO` faz as duas pontas faturarem apenas apos consumo
- O sistema gera `faturamento.fatura` de forma previsivel, auditavel e sem duplicidade
- O financeiro recebe esses agrupamentos em etapa posterior por meio de integracao com `controladoria.financeiro_fatura`
