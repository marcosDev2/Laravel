# Comercial - Integracao para Frontend

## Objetivo

Este documento descreve como integrar o frontend com o modulo `Comercial` da API.

O foco aqui e uso pratico:

- rota por rota
- payload de entrada
- formato de resposta
- regras de negocio que afetam a integracao

Esta documentacao reflete o codigo atual em **18/03/2026**.

## Documentacoes complementares

- SLA por funil: [docs/comercial-sla-funil-frontend.md](/home/vinao/api-laravel/docs/comercial-sla-funil-frontend.md)
- Contrato digital no funil 5: [docs/comercial-contrato-frontend.md](/home/vinao/api-laravel/docs/comercial-contrato-frontend.md)

## Prefixo base

Todas as rotas do modulo usam o prefixo:

`/api/comercial`

## Observacao importante sobre URLs

Apesar do planejamento inicial ter usado `/tabela-de-apoio`, o codigo atual expoe as tabelas de apoio diretamente em:

- `/api/comercial/canais-origem`
- `/api/comercial/consultores-venda`
- `/api/comercial/planos-pagamento`
- `/api/comercial/produto-servicos`
- `/api/comercial/tipos-faturamento`

## Convencoes gerais

### 1. Paginacao padrao dos `index`

As rotas `index` do Comercial devolvem:

```json
{
  "data": [],
  "meta": {
    "current_page": 1,
    "from": 1,
    "last_page": 1,
    "per_page": 15,
    "to": 10,
    "total": 10
  },
  "links": {
    "first": "http://localhost/api/comercial/canais-origem?page=1",
    "last": "http://localhost/api/comercial/canais-origem?page=1",
    "prev": null,
    "next": null
  }
}
```

Filtros comuns:

- `per_page`: minimo `1`, maximo `100`
- `ativo`: aceita `1`, `0`, `true`, `false`, `ativo`, `inativo`, `yes`, `no`

### 2. Normalizacao de texto

O backend tem uma normalizacao automatica em `BaseModel`.

Na pratica:

- campos como `nome` normalmente sao persistidos em uppercase
- `email` nao e uppercased
- textos livres de anotacao e analise de credito ficam preservados

Recomendacao para o front:

- sempre exibir os valores retornados pela API, sem assumir capitalizacao local

### 3. Autenticacao

Todas as rotas do modulo `Comercial` exigem autenticacao via:

`auth:sanctum`

Isso inclui:

- tabelas de apoio
- `health`
- `pipelines`
- `transacoes-funil`
- `logs`
- `anotacoes`
- `download` de anexos

Para o frontend:

- sempre enviar cookies com `credentials: 'include'` no `fetch`
- ou `withCredentials: true` no `axios`

Sem autenticacao, o comportamento esperado e:

- `401 Unauthorized`

### 4. Resposta padrao de escrita

Em geral:

- `store` retorna `201` com `{ "data": ... }`
- `update` retorna `200` com `{ "data": ... }`
- `destroy` retorna `204` sem body

### 5. Soft delete

As tabelas de apoio e o agregado principal de `pipeline` usam exclusao logica.

Na pratica:

- `DELETE` nao remove fisicamente
- registros deletados nao aparecem mais em `index` e `show`

## Mapa de funil

O campo `funil` do pipeline segue este mapa fixo:

- `1`: `Prospeccao`
- `2`: `Proposta`
- `3`: `Documentacao`
- `4`: `Analise de Credito`
- `5`: `Contrato`
- `6`: `Ativacao`
- `7`: `Treinamento`
- `8`: `Pos Venda`

## Health

### GET `/api/comercial/health`

Retorna o status do modulo.

#### Resposta

```json
{
  "module": "Comercial",
  "schema": "comercial",
  "status": "ok"
}
```

#### Regra de negocio

- rota apenas de diagnostico
- tambem exige autenticacao

## Canais de Origem

### GET `/api/comercial/canais-origem`

Lista canais de origem paginados.

#### Query params

- `nome`
- `ativo`
- `per_page`

#### Item retornado

```json
{
  "uuid": "uuid",
  "nome": "INDICACAO",
  "ativo": true,
  "created_at": "2026-03-18T12:00:00.000000Z",
  "updated_at": "2026-03-18T12:00:00.000000Z",
  "deleted_at": null
}
```

#### Regras de negocio

- ordenacao por `nome`
- filtro de `nome` faz busca parcial com `ILIKE`
- exige autenticacao

### POST `/api/comercial/canais-origem`

Cria um canal de origem.

#### Body

```json
{
  "nome": "Indicacao",
  "ativo": true
}
```

#### Regras de negocio

- `nome` obrigatorio
- `ativo` opcional, default `true`
- `nome` e unico globalmente, case-insensitive, entre registros nao deletados
- exige autenticacao

#### Erros comuns

- `422` se o nome ja existir

### GET `/api/comercial/canais-origem/{uuid}`

Detalha um canal de origem.

#### Regras de negocio

- retorna `404` se o `uuid` nao existir ou estiver soft deleted
- exige autenticacao

### PUT/PATCH `/api/comercial/canais-origem/{uuid}`

Atualiza um canal de origem.

#### Body

```json
{
  "nome": "Parceiro",
  "ativo": false
}
```

#### Regras de negocio

- `nome` continua obrigatorio
- a regra de unicidade continua valendo
- exige autenticacao

### DELETE `/api/comercial/canais-origem/{uuid}`

Faz soft delete do canal.

#### Regras de negocio

- exige autenticacao

## Consultores de Venda

### GET `/api/comercial/consultores-venda`

Lista consultores paginados.

