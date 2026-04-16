# Comercial: SLA por funil para o frontend

Esta documentacao descreve o que o frontend precisa implementar para consumir e exibir o SLA por funil no modulo Comercial.

## Objetivo

Permitir que o frontend:

- configure o SLA em dias para cada funil
- edite o SLA ja criado sem permitir exclusao
- exiba o SLA atual no kanban da pipeline
- exiba o SLA atual e o historico por funil no detalhe da pipeline

## Escopo entregue pelo backend

O backend passou a expor:

- rotas de configuracao de SLA por funil
- campos de SLA em `GET /api/comercial/pipelines`
- bloco detalhado de SLA em `GET /api/comercial/pipelines/{uuid}`

## Regras que o frontend precisa respeitar

- cada funil aceita apenas um SLA
- `dias` e obrigatorio e deve ser inteiro maior que zero
- nao existe SLA por hora ou minuto
- nao existe rota de exclusao
- apos criar um SLA, o frontend deve editar apenas `dias`
- o SLA e informativo e nao bloqueia acoes do pipeline

## Mapa de funis

- `1` = `Prospeccao`
- `2` = `Proposta`
- `3` = `Documentacao`
- `4` = `Analise de Credito`
- `5` = `Contrato`
- `6` = `Ativacao`
- `7` = `Treinamento`
- `8` = `Pos Venda`

## Rotas de configuracao

Todas as rotas abaixo exigem autenticacao e usam o prefixo:

`/api/comercial/tabela-de-apoio`

### GET `/api/comercial/tabela-de-apoio/sla-funis`

Lista sempre os 8 funis, mesmo quando ainda nao existe configuracao para todos.

#### Resposta

```json
{
  "data": [
    {
      "uuid": "uuid-do-sla-ou-null",
      "funil": 1,
      "funil_titulo": "Prospeccao",
      "dias": 3,
      "configurado": true,
      "created_at": "2026-04-16T12:00:00Z",
      "updated_at": "2026-04-16T12:00:00Z"
    },
    {
      "uuid": null,
      "funil": 2,
      "funil_titulo": "Proposta",
      "dias": null,
      "configurado": false,
      "created_at": null,
      "updated_at": null
    }
  ]
}
```

#### O que o front deve fazer

- usar esta rota para montar a tela de configuracao
- se `configurado = false`, exibir acao de criar
- se `configurado = true`, exibir acao de editar
- nao depender de paginacao nesta rota

### POST `/api/comercial/tabela-de-apoio/sla-funis`

Cria o SLA de um funil.

#### Body JSON

```json
{
  "funil": 2,
  "dias": 5
}
```

#### Regras

- usar apenas quando o funil ainda nao tiver SLA
- `funil` deve estar entre `1` e `8`
- `dias` deve ser inteiro maior que zero

#### Resposta de sucesso

```json
{
  "data": {
    "uuid": "uuid-do-sla",
    "funil": 2,
    "funil_titulo": "Proposta",
    "dias": 5,
    "configurado": true,
    "created_at": "2026-04-16T12:00:00Z",
    "updated_at": "2026-04-16T12:00:00Z"
  }
}
```

#### Erros esperados

- `422` se ja existir SLA para o mesmo funil
- `422` se `dias` nao for inteiro
- `422` se `dias <= 0`
- `422` se `funil` estiver fora do intervalo `1..8`

### PUT/PATCH `/api/comercial/tabela-de-apoio/sla-funis/{uuid}`

Atualiza apenas os dias do SLA existente.

#### Body JSON

```json
{
  "dias": 7
}
```

#### Regras

- o frontend nao deve reenviar `funil`
- o frontend nao deve tentar trocar o funil de um SLA existente
- a edicao deve alterar somente `dias`

#### Resposta de sucesso

```json
{
  "data": {
    "uuid": "uuid-do-sla",
    "funil": 2,
    "funil_titulo": "Proposta",
    "dias": 7,
    "configurado": true,
    "created_at": "2026-04-16T12:00:00Z",
    "updated_at": "2026-04-16T12:30:00Z"
  }
}
```

### Exclusao

Nao existe rota `DELETE` para SLA.

O frontend nao deve renderizar botao de exclusao nem acao equivalente.

## Integracao com o kanban

### GET `/api/comercial/pipelines`

Cada card passou a devolver estes campos relacionados ao SLA:

```json
{
  "uuid": "uuid",
  "nome": "AUTO POSTO TIO SAM LTDA",
  "descricao": "CIOT | Taxa: 5.25% | Fat: 2 | Plan. Pag.: conforme agenda do tipo de faturamento",
  "previsao_termino": "2026-04-19",
  "sla_dias": 4,
  "status_sla": "NO_PRAZO",
  "funil": 2,
  "pronto": false
}
```

