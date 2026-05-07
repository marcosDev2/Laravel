# SPEC - Regra de Calculo de Frete Legado

## Objetivo
Documentar a regra de negocio implementada em `app/CalcFrete/Controller/CalcFreteController.php` para reaproveitamento em um sistema mais atual.

## Fontes de verdade
- Controller legado principal: `app/CalcFrete/Controller/CalcFreteController.php`
- Model de entrada: `app/CalcFrete/Model/CalcFreteModel.php`
- Rota atualmente usada no legado: `app/CalcFrete/subRoutes/CalcFreteRouter.php`
- Variacao em uso interno: `app/CalcFrete/Controller/UtilizacaoCalcInterno.php`

## Resumo funcional
O calculo recebe dados de frete, descontos, pesos e configuracoes de quebra/recalculo. A resposta final devolve:

- `valor_recalculado`: saldo apos descontos e eventual recalculo por diferenca de peso
- `valor_quebra`: desconto por perda de mercadoria acima da tolerancia
- `valor_pagar`: valor final ao motorista
- `total_desconto`: soma dos descontos gerais com os adiantamentos

## Entrada esperada
Payload minimo esperado:

```ts
type CalcFreteInput = {
  aplicar_quebra: boolean
  recalcular_frete: boolean
  tolerancia: number
  tipo_quebra: "P" | "T" | string
  ppt_motorista: number
  valor_frete: number
  valor_acrescimo: number
  gris: number
  irrf: number
  inss: number
  sest: number
  icms: number
  taxa: number
  peso_carga: number
  peso_chegada: number
  valor_mercadoria: number
  valor_adiantamentos: number
  valor_pedagio: number
  valor_estadia: number
  outros: number
  pedagio_no_adiantamento: boolean
}
```

## Observacoes importantes de entrada
- `tipo_quebra = "P"` significa quebra parcial.
- Qualquer valor diferente de `"P"` cai na regra de quebra total.
- `peso_carga` e `peso_chegada` sao tratados em KG.
- `tolerancia` e percentual. Ex.: `2.5` significa `2.5%`.
- `pedagio_no_adiantamento` nao faz parte do `CalcFreteModel`, mas altera o valor final no controller legado.
- `ppt_motorista` existe na entrada, mas nao participa da formula final usada no legado.
- `valor_estadia` existe na entrada, mas nao participa da formula final usada no legado.

## Saida esperada

```ts
type CalcFreteOutput = {
  valor_recalculado: number
  valor_quebra: number
  valor_pagar: number
  total_desconto: number
}
```

## Ordem do processamento
1. Somar os descontos gerais.
2. Calcular o saldo base (`valor_sd`).
3. Calcular a soma de adiantamentos/descontos (`valor_ads`).
4. Se `aplicar_quebra = true`, calcular a quebra.
5. Se `recalcular_frete = true`, recalcular o frete com base na diferenca de peso.
6. Calcular o valor final a pagar.
7. Se `pedagio_no_adiantamento = false`, somar pedagio ao valor final.
8. Se o valor final ficar menor ou igual a zero, lancar erro.

## Formulas

### 1. Descontos gerais
No legado, os descontos gerais sao:

```ts
total_descontos = inss + irrf + sest + taxa + gris + icms + outros
total_descontos = round(total_descontos, 2)
```

Observacao:
- `valor_adiantamentos` nao entra aqui. Ele entra depois no saldo e no retorno final.

### 2. Saldo base (`valor_sd`)

```ts
valor_sd = valor_frete + valor_acrescimo - (total_descontos + valor_adiantamentos)
valor_sd = round(valor_sd, 2)
```

Interpretacao:
- E o saldo do frete apos acrescimos, descontos gerais e adiantamentos.

### 3. Soma de ADs e descontos (`valor_ads`)

```ts
valor_ads = valor_frete + valor_acrescimo - (total_descontos + valor_sd)
valor_ads = round(valor_ads, 2)
```

