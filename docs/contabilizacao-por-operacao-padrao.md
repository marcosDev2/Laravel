# Contabilizacao Por Operacao Padrao

Este documento mostra como usar o service `ContabilizacaoPorOperacaoPadraoService`.

## Arquivo

- `app/Services/Controladoria/Contabilidade/GestaoContabil/ContabilizacaoPorOperacaoPadraoService.php`

## O que ele faz

Cria um lancamento contabil a partir do vinculo de operacao padrao por empresa, resolvendo historico e contas de debito/credito automaticamente.

## Dependencia

Injete o service na classe onde voce vai usar:

```php
use App\Services\Controladoria\Contabilidade\GestaoContabil\ContabilizacaoPorOperacaoPadraoService;

public function __construct(
    private readonly ContabilizacaoPorOperacaoPadraoService $contabilizacaoService,
) {}
```

## Metodo

```php
$lancamento = $this->contabilizacaoService->contabilizar($payload);
```

Retorno: instancia de `Lancamento`.

## Regras de precedencia

1. Se `historico_uuid` vier no payload, ele sobrescreve o historico do vinculo.
2. Se nao vier, usa o historico configurado no vinculo `operacao_padrao_empresa`.

## Payload minimo

Voce precisa enviar:

- `empresa_uuid`
- `valor` (maior que zero)
- `data_lancamento`
- um dos campos abaixo:
  - `operacao_padrao_empresa_uuid`, ou
  - `operacao_padrao_uuid`

Exemplo:

```php
$payload = [
    'empresa_uuid' => 'uuid-da-empresa',
    'operacao_padrao_uuid' => 'uuid-da-operacao',
    'valor' => 250.00,
    'data_lancamento' => '2026-02-20',
];
```

## Payload recomendado

```php
$payload = [
    'empresa_uuid' => 'uuid-da-empresa',
    'pessoa_uuid' => 'uuid-da-pessoa',                    // opcional
    'operacao_padrao_empresa_uuid' => 'uuid-do-vinculo',  // opcional, alternativa ao operacao_padrao_uuid
    'operacao_padrao_uuid' => 'uuid-da-operacao',         // opcional, alternativa ao campo acima
    'historico_uuid' => 'uuid-do-historico',              // opcional, faz override
    'valor' => 250.00,
    'data_lancamento' => '2026-02-20',
    'documento' => 'NF-9981',                             // opcional
];
```

## Validacoes principais

- `empresa_uuid` precisa existir.
- `pessoa_uuid`, quando informado, precisa existir.
- precisa informar `operacao_padrao_empresa_uuid` ou `operacao_padrao_uuid`.
- o vinculo de operacao com empresa precisa existir e estar ativo.
- o historico (do override ou do vinculo) precisa resolver contas de debito e credito.
- `data_lancamento` e obrigatoria.
- `valor` deve ser maior que zero.

Se alguma regra falhar, o service lanca `DomainException`.

## Uso atual no projeto

Hoje ele e usado por:

- `app/Actions/Controladoria/Contabilidade/GestaoContabil/TestContabilizacaoRotinaAction.php`

Endpoint de teste (somente ambiente local/testing):

- `POST /controladoria/contabilidade/gestao-contabil/contabilizacao-teste`