#### Query params

- `nome`
- `email`
- `ativo`
- `per_page`

#### Item retornado

```json
{
  "uuid": "uuid",
  "nome": "MARCOS SILVA",
  "ativo": true,
  "telefone": "65999990000",
  "email": "marcos@example.com",
  "created_at": "2026-03-18T12:00:00.000000Z",
  "updated_at": "2026-03-18T12:00:00.000000Z",
  "deleted_at": null
}
```

#### Regras de negocio

- ordenacao por `nome`
- filtro de `nome` e `email` com busca parcial
- exige autenticacao

### POST `/api/comercial/consultores-venda`

Cria consultor de venda.

#### Body

```json
{
  "nome": "Marcos Silva",
  "ativo": true,
  "telefone": "65999990000",
  "email": "marcos@example.com"
}
```

#### Regras de negocio

- `nome` obrigatorio e unico globalmente entre registros nao deletados
- `telefone` opcional
- `email` opcional
- `email` e normalizado para lowercase
- `ativo` default `true`
- exige autenticacao

### GET `/api/comercial/consultores-venda/{uuid}`

Detalha consultor.

#### Regras de negocio

- exige autenticacao

### PUT/PATCH `/api/comercial/consultores-venda/{uuid}`

Atualiza consultor.

#### Regras de negocio

- `nome` continua obrigatorio
- continua valendo unicidade por `nome`
- exige autenticacao

### DELETE `/api/comercial/consultores-venda/{uuid}`

Faz soft delete do consultor.

#### Regras de negocio

- exige autenticacao

## Planos de Pagamento

### GET `/api/comercial/planos-pagamento`

Lista planos paginados.

#### Query params

- `nome`
- `ativo`
- `per_page`

#### Item retornado

```json
{
  "uuid": "uuid",
  "ativo": true,
  "nome": "30/60/90",
  "parcela_quantidade": 3,
  "parcela_prazo": 30,
  "created_at": "2026-03-18T12:00:00.000000Z",
  "updated_at": "2026-03-18T12:00:00.000000Z",
  "deleted_at": null
}
```

#### Regras de negocio

- ordenacao por `nome`
- busca parcial por `nome`
- exige autenticacao

### POST `/api/comercial/planos-pagamento`

Cria plano de pagamento.

#### Body

```json
{
  "nome": "30/60/90",
  "ativo": true,
  "parcela_quantidade": 3,
  "parcela_prazo": 30
}
```

#### Regras de negocio

- `nome` obrigatorio e unico globalmente
- `parcela_quantidade` obrigatorio, inteiro, `>= 1`
- `parcela_prazo` obrigatorio, inteiro, `>= 1`
- `ativo` default `true`
- exige autenticacao

### GET `/api/comercial/planos-pagamento/{uuid}`

Detalha plano de pagamento.

#### Regras de negocio

- exige autenticacao

### PUT/PATCH `/api/comercial/planos-pagamento/{uuid}`

Atualiza plano de pagamento.

#### Regras de negocio

- exige autenticacao

### DELETE `/api/comercial/planos-pagamento/{uuid}`

Faz soft delete do plano.

#### Regras de negocio

- exige autenticacao

## Produto Servicos

### GET `/api/comercial/produto-servicos`

Lista produtos/servicos paginados.

#### Query params

- `nome`
- `empresa_uuid`
- `ativo`
- `per_page`

#### Item retornado

```json
{
  "uuid": "uuid",
  "nome": "CIOT",
  "ativo": true,
  "empresa_uuid": "uuid-da-pessoa-da-empresa",
  "created_at": "2026-03-18T12:00:00.000000Z",
  "updated_at": "2026-03-18T12:00:00.000000Z",
  "deleted_at": null
}
```

#### Regras de negocio

- ordenacao por `nome`
- busca parcial por `nome`
- filtro exato por `empresa_uuid`
- exige autenticacao

### POST `/api/comercial/produto-servicos`

Cria produto/servico.

#### Body

```json
{
  "nome": "CIOT",
  "ativo": true,
  "empresa_uuid": "uuid"
}
```

#### Regra critica

`empresa_uuid` **nao** aponta para `crm.empresa.uuid`.

Ele aponta para `crm.empresa.pessoa_uuid`.

#### Regras de negocio

- `nome` obrigatorio e unico globalmente entre registros nao deletados
- `empresa_uuid` obrigatorio e deve existir em `crm.empresa.pessoa_uuid`
- `ativo` default `true`
- exige autenticacao

### GET `/api/comercial/produto-servicos/{uuid}`

Detalha produto/servico.

#### Regras de negocio

- exige autenticacao

### PUT/PATCH `/api/comercial/produto-servicos/{uuid}`

Atualiza produto/servico.

#### Regras de negocio

- `nome` continua obrigatorio
- `empresa_uuid` continua obrigatorio e deve continuar valido
- unicidade por `nome` continua valendo
- exige autenticacao

### DELETE `/api/comercial/produto-servicos/{uuid}`

Faz soft delete do produto/servico.

#### Regras de negocio

- exige autenticacao

## Tipos de Faturamento

### GET `/api/comercial/tipos-faturamento`

Lista tipos de faturamento paginados.

#### Query params

- `nome`
- `origem`
- `ativo`
- `per_page`

#### Item retornado