Observacao:
- No fluxo atual do legado, `valor_ads` e calculado, mas nao interfere no resultado final.
- Isso parece sobra de uma regra antiga ou de uma tentativa anterior de recalculo.

### 4. Diferenca de peso

```ts
dif_peso = peso_carga - peso_chegada
dif_peso = round(dif_peso, 2)
```

Observacao:
- Se `peso_chegada > peso_carga`, `dif_peso` fica negativo, mas a regra de recalculo protege esse caso e retorna `0` para diferenca de frete.

### 5. Calculo da quebra

#### 5.1 Limite tolerado de quebra

```ts
peso_lim_quebra = peso_carga * (tolerancia / 100)
```

#### 5.2 Valor por KG da mercadoria

```ts
valor_kg_mercadoria = valor_mercadoria / peso_carga
```

#### 5.3 Perda acima da tolerancia

```ts
perda_mercadoria = dif_peso - peso_lim_quebra
perda_mercadoria = round(perda_mercadoria, 2)
```

#### 5.4 Regra final da quebra
Se `perda_mercadoria <= 0`:

```ts
valor_quebra = 0
```

Se `perda_mercadoria > 0` e `tipo_quebra == "P"`:

```ts
valor_quebra = floor(valor_kg_mercadoria * perda_mercadoria * 100) / 100
valor_quebra = round(valor_quebra, 2)
```

Se `perda_mercadoria > 0` e `tipo_quebra != "P"`:

```ts
valor_quebra = floor(valor_kg_mercadoria * dif_peso * 100) / 100
valor_quebra = round(valor_quebra, 2)
```

Interpretacao:
- Quebra parcial: cobra apenas o excedente acima da tolerancia.
- Quebra total: cobra toda a diferenca de peso, sem descontar a tolerancia.

### 6. Recalculo do frete por diferenca de peso
Se `peso_chegada > peso_carga`:

```ts
valor_dif_frete = 0
```

Caso contrario:

```ts
ppt_moto_novo = valor_frete / (peso_carga / 1000)
ppt_moto_novo = round(ppt_moto_novo, 2)

valor_dif_frete = ppt_moto_novo * dif_peso / 1000
valor_dif_frete = round(valor_dif_frete, 2)
```

Se `recalcular_frete = true`:

```ts
valor_recalculado = valor_sd - valor_dif_frete
valor_recalculado = round(valor_recalculado, 2)
```

Se `recalcular_frete = false`:

```ts
valor_recalculado = valor_sd
```

Observacoes:
- O legado ignora `ppt_motorista` e recalcula um `ppt_moto_novo` com base em `valor_frete / toneladas`.
- O acrescimo continua embutido em `valor_sd`; o recalculo reduz o saldo pela diferenca de peso.

### 7. Valor final a pagar

```ts
valor_pagar = floor((valor_recalculado - valor_quebra) * 100) / 100
```

Se `pedagio_no_adiantamento = false`:

```ts
valor_pagar = valor_pagar + valor_pedagio
```

Se `pedagio_no_adiantamento = true`:
- nao somar `valor_pedagio`, assumindo que ele ja foi absorvido no adiantamento.

### 8. Validacao final
Se `valor_pagar <= 0`, retornar erro:

```txt
O peso de chegada informado resulta em um valor negativo!
```

## Contrato de retorno do legado

```json
[
  {
    "valor_recalculado": 0,
    "valor_quebra": 0,
    "valor_pagar": 0,
    "total_desconto": 0
  }
]
```

Observacoes:
- O retorno do controller legado e um array com um unico item.
- Para sistema novo, faz mais sentido retornar um objeto simples em vez de lista unitaria.

## Diferenca entre o controller legado e a rota em uso
A rota `POST /calcFrete` do legado hoje chama `UtilizacaoCalcInterno`, nao `CalcFreteController`.

