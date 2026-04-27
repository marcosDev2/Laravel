# controladoria-financeiro-contabilizacao-baixa

## Objetivo

Definir como o modulo financeiro deve contabilizar a baixa de `controladoria.financeiro_fatura`
sem duplicar a contabilizacao que hoje ja acontece no cadastro do titulo.

## Estado atual

Hoje o projeto ja faz contabilizacao automatica no cadastro da fatura financeira:

- `app/Actions/Controladoria/Financeiro/GestaoFinanceira/FinanceiroFatura/CreateFinanceiroFaturaAction.php`
- `app/Actions/Controladoria/Financeiro/GestaoFinanceira/PrevisaoDespesa/EfetivarPrevisaoDespesaCompetenciaAction.php`

A baixa hoje:

- altera `status`, `data_baixa`, `valor_baixa`, `juros`, `multa` e `desconto`
- pode gerar fatura remanescente em baixa parcial
- pode consumir adiantamentos
- nao gera lancamento contabil

Arquivos centrais do fluxo:

- `app/Actions/Controladoria/Financeiro/GestaoFinanceira/FinanceiroFatura/BaixaFinanceiroFaturaAction.php`
- `app/Actions/Controladoria/Financeiro/GestaoFinanceira/FinanceiroFatura/StoreEstornoAdiantamentoAction.php`
- `app/Actions/Controladoria/Financeiro/GestaoFinanceira/FinanceiroFatura/RenegociarFinanceiroFaturaAction.php`

## Regra contabil principal

A contabilizacao do cadastro representa o reconhecimento do titulo.

A contabilizacao da baixa deve representar a liquidacao do titulo.

Isso significa:

- nao repetir o mesmo historico do cadastro
- nao contabilizar a baixa como novo reconhecimento de receita ou despesa
- contabilizar a transferencia entre a conta do titulo e a conta de fluxo

## Fonte de dados recomendada

Sem criar novo schema neste primeiro passo, a baixa pode usar:

- `financeiro_fatura.historico_uuid`
- `financeiro_fatura.conta_fluxo_uuid`
- `historico.conta_debito_uuid`
- `historico.conta_credito_uuid`
- `financeiro_fatura.tipo`

## Regra de mapeamento contabil

### Fatura do tipo entrada

Premissa esperada no cadastro:

- debito: conta do titulo a receber
- credito: conta de receita

Na baixa:

- debito: `conta_fluxo_uuid`
- credito: `historico.conta_debito_uuid`

### Fatura do tipo saida

Premissa esperada no cadastro:

- debito: conta de despesa
- credito: conta do titulo a pagar

Na baixa:

- debito: `historico.conta_credito_uuid`
- credito: `conta_fluxo_uuid`

## Onde integrar

### 1. Baixa direta

Criar um service dedicado, por exemplo:

- `App\\Services\\Controladoria\\Contabilidade\\GestaoContabil\\ContabilizacaoBaixaFinanceiroFaturaService`

Responsabilidades:

- validar se a fatura possui `historico_uuid` e `conta_fluxo_uuid`
- validar se as contas do historico existem
- montar o payload contabil com base no `tipo`
- chamar `LancamentoService::createFromContas(...)`

Ponto de chamada:

- dentro de `BaixaFinanceiroFaturaAction`
- somente apos a baixa ser confirmada na mesma transacao

### 2. Estorno da baixa

O estorno deve gerar o lancamento inverso da baixa.

Ponto de chamada:

- `StoreEstornoAdiantamentoAction`

Regra:

- se for `baixa_direta`, gera reversao integral do lancamento de baixa
- se houver consumo de adiantamento, reverte tambem a parte contabil do consumo

### 3. Nao usar observer por status

Nao e recomendado disparar contabilizacao quando a fatura vira `PAGA`, porque isso colide com:

- `RenegociarFinanceiroFaturaAction`
- remanescente de baixa parcial
- futuras alteracoes de status que nao representam caixa real

A chamada deve ser explicita dentro das actions de negocio.

