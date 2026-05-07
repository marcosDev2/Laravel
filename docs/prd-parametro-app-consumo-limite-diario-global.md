# PRD Tecnico: Separacao de Limite Diario Global no Parametro App Consumo

## Objetivo

Separar a regra de consumo por produto da regra de quantidade maxima diaria por pessoa.

Regra correta de negocio:

- `taxa` continua por produto
- `max_consumos_total` continua por produto
- `tipo_pagamento_default` continua por produto
- `max_consumos_dia` deixa de ser por produto e passa a ser global por pessoa

## Problema Atual

Hoje `max_consumos_dia` esta acoplado a:

- `faturamento.parametro_app_consumo_default`
- `faturamento.parametro_app_consumo_pessoa`

Essas duas estruturas representam configuracao por produto.

Isso gera ambiguidade porque o backend passa a tratar o limite diario como se variasse por `pessoa + produto`, quando a regra desejada e por pessoa global.

## Decisao

Separar o dominio em dois blocos:

### 1. Configuracao por produto

Permanece em:

- `faturamento.parametro_app_consumo_default`
- `faturamento.parametro_app_consumo_pessoa`

Campos mantidos:

- `taxa`
- `max_consumos_total`
- `tipo_pagamento_default`

Campos removidos:

- `max_consumos_dia`

### 2. Limite diario global

Criar:

- `faturamento.parametro_app_consumo_limite_diario_default`
- `faturamento.parametro_app_consumo_limite_diario_pessoa`

Responsabilidade:

- definir a quantidade maxima diaria por `tipo_parceiro`
- permitir override global por `pessoa`

## Modelo Proposto

### `faturamento.parametro_app_consumo_limite_diario_default`

Campos:

- `uuid`
- `tipo_parceiro`
- `max_consumos_dia`
- `ativo`
- `created_at`
- `updated_at`

Escopo:

- um valor default global por `tipo_parceiro`

### `faturamento.parametro_app_consumo_limite_diario_pessoa`

Campos:

- `uuid`
- `pessoa_uuid`
- `tipo_parceiro`
- `max_consumos_dia`
- `origem`
- `parametro_app_consumo_limite_diario_default_uuid`
- `ativo`
- `created_at`
- `updated_at`

Escopo:

- override global por pessoa

## Regra de Fallback

### Parametro do produto

1. procurar `parametro_app_consumo_pessoa` ativo para `pessoa + produto`
2. se nao existir, usar `parametro_app_consumo_default` ativo para `tipo_parceiro + produto`

### Limite diario

1. procurar `parametro_app_consumo_limite_diario_pessoa` ativo para a pessoa
2. se nao existir, usar `parametro_app_consumo_limite_diario_default` ativo para o tipo de parceiro

## Regra de Contagem

`qtd_solicitacoes_realizadas_hoje` deve considerar:

- todos os consumos do dia da pessoa
- independentemente do produto

Nao deve haver filtro por `produto_uuid` nesta contagem diaria.

## Impacto no Consumo

### Continua por produto

- taxa aplicada no consumo
- limite total do produto
- sugestao de meio de pagamento

### Passa a ser global

- quantidade maxima diaria
- quantidade ja realizada no dia

## Impacto na Rota Mobile

Manter:

- `GET /api/mobile-register-init/me/documentos-liberados/{lancamento_item_uuid}/parametros-consumo`

Composicao da resposta:

- `taxa`: vem da configuracao do produto
- `qtd_maxima_solicitacoes_dia`: vem do limite diario global
- `qtd_solicitacoes_realizadas_hoje`: contagem global da pessoa no dia
- `valor_maximo_por_solicitacao`: continua vindo da regra do documento

## Impacto no Admin

Manter CRUD atual para configuracao por produto:

- `/api/faturamento/parametros-app-consumo/defaults`
- `/api/faturamento/parametros-app-consumo/pessoas`

Criar CRUD novo para limite diario global:

- `/api/faturamento/parametros-app-consumo/limites-diarios/defaults`
- `/api/faturamento/parametros-app-consumo/limites-diarios/pessoas`

## Aprovacao Mobile

Na aprovacao do cadastro mobile:

- continuar herdando o parametro por produto
- passar a herdar tambem o limite diario global quando existir default ativo para o tipo de parceiro

## Estrategia de Migracao

### Produto

- remover `max_consumos_dia` das tabelas atuais de parametro por produto

### Limite diario

Backfill conservador:

- para cada `tipo_parceiro`, criar um default global com o menor `max_consumos_dia` ativo encontrado hoje nos parametros por produto
- para cada `pessoa`, criar override global com o menor `max_consumos_dia` ativo encontrado hoje nos overrides por produto

Motivo:

- evita ampliar limite de consumo na migracao
- preserva a regra mais restritiva em caso de divergencia historica entre produtos

## Pendencia Operacional

Se houver produtos com limites diarios diferentes hoje para o mesmo parceiro, a migracao vai consolidar para o menor valor ativo.

Isso deve ser validado pelo time funcional apos o deploy.