Diferencas relevantes:
- `CalcFreteController` considera `pedagio_no_adiantamento`.
- `CalcFreteController` soma `valor_adiantamentos` dentro de `total_desconto` no retorno.
- `UtilizacaoCalcInterno` nao soma pedagio no final.
- `UtilizacaoCalcInterno` retorna `total_desconto` sem incluir `valor_adiantamentos`.

Se o sistema novo precisa seguir exatamente `CalcFreteController.php`, use a versao com pedagio e com `total_desconto = descontos + adiantamentos` no payload de saida.

## Regras que parecem sobras ou acoplamentos do legado
- `valor_ads` e calculado, mas nao e usado no resultado final.
- `ppt_motorista` e recebido, mas nao e usado na regra final.
- `valor_estadia` e recebido, mas nao e usado na regra final.
- O uso de `floor(... * 100) / 100` em quebra e valor final significa truncar para baixo em 2 casas, nao arredondar normalmente.

## Recomendacao para o sistema novo
1. Implementar essa regra em um servico puro, sem dependencia de request/controller.
2. Retornar objeto unico em vez de array com um item.
3. Tornar explicito no contrato se `total_desconto` inclui ou nao `valor_adiantamentos`.
4. Tornar explicito no contrato se o sistema deve seguir o comportamento de truncamento do legado ou se pode migrar para arredondamento padrao.
5. Confirmar se `ppt_motorista` e `valor_estadia` devem continuar ignorados ou se havia regra faltante no legado.

## Implementacao Atual Neste Projeto
- Servico: `App\Services\Lancamento\CalcFreteService`
- Entrada: `array<string, mixed>`
- Saida: objeto simples em formato de array associativo
- Regra aplicada: mesma versao documentada do `CalcFreteController`, com `pedagio_no_adiantamento`, `total_desconto` incluindo `valor_adiantamentos` e truncamento legado em quebra/valor final.
- Validacao adicional confirmada para o sistema atual: `peso_carga <= 0` retorna erro `422` com a mensagem `O peso de carga deve ser maior que zero.`

## Pseudocodigo sugerido

```ts
function calcularFrete(input: CalcFreteInput): CalcFreteOutput {
  totalDescontos = round2(
    input.inss + input.irrf + input.sest + input.taxa + input.gris + input.icms + input.outros
  )

  valorSd = round2(
    input.valor_frete + input.valor_acrescimo - (totalDescontos + input.valor_adiantamentos)
  )

  valorAds = round2(
    input.valor_frete + input.valor_acrescimo - (totalDescontos + valorSd)
  )

  difPeso = round2(input.peso_carga - input.peso_chegada)

  valorQuebra = 0
  if (input.aplicar_quebra) {
    pesoLimQuebra = input.peso_carga * (input.tolerancia / 100)
    valorKgMercadoria = input.valor_mercadoria / input.peso_carga
    perdaMercadoria = round2(difPeso - pesoLimQuebra)

    if (perdaMercadoria > 0) {
      if (input.tipo_quebra === "P") {
        valorQuebra = round2(floor2(valorKgMercadoria * perdaMercadoria))
      } else {
        valorQuebra = round2(floor2(valorKgMercadoria * difPeso))
      }
    }
  }

  valorRecalculado = valorSd
  if (input.recalcular_frete) {
    valorDifFrete = 0
    if (input.peso_chegada <= input.peso_carga) {
      pptMotoNovo = round2(input.valor_frete / (input.peso_carga / 1000))
      valorDifFrete = round2((pptMotoNovo * difPeso) / 1000)
    }
    valorRecalculado = round2(valorSd - valorDifFrete)
  }

  valorPagar = floor2(valorRecalculado - valorQuebra)

  if (!input.pedagio_no_adiantamento) {
    valorPagar += input.valor_pedagio
  }

  if (valorPagar <= 0) {
    throw new Error("O peso de chegada informado resulta em um valor negativo!")
  }

  return {
    valor_recalculado: valorRecalculado,
    valor_quebra: valorQuebra,
    valor_pagar: valorPagar,
    total_desconto: totalDescontos + input.valor_adiantamentos,
  }
}
```