### Significado dos campos

- `previsao_termino`
  - data prevista para concluir o funil atual
  - pode vir `null` quando o funil ainda nao tiver SLA configurado
- `sla_dias`
  - quantidade de dias configurada para o funil atual
  - pode vir `null` quando o funil ainda nao tiver SLA configurado
- `status_sla`
  - status do SLA do funil atual
  - pode vir `null` quando o funil ainda nao tiver SLA configurado

### Status possiveis no kanban

- `NO_PRAZO`
- `ATRASADO`
- `null`

### O que o front deve fazer

- exibir `previsao_termino` somente quando nao for `null`
- exibir indicativo visual de atraso quando `status_sla = ATRASADO`
- tratar `null` como ausencia de configuracao, nao como erro

## Integracao com o detalhe da pipeline

### GET `/api/comercial/pipelines/{uuid}`

O detalhe passou a devolver um bloco `sla`.

#### Exemplo

```json
{
  "data": {
    "uuid": "uuid",
    "funil": 3,
    "funil_titulo": "Documentacao",
    "sla": {
      "funil": 3,
      "funil_titulo": "Documentacao",
      "dias": 4,
      "data_inicio": "2026-04-15",
      "previsao_termino": "2026-04-19",
      "status": "NO_PRAZO",
      "historico_funis": [
        {
          "funil": 1,
          "funil_titulo": "Prospeccao",
          "dias": 2,
          "data_inicio": "2026-04-10",
          "data_fim": "2026-04-12",
          "previsao_termino": "2026-04-12",
          "status": "CONCLUIDO_NO_PRAZO"
        },
        {
          "funil": 2,
          "funil_titulo": "Proposta",
          "dias": 3,
          "data_inicio": "2026-04-12",
          "data_fim": "2026-04-15",
          "previsao_termino": "2026-04-15",
          "status": "CONCLUIDO_NO_PRAZO"
        },
        {
          "funil": 3,
          "funil_titulo": "Documentacao",
          "dias": 4,
          "data_inicio": "2026-04-15",
          "data_fim": null,
          "previsao_termino": "2026-04-19",
          "status": "NO_PRAZO"
        }
      ]
    }
  }
}
```

### Significado do bloco atual

- `funil`
  - funil atual da pipeline
- `funil_titulo`
  - titulo do funil atual
- `dias`
  - SLA configurado para o funil atual
- `data_inicio`
  - data de entrada no funil atual
- `previsao_termino`
  - data prevista de conclusao do funil atual
- `status`
  - status do SLA do funil atual

### Significado de `historico_funis`

- lista unica por funil
- cada `funil` aparece no maximo uma vez
- se a pipeline entrou no mesmo funil mais de uma vez, o backend preserva somente a passagem mais recente daquele funil
- `data_fim` so existe dentro do historico
- quando `data_fim = null`, significa que este e o funil atual

### Status possiveis no detalhe

- `NO_PRAZO`
- `ATRASADO`
- `CONCLUIDO_NO_PRAZO`
- `CONCLUIDO_ATRASADO`
- `null`

### O que o front deve fazer

- exibir um resumo do SLA atual usando `data.sla`
- exibir timeline ou tabela usando `data.sla.historico_funis`
- nao assumir repeticao de funil no historico
- tratar `dias`, `previsao_termino` e `status` como opcionais quando nao houver configuracao

## Checklist objetivo para implementacao do frontend

### Tela de configuracao

- consumir `GET /api/comercial/tabela-de-apoio/sla-funis`
- renderizar os 8 funis
- decidir entre `POST` e `PUT/PATCH` com base em `configurado`
- validar `dias` como inteiro positivo
- nao mostrar delete
- nao permitir alterar `funil` de um SLA ja criado

### Kanban

- ler `sla_dias`
- ler `previsao_termino`
- ler `status_sla`
- exibir fallback visual quando o SLA nao estiver configurado

### Detalhe da pipeline

- ler `data.sla`
- exibir status atual
- exibir `historico_funis`
- considerar que cada funil do historico e unico
- tratar `data_fim = null` como funil atual

## Arquivos de referencia no backend

- `routes/api/api_comercial.php`
- `app/Http/Controllers/Comercial/TabelaDeApoio/PipelineSlaFunilController.php`
- `app/Actions/Comercial/Pipeline/Concerns/FormatsPipeline.php`

## Observacao importante

Mesmo com a regra de negocio pedindo SLA obrigatorio por funil, o frontend deve tratar `null` defensivamente nos retornos do pipeline enquanto houver ambiente com configuracao incompleta ou base legada sem todos os funis preenchidos.
