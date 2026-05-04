# Comercial: pipelines cadastradas e emissao direta

Esta documentacao descreve a integracao do frontend com as rotas de listagem simples de pipelines cadastradas e criacao de pipeline por emissao direta.

## Objetivo

Permitir que o frontend:

- liste todas as pipelines ja cadastradas, ativas ou inativas
- mostre dados basicos da pessoa vinculada
- mostre motivo de fechamento apenas quando a pipeline foi reprovada
- crie uma pipeline diretamente no funil `6` com propostas e parametros de faturamento em uma unica chamada

## Rotas

### GET `/api/comercial/pipelines/cadastradas`

Lista pipelines cadastradas em formato simples.

#### Autenticacao

- exige `auth:sanctum`

#### Query params

- `per_page`
  - opcional
  - inteiro
  - minimo `1`
  - maximo `100`
  - padrao `15`

#### Resposta de sucesso

`200 OK`

```json
{
  "data": [
    {
      "pipeline_uuid": "uuid-da-pipeline",
      "pessoa_uuid": "uuid-da-pessoa",
      "nome": "CLIENTE TESTE",
      "cpf_cnpj": "12345678000199",
      "tipo_empresa": "P",
      "motivo_fechamento": null
    }
  ],
  "meta": {
    "current_page": 1,
    "from": 1,
    "last_page": 1,
    "per_page": 15,
    "to": 1,
    "total": 1
  },
  "links": {
    "first": "http://localhost/api/comercial/pipelines/cadastradas?page=1",
    "last": "http://localhost/api/comercial/pipelines/cadastradas?page=1",
    "prev": null,
    "next": null
  }
}
```

#### Campos

- `pipeline_uuid`: UUID da pipeline.
- `pessoa_uuid`: UUID da pessoa vinculada.
- `nome`: nome da pessoa.
- `cpf_cnpj`: CPF/CNPJ da pessoa.
- `tipo_empresa`:
  - `P` para posto
  - `T` para transportadora
  - `null` se a pessoa nao tiver esses marcadores
- `motivo_fechamento`:
  - nome do motivo apenas quando a pipeline possui parecer de alta direcao `REPROVADO`
  - `null` para pipeline em andamento, aprovada, inativada manualmente ou sem motivo formal

#### O que o frontend deve fazer

- usar esta rota para telas de consulta simples ou selecao de pipelines ja cadastradas
- nao assumir que `motivo_fechamento` preenchido existe para toda pipeline inativa
- usar `pipeline_uuid` para abrir o detalhe completo em `GET /api/comercial/pipelines/{uuid}` quando precisar de dados ricos

### POST `/api/comercial/pipelines/emissao-direta`

Cria uma pipeline diretamente no funil `6` e efetiva as propostas em `faturamento.parametros_fatura`.

#### Autenticacao

- exige `auth:sanctum`

#### Body `application/json`

```json
{
  "pessoa_uuid": "uuid-da-pessoa",
  "nome_contato": "Contato comercial",
  "consultor_venda_uuid": "uuid-do-consultor",
  "canal_origem_uuid": "uuid-do-canal",
  "propostas": [
    {
      "produto_servicos_uuid": "uuid-do-produto",
      "tipo_faturamento_uuid": "uuid-do-tipo-faturamento",
      "taxa": 2.5,
      "taxa_pagamento_agencia": 1.75
    }
  ]
}
```

#### Campos

- `pessoa_uuid`
  - obrigatorio
  - UUID de pessoa ativa e elegivel como posto ou transportadora
- `nome_contato`
  - opcional
  - string
  - max `255`
- `consultor_venda_uuid`
  - obrigatorio
  - UUID de consultor ativo
- `canal_origem_uuid`
  - obrigatorio
  - UUID de canal de origem ativo
- `propostas`
  - obrigatorio
  - array com ao menos um item
- `propostas.*.produto_servicos_uuid`
  - obrigatorio
  - UUID de produto/servico ativo
  - nao pode repetir dentro da mesma requisicao
- `propostas.*.tipo_faturamento_uuid`
  - obrigatorio
  - UUID de tipo de faturamento ativo
  - precisa ter plano de pagamento configurado em todos os dias
