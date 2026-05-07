# PRD Frontend: Cadastro de Parametros App Consumo

## Objetivo

Documentar para o frontend administrativo o consumo das rotas de cadastro de:

- `parametro_app_consumo_default`
- `parametro_app_consumo_pessoa`

Esse PRD cobre apenas a configuracao por produto.

Fora deste arquivo:

- limite diario global por pessoa
- rotas mobile do app
- calculo de faturamento

## Escopo funcional

O modulo administrativo deve permitir:

1. listar parametros default por produto
2. cadastrar novo default por produto
3. editar default existente
4. inativar default existente
5. listar overrides por pessoa
6. cadastrar override por pessoa
7. editar override existente
8. inativar override existente

## Regras de negocio

### Defaults

- representam a configuracao base por `tipo_parceiro + produto`
- quando um novo default ativo e criado para a mesma combinacao, o anterior e inativado

### Overrides por pessoa

- representam a configuracao efetiva por `pessoa + produto`
- quando um novo override ativo e criado para a mesma pessoa e produto, o anterior e inativado

### Importante

- `max_consumos_dia` nao faz mais parte dessas telas
- o limite diario global foi separado em outro modulo

## Autenticacao

Todas as rotas abaixo exigem:

- `auth:sanctum`

## Enum esperada pelo frontend

### `tipo_parceiro`

- `motorista`
- `frotista`

### `tipo_pagamento_default`

- `pix`
- `deposito_conta`

### `origem`

- `default`
- `manual`

## 1. Defaults por produto

### Listar defaults

`GET /api/faturamento/parametros-app-consumo/defaults`

Filtros suportados:

- `tipo_parceiro`
- `produto_servicos_uuid`
- `nome_produto`
- `tipo_pagamento_default`
- `ativo`
- `per_page`

Resposta:

- formato paginado padrao da API
- `data`
- `meta`
- `links`

Campos relevantes por item:

- `uuid`
- `tipo_parceiro`
- `produto_servicos_uuid`
- `taxa`
- `max_consumos_total`
- `tipo_pagamento_default`
- `ativo`
- `created_at`
- `updated_at`

### Cadastrar default

`POST /api/faturamento/parametros-app-consumo/defaults`

Payload:

```json
{
  "tipo_parceiro": "motorista",
  "produto_servicos_uuid": "uuid-do-produto",
  "taxa": 0.8,
  "max_consumos_total": 10,
  "tipo_pagamento_default": "pix"
}
```

Regras:

- `tipo_parceiro` obrigatorio
- `produto_servicos_uuid` obrigatorio
- `taxa` obrigatoria
- `max_consumos_total` opcional
- `tipo_pagamento_default` opcional

Resposta de sucesso:

- status `201`
- retorna o registro criado em `data`

### Visualizar default

`GET /api/faturamento/parametros-app-consumo/defaults/{uuid}`

Resposta:

- retorna o registro em `data`

### Editar default

`PUT /api/faturamento/parametros-app-consumo/defaults/{uuid}`

ou

`PATCH /api/faturamento/parametros-app-consumo/defaults/{uuid}`

Payload parcial permitido.

Exemplo:

```json
{
  "taxa": 1.4,
  "max_consumos_total": 14,
  "tipo_pagamento_default": "deposito_conta"
}
```

Resposta:

- status `200`
- retorna o registro atualizado em `data`

### Inativar default

`DELETE /api/faturamento/parametros-app-consumo/defaults/{uuid}`

Resposta:

- status `204`
- sem body

## 2. Overrides por pessoa

### Listar overrides

`GET /api/faturamento/parametros-app-consumo/pessoas`

Filtros suportados:

- `pessoa_uuid`
- `tipo_parceiro`
- `produto_servicos_uuid`
- `nome_produto`
- `nome_pessoa`
- `documento`
- `tipo_pagamento_default`
- `ativo`
- `per_page`

Resposta:

- formato paginado padrao da API
- `data`
- `meta`
- `links`

Campos relevantes por item:

- `uuid`
- `pessoa_uuid`
- `tipo_parceiro`
- `produto_servicos_uuid`
- `taxa`
- `max_consumos_total`
- `tipo_pagamento_default`
- `origem`
- `parametro_app_consumo_default_uuid`
- `ativo`
- `created_at`
- `updated_at`

### Cadastrar override por pessoa

`POST /api/faturamento/parametros-app-consumo/pessoas`

Payload:

```json
{
  "pessoa_uuid": "uuid-da-pessoa",
  "tipo_parceiro": "motorista",
  "produto_servicos_uuid": "uuid-do-produto",
  "taxa": 1.35,
  "max_consumos_total": 15,
  "tipo_pagamento_default": "deposito_conta",
  "origem": "manual"
}
```

Campos:

- `pessoa_uuid` obrigatorio
- `tipo_parceiro` obrigatorio
- `produto_servicos_uuid` obrigatorio
- `taxa` obrigatoria
- `max_consumos_total` opcional
- `tipo_pagamento_default` opcional
- `origem` opcional
- `parametro_app_consumo_default_uuid` opcional

Regra de uso recomendada no front:

- para cadastro manual feito pelo financeiro, usar `origem = manual`

Resposta de sucesso:

- status `201`
- retorna o registro criado em `data`

### Visualizar override por pessoa

`GET /api/faturamento/parametros-app-consumo/pessoas/{uuid}`

Resposta:

- retorna o registro em `data`

### Editar override por pessoa

`PUT /api/faturamento/parametros-app-consumo/pessoas/{uuid}`

ou

`PATCH /api/faturamento/parametros-app-consumo/pessoas/{uuid}`

Payload parcial permitido.

Exemplo:

```json
{
  "taxa": 1.55,
  "tipo_pagamento_default": "deposito_conta"
}
```

Resposta:

- status `200`
- retorna o registro atualizado em `data`

### Inativar override por pessoa

`DELETE /api/faturamento/parametros-app-consumo/pessoas/{uuid}`

Resposta:

- status `204`
- sem body

## Recomendacao de telas

### Tela de defaults

Campos minimos:

- tipo de parceiro
- produto
- taxa
- max consumos total
- tipo pagamento default
- ativo

### Tela de override por pessoa

Campos minimos:

- pessoa
- documento da pessoa
- tipo de parceiro
- produto
- taxa
- max consumos total
- tipo pagamento default
- origem
- ativo

## Validacoes de UX recomendadas

- nao apresentar `max_consumos_dia` nessas telas
- deixar claro que esse modulo e por produto
- diferenciar visualmente:
  - configuracao default
  - configuracao individual da pessoa
- em overrides, sugerir `origem = manual` por padrao no formulario

## Fora do escopo deste PRD

Se o frontend tambem for implementar o limite diario global, isso deve usar rotas separadas:

- `/api/faturamento/parametros-app-consumo/limites-diarios/defaults`
- `/api/faturamento/parametros-app-consumo/limites-diarios/pessoas`