```json
{
  "uuid": "uuid",
  "nome": "SEMANAL",
  "origem": [
    {
      "nome_origem": "EMISSAO",
      "documentos_uuid": ["uuid-tipo-documento-1"]
    },
    {
      "nome_origem": "CONSUMO",
      "documentos_uuid": ["uuid-tipo-documento-2", "uuid-tipo-documento-3"]
    }
  ],
  "ativo": true,
  "dias": [
    {
      "dia": 2,
      "execucao_dias": [1, 2, 3]
    },
    {
      "dia": 5,
      "execucao_dias": [4, 5, 6, 7]
    }
  ],
  "created_at": "2026-03-18T12:00:00.000000Z",
  "updated_at": "2026-03-18T12:00:00.000000Z",
  "deleted_at": null
}
```

#### Regras de negocio

- `origem` filtra tipos de faturamento que possuam ao menos uma configuracao com `EMISSAO` ou `CONSUMO`
- `origem` retorna sempre na ordem `EMISSAO`, depois `CONSUMO`
- `documentos_uuid` retorna ordenado de forma deterministica
- ordenacao por `nome`
- busca parcial por `nome`
- exige autenticacao

### POST `/api/comercial/tipos-faturamento`

Cria tipo de faturamento.

#### Body

```json
{
  "nome": "Semanal",
  "ativo": true,
  "origem": [
    {
      "nome_origem": "EMISSAO",
      "documentos_uuid": ["uuid-tipo-documento-1"]
    },
    {
      "nome_origem": "CONSUMO",
      "documentos_uuid": ["uuid-tipo-documento-2", "uuid-tipo-documento-3"]
    }
  ],
  "dias": [
    {
      "dia": 2,
      "execucao_dias": [1, 2, 3]
    },
    {
      "dia": 5,
      "execucao_dias": [4, 5, 6, 7]
    }
  ]
}
```

#### Regras de negocio

- `nome` obrigatorio
- `nome` e unico globalmente entre registros nao deletados
- `ativo` default `true`
- `origem` obrigatoria, com no maximo 2 itens
- cada `origem[].nome_origem` aceita somente `EMISSAO` ou `CONSUMO`
- nao pode repetir a mesma `nome_origem` no mesmo tipo de faturamento
- cada `origem[].documentos_uuid` deve ter ao menos um UUID valido de `faturamento.tipo_documento`
- o mesmo `documentos_uuid` nao pode se repetir na mesma origem
- o mesmo `documentos_uuid` nao pode aparecer em duas origens do mesmo tipo
- os `documentos_uuid` devem ser obtidos pelo cadastro de Faturamento em `GET /api/faturamento/tipos-documento`
- `dias` obrigatorio, com pelo menos 1 item
- cada `dia` deve estar entre `1` e `7`
- nao pode repetir `dia`
- cada `execucao_dias` deve conter inteiros entre `1` e `7`
- nao pode repetir o mesmo dia em `execucao_dias`
- nao pode repetir o mesmo `execucao_dia` entre pais diferentes
- a uniao de todos os `execucao_dias` deve cobrir exatamente `1..7`
- exige autenticacao

### GET `/api/comercial/tipos-faturamento/{uuid}`

Detalha o tipo de faturamento com a estrutura aninhada de `origem` e `dias`.

#### Regras de negocio

- exige autenticacao

### PUT/PATCH `/api/comercial/tipos-faturamento/{uuid}`

Atualiza tipo de faturamento.

#### Regras de negocio

- substitui integralmente a estrutura de `origem`
- substitui integralmente a estrutura de `dias`
- todas as mesmas regras de validacao do `POST` continuam valendo
- exige autenticacao

### DELETE `/api/comercial/tipos-faturamento/{uuid}`

Faz soft delete do tipo.

#### Regras de negocio

- exige autenticacao

## Pipelines

Documentacao dedicada para SLA:

- [SLA por Funil no Comercial](./comercial-sla-funil-frontend.md)

### GET `/api/comercial/pipelines/pessoa`

Lista as pessoas elegiveis para criacao de pipeline.

#### Query params

- `nome` opcional para busca parcial por nome

#### Resposta

```json
{
  "data": [
    {
      "pessoa_uuid": "uuid-da-pessoa",
      "nome": "POSTO ALFA"
    }
  ]
}
```

#### Regras de negocio

- exige autenticacao
- retorna apenas `pessoa_uuid` e `nome`
- lista somente pessoas ativas
- a pessoa precisa ter `posto = true` ou `transportadora = true`
- pessoas inativas ou sem esses marcadores nao aparecem
- a ordenacao e por `nome`
- o filtro `nome` usa busca parcial com `ILIKE`

### GET `/api/comercial/pipelines`

Lista pipelines paginados em formato de card para o kanban.

#### Query params

- `funil`
- `ativo`
- `pessoa_uuid`
- `consultor_venda_uuid`
- `canal_origem_uuid`
- `nome_contato`
- `per_page`

#### Item retornado

```json
{
  "uuid": "uuid",
  "nome": "AUTO POSTO TIO SAM LTDA",
  "cnpj": "05037623000152",
  "tipo_empresa": "P",
  "descricao": "CIOT | Taxa: 5.25% | Fat: 2 | Plan. Pag.: TESTE",
  "previsao_termino": "2026-04-19",
  "sla_dias": 4,
  "status_sla": "NO_PRAZO",
  "funil": 2,
  "pronto": false
}
```

#### Regras de negocio

- ordenacao por `pessoa.nome`
- `funil` deve estar entre `1` e `8`
- `pessoa_uuid`, `consultor_venda_uuid` e `canal_origem_uuid` filtram por igualdade
- `nome_contato` usa busca parcial
- `previsao_termino` depende do SLA configurado para o funil atual
- `sla_dias` informa o SLA do funil atual
- `status_sla` pode ser `NO_PRAZO`, `ATRASADO` ou `null`
- `pronto` sai `false` por enquanto
- exige autenticacao

