# Modulo Financeiro de Controladoria

Documento de requisitos e especificacoes tecnicas do modulo `controladoria/financeiro`, focado em regras de negocio, contratos e dados.

## 1. Objetivo do modulo

Gerenciar o ciclo financeiro de faturas (receitas e despesas), incluindo:

- cadastro e parcelamento de faturas
- baixa total e parcial
- consumo e estorno de adiantamentos
- anexos e anotacoes por fatura
- status personalizado de fatura
- categorias financeiras por pessoa (cliente/fornecedor)
- relatorio de fluxo diario por data de baixa

## 2. Escopo funcional

### 2.1 Entidades principais

- `controladoria.financeiro_fatura`
- `controladoria.financeiro_fatura_anexos`
- `controladoria.financeiro_fatura_anotacoes`
- `controladoria.movimentacao_adiantamento`
- `controladoria.status_fatura_personalizado`
- `controladoria.financeiro_categoria`

### 2.2 Integracoes de dominio

- CRM: `crm.pessoa`, `crm.empresa`, `crm.cliente`, `crm.fornecedor`
- Controladoria: `historico`, `centro_de_custo`, `plano_de_contas`, `parametro_por_empresa`
- Contabilizacao automatica por historico e por operacao padrao
- Gestao de arquivos para anexos de faturas

## 3. Requisitos funcionais

### RF-01: Cadastrar faturas com parcelamento

O sistema deve permitir criar uma fatura com uma ou mais parcelas.

Regras:

- obrigatorios no cadastro:
  - `empresa_uuid`
  - `pessoa_uuid`
  - `historico_uuid`
  - `centro_custo_uuid`
  - `conta_fluxo_uuid`
  - `categoria_financeira_uuid`
  - `data_emissao`
  - `data_lancamento`
  - `parcelas[]` com `data_vencimento` e `valor`
- cada parcela gera 1 registro em `financeiro_fatura`
- todas as parcelas do mesmo envio compartilham `parcelamento_serial`
- status inicial da parcela: `A` (aberta)
- quando `adiantamento = true`, `tipo` e obrigatorio (`0` entrada ou `1` saida)
- anexos (`arquivos`) e anotacoes (`anotacoes`) podem ser enviados no mesmo cadastro
- suporte a envio multipart com JSON em `body`

### RF-02: Gerar contabilizacao automatica no cadastro

Para o cadastro do titulo:

- se `adiantamento = false`: contabiliza por historico no valor total do titulo
- se `adiantamento = true`: contabiliza por operacao padrao conforme `tipo`, tambem no valor total do titulo

Mapeamento de operacao padrao para adiantamento:

- entrada (`tipo=0`): `051b1b89-56a8-4e62-937e-2195e4ce874e`
- saida (`tipo=1`): `35150aca-4348-47ac-867c-273f2c1362fd`

### RF-03: Listar faturas com filtros

O sistema deve listar faturas paginadas com filtros.

Filtros suportados:

- `tipo` (aceita lista ou CSV)
- `status` (aceita lista ou CSV; inclui `V` para vencida)
- `status_personalizado` (uuid ou descricao)
- `pessoa` (uuid ou texto)
- `pessoa_uuid`
- `numero_fatura` / `serial`
- `valor`, `valor_min`, `valor_max`
- `data_vencimento`, `data_vencimento_inicio`, `data_vencimento_fim`
- `data_emissao`, `data_emissao_inicio`, `data_emissao_fim`
- `per_page` (maximo 100)

Regras de apresentacao:

- status `V` e calculado quando fatura esta aberta e vencida
- quando status e `P`, retorno de `status_fatura_personalizado` vira `pago`
- calcula `valor_juros` e `valor_multa` previstos a partir de `parametro_por_empresa`
- retorna flags `anexo` e `anotacao`

### RF-04: Consultar detalhe e resumo da fatura

- detalhe (`show`) retorna dados completos da parcela
- resumo (`resumo`) retorna:
  - identificacao da pessoa
  - total de parcelas
  - lista de parcelas do mesmo `parcelamento_serial`
  - anotacoes vinculadas

### RF-05: Atualizar fatura

O sistema deve permitir atualizar campos da fatura por `uuid`.

Regras:

- aceita atualizacao parcial
- converte `tipo` para enum inteiro valido
- converte `adiantamento` para boolean
- evita limpar chaves de relacionamento quando valor vazio e registro ja possui valor

### RF-06: Realizar baixa de fatura (unitaria e em lote)

O sistema deve permitir baixa:

- unitaria: `POST /financeiro-faturas/{uuid}/baixas`
- em lote: `POST /financeiro-faturas/baixas`

Entradas:

- `valor_pago` (complementar)
- `data_baixa` (opcional, default: data atual)
- `juros`, `multa`, `desconto` (opcionais)
- `conta_fluxo_uuid` (opcional, pode atualizar conta da fatura)
- `adiantamentos[]` (uuid + valor para consumo)

