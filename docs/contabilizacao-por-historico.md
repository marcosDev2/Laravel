# Contabilizacao Por Historico

Este documento mostra como usar o service `ContabilizacaoPorHistoricoService`.

## Arquivo

- `app/Services/Controladoria/Contabilidade/GestaoContabil/ContabilizacaoPorHistoricoService.php`

## O que ele faz

Cria um lancamento contabil com base no `historico_uuid`, usando as contas de debito e credito configuradas no historico.

## Dependencia

Injete o service na classe onde voce vai usar:

```php
use App\Services\Controladoria\Contabilidade\GestaoContabil\ContabilizacaoPorHistoricoService;

public function __construct(
    private readonly ContabilizacaoPorHistoricoService $contabilizacaoPorHistoricoService,
) {}
```

## Metodo

```php
$lancamento = $this->contabilizacaoPorHistoricoService->contabilizar($payload);
```

Retorno: instancia de `Lancamento`.

## Payload minimo

```php
$payload = [
    'empresa_uuid' => 'uuid-da-empresa',      // obrigatorio
    'historico_uuid' => 'uuid-do-historico',  // obrigatorio
    'valor' => 150.75,                        // obrigatorio (maior que zero)
    'data_lancamento' => '2026-02-20',        // obrigatorio (date)
];
```

## Payload recomendado

```php
$payload = [
    'empresa_uuid' => 'uuid-da-empresa',
    'pessoa_uuid' => 'uuid-da-pessoa',        // opcional
    'historico_uuid' => 'uuid-do-historico',
    'valor' => 150.75,
    'data_lancamento' => '2026-02-20',
    'documento' => 'NF-12345',                // opcional
];
```

## Regras e validacoes

- `historico_uuid` e obrigatorio.
- `data_lancamento` e obrigatoria.
- `valor` deve ser maior que zero.
- O historico precisa existir.
- O historico precisa ter `conta_debito_uuid` e `conta_credito_uuid`.

Se alguma regra falhar, o service lanca `DomainException`.

## Uso no fluxo de fatura

Hoje ele ja esta integrado em:

- `app/Actions/Controladoria/Financeiro/GestaoFinanceira/FinanceiroFatura/CreateFinanceiroFaturaAction.php`

No cadastro da fatura, o sistema cria um unico lancamento contabil com o valor total do titulo usando o historico da fatura, mesmo quando houver parcelamento.