### POST `/api/comercial/pipelines`

Cria pipeline no funil `1`.

#### Body

```json
{
  "pessoa_uuid": "uuid",
  "nome_contato": "Joao Comercial",
  "consultor_venda_uuid": "uuid",
  "canal_origem_uuid": "uuid"
}
```

#### Regras de negocio

- exige autenticacao
- `funil` nao entra no body
- `funil` nasce sempre como `1`
- `ativo` nasce sempre como `true`
- cria uma linha inicial em `transacoes_funil`
- cria log em `pipeline_log`
- `pessoa_uuid` precisa existir, estar ativa e ter `posto = true` ou `transportadora = true`
- `consultor_venda_uuid` e `canal_origem_uuid` precisam existir e estar ativos

#### Erros comuns

- `403` se nao houver usuario autenticado
- `422` se a pessoa nao for elegivel
- `422` se consultor ou canal estiverem inativos ou inexistentes

### GET `/api/comercial/pipelines/{uuid}`

Retorna o detalhe completo da pipeline.

#### Resposta principal

```json
{
  "data": {
    "uuid": "uuid",
    "nome_contato": "JOAO COMERCIAL",
    "funil": 4,
    "funil_titulo": "Analise de Credito",
    "ativo": true,
    "sla": {
      "funil": 4,
      "funil_titulo": "Analise de Credito",
      "dias": 5,
      "data_inicio": "2026-04-10",
      "previsao_termino": "2026-04-15",
      "status": "ATRASADO",
      "historico_funis": [
        {
          "funil": 1,
          "funil_titulo": "Prospeccao",
          "dias": 2,
          "data_inicio": "2026-04-01",
          "data_fim": "2026-04-03",
          "previsao_termino": "2026-04-03",
          "status": "CONCLUIDO_NO_PRAZO"
        }
      ]
    },
    "canal_origem": {},
    "pessoa": {},
    "consultor_venda": {},
    "total_produtos": 1,
    "total_anotacoes": 2,
    "produtos": [
      {
        "uuid": "uuid-do-pipeline-produto",
        "nome": "Frete Digital",
        "taxa": 0.5,
        "taxa_pagamento_agencia": 1.75,
        "tipo_faturamento": "SEMANAL",
        "autor": "Manuela Macena",
        "data": "2026-02-24T10:30:00.000Z"
      }
    ],
    "documentos": [
      {
        "tipo_uuid": "uuid-do-tipo-documento",
        "nome": "Contrato Social / Alteração",
        "somente_transportadora": false,
        "arquivos": [
          {
            "uuid": "uuid-do-documento",
            "nome_original": "contrato-social.pdf",
            "autor": "Manuela Macena",
            "data": "2026-03-19",
            "download_url": "https://api.exemplo.com/api/comercial/pipelines/uuid/documentos/uuid/download"
          }
        ]
      }
    ],
    "analise_credito": {
      "uuid": "uuid-da-analise",
      "analise_financeira": "Fluxo de caixa aprovado",
      "parecer_juridico": "Sem restricoes documentais",
      "analise_risco": "Risco baixo",
      "analise_contabil": "Balanco patrimonial compativel com a operacao",
      "observacoes_finais": "Ajustar documento social",
      "referencias_comerciais": [
        {
          "uuid": "uuid-da-referencia",
          "empresa": "Fornecedor X",
          "nome": "Maria",
          "telefone": "65999999999",
          "funcao": "Financeiro"
        }
      ],
      "parecer_alta_direcao": {
        "uuid": "uuid-do-parecer",
        "parecer": "ALTERAR",
        "motivo_alterar": "ALTERACAO_DOCUMENTACAO",
        "observacoes": "Ajustar documento social",
        "motivo_reprovacao_uuid": null
      },
      "anexos": {
        "analise_financeira": ["uuid-anexo-analise-financeira"],
        "parecer_juridico": ["uuid-anexo-parecer-juridico"],
        "analise_risco": ["uuid-anexo-analise-risco"],
        "analise_contabil": ["uuid-anexo-analise-contabil"]
      },
      "created_at": "2026-03-19T14:20:00Z",
      "updated_at": "2026-03-20T10:15:00Z"
    },
    "historico": [
      {
        "id": "uuid-da-anotacao",
        "autor": "Manuela Macena",
        "data": "03-02-2026",
        "conteudo": "<p><strong>Testando</strong> historico</p><img src=\"arquivo-ref:inline-1-inline_0_pikachu.png\">",
        "destacado": true,
        "inline": [
          {
            "name": "inline-1-inline_0_pikachu.png",
            "uuid": "uuid-inline-1"
          }
        ],
        "anexo": ["uuid-anexo-1", "uuid-anexo-2"]
      }
    ],
    "total_transacoes_funil": 4
  }
}
```

#### Regras de negocio