Regras de baixa:

- nao permite baixar fatura ja paga
- valor ajustado = `valor + juros + multa - desconto`
- baixa completa quando `valor_pago + consumo_adiantamentos >= valor_ajustado`
- baixa parcial quando menor:
  - fatura atual vira `P`
  - cria nova fatura remanescente com status `A`
  - adiciona marcador em observacao: `[REMANESCENTE_BAIXA_ORIGEM:{uuid}]`
- consumo de adiantamento:
  - so para fatura nao-adiantamento
  - adiantamento deve ser da mesma pessoa
  - adiantamento deve ter baixa anterior
  - nao pode consumir saldo maior que disponivel
  - registra movimentacao positiva em `movimentacao_adiantamento`

### RF-07: Estornar baixa de fatura

O sistema deve estornar baixa por `financeiro_fatura_baixa_uuid`.

Regras:

- campo `valor` e proibido no payload
- se existir fatura filha/remanescente, bloqueia estorno da fatura pai
- cenarios:
  - `baixa_direta`: sem consumo de adiantamento, apenas reabre a fatura
  - `consumo_adiantamento`: cria movimentacoes negativas para desfazer consumo
- apos estorno, recalcula `status`, `data_baixa` e `valor_baixa` da fatura de baixa

### RF-08: Excluir fatura

Permite exclusao por `uuid`.

Regra:

- bloqueia exclusao se existir fatura filha/remanescente vinculada por marcador de origem

### RF-09: Gerenciar anexos de fatura

O sistema deve permitir:

- listar anexos
- anexar arquivos
- baixar arquivo
- excluir anexo

Regras:

- anexos vinculados por `parcelamento_serial`
- metadados do arquivo sao persistidos em JSON (`disk`, `path`) no campo `anexo`
- em erro durante upload, realiza limpeza de arquivos gravados (rollback de storage)

### RF-10: Gerenciar anotacoes de fatura

O sistema deve permitir:

- listar anotacoes
- criar anotacao
- visualizar anotacao especifica
- excluir anotacao

Regras:

- anotacoes vinculadas por `parcelamento_serial`
- `anotacao` e obrigatoria na criacao

### RF-11: Listar categorias financeiras por pessoa

O sistema deve listar categorias associadas a pessoa via vinculo de cliente e/ou fornecedor.

Filtros:

- `tipo_vinculo`: `ambos|cliente|fornecedor`
- `origens[]`: `cliente|fornecedor`
- `tipo`: `0|1`
- `somente_ativos` (default `true`)

### RF-12: Listar adiantamentos por pessoa

Deve retornar apenas adiantamentos baixados e com status de uso:

- `foi_baixado`
- `valor_utilizado`
- `saldo_disponivel`
- `pode_utilizar`

### RF-13: CRUD de status personalizado de fatura

Operacoes:

- listar
- detalhar
- criar
- atualizar
- excluir

Regra de validacao:

- `descricao` obrigatoria, max 255

### RF-14: CRUD de categoria financeira

Operacoes:

- listar (com `tipo_label` e dados de historico)
- detalhar
- criar
- atualizar
- excluir

Regras de negocio:

- categoria pode ter `historico_uuid`
- se historico informado, `tipo` da categoria deve coincidir com tipo do historico
- se historico nao informado, `tipo` passa a ser obrigatorio
- `ativo` default `true`
- categoria usa soft delete

### RF-15: Relatorio de fluxo diario

Deve retornar periodo diario entre `start_date` e `end_date` com:

- `receita.realizado`: soma de `valor_baixa` de faturas pagas tipo entrada
- `despesa.saldo`: soma de `valor_baixa` de faturas pagas tipo saida

## 4. Especificacao de API

Base de rotas: `/api/controladoria`

### 4.1 Tabela de apoio - categoria financeira

- `GET /tabela-de-apoio/financeiro-categorias`
- `POST /tabela-de-apoio/financeiro-categorias`
- `GET /tabela-de-apoio/financeiro-categorias/{uuid}`
- `PUT|PATCH /tabela-de-apoio/financeiro-categorias/{uuid}`
- `DELETE /tabela-de-apoio/financeiro-categorias/{uuid}`
- `GET /financeiro-categorias/pessoas/{uuid_pessoa}`

### 4.2 Gestao financeira - faturas

- `GET /financeiro/financeiro-faturas`
- `POST /financeiro/financeiro-faturas`
- `GET /financeiro/financeiro-faturas/{uuid}`
- `PUT|PATCH /financeiro/financeiro-faturas/{uuid}`
- `DELETE /financeiro/financeiro-faturas/{uuid}`
- `GET /financeiro/financeiro-faturas/{uuid}/resumo`
- `POST /financeiro/financeiro-faturas/{uuid}/baixas`
- `POST /financeiro/financeiro-faturas/baixas`
- `POST /financeiro/financeiro-faturas/estornos`
- `GET /financeiro/financeiro-faturas/pessoas/{uuid_pessoa}/adiantamentos`

