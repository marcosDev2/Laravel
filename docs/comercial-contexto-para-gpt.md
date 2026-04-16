# Contexto do modulo Comercial para GPT

Este documento existe para ser usado como contexto de trabalho para GPTs, copilots e agentes de IA que precisem entender a estrutura completa do modulo `Comercial` deste backend Laravel.

A ideia e simples:

- explicar a arquitetura do modulo
- explicar as entidades principais
- explicar as regras de negocio mais importantes
- explicar as rotas e fluxos criticos
- reduzir chance de o modelo inventar comportamento

## Como descrever este modulo para o GPT

Pode usar este resumo:

> O modulo `Comercial` deste projeto Laravel atende o dominio de pipeline comercial. A arquitetura segue o padrao `Controller -> Action -> Repository -> Model`, com validacao em `FormRequest` e rotas agrupadas em `routes/api/api_comercial.php` sob `auth:sanctum`. O schema principal do modulo e `comercial`, mas ele se integra com `crm`, `auth` e `faturamento`. O fluxo principal e a `pipeline`, que passa por 8 funis fixos, possui tabelas de apoio, regras especificas por etapa, rotas especializadas para produtos, documentos, parecer da alta direcao, anotacoes, logs e envio de e-mail comercial. O GPT nao deve inventar rotas, campos ou regras fora do que estiver descrito abaixo.

## Arquitetura do modulo

### Padrao tecnico

- rotas em `routes/api/api_comercial.php`
- controllers em `app/Http/Controllers/Comercial`
- actions em `app/Actions/Comercial`
- repositories em `app/Repositories/Comercial`
- requests em `app/Http/Requests/Comercial`
- models em `app/Models/Comercial`
- testes de feature em `tests/Feature/Comercial`

### Fluxo arquitetural esperado

- `Controller` recebe HTTP e delega
- `FormRequest` valida contrato de entrada
- `Action` concentra regra de negocio
- `Repository` concentra leitura e persistencia
- `Model` representa a tabela

### Regras arquiteturais

- nao colocar regra pesada em controller
- nao criar padrao paralelo sem necessidade
- manter consistencia com estruturas existentes do projeto
- preferir resposta no formato `{ "data": ... }`
- rotas protegidas exigem autenticacao via `auth:sanctum`

## Prefixo e autenticacao

Todas as rotas do modulo usam prefixo:

`/api/comercial`

Quase tudo exige autenticacao.

## Schemas e integracoes

### Schema principal

- `comercial`

### Schemas relacionados

- `crm`
  - pessoas, contatos, emails, telefones, socios
- `auth`
  - usuario para autoria e logs
- `faturamento`
  - tipos de documento e efetivacao em `parametros_fatura`

## Entidades principais do Comercial

### Tabelas de apoio

Principais cadastros:

- `canal_origem`
- `consultor_venda`
- `plano_pagamento`
- `categoria_produto_servicos`
- `produto_servicos`
- `motivo_reprovacao`
- `tipo_faturamento`
- `pipeline_documento_tipo`
- `pipeline_sla_funil`

### Agregado principal

- `pipeline`

### Entidades da pipeline

- `transacoes_funil`
- `pipeline_produto`
- `pipeline_produto_detalhe`
- `pipeline_documento`
- `analise_credito`
- `analise_credito_anexo`
- `referencias_comerciais`
- `parecer_alta_direcao`
- `anotacoes`
- `anotacoes_anexo`
- `pipeline_log`

## Funis fixos da pipeline

O campo `funil` e inteiro e segue este mapa fixo:

- `1` = `Prospeccao`
- `2` = `Proposta`
- `3` = `Documentacao`
- `4` = `Analise de Credito`
- `5` = `Contrato`
- `6` = `Ativacao`
- `7` = `Treinamento`
- `8` = `Pos Venda`

O modelo nao deve assumir outro mapa de funis.

## Regras gerais da pipeline

- pipeline so pode ser alterada ou movimentada quando estiver `ativa`
- pipeline nova nasce no funil `1`
- pipeline nova nasce com `visualizada = false`
- `GET /api/comercial/pipelines/{uuid}` marca `visualizada = true`
- o fluxo de funil e sequencial
- nao pode pular funis no avanço normal
- o funil `4` nao fecha pela rota normal de avanço; depende do parecer da alta direcao
- nao pode existir nova pipeline ativa para a mesma pessoa se ela ja estiver em pipeline ativa entre funis `1` e `4`

## Regras por funil

### Funil 1 - Prospeccao

- etapa inicial da pipeline
- pode existir contato, canal de origem e pessoa elegivel

### Funil 2 - Proposta

- produtos da proposta sao geridos por rota especifica
- nao pode repetir o mesmo `produto_servicos_uuid` ativo na mesma pipeline
- cada produto precisa de detalhe com:
  - `tipo_faturamento_uuid`
  - `taxa`
  - `taxa_pagamento_agencia` quando aplicavel
- envio de e-mail comercial e manual e tem rota propria
- o envio de e-mail so funciona para pipeline ativa no funil `2`

### Funil 3 - Documentacao