- `produtos` no detalhe da pipeline sai em formato achatado, proprio para consumo do front
- `produtos[].uuid` e o UUID de `pipeline_produto`
- `produtos[].tipo_faturamento` volta como nome do tipo de faturamento
- `produtos[].taxa_pagamento_agencia` volta como numero decimal
- `produtos[]` nao expoe mais `plano_pagamento`; esse dado agora vive no cadastro de `tipo_faturamento.dias`
- `produtos[].autor` e `produtos[].data` usam a ultima alteracao registrada em `pipeline_log` para `pipeline_produto` ou `pipeline_produto_detalhe`
- `produtos[].data` retorna timestamp
- sem log do item, `autor` volta `null` e `data` usa `created_at` do `pipeline_produto`
- `documentos` traz os tipos de documento aplicaveis para a pipeline, sempre agrupados por tipo
- para pessoa `transportadora`, o detalhe retorna documentos comuns e exclusivos de transportadora
- para pessoa apenas `posto`, o detalhe retorna somente os documentos comuns
- `documentos[].arquivos` lista os uploads ativos do funil `3`, com autor, data e `download_url`
- `analise_credito.anexos` preserva os grupos `analise_financeira`, `parecer_juridico`, `analise_risco` e `analise_contabil`, mas devolve somente arrays de `uuid`
- cada UUID de `analise_credito.anexos.*` pode ser baixado por `GET /api/comercial/pipelines/{uuid}/analise-credito/anexos/{anexo_uuid}/download`
- `analise_credito.parecer_alta_direcao` devolve `parecer`, `motivo_alterar`, `observacoes` e `motivo_reprovacao_uuid`
- `historico` traz um resumo das anotacoes de todos os funis da pipeline
- `historico[].conteudo` devolve a `nota` exatamente como foi salva, inclusive HTML rico
- `historico[].destacado` fica `true` quando a anotacao pertence ao funil atual da pipeline
- `historico[].inline` so aparece quando a anotacao tiver anexos inline e devolve `name` e `uuid`
- `historico[].anexo` so aparece quando a anotacao tiver anexos soltos e devolve somente os `uuid`
- `sla.historico_funis` devolve no maximo uma entrada por funil
- se a pipeline passou mais de uma vez pelo mesmo funil, o backend preserva somente a passagem mais recente
- este endpoint nao retorna a lista completa de logs, anotacoes e transacoes
- para isso, o front deve usar as rotas especificas abaixo
- exige autenticacao

### PUT/PATCH `/api/comercial/pipelines/{uuid}`

Atualiza pipeline.

#### Regra principal

So e permitido para pipeline no funil `4` (`Analise de Credito`).
No funil `2`, o backend retorna `422` e exige uso das rotas especificas de produto.

##### Body `multipart/form-data`

Campos de texto:

- `analise_financeira`
- `parecer_juridico`
- `analise_risco`
- `analise_contabil`
- `observacoes_finais`

Campos estruturados:

- `referencias_comerciais`

Arquivos:

- `anexos_analise_financeira[]`
- `anexos_parecer_juridico[]`
- `anexos_analise_risco[]`
- `anexos_analise_contabil[]`

`referencias_comerciais` pode ser enviado como JSON:

```json
[
  {
    "empresa": "Fornecedor X",
    "nome": "Maria",
    "telefone": "65999999999",
    "funcao": "Financeiro"
  }
]
```

##### Regras de negocio

- exige autenticacao
- se nenhum campo de analise for enviado, retorna `422`
- se `referencias_comerciais` vier no payload, ele substitui integralmente as referencias atuais
- se `parecer_alta_direcao` vier no payload, retorna `422` e orienta uso da rota dedicada de parecer
- anexos sao gravados e agrupados por prefixo interno:
  - `analise-financeira`
  - `parecer-juridico`
  - `analise-risco`
  - `analise-contabil`
- na resposta, `analise_credito.anexos` devolve somente arrays de `uuid`, agrupados por `analise_financeira`, `parecer_juridico`, `analise_risco` e `analise_contabil`

### GET `/api/comercial/pipelines/{uuid}/analise-credito/anexos/{anexo_uuid}/download`

Baixa um anexo previamente enviado para a analise de credito da pipeline.

#### Regras de negocio

- exige autenticacao
- o `anexo_uuid` precisa pertencer a `analise_credito` da pipeline informada
- usa os UUIDs retornados em `data.analise_credito.anexos.*`

#### Caso B: pipeline em qualquer outro funil

Retorna `422` com:

`O pipeline nao pode ser alterado neste funil.`

### PUT `/api/comercial/pipelines/{uuid}/parecer-alta-direcao`

Registra a decisao final da alta direcao no funil `4` e aplica a movimentacao automatica da pipeline.

#### Body JSON

```json
{
  "parecer": "APROVADO",
  "motivo_alterar": null,
  "observacoes": "Aprovado apos consolidacao final da analise.",
  "motivo_reprovacao_uuid": null
}
```

#### Regras de negocio

- exige autenticacao
- so funciona para pipeline ativa no funil `4`
- cria a `analise_credito` se ela ainda nao existir
- faz upsert de `parecer_alta_direcao`
- `observacoes` e opcional e pode ser informado em qualquer decisao
- `APROVADO`:
  - move automaticamente para o funil `5`
  - exige `motivo_alterar = null`
  - exige `motivo_reprovacao_uuid = null`
- `ALTERAR`:
  - exige `motivo_alterar`
  - exige `motivo_reprovacao_uuid = null`
  - redireciona automaticamente para:
    - `ALTERACAO_PRODUTO` -> funil `2`
    - `ALTERACAO_DOCUMENTACAO` -> funil `3`
    - `ALTERACAO_ANALISE` -> permanece no funil `4`
- `REPROVADO`:
  - exige `motivo_reprovacao_uuid` valido e ativo
  - exige `motivo_alterar = null`
  - mantem a pipeline no funil `4`
  - marca `ativo = false` para encerrar o fluxo
- a resposta devolve a pipeline completa no mesmo shape do detalhe

### POST `/api/comercial/pipelines/{uuid}/produtos`

Cria um produto especifico da proposta no funil `2`.

#### Body JSON

