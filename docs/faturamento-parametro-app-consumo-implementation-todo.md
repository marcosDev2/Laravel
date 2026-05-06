# Checklist de Implementacao: Parametros do App para Consumo e Faturamento

Checklist operacional para acompanhar a implementacao do modulo de parametros do app, o snapshot de taxa no consumo e o comportamento hibrido do faturamento.

## 1. Decisoes Fechadas

- [x] O modulo sera de suporte operacional do app e administracao do financeiro.
- [x] O modulo atende `motorista` e `frotista`.
- [x] `posto` ficou fora do escopo funcional deste modulo.
- [x] Para `posto`, a taxa continua sendo calculada no faturamento, e nao no consumo do app.
- [x] A taxa do parceiro que usa o app sera resolvida no consumo.
- [x] A taxa resolvida no consumo sera congelada na `lancamento.operacoes`.
- [x] No faturamento de consumo vindo do app nao havera recalculo da taxa.
- [x] No faturamento legado ou nao vindo do app continua valendo o calculo por `faturamento.parametros_fatura`.
- [x] O meio de pagamento efetivamente usado sera salvo em `lancamento.operacao_pagamento`.
- [x] O app escolhera a chave PIX ou a conta bancaria no momento do consumo.
- [x] Os parametros do app nao manterao mais `pessoa_pix_uuid_default`.
- [x] Os parametros do app nao manterao mais `dado_bancario_uuid_default`.
- [x] O parametro pode manter apenas `tipo_pagamento_default` como sugestao de uso.

## 2. Estrutura Alvo

### 2.1 Tabelas de parametro do app

- [x] Criar ou ajustar `faturamento.parametro_app_consumo_default`.
- [x] Criar ou ajustar `faturamento.parametro_app_consumo_pessoa`.
- [x] Criar `faturamento.parametro_app_consumo_limite_diario_default`.
- [x] Criar `faturamento.parametro_app_consumo_limite_diario_pessoa`.

Campos esperados em `parametro_app_consumo_default`:

- [x] `uuid`
- [x] `tipo_parceiro`
- [x] `produto_servicos_uuid`
- [x] `taxa`
- [x] `max_consumos_total`
- [x] `tipo_pagamento_default`
- [x] `ativo`
- [x] `created_at`
- [x] `updated_at`

Campos esperados em `parametro_app_consumo_pessoa`:

- [x] `uuid`
- [x] `pessoa_uuid`
- [x] `tipo_parceiro`
- [x] `produto_servicos_uuid`
- [x] `taxa`
- [x] `max_consumos_total`
- [x] `tipo_pagamento_default`
- [x] `origem`
- [x] `parametro_app_consumo_default_uuid`
- [x] `ativo`
- [x] `created_at`
- [x] `updated_at`

Campos esperados em `parametro_app_consumo_limite_diario_default`:

- [x] `uuid`
- [x] `tipo_parceiro`
- [x] `max_consumos_dia`
- [x] `ativo`
- [x] `created_at`
- [x] `updated_at`

Campos esperados em `parametro_app_consumo_limite_diario_pessoa`:

- [x] `uuid`
- [x] `pessoa_uuid`
- [x] `tipo_parceiro`
- [x] `max_consumos_dia`
- [x] `origem`
- [x] `parametro_app_consumo_limite_diario_default_uuid`
- [x] `ativo`
- [x] `created_at`
- [x] `updated_at`

### 2.2 Campos que nao devem existir mais

- [x] Remover `pessoa_pix_uuid_default` de `faturamento.parametro_app_consumo_default`.
- [x] Remover `dado_bancario_uuid_default` de `faturamento.parametro_app_consumo_default`.
- [x] Remover `pessoa_pix_uuid_default` de `faturamento.parametro_app_consumo_pessoa`.
- [x] Remover `dado_bancario_uuid_default` de `faturamento.parametro_app_consumo_pessoa`.

## 3. Cadastro e Heranca de Defaults

- [x] Ao aprovar cadastro mobile de `motorista`, copiar defaults ativos para a configuracao da pessoa.
- [x] Ao aprovar cadastro mobile de `frotista`, copiar defaults ativos para a configuracao da pessoa.
- [x] A copia deve considerar `tipo_parceiro + produto`.
- [x] A copia deve considerar tambem o limite diario global do `tipo_parceiro`.
- [x] A copia nao deve sobrescrever configuracao individual ja existente.
- [x] A copia deve levar `taxa`, `max_consumos_total` e `tipo_pagamento_default` nas configuracoes por produto.
- [x] A copia deve levar `max_consumos_dia` para a configuracao global da pessoa.
- [x] A copia nao deve levar chave PIX especifica nem conta bancaria especifica.

