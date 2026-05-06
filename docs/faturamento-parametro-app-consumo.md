# Modulo: Parametros do App para Consumo

Documento tecnico do modulo que suporta o consumo mobile de documentos liberados para `motorista` e `frotista`, incluindo heranca de defaults, limites de consumo, taxa snapshot na operacao e integracao com faturamento.

## Objetivo

O modulo existe para separar tres responsabilidades:

- parametrizacao operacional do app
- historico do consumo realizado
- faturamento posterior desses consumos

Ele nao substitui `faturamento.parametros_fatura`. O papel dele e definir como o parceiro consome no app e qual taxa deve ser congelada na operacao.

## Escopo funcional

Uso atual:

- `motorista`
- `frotista`

Fora de escopo deste modulo:

- `posto`

Regra explicita:

- `posto` nao usa `faturamento.parametro_app_consumo_default`
- `posto` nao usa `faturamento.parametro_app_consumo_pessoa`
- `posto` nao deve congelar taxa em `lancamento.operacoes` por este modulo
- no fluxo de `posto`, a taxa continua sendo resolvida no faturamento, pela regra financeira vigente

## Tabelas

### `faturamento.parametro_app_consumo_default`

Molde administrado pelo financeiro por `tipo_parceiro + produto`.

Campos principais:

- `uuid`
- `tipo_parceiro`
- `produto_servicos_uuid`
- `taxa`
- `max_consumos_total`
- `max_consumos_dia`
- `tipo_pagamento_default`
- `ativo`

Responsabilidade:

- servir de configuracao base para novos parceiros aprovados no app
- manter a regra padrao por produto sem depender de cadastro individual

Observacao:

- neste contexto, "parceiro" significa apenas `motorista` e `frotista`
- `posto` nao deve receber defaults neste modulo

### `faturamento.parametro_app_consumo_pessoa`

Configuracao individual efetiva por `pessoa + produto`.

Campos principais:

- `uuid`
- `pessoa_uuid`
- `tipo_parceiro`
- `produto_servicos_uuid`
- `taxa`
- `max_consumos_total`
- `max_consumos_dia`
- `tipo_pagamento_default`
- `origem`
- `parametro_app_consumo_default_uuid`
- `ativo`

Responsabilidade:

- representar a configuracao real usada no consumo
- sobrescrever o default quando houver excecao para uma pessoa especifica

Regra principal:

- quando existir configuracao individual ativa, ela vale no consumo
- o default so entra como fallback quando a pessoa nao tiver configuracao ativa para o produto

Observacao:

- este cadastro individual existe apenas para `motorista` e `frotista`
- nao deve ser criado `parametro_app_consumo_pessoa` para `posto` por causa do consumo

### `lancamento.operacoes`

Historico do consumo realizado.

Campos usados por este modulo:

- `valor_utilizado`
- `valor_taxa_beneficiario`
- `taxa_percentual_snapshot`
- `parametro_app_consumo_pessoa_uuid`
- `beneficiario_uuid`
- `data_utilizacao`
- `lancamento_item_uuid`

Responsabilidade:

- congelar a taxa realmente usada naquele consumo
- preservar historico para faturamento posterior sem recalcule retroativo

Observacao:

- o uso de `taxa_percentual_snapshot`, `valor_taxa_beneficiario` e `parametro_app_consumo_pessoa_uuid` neste modulo vale para consumos de `motorista` e `frotista`
- para `posto`, a operacao nao deve depender deste modulo para calcular taxa

### `lancamento.operacao_pagamento`

Historico do meio de pagamento usado no consumo.

Campos principais:

- `operacao_uuid`
- `tipo_pagamento`
- `pessoa_pix_uuid`
- `dado_bancario_uuid`
- `pix_tipo_chave`
- `pix_chave`
- `banco_uuid`
- `agencia`
- `conta`
- `tipo_conta`
- `favorecido_nome`
- `favorecido_documento`

Responsabilidade:

- registrar o meio escolhido no consumo
- manter snapshot da chave PIX ou conta usada

## O que nao fica nos parametros

Os parametros do app nao guardam mais:

- `pessoa_pix_uuid_default`
- `dado_bancario_uuid_default`

Decisao adotada:

- o parametro pode sugerir apenas `tipo_pagamento_default`
- a chave PIX ou conta bancaria e sempre escolhida pelo usuario no momento do consumo

## Heranca de defaults

Na aprovacao do cadastro mobile:

- `PF` aprovado vira `motorista`
- `PJ` aprovado vira `frotista`
- o sistema consulta os defaults ativos do tipo de parceiro
- para cada produto sem config individual ativa, cria uma linha em `parametro_app_consumo_pessoa`

Regras:

- copia `taxa`, limites e `tipo_pagamento_default`
- nao copia conta bancaria nem chave PIX
- nao sobrescreve configuracao individual ativa ja existente

Implementacao principal:

- `App\Services\Faturamento\ParametroAppConsumoService`
- `App\Actions\Auth\MobileRegisterInit\ReviewMobileRegisterUserAction`

Importante:

- esta heranca automatica existe apenas no fluxo de aprovacao mobile
- ela nao se aplica a `posto`

## Consumo no app

Fluxo do consumo:

1. validar que o documento liberado pertence ao parceiro autenticado
2. inferir o tipo de parceiro pelo profile mobile
3. resolver configuracao individual por `pessoa + produto`
4. se nao existir config individual, usar o default ativo
5. validar `max_consumos_total`
6. validar `max_consumos_dia`
7. calcular a taxa no ato do consumo
8. gravar snapshot da taxa em `lancamento.operacoes`
9. gravar o pagamento final em `lancamento.operacao_pagamento`

Formulas atuais:

- `taxa_percentual_snapshot = taxa vigente da config`
- `valor_taxa_beneficiario = valor_utilizado * taxa / 100`

Meios de pagamento aceitos hoje:

- `pix`
- `deposito_conta`

Dominio preparado para futuro:

- `remessa`

Observacao de dominio:

- este fluxo de consumo parametrizado e especifico para o app de `motorista` e `frotista`
- `posto` continua no fluxo em que a taxa e calculada no faturamento

## Relacao com faturamento

O faturamento agora opera em modo hibrido:

### Operacoes vindas do app

- usam `taxa_percentual_snapshot` e `valor_taxa_beneficiario` gravados na operacao
- nao recalculam a taxa pela configuracao vigente no momento da fatura

### Fluxo legado ou sem snapshot

- continua usando `faturamento.parametros_fatura`

### Fluxo de posto

- `posto` permanece fora deste modulo
- para `posto`, a taxa nao e congelada no consumo por `parametro_app_consumo`
- a taxa continua sendo apurada no faturamento conforme a regra financeira vigente

### Cabecalho da fatura

Regra do `taxa_snapshot`:

- se todos os itens tiverem a mesma taxa, o cabecalho usa essa taxa
- se houver taxa mista entre operacoes, o cabecalho usa a taxa efetiva agregada da propria fatura

## Modulo administrativo do financeiro

Rotas autenticadas em `auth:sanctum`:

### Defaults

- `GET /api/faturamento/parametros-app-consumo/defaults`
- `POST /api/faturamento/parametros-app-consumo/defaults`
- `GET /api/faturamento/parametros-app-consumo/defaults/{uuid}`
- `PUT|PATCH /api/faturamento/parametros-app-consumo/defaults/{uuid}`
- `DELETE /api/faturamento/parametros-app-consumo/defaults/{uuid}`

Payload base:

```json
{
  "tipo_parceiro": "motorista",
  "produto_servicos_uuid": "uuid-do-produto",
  "taxa": 0.8,
  "max_consumos_total": 10,
  "max_consumos_dia": 2,
  "tipo_pagamento_default": "pix"
}
```

### Overrides por pessoa

- `GET /api/faturamento/parametros-app-consumo/pessoas`
- `POST /api/faturamento/parametros-app-consumo/pessoas`
- `GET /api/faturamento/parametros-app-consumo/pessoas/{uuid}`
- `PUT|PATCH /api/faturamento/parametros-app-consumo/pessoas/{uuid}`
- `DELETE /api/faturamento/parametros-app-consumo/pessoas/{uuid}`

Payload base:

```json
{
  "pessoa_uuid": "uuid-da-pessoa",
  "tipo_parceiro": "motorista",
  "produto_servicos_uuid": "uuid-do-produto",
  "taxa": 1.2,
  "max_consumos_total": 12,
  "max_consumos_dia": 1,
  "tipo_pagamento_default": "deposito_conta",
  "origem": "manual",
  "parametro_app_consumo_default_uuid": "uuid-opcional-do-default"
}
```

Filtros de listagem suportados hoje:

### Defaults

- `tipo_parceiro`
- `produto_servicos_uuid`
- `nome_produto`
- `tipo_pagamento_default`
- `ativo`
- `per_page`

### Pessoa

- `pessoa_uuid`
- `tipo_parceiro`
- `produto_servicos_uuid`
- `nome_produto`
- `nome_pessoa`
- `documento`
- `tipo_pagamento_default`
- `ativo`
- `per_page`

## Testes que cobrem o modulo

- `Tests\\Feature\\Auth\\MobileRegisterInitTest`
- `Tests\\Feature\\Auth\\MobileRegisterConsumeReleasedDocumentTest`
- `Tests\\Feature\\Faturamento\\FaturaGenerationTest`
- `Tests\\Feature\\Faturamento\\ParametroAppConsumoCrudTest`

## Arquivos centrais

- `app/Services/Faturamento/ParametroAppConsumoService.php`
- `app/Actions/Auth/MobileRegisterInit/ReviewMobileRegisterUserAction.php`
- `app/Actions/Auth/MobileRegisterInit/ConsumeMyMobileRegisterReleasedDocumentAction.php`
- `app/Actions/Lancamento/Core/ConsumirLancamentoPadraoAction.php`
- `app/Actions/Faturamento/Fatura/GenerateFaturaAction.php`
- `routes/api/api_faturamento.php`
- `routes/api/api_mobile_register_init.php`