```json
{
  "produto_servicos_uuid": "uuid",
  "tipo_faturamento_uuid": "uuid",
  "taxa": 5.25,
  "taxa_pagamento_agencia": 1.75
}
```

#### Regras de negocio

- exige autenticacao
- so funciona quando a pipeline estiver no funil `2`
- cria um `pipeline_produto` e um `pipeline_produto_detalhe`
- nao permite repetir o mesmo `produto_servicos_uuid` ativo na mesma pipeline
- `produto_servicos_uuid` e `tipo_faturamento_uuid` precisam existir e estar ativos
- `taxa` e obrigatoria e deve estar entre `0` e `100`
- `taxa_pagamento_agencia` deve estar entre `0` e `100` quando informada
- para pipeline de `transportadora`, `taxa_pagamento_agencia` tambem e obrigatoria
- para pipeline de `posto`, `taxa_pagamento_agencia` e ignorada pelo backend e persistida como `null`, mesmo quando enviada
- `tipo_faturamento_uuid` precisa possuir `plano_pagamento_uuid` configurado em todos os itens de `dias`
- retorna o item criado no mesmo shape achatado usado em `GET /api/comercial/pipelines/{uuid}`

### DELETE `/api/comercial/pipelines/{uuid}/produtos/{produto}`

Exclui um produto especifico da proposta no funil `2`.

#### Regras de negocio

- exige autenticacao
- so funciona quando a pipeline estiver no funil `2`
- `produto` da URL e o UUID de `pipeline_produto`
- faz soft delete de `pipeline_produto` e `pipeline_produto_detalhe`
- registra log de exclusao para o item e para o detalhe

### GET `/api/comercial/pipelines/{uuid}/documentos`

Lista a documentacao agrupada do funil `3`.

#### Resposta

```json
{
  "data": [
    {
      "tipo_uuid": "uuid",
      "nome": "Contrato Social / Alteração",
      "somente_transportadora": false,
      "arquivos": [
        {
          "uuid": "uuid",
          "nome_original": "contrato-social.pdf",
          "autor": "Manuela Macena",
          "data": "2026-03-19",
          "download_url": "https://api.exemplo.com/api/comercial/pipelines/uuid/documentos/uuid/download"
        }
      ]
    }
  ]
}
```

#### Regras de negocio

- exige autenticacao
- lista em qualquer funil, para preservar consulta posterior e retorno `4 -> 3`
- ordena os tipos pela `ordem` do catalogo
- para pipeline de `transportadora`, inclui tipos comuns e exclusivos
- para pipeline apenas de `posto`, inclui somente tipos comuns
- tipos sem upload voltam com `arquivos: []`

### POST `/api/comercial/pipelines/{uuid}/documentos`

Envia um lote de documentos do funil `3`, com um arquivo por tipo informado.

#### Body `multipart/form-data`

```text
documentos[uuid_do_tipo_1]=<file>
documentos[uuid_do_tipo_2]=<file>
```

- `documentos` obrigatorio, com ao menos 1 item
- cada chave de `documentos` deve ser o UUID do tipo de documento
- cada valor de `documentos` deve ser um arquivo valido
- o payload antigo com `documentos[0][pipeline_documento_tipo_uuid]` e `documentos[0][arquivo]` nao e mais aceito

#### Regras de negocio

- exige autenticacao
- so funciona quando a pipeline estiver no funil `3`
- todos os tipos informados precisam existir e estar ativos
- tipo marcado como `somente_transportadora` so pode ser usado em pipeline de transportadora
- cada tipo aceita apenas 1 documento ativo por pipeline
- se qualquer item do lote for invalido, o backend retorna `422` e nao grava nenhum item
- se ja existir documento ativo para um dos tipos, o backend retorna `422` e exige exclusao previa
- cada item do lote gera uma unica linha em `comercial.pipeline_documento`
- registra um log em `pipeline_log` com entidade `pipeline_documento` para cada documento criado
- retorna a lista completa no mesmo shape de `GET /api/comercial/pipelines/{uuid}/documentos`

### POST `/api/comercial/pipelines/{uuid}/enviar-email`

Envia o e-mail comercial manualmente no funil `2`, com ate dois PDFs gerados pelo backend.

Documentacao dedicada para o frontend:

- [Envio de E-mail no Funil 2](./comercial-envio-email-funil-2-frontend.md)

Preview dos PDFs:

- `GET /api/comercial/pipelines/{uuid}/enviar-email/preview/relacao-clientes`
- `GET /api/comercial/pipelines/{uuid}/enviar-email/preview/apresentacao-comercial`

#### Body `application/json`

```json
{
  "assunto": "opcional",
  "mensagem": "opcional",
  "enviar_relacao_clientes_pdf": true,
  "enviar_apresentacao_comercial_pdf": true
}
```

#### Regras de negocio

- exige autenticacao
- so funciona para pipeline ativa no funil `2`
- usa apenas o e-mail `principal` e `ativo` da pessoa da pipeline
- `enviar_relacao_clientes_pdf` e `enviar_apresentacao_comercial_pdf` sao opcionais
- quando as flags nao sao informadas, ambas assumem `true`
- se ambas forem `false`, o backend retorna `422`
- o corpo do e-mail termina com assinatura `Assinado por:` usando nome, e-mail e telefone do `consultor_venda` vinculado a pipeline
- o PDF de relacao inclui `Postos ativos` e/ou `Transportadoras ativas` conforme `relacao_clientes_incluir_postos` e `relacao_clientes_incluir_transportadoras`
- se as flags de tipo da relacao nao forem informadas, ambas assumem `true`
- se `enviar_relacao_clientes_pdf = true` e as duas flags de tipo da relacao forem `false`, o backend retorna `422`
- o preview `GET /api/comercial/pipelines/{uuid}/enviar-email/preview/relacao-clientes` aceita as mesmas flags de tipo via query string
- o PDF de apresentacao inclui a proposta comercial no mesmo anexo gerado pelo backend
- o PDF de apresentacao nao recebe dados do consultor de venda
- a resposta informa destinatario, fila, resumo do dispatch e anexos efetivamente enviados