## 4. Regra de Consumo do App

- [x] Resolver a configuracao da pessoa por `pessoa_uuid + produto_servicos_uuid`.
- [x] Se nao houver configuracao da pessoa, usar o default ativo como fallback.
- [x] Resolver o limite diario global por `pessoa_uuid`.
- [x] Validar `max_consumos_total`.
- [x] Validar `max_consumos_dia`.
- [x] Calcular a taxa no momento do consumo.
- [x] Gravar `valor_taxa_beneficiario` na operacao.
- [x] Gravar `taxa_percentual_snapshot` na operacao.
- [x] Gravar `parametro_app_consumo_pessoa_uuid` na operacao quando houver config individual.
- [x] Gravar o pagamento escolhido em `lancamento.operacao_pagamento`.
- [x] Permitir `tipo_pagamento = pix`.
- [x] Permitir `tipo_pagamento = deposito_conta`.
- [ ] Preparar o dominio para `tipo_pagamento = remessa` quando entrar no fluxo.

## 5. Regra de Faturamento

- [x] Para `OPERACAO` com `taxa_percentual_snapshot`, usar a taxa snapshot da operacao.
- [x] Para `OPERACAO` com snapshot, nao recalcular pela taxa vigente de `parametros_fatura`.
- [x] Para fluxo legado sem snapshot, continuar calculando por `parametros_fatura`.
- [x] Para `LANCAMENTO_ITEM`, preservar a regra atual do faturamento, salvo alinhamento posterior.
- [x] Revisar o campo de cabecalho `fatura.taxa_snapshot` para nao ficar inconsistente em faturas com operacoes do app.
- [x] Garantir que metadados da fatura indiquem a origem da taxa: `operacao` ou `parametro_fatura`.

## 6. Modulo Administrativo do Financeiro

- [x] Criar listagem de defaults do app.
- [x] Criar cadastro de default do app.
- [x] Criar edicao de default do app.
- [x] Criar inativacao de default do app.
- [x] Criar listagem de parametros por pessoa.
- [x] Criar cadastro de override por pessoa.
- [x] Criar edicao de override por pessoa.
- [x] Criar inativacao de override por pessoa.
- [x] Criar CRUD de limites diarios default.
- [x] Criar CRUD de limites diarios por pessoa.
- [x] Documentar claramente que a configuracao da pessoa e a que vale no consumo.

## 7. Contratos do App

- [x] Expor os tipos de pagamento de consumo.
- [x] Permitir consumo informando `tipo_pagamento`.
- [x] Permitir consumo com `pix_uuid` quando `tipo_pagamento = pix`.
- [x] Permitir consumo com `dado_bancario_uuid` quando `tipo_pagamento = deposito_conta`.
- [x] Expor rota para o app consultar a configuracao operacional antes do consumo.
- [x] Documentar que a conta ou chave usada nao vem do parametro e sim da escolha do usuario no app.

## 8. Testes

- [x] Testar criacao de defaults do app.
- [x] Testar criacao de override por pessoa.
- [x] Testar copia de defaults na aprovacao do cadastro mobile.
- [x] Testar que configuracao individual nao e sobrescrita na reaplicacao dos defaults.
- [x] Testar limite total de consumos.
- [x] Testar limite diario de consumos por pessoa, independente do produto.
- [x] Testar calculo da taxa no consumo.
- [x] Testar persistencia de `taxa_percentual_snapshot` na operacao.
- [x] Testar persistencia de `valor_taxa_beneficiario` na operacao.
- [x] Testar faturamento usando snapshot para operacoes do app.
- [x] Testar faturamento usando `parametros_fatura` para operacoes legadas.
- [x] Testar remocao dos campos default de PIX e conta das entidades do modulo.

## 9. Documentacao

- [x] Documentar o modulo de parametros do app.
- [x] Documentar o comportamento de copia do default para a pessoa.
- [x] Documentar a regra de limites de consumo.
- [x] Documentar a regra hibrida do faturamento.
- [x] Atualizar o contrato do mobile para reforcar a escolha do meio de pagamento no consumo.

## 10. Arquivos Ja Impactados

Arquivos que ja entraram no escopo e precisam ser revisitados durante a implementacao:

- [x] `database/migrations/2026_05_05_130000_create_faturamento_parametro_app_consumo_tables.php`
- [x] `app/Models/Faturamento/ParametroAppConsumoDefault.php`
- [x] `app/Models/Faturamento/ParametroAppConsumoPessoa.php`
- [x] `app/Models/Faturamento/ParametroAppConsumoLimiteDiarioDefault.php`
- [x] `app/Models/Faturamento/ParametroAppConsumoLimiteDiarioPessoa.php`
- [x] `app/Repositories/Faturamento/ParametroAppConsumoDefaultRepository.php`
- [x] `app/Repositories/Faturamento/ParametroAppConsumoPessoaRepository.php`
- [x] `app/Repositories/Faturamento/ParametroAppConsumoLimiteDiarioDefaultRepository.php`
- [x] `app/Repositories/Faturamento/ParametroAppConsumoLimiteDiarioPessoaRepository.php`
- [x] `app/Services/Faturamento/ParametroAppConsumoService.php`
- [x] `app/Actions/Auth/MobileRegisterInit/ReviewMobileRegisterUserAction.php`
- [x] `app/Actions/Auth/MobileRegisterInit/ConsumeMyMobileRegisterReleasedDocumentAction.php`
- [x] `app/Actions/Lancamento/DTOs/ConsumoLancamentoData.php`
- [x] `app/Actions/Lancamento/Core/ConsumirLancamentoPadraoAction.php`
- [x] `app/Repositories/Faturamento/OperacaoRepository.php`
- [x] `app/Actions/Faturamento/Fatura/GenerateFaturaAction.php`
- [x] `docs/mobile-register-init-api-contract.md`

## 11. Ordem Recomendada de Execucao

- [x] Remover os campos default de PIX e conta da modelagem do parametro.
- [x] Consolidar a regra de heranca de defaults para pessoa.
- [x] Consolidar o calculo da taxa no consumo.
- [x] Consolidar a persistencia do snapshot na operacao.
- [x] Ajustar o faturamento para usar snapshot ou fallback corretamente.
- [x] Criar o CRUD administrativo dos parametros do app.
- [x] Fechar testes.
- [x] Fechar documentacao final.

## 12. Observacoes Operacionais

- [ ] Nao rodar migrations sem confirmacao explicita.
- [ ] Nao rodar seeds sem confirmacao explicita.
- [x] Validar com `./vendor/bin/sail artisan test` ou filtros equivalentes sempre que possivel.
- [x] Revalidar o fluxo mobile e o faturamento apos cada bloco relevante de alteracao.

## 13. Status Atual

- [x] A modelagem do parametro do app ja foi limpa para nao carregar mais PIX/conta default.
- [x] A copia de defaults para a configuracao da pessoa ja foi ajustada para copiar apenas taxa, limites e `tipo_pagamento_default`.
- [x] O limite diario foi separado da configuracao por produto e agora e resolvido globalmente por pessoa.
- [x] O teste `ConsumirLancamentosActionTest` passou apos a limpeza da modelagem.
- [x] O teste `FaturaGenerationTest` passou com a regra atual de snapshot nas operacoes e fallback no faturamento.
- [x] As rotas `GET /api/mobile-register-init/tipos-pagamento-consumo`, `GET /api/mobile-register-init/me/documentos-liberados` e `POST /api/mobile-register-init/me/documentos-liberados/{lancamento_item_uuid}/consumir` estao registradas.
- [x] As rotas do CRUD administrativo em `/api/faturamento/parametros-app-consumo/defaults`, `/api/faturamento/parametros-app-consumo/pessoas` e `/api/faturamento/parametros-app-consumo/limites-diarios/*` estao registradas.
- [x] O teste `ParametroAppConsumoCrudTest` passou cobrindo listagem, criacao, edicao e inativacao de defaults e overrides por pessoa.
- [x] O teste `ParametroAppConsumoLimiteDiarioCrudTest` passou cobrindo listagem, criacao, edicao e inativacao dos limites diarios.
- [x] O teste `MobileRegisterConsumeReleasedDocumentTest` passou cobrindo consumo com PIX, deposito em conta, limites total/diario e snapshot da taxa na operacao.
- [x] O cabecalho `taxa_snapshot` da fatura agora usa a taxa unica quando uniforme e a taxa efetiva agregada da fatura quando houver snapshots mistos por operacao.
- [x] O teste `MobileRegisterInitTest` passou cobrindo a copia dos defaults ativos na aprovacao e a preservacao de override individual ja existente.
- [x] O modulo esta documentado em `docs/faturamento-parametro-app-consumo.md`.