## Tratamento de cenarios

### Baixa completa sem adiantamento

Pode ser contabilizada integralmente na conta de fluxo.

### Baixa parcial sem adiantamento

Contabiliza apenas o valor efetivamente baixado.

A fatura remanescente:

- permanece aberta
- nao deve gerar nova contabilizacao no momento da criacao

### Consumo de adiantamento

O consumo de adiantamento nao representa novo caixa.

Por isso, o recomendado e separar em outro movimento contabil:

- baixa direta do valor complementar em `conta_fluxo_uuid`
- compensacao interna do valor consumido em adiantamento

Essa compensacao deve ficar em etapa propria para evitar misturar caixa e adiantamento no mesmo lancamento sem regra clara.

### Renegociacao

Renegociacao nao deve reaproveitar automaticamente a contabilizacao de baixa.

Ela marca faturas antigas como pagas por regra de negocio, mas isso nao significa liquidacao real em caixa.

## Estrategia de rollout recomendada

### Etapa 1

Implementar contabilizacao apenas para:

- baixa direta
- sem consumo de adiantamento

Regras:

- usa `historico_uuid` + `conta_fluxo_uuid`
- ignora renegociacao
- adiciona testes unitarios para baixa completa e parcial

### Etapa 2

Expandir para:

- consumo de adiantamento
- estorno de baixa

Regras:

- criar compensacao contabil especifica para adiantamento
- garantir reversao simetrica no estorno

### Etapa 3

Avaliar se juros, multa e desconto precisam de contas especificas de ajuste.

Observacao:

Hoje o modelo nao possui configuracao explicita de contas para liquidacao, juros, multa e desconto.
Enquanto isso nao existir, a implementacao mais segura e contabilizar a liquidacao principal primeiro.

## Implementacao tecnica sugerida

### Service novo

Arquivo sugerido:

- `app/Services/Controladoria/Contabilidade/GestaoContabil/ContabilizacaoBaixaFinanceiroFaturaService.php`

Metodos sugeridos:

- `contabilizarBaixaDireta(FinanceiroFatura $fatura, float $valor, string $dataLancamento): Lancamento`
- `estornarBaixaDireta(FinanceiroFatura $fatura, float $valor, ?string $dataLancamento = null): Lancamento`

Payload sugerido para `LancamentoService::createFromContas(...)`:

```php
[
    'uuid_pessoa' => $fatura->uuid_pessoa,
    'pessoa_uuid' => $fatura->pessoa_uuid,
    'historico_uuid' => $fatura->historico_uuid,
    'valor' => $valor,
    'data_lancamento' => $dataLancamento,
    'documento' => $fatura->documento,
    'conta_debito_uuid' => $contaDebitoUuid,
    'conta_credito_uuid' => $contaCreditoUuid,
]
```

Resolucao das contas:

- entrada:
  - debito = `conta_fluxo_uuid`
  - credito = `historico.conta_debito_uuid`
- saida:
  - debito = `historico.conta_credito_uuid`
  - credito = `conta_fluxo_uuid`

## Testes minimos

- unitario para baixa completa de entrada
- unitario para baixa completa de saida
- unitario para baixa parcial sem duplicar contabilizacao no remanescente
- unitario para bloquear contabilizacao quando faltar `historico_uuid`
- unitario para bloquear contabilizacao quando faltar `conta_fluxo_uuid`
- unitario para estorno de baixa direta

## Riscos conhecidos

- juros, multa e desconto ainda nao possuem conta contabil especifica
- consumo de adiantamento exige regra de compensacao separada
- observer por `status = PAGA` geraria falso positivo em renegociacao

## Recomendacao final

O caminho mais seguro e implementar primeiro a contabilizacao da baixa direta, sem adiantamento,
ancorada em `historico_uuid` e `conta_fluxo_uuid`, com chamada explicita na action de baixa.

Depois disso, evoluir para adiantamento e estorno com regra contabil propria e reversao simetrica.