### DELETE `/api/comercial/pipelines/{uuid}/documentos/{documento}`

Exclui logicamente um arquivo especifico do funil `3`.

#### Regras de negocio

- exige autenticacao
- so funciona quando a pipeline estiver no funil `3`
- `documento` da URL e o UUID de `pipeline_documento`
- faz soft delete somente do arquivo indicado
- registra log de exclusao em `pipeline_log`

### GET `/api/comercial/pipelines/{uuid}/documentos/{documento}/download`

Faz download de um arquivo da documentacao do funil `3`.

#### Regras de negocio

- exige autenticacao
- funciona em qualquer funil
- usa `disk`, `pasta` e `nome_original` persistidos no cadastro do documento

### GET `/api/comercial/pipeline-documento-tipos`

Lista os tipos de documento configuraveis do funil `3`.

#### Query params

- `nome`
- `ativo`
- `somente_transportadora`
- `per_page`

#### Regras de negocio

- exige autenticacao
- resposta paginada no padrao `data/meta/links`
- ordenacao por `ordem` e depois `nome`

### POST `/api/comercial/pipeline-documento-tipos`

Cria um tipo de documento configuravel.

#### Body

```json
{
  "nome": "Contrato Social / Alteração",
  "somente_transportadora": false,
  "ordem": 1,
  "ativo": true
}
```

#### Regras de negocio

- exige autenticacao
- `nome` e unico globalmente entre tipos nao deletados
- `ordem` precisa ser inteiro maior que zero

### PUT `/api/comercial/pipeline-documento-tipos/{uuid}`

Atualiza um tipo de documento configuravel.

#### Regras de negocio

- exige autenticacao
- mantem a regra de unicidade de `nome`
- permite reordenar, ativar/inativar e trocar a flag `somente_transportadora`

### DELETE `/api/comercial/pipeline-documento-tipos/{uuid}`

Faz soft delete do tipo de documento.

#### Regras de negocio

- exige autenticacao
- remove o tipo do catalogo ativo sem apagar historico de arquivos ja cadastrados

### GET `/api/comercial/motivos-reprovacao`

Lista os motivos de reprovacao configuraveis do parecer da alta direcao.

#### Query params

- `nome`
- `ativo`
- `per_page`

#### Regras de negocio

- exige autenticacao
- resposta paginada no padrao `data/meta/links`
- ordenacao alfabetica por `nome`

### POST `/api/comercial/motivos-reprovacao`

Cria um motivo de reprovacao configuravel.

#### Body

```json
{
  "nome": "Documentacao inconsistente",
  "ativo": true
}
```

#### Regras de negocio

- exige autenticacao
- `nome` e unico globalmente entre motivos nao deletados

### PUT `/api/comercial/motivos-reprovacao/{uuid}`

Atualiza um motivo de reprovacao configuravel.

#### Regras de negocio

- exige autenticacao
- mantem a regra de unicidade de `nome`
- permite ativar ou inativar o cadastro

### DELETE `/api/comercial/motivos-reprovacao/{uuid}`

Faz soft delete do motivo de reprovacao.

#### Regras de negocio

- exige autenticacao
- remove o motivo do catalogo ativo sem apagar historico dos pareceres ja vinculados

### DELETE `/api/comercial/pipelines/{uuid}`

Faz soft delete da pipeline.

#### Regras de negocio

- exige autenticacao
- soft delete da `pipeline`
- soft delete dos `pipeline_produto`
- soft delete dos `pipeline_produto_detalhe`
- registra logs de exclusao
- historico em `transacoes_funil`, `pipeline_log` e `anotacoes` permanece

### PATCH `/api/comercial/pipelines/{uuid}/funil`

Avanca a pipeline para o proximo funil.

#### Body

```json
{
  "funil": 3
}
```

#### Regras de negocio

- exige autenticacao
- o destino precisa ser exatamente `funil_atual + 1`
- nao permite salto
- nao permite retrocesso manual por esta rota
- ao avancar, cria nova linha em `transacoes_funil`
- ao avancar, cria log em `pipeline_log`
- para concluir o funil `4`, o front deve usar `PUT /api/comercial/pipelines/{uuid}/parecer-alta-direcao`

#### Erros comuns

- `422` se tentar pular etapa
- `422` se tentar avancar `4 -> 5` pela rota de funil

### GET `/api/comercial/pipelines/{uuid}/transacoes-funil`

Lista o historico de funil.

#### Resposta

```json
{
  "data": [
    {
      "uuid": "uuid",
      "pipeline_uuid": "uuid",
      "funil": 1,
      "funil_titulo": "Prospeccao",
      "data": "2026-03-18T12:00:00.000Z"
    }
  ]
}
```

#### Regras de negocio

- ordenado por `data` ascendente
- nao e paginado
- exige autenticacao

### GET `/api/comercial/pipelines/{uuid}/logs`

Lista os logs do agregado.

#### Resposta

```json
{
  "data": [
    {
      "uuid": "uuid",
      "pipeline_uuid": "uuid",
      "usuario_uuid": "uuid",
      "usuario_nome": "Administrador",
      "acao": "update",
      "entidade": "pipeline_produto",
      "entidade_uuid": "uuid",
      "antes": {},
      "depois": {},
      "created_at": "2026-03-18T12:00:00.000Z"
    }
  ]
}
```