### 4.3 Anexos de fatura

- `GET /financeiro/financeiro-faturas/{uuid}/anexos`
- `POST /financeiro/financeiro-faturas/{uuid}/anexos`
- `GET /financeiro/financeiro-faturas/{uuid}/anexos/{anexo}/download`
- `DELETE /financeiro/financeiro-faturas/{uuid}/anexos/{anexo}`

### 4.4 Anotacoes de fatura

- `GET /financeiro/financeiro-faturas/{uuid}/anotacoes`
- `POST /financeiro/financeiro-faturas/{uuid}/anotacoes`
- `GET /financeiro/financeiro-faturas/{uuid}/anotacoes/{anotacao}`
- `DELETE /financeiro/financeiro-faturas/{uuid}/anotacoes/{anotacao}`

### 4.5 Status personalizado

- `GET /financeiro/status-fatura-personalizados`
- `POST /financeiro/status-fatura-personalizados`
- `GET /financeiro/status-fatura-personalizados/{uuid}`
- `PUT|PATCH /financeiro/status-fatura-personalizados/{uuid}`
- `DELETE /financeiro/status-fatura-personalizados/{uuid}`

### 4.6 Relatorios

- `GET /financeiro/relatorios/fluxo-diario?start_date=YYYY-MM-DD&end_date=YYYY-MM-DD`

## 5. Modelo de dados (resumo)

### 5.1 `controladoria.financeiro_fatura`

Campos principais:

- `uuid` (PK)
- `serial` (numero unico da fatura)
- `parcelamento_serial` (agrupador de parcelas)
- `empresa_uuid`, `pessoa_uuid`, `historico_uuid`, `categoria_financeira_uuid`, `centro_custo_uuid`, `conta_fluxo_uuid`
- `status_fatura_personalizado_uuid` (nullable)
- `tipo` (`0` entrada, `1` saida)
- `documento`, `serie`, `emissao`, `lancamento`, `vencimento`
- `status` (`A` aberta, `P` paga)
- `adiantamento` (bool)
- `valor`, `data_baixa`, `valor_baixa`, `juros`, `multa`, `desconto`

### 5.2 `controladoria.financeiro_fatura_anexos`

- `uuid` (PK)
- `parcelamento_serial` (indice)
- `documento`, `nome_original`, `data_anexo`, `usuario_anexo`
- `anexo` (payload JSON de storage)

### 5.3 `controladoria.financeiro_fatura_anotacoes`

- `uuid` (PK)
- `parcelamento_serial` (indice)
- `documento`, `usuario_anotacao`, `anotacao`

### 5.4 `controladoria.movimentacao_adiantamento`

- `uuid` (PK)
- `financeiro_fatura_uuid` (adiantamento origem)
- `financeiro_fatura_baixa_uuid` (fatura destino)
- `valor` (positivo para consumo, negativo para estorno)
- `descricao`, `created_at`

### 5.5 `controladoria.status_fatura_personalizado`

- `uuid` (PK)
- `descricao`

### 5.6 `controladoria.financeiro_categoria`

- `uuid` (PK)
- `descricao`, `tipo`
- `historico_uuid` (nullable, unique parcial)
- `ativo`
- `deleted_at` (soft delete)

## 6. Requisitos nao funcionais e tecnicos

- Arquitetura em camadas (API, regras de negocio e persistencia)
- Banco: PostgreSQL com schema `controladoria`
- Operacoes criticas com transacao:
  - criacao de faturas
  - baixa
  - estorno
- Persistencia de arquivos com metadados de storage
- Paginacao padrao em listagens
- Controle de permissao por rota e metodo HTTP

## 7. Erros e validacoes esperadas

- `422` para erros de validacao de request
- `404` para entidades nao encontradas
- bloqueios de regra de negocio em cenarios como:
  - baixa invalida
  - consumo de adiantamento invalido
  - estorno bloqueado por fatura remanescente
  - inconsistencias de tipo/historico em categoria

## 8. Cobertura de testes atual (modulo)

Cobertura atual valida principalmente:

- regra de status personalizado para fatura paga
- preservacao de status personalizado para fatura aberta
- calculo de juros/multa na listagem

## 9. Gaps mapeados

- nao foram encontrados testes de feature para os endpoints de financeiro
- nao foram encontrados testes unitarios para fluxos criticos de baixa/estorno/adiantamento
- detalhamento padrao de mensagens de erro de regra de negocio pode ser ampliado

## 10. Pendencias recomendadas

- ampliar cobertura de testes para baixa, estorno e adiantamento
- incluir exemplos de payload e resposta por endpoint
- definir catalogo de erros de negocio para integracoes externas
