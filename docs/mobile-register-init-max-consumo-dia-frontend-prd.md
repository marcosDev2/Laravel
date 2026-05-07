# Mobile Register Init - PRD Frontend da Rota Max Consumo Dia

## Objetivo

Disponibilizar para o app mobile uma rota simples que devolve o limite diario maximo de consumo do usuario autenticado e quantas solicitacoes ele ja fez no dia.

Essa rota existe para cenarios em que o frontend nao precisa consultar taxa nem valor maximo por solicitacao.

## Rota

### `GET /api/mobile-register-init/me/max-consumo-dia`

Autenticacao:

- `auth:sanctum`

Objetivo:

- devolver o `max_consumos_dia` da pessoa autenticada
- devolver quantas solicitacoes a pessoa ja realizou no dia

## Resposta

```json
{
  "data": {
    "max_consumos_dia": 2,
    "qtd_solicitacoes_realizadas_hoje": 1
  }
}
```

## Regras de negocio

- a rota usa sempre a `pessoa` vinculada ao usuario autenticado
- o tipo de parceiro e inferido pelo perfil mobile:
  - `PF` -> `motorista`
  - `PJ` -> `frotista`
- o valor retornado vem do limite diario global da pessoa
- a quantidade retornada considera todos os consumos feitos no dia pela pessoa autenticada
- se a pessoa nao tiver override proprio, o backend usa o default ativo do tipo de parceiro
- o retorno nao depende de produto nem de `lancamento_item_uuid`
- se nao houver limite configurado, o backend retorna `max_consumos_dia = null`

## Quando o app deve usar

Use essa rota quando a tela precisar exibir o resumo diario do usuario sem depender de um documento especifico.

Exemplos:

- home do modulo financeiro
- resumo antes de entrar no detalhe de um documento
- banner de orientacao com politica diaria do app

## Quando nao basta usar essa rota

Se a tela tambem precisar:

- `taxa`
- `valor_maximo_por_solicitacao`

entao o app deve continuar usando:

- `GET /api/mobile-register-init/me/documentos-liberados/{lancamento_item_uuid}/parametros-consumo`

## Comportamento esperado no app

O frontend deve:

1. chamar `GET /api/mobile-register-init/me/max-consumo-dia`
2. ler `data.max_consumos_dia`
3. ler `data.qtd_solicitacoes_realizadas_hoje`
4. exibir os dois valores na tela
5. tratar `max_consumos_dia = null` como ausencia de limite configurado

## Observacao de UX

Como o limite diario agora e global por pessoa, o app nao deve apresentar esse numero como se fosse limite de um produto especifico.