#### Regras de negocio

- ordenado por `created_at` descendente
- nao e paginado
- exige autenticacao

### GET `/api/comercial/pipelines/{uuid}/anotacoes`

Lista as anotacoes da pipeline.

#### Resposta

```json
{
  "data": [
    {
      "uuid": "uuid",
      "pipeline_uuid": "uuid",
      "nota": "Texto livre",
      "funil": 4,
      "funil_titulo": "Analise de Credito",
      "usuario_uuid": "uuid",
      "usuario_nome": "Administrador",
      "anexos": [
        {
          "uuid": "uuid",
          "tipo": "inline",
          "nome_original": "inline_0_pikachu.png",
          "referencia_inline": "arquivo-ref:inline-1-inline_0_pikachu.png",
          "download_url": "https://api.exemplo.com/api/comercial/pipelines/uuid/anotacoes/uuid/anexos/uuid/download",
          "created_at": "2026-03-18T12:00:00.000Z"
        },
        {
          "uuid": "uuid",
          "tipo": "anexo",
          "nome_original": "manual.pdf",
          "referencia_inline": null,
          "download_url": "https://api.exemplo.com/api/comercial/pipelines/uuid/anotacoes/uuid/anexos/uuid/download",
          "created_at": "2026-03-18T12:01:00.000Z"
        }
      ],
      "created_at": "2026-03-18T12:00:00.000Z",
      "updated_at": "2026-03-18T12:00:00.000Z"
    }
  ]
}
```

#### Regras de negocio

- ordenado por `created_at` descendente
- nao e paginado
- exige autenticacao

### POST `/api/comercial/pipelines/{uuid}/anotacoes`

Cria anotacao vinculada a pipeline.

#### Body `multipart/form-data`

- `nota` obrigatoria
- `inline[]` opcional para arquivos referenciados dentro da `nota`
- `anexos[]` opcional para arquivos soltos, sem vinculo direto ao HTML
- `arquivos[]` opcional como alias temporario de `anexos[]`

#### Regras de negocio

- exige autenticacao
- a anotacao grava snapshot do `funil` atual da pipeline
- a anotacao grava o `usuario_uuid` do usuario autenticado
- `nota` e persistida e devolvida exatamente como enviada pelo frontend, incluindo HTML rico
- o backend extrai as referencias `arquivo-ref:` da `nota` sem reescrever o HTML salvo
- arquivos enviados em `inline[]` precisam existir na `nota` por nome original dentro do token `arquivo-ref:...`
- toda referencia `arquivo-ref:` da `nota` precisa ter um arquivo correspondente em `inline[]`
- nomes duplicados em `inline[]` retornam `422`
- conflito de nome entre `inline[]` e `anexos[]` retorna `422`
- a resposta devolve uma lista unica em `anexos[]`, com `tipo`, `nome_original`, `referencia_inline`, `download_url` e `created_at`
- tambem cria logs de auditoria

### GET `/api/comercial/pipelines/{uuid}/anotacoes/{anotacao}`

Retorna o detalhe de uma anotacao especifica, incluindo anexos.

#### Regras de negocio

- a anotacao precisa pertencer a pipeline informada
- o campo `nota` volta exatamente como foi salvo, inclusive quando vier com HTML rico
- o front administra imagens inline e anexos soltos usando o metadata retornado em `anexos[]`
- retorna `404` se a combinacao pipeline/anotacao nao existir
- exige autenticacao

### GET `/api/comercial/pipelines/{uuid}/anotacoes/{anotacao}/anexos/{anexo}/download`

Faz download de um anexo da anotacao.

#### Resposta

- nao retorna JSON
- retorna stream do arquivo

#### Regras de negocio

- o anexo precisa pertencer a anotacao
- a anotacao precisa pertencer a pipeline
- o download usa o `disk` salvo no cadastro do anexo
- o nome do download prioriza `nome_original`
- exige autenticacao

## Resumo rapido para o front

### Tabelas de apoio

Use para montar selects:

- `GET /api/comercial/canais-origem`
- `GET /api/comercial/consultores-venda`
- `GET /api/comercial/planos-pagamento`
- `GET /api/comercial/produto-servicos`
- `GET /api/comercial/tipos-faturamento`

### Fluxo sugerido de pipeline

1. Criar pipeline em `POST /api/comercial/pipelines`
2. Listar pipeline em `GET /api/comercial/pipelines`
3. Avancar para funil `2` via `PATCH /api/comercial/pipelines/{uuid}/funil`
4. Adicionar produtos da proposta via `POST /api/comercial/pipelines/{uuid}/produtos`
5. Excluir item especifico da proposta via `DELETE /api/comercial/pipelines/{uuid}/produtos/{produto}`
6. No funil `3`, consultar e enviar documentos em lote via `GET/POST /api/comercial/pipelines/{uuid}/documentos`
7. Ainda no funil `2`, disparar o e-mail comercial via `POST /api/comercial/pipelines/{uuid}/enviar-email`
7. Avancar de forma sequencial ate `4`
8. Alimentar analise de credito no mesmo `PUT /api/comercial/pipelines/{uuid}`
8. Ler anotacoes, logs e transacoes nas rotas especificas

## Pendencias e pontos de atencao

- o plano original falava em `/tabela-de-apoio`, mas as URLs atuais nao usam esse segmento
- as listagens aninhadas de logs, anotacoes e transacoes ainda nao sao paginadas