- documentos so podem ser gerenciados no funil `3`
- cada tipo de documento aceita apenas um documento ativo por pipeline
- o catalogo de documentos depende se a pessoa e `posto` ou `transportadora`

### Funil 4 - Analise de Credito

- analise tecnica e parecer da alta direcao sao operacoes separadas
- update de analise nao aceita `parecer_alta_direcao` no payload
- anexos da analise sao agrupados em:
  - `analise_financeira`
  - `parecer_juridico`
  - `analise_risco`
  - `analise_contabil`

### Funil 5 em diante

- `Contrato`, `Ativacao`, `Treinamento` e `Pos Venda` usam o mesmo campo `funil`
- a pipeline pode chegar nesses estados conforme o fluxo normal ou parecer

## Parecer da alta direcao

Rota dedicada:

- `PUT /api/comercial/pipelines/{uuid}/parecer-alta-direcao`

Estados possiveis:

- `APROVADO`
- `REPROVADO`
- `ALTERAR`

Efeito:

- `APROVADO`
  - move para funil `5`
  - exige produtos aptos
  - efetiva produtos em `faturamento.parametros_fatura`
- `ALTERAR`
  - pode voltar para funil `2` ou `3`, ou permanecer no `4`
- `REPROVADO`
  - mantém no funil `4`
  - inativa a pipeline
  - nao efetiva no faturamento

## Integracao com Faturamento

O Comercial conversa com Faturamento principalmente em dois pontos:

### Tipo de faturamento

- usa tipos e dias de faturamento
- regras de origem validas:
  - `EMISSAO`
  - `CONSUMO`

### Efetivacao

Quando a alta direcao aprova:

- cada produto ativo da pipeline pode gerar uma linha em `faturamento.parametros_fatura`
- o mapeamento usa:
  - pessoa da pipeline
  - produto da proposta
  - tipo de faturamento
  - taxa
  - taxa de pagamento agencia

## SLA por funil

Existe configuracao de SLA por funil.

### Estrutura

- tabela: `comercial.pipeline_sla_funil`
- um registro por funil
- campos principais:
  - `funil`
  - `dias`

### Regras

- cada funil pode ter apenas um SLA
- `dias` e inteiro e maior que zero
- nao existe exclusao do SLA
- SLA e informativo e nao bloqueia acoes

### Rotas de SLA

- `GET /api/comercial/tabela-de-apoio/sla-funis`
- `POST /api/comercial/tabela-de-apoio/sla-funis`
- `PUT|PATCH /api/comercial/tabela-de-apoio/sla-funis/{uuid}`

### SLA no retorno da pipeline

#### Kanban

`GET /api/comercial/pipelines`

Cada item pode trazer:

- `previsao_termino`
- `sla_dias`
- `status_sla`

#### Detalhe

`GET /api/comercial/pipelines/{uuid}`

O bloco `sla` traz:

- `funil`
- `funil_titulo`
- `dias`
- `data_inicio`
- `previsao_termino`
- `status`
- `historico_funis`

### Regra do historico de SLA

- `historico_funis` e unico por funil
- se a pipeline passou mais de uma vez no mesmo funil, o backend preserva apenas a passagem mais recente daquele funil

## Rotas principais do modulo

### Tabelas de apoio

Rotas diretas sob `/api/comercial`:

- `canais-origem`
- `consultores-venda`
- `planos-pagamento`
- `categoria-produto-servicos`
- `produto-servicos`
- `motivos-reprovacao`
- `tipos-faturamento`
- `documento-tipos`

Rotas sob `/api/comercial/tabela-de-apoio`:

- `sla-funis`

### Pipeline

- `GET /api/comercial/pipelines/pessoa`
- `GET /api/comercial/pipelines`
- `POST /api/comercial/pipelines`
- `GET /api/comercial/pipelines/{uuid}`
- `PUT|PATCH /api/comercial/pipelines/{uuid}`
- `DELETE /api/comercial/pipelines/{uuid}`
- `PATCH /api/comercial/pipelines/{uuid}/funil`
- `PATCH /api/comercial/pipelines/{uuid}/inativar`
- `PUT /api/comercial/pipelines/{uuid}/parecer-alta-direcao`

### Produtos da pipeline

- `POST /api/comercial/pipelines/{uuid}/produtos`
- `DELETE /api/comercial/pipelines/{uuid}/produtos/{produto}`

### Documentos da pipeline

- `GET /api/comercial/pipelines/{uuid}/documentos`
- `POST /api/comercial/pipelines/{uuid}/documentos`
- `DELETE /api/comercial/pipelines/{uuid}/documentos/{documento}`
- `GET /api/comercial/pipelines/{uuid}/documentos/{documento}/download`

### Analise de credito

- `GET /api/comercial/pipelines/{uuid}/analise-credito/anexos/{anexo}/download`

### Anotacoes

- `GET /api/comercial/pipelines/{uuid}/anotacoes`
- `POST /api/comercial/pipelines/{uuid}/anotacoes`
- `GET /api/comercial/pipelines/{uuid}/anotacoes/{anotacao}`
- `GET /api/comercial/pipelines/{uuid}/anotacoes/{anotacao}/anexos/{anexo}/download`