- `propostas.*.taxa`
  - obrigatorio
  - numerico entre `0` e `100`
- `propostas.*.taxa_pagamento_agencia`
  - obrigatorio quando a pessoa for transportadora
  - opcional/ignorado para posto
  - numerico entre `0` e `100`

#### Comportamento do backend

- cria a pipeline com `funil = 6`
- cria apenas uma transacao de funil: `6`
- nao cria transacoes para funis `1` a `5`
- cria anotacao padrao: `Criado por emissao direta pulando o ciclo da pipeline.`
- cria os produtos da pipeline e seus detalhes
- cria ou substitui os parametros ativos em `faturamento.parametros_fatura`
- se ja existir parametro ativo para a mesma combinacao `pessoa + produto`, o anterior e inativado e o novo fica ativo
- nao cria parecer de alta direcao
- ignora o bloqueio de pipeline ativa existente nos funis `1` a `4`

#### Resposta de sucesso

`201 Created`

Retorna o detalhe da pipeline no mesmo formato do fluxo normal:

```json
{
  "data": {
    "uuid": "uuid-da-pipeline",
    "nome_contato": "CONTATO COMERCIAL",
    "funil": 6,
    "funil_titulo": "Ativacao",
    "ativo": true,
    "visualizada": false,
    "canal_origem": {
      "uuid": "uuid-do-canal",
      "nome": "CANAL"
    },
    "pessoa": {
      "uuid": "uuid-da-pessoa",
      "nome": "CLIENTE TESTE"
    },
    "consultor_venda": {
      "uuid": "uuid-do-consultor",
      "nome": "CONSULTOR",
      "email": "consultor@example.com",
      "telefone": "65999990000"
    },
    "produtos": [
      {
        "uuid": "uuid-do-produto-na-pipeline",
        "produto_servicos_uuid": "uuid-do-produto",
        "produto_servico": {
          "uuid": "uuid-do-produto",
          "nome": "PRODUTO TESTE"
        },
        "detalhe": {
          "uuid": "uuid-do-detalhe",
          "tipo_faturamento_uuid": "uuid-do-tipo-faturamento",
          "tipo_faturamento": "TIPO TESTE",
          "taxa": "2.50",
          "taxa_pagamento_agencia": "1.75"
        }
      }
    ],
    "analise_credito": null,
    "total_produtos": 1,
    "total_anotacoes": 1,
    "total_transacoes_funil": 1
  }
}
```

#### Erros esperados

Payload invalido retorna `422` com erros de validacao:

```json
{
  "message": "The given data was invalid.",
  "errors": {
    "propostas.1.produto_servicos_uuid": [
      "Nao e permitido repetir o mesmo produto/servico nas propostas."
    ]
  }
}
```

Regras de negocio retornam `422` com `message`:

```json
{
  "message": "A pessoa informada precisa estar ativa e ser posto ou transportadora."
}
```

```json
{
  "message": "O canal de origem informado nao foi encontrado ou esta inativo."
}
```

```json
{
  "message": "O consultor de venda informado nao foi encontrado ou esta inativo."
}
```

```json
{
  "message": "O produto/servico informado nao foi encontrado ou esta inativo."
}
```

```json
{
  "message": "O tipo de faturamento informado nao foi encontrado ou esta inativo."
}
```

```json
{
  "message": "O tipo de faturamento informado nao possui plano de pagamento configurado em todos os dias."
}
```

```json
{
  "message": "A taxa de pagamento da agencia e obrigatoria para pipelines de transportadora."
}
```

## Orientacoes para UI

- usar a rota de emissao direta apenas para o fluxo que realmente deve pular o ciclo normal da pipeline
- apos sucesso, redirecionar ou atualizar a tela usando o `uuid` retornado
- nao tentar avancar a pipeline manualmente para o funil `6`; ela ja nasce nesse funil
- nao tentar criar parametros de fatura pelo frontend; o backend faz isso junto com a criacao
- para transportadora, exigir `taxa_pagamento_agencia` na UI antes do envio
- para posto, esconder ou desabilitar `taxa_pagamento_agencia`

