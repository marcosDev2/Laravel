# PRD - Integracao Frontend Calculo de Frete

## Objetivo
Permitir que o frontend envie os dados de calculo de frete para o backend e exiba o resultado calculado antes da confirmacao final do usuario.

## Endpoint
- Metodo: `POST`
- URL: `/api/calculo-frete`
- Autenticacao: `Bearer Token` via `auth:sanctum`
- Content-Type: `application/json`

## Quando usar
- Ao preencher os dados de frete e precisar simular o resultado final.
- Antes de salvar/confirmar a operacao principal, quando o usuario precisar visualizar os valores calculados.

## Request

### Body
```json
{
  "aplicar_quebra": false,
  "recalcular_frete": false,
  "tolerancia": 0,
  "tipo_quebra": "P",
  "ppt_motorista": 0,
  "valor_frete": 1000,
  "valor_acrescimo": 50,
  "gris": 10,
  "irrf": 20,
  "inss": 30,
  "sest": 40,
  "icms": 15,
  "taxa": 25,
  "peso_carga": 1000,
  "peso_chegada": 1000,
  "valor_mercadoria": 5000,
  "valor_adiantamentos": 100,
  "valor_pedagio": 30,
  "valor_estadia": 0,
  "outros": 0,
  "pedagio_no_adiantamento": false
}
```

### Campos de entrada
- `aplicar_quebra`: boolean
- `recalcular_frete`: boolean
- `tolerancia`: number
- `tipo_quebra`: string
- `ppt_motorista`: number
- `valor_frete`: number
- `valor_acrescimo`: number
- `gris`: number
- `irrf`: number
- `inss`: number
- `sest`: number
- `icms`: number
- `taxa`: number
- `peso_carga`: number, obrigatoriamente maior que `0`
- `peso_chegada`: number, maior ou igual a `0`
- `valor_mercadoria`: number, maior ou igual a `0`
- `valor_adiantamentos`: number
- `valor_pedagio`: number
- `valor_estadia`: number
- `outros`: number
- `pedagio_no_adiantamento`: boolean

## Regras importantes para o front
- `tipo_quebra = "P"` representa quebra parcial.
- Qualquer valor diferente de `"P"` entra como quebra total.
- `ppt_motorista` e `valor_estadia` devem continuar sendo enviados, mesmo nao alterando o resultado atual.
- O backend ja aplica a regra legado de truncamento em `valor_quebra` e `valor_pagar`.
- O backend retorna erro se o calculo final resultar em valor menor ou igual a zero.

## Response de sucesso

### HTTP 200
```json
{
  "valor_recalculado": 810,
  "valor_quebra": 0,
  "valor_pagar": 840,
  "total_desconto": 240
}
```

### Campos de saida
- `valor_recalculado`: number
- `valor_quebra`: number
- `valor_pagar`: number
- `total_desconto`: number

## Regras de exibicao sugeridas
- Exibir `valor_recalculado` como saldo apos recalculo de frete.
- Exibir `valor_quebra` como desconto por quebra/perda.
- Exibir `total_desconto` como soma de descontos gerais e adiantamentos.
- Destacar `valor_pagar` como valor final principal.

## Erros esperados

### 401 Unauthorized
Quando a requisicao for enviada sem autenticacao.

Exemplo:
```json
{
  "message": "Unauthenticated."
}
```

### 422 Validation Error
Quando houver erro de validacao de entrada.

Exemplo para `peso_carga = 0`:
```json
{
  "message": "The peso carga field must be greater than 0.",
  "errors": {
    "peso_carga": [
      "O peso de carga deve ser maior que zero."
    ]
  }
}
```

### 422 Regra de negocio
Quando o calculo resultar em valor final invalido.

Exemplo:
```json
{
  "message": "O peso de chegada informado resulta em um valor negativo!"
}
```

## Comportamento esperado no frontend
- Bloquear envio se campos obrigatorios nao estiverem preenchidos.
- Enviar todos os campos numericos como numero ou valor numerico serializavel.
- Exibir loading durante a chamada.
- Em caso de sucesso, atualizar imediatamente os cards/campos de resultado.
- Em caso de `422`, exibir a mensagem retornada pelo backend.
- Em caso de `401`, redirecionar para autenticacao ou renovar sessao/token conforme fluxo atual do app.

## Exemplo de fluxo de tela
1. Usuario preenche os dados do frete.
2. Usuario clica em `Calcular`.
3. Front chama `POST /api/calculo-frete`.
4. Front recebe e mostra:
   - `Valor recalculado`
   - `Valor quebra`
   - `Total desconto`
   - `Valor pagar`
5. Usuario ajusta os dados e pode recalcular novamente antes de confirmar o fluxo principal.

## Checklist de implementacao front
- Criar integracao autenticada com `POST /api/calculo-frete`
- Mapear todos os campos do formulario para o body
- Tratar resposta `200`
- Tratar erros `401` e `422`
- Exibir valores monetarios formatados na UI
- Permitir recalculo sem reload da pagina