### Auditoria e historico

- `GET /api/comercial/pipelines/{uuid}/transacoes-funil`
- `GET /api/comercial/pipelines/{uuid}/logs`

### Pessoas e socios

- `PUT /api/comercial/pipelines/{uuid}/socios`
- `GET /api/comercial/socios/{socio_uuid}/documentos`
- `PUT /api/comercial/socios/{socio_uuid}/documentos`

### E-mail comercial do funil 2

- `GET /api/comercial/pipelines/{uuid}/enviar-email/preview/{tipo}`
- `POST /api/comercial/pipelines/{uuid}/enviar-email`

## Contratos importantes que o GPT deve conhecer

### GET `/api/comercial/pipelines`

Retorna card de kanban, nao o detalhe completo.

Campos relevantes:

- `uuid`
- `nome`
- `cnpj`
- `tipo_empresa`
- `descricao`
- `previsao_termino`
- `sla_dias`
- `status_sla`
- `funil`
- `pronto`

### GET `/api/comercial/pipelines/{uuid}`

Retorna detalhe rico da pipeline.

Blocos importantes:

- `canal_origem`
- `pessoa`
- `consultor_venda`
- `sla`
- `produtos`
- `documentos`
- `socios`
- `analise_credito`
- `historico`
- `total_transacoes_funil`

### Forma dos produtos no detalhe

`produtos[]` no detalhe e achatado para o frontend.

Campos comuns:

- `uuid`
- `nome`
- `taxa`
- `taxa_pagamento_agencia`
- `tipo_faturamento`
- `autor`
- `data`

### Forma do historico

`historico[]` traz resumo das anotacoes de todos os funis:

- `id`
- `autor`
- `data`
- `conteudo`
- `destacado`
- `inline` quando houver
- `anexo` quando houver

## Regras que o GPT nao deve inventar

- nao inventar novos funis
- nao inventar novos status de parecer
- nao inventar delete para SLA
- nao assumir que produto da proposta usa rota generica de update da pipeline
- nao assumir que documento pode ser enviado fora do funil `3`
- nao assumir que parecer da alta direcao entra no mesmo payload da analise tecnica
- nao assumir que o plano de pagamento vem mais no detalhe de produto da proposta
- nao assumir que `historico_funis` pode repetir o mesmo funil

## Arquivos-chave para o GPT consultar

### Rotas

- `routes/api/api_comercial.php`

### Regras de negocio e docs

- `agent-docs/comercial-business-rules.md`
- `docs/comercial_integracao_frontend.md`
- `docs/comercial-sla-funil-frontend.md`
- `docs/comercial-envio-email-funil-2-frontend.md`

### Acoes centrais da pipeline

- `app/Actions/Comercial/Pipeline/CreatePipelineAction.php`
- `app/Actions/Comercial/Pipeline/UpdatePipelineAction.php`
- `app/Actions/Comercial/Pipeline/AdvancePipelineFunilAction.php`
- `app/Actions/Comercial/Pipeline/UpsertPipelineParecerAltaDirecaoAction.php`
- `app/Actions/Comercial/Pipeline/CreatePipelineProdutoAction.php`
- `app/Actions/Comercial/Pipeline/CreatePipelineDocumentoAction.php`
- `app/Actions/Comercial/Pipeline/SendPipelineEmailAction.php`
- `app/Actions/Comercial/Pipeline/PreviewPipelineEmailPdfAction.php`
- `app/Actions/Comercial/Pipeline/Concerns/FormatsPipeline.php`

### Repositories

- `app/Repositories/Comercial/PipelineRepository.php`
- `app/Repositories/Comercial/PipelineSlaFunilRepository.php`

## Prompt pronto para colar no GPT

Se quiser um contexto inicial enxuto, pode colar isto:

```text
Quero que voce atue considerando o modulo Comercial deste backend Laravel.

Regras importantes:
- a arquitetura segue Controller -> Action -> Repository -> Model, com validacao em FormRequest
- as rotas do modulo ficam em routes/api/api_comercial.php e usam prefixo /api/comercial com auth:sanctum
- o agregado principal e a pipeline comercial
- os funis sao fixos: 1 Prospeccao, 2 Proposta, 3 Documentacao, 4 Analise de Credito, 5 Contrato, 6 Ativacao, 7 Treinamento, 8 Pos Venda
- pipeline ativa so pode avancar sequencialmente
- o funil 4 fecha apenas pela rota de parecer da alta direcao
- produtos da proposta usam rota especifica
- documentos so podem ser geridos no funil 3
- parecer da alta direcao e separado da analise tecnica
- existe SLA por funil configuravel em dias, sem delete, e ele aparece no kanban e no detalhe da pipeline
- no detalhe da pipeline, sla.historico_funis tem no maximo uma entrada por funil; se houve repeticao, vale a passagem mais recente
- o modulo integra com crm, auth e faturamento

Nao invente rotas, campos ou regras fora desse contexto. Se precisar inferir algo, assuma o minimo possivel e prefira apontar o arquivo onde a regra deveria estar.
```
