# PRD - Mapeamento de APIs do Modulo PostoProtocolo

## Objetivo

Documentar as requisicoes de API encontradas no modulo `PostoProtocolo` no
`apromsnet-front`, cobrindo:

- listagem de protocolos do posto
- tela de criacao/finalizacao de protocolo do posto
- reaproveitamento desse fluxo pela tela de pre-triagem sem identificacao

O foco aqui e registrar:

- qual endpoint o frontend chama
- de onde a chamada sai
- quais params/payloads sao enviados
- qual resposta minima o frontend espera para funcionar
- quais acoes existem na UI, mas ainda nao disparam integracao real

## Escopo auditado

- `src/modules/PostoProtocolo/services/protocolo-posto.service.ts`
- `src/modules/PostoProtocolo/stores/useProtocoloPostoListStore.ts`
- `src/modules/PostoProtocolo/stores/useProtocoloPostoCreateStore.ts`
- `src/modules/PostoProtocolo/pages/ProtocoloPostoListPage.vue`
- `src/modules/PostoProtocolo/pages/ProtocoloPostoCreatePage.vue`
- `src/modules/PostoProtocolo/filters/protocoloPostoCreateFiltersBundle.ts`
- `src/modules/PostoProtocolo/schemas/protocoloPostoCreateListSchema.ts`
- `src/modules/PostoProtocolo/routes.ts`

Validacao adicional:

- nao ha import de `api.ts` dentro de `src/modules/PostoProtocolo`
- nao ha chamadas `api.get/post/put/delete/patch`, `axios` ou `fetch` no modulo
- o modulo usa apenas dados mockados em memoria no service
- `src/modules/ProtocoloPreTriagem/pages/ProtocoloPreTriagemSemIdentificacaoCreatePage.vue`
  reutiliza `useProtocoloPostoCreateStore`, entao tambem depende desse contrato local

## Convencoes de contrato que o frontend aceita

### 1. Listagens paginadas

As duas listagens do modulo retornam um formato compativel com `useTableState`:

```ts
type PaginationMeta = {
	current_page: number
	from: number | null
	last_page: number
	per_page: number
	to: number | null
	total: number
}

type PaginatedResponse<T> = {
	data: T[]
	meta: PaginationMeta
}
```

### 2. Parametros de busca e paginacao

As stores do modulo esperam params no shape abaixo:

```ts
type BaseListParams = {
	page?: number
	per_page?: number
	search?: string
}
```

Na tela de criacao, entram filtros extras:

```ts
type ProtocoloPostoCreateParams = BaseListParams & {
	data_inicial?: string
	data_final?: string
	produto?: string
}
```

### 3. Status atual da integracao

Apesar do nome deste PRD, o modulo hoje nao faz requisicao HTTP real.

Na pratica:

- nao existe `base endpoint`
- nao existe payload enviado para backend
- nao existe resposta HTTP 2xx esperada
- o "contrato" atual e apenas o retorno de funcoes locais do service

## Resumo executivo

- O modulo `PostoProtocolo` esta 100% em mock local.
- Existem somente duas chamadas ativas no frontend: `getAll` e `getCreateItems`.
- Nenhuma delas usa `api.ts`, `axios` ou `fetch`.
- A tela `ProtocoloPreTriagemSemIdentificacaoCreatePage.vue` reaproveita o mesmo
  store do posto, entao esse fluxo tambem nao conversa com API real.
- As acoes de `Visualizar`, `Etiqueta`, `Cancelar` e `Finalizar` apenas exibem
  alertas de "ainda nao implementado".
- Para a integracao backend, o contrato publico do posto deve usar
  `/api/posto/protocolos/*`. Rotas ou permissoes de `lotes` ficam restritas ao
  dominio interno `/api/protocolo/*`.

## 1. Infra atual do modulo

Base endpoint: inexistente.

Client HTTP utilizado: nenhum.

Fonte de dados atual:

- `protocoloPostoMock`
- `protocoloPostoCreateMock`

Service unico do modulo:

- `src/modules/PostoProtocolo/services/protocolo-posto.service.ts`

## 2. Chamadas ativas no frontend

### "GET" local `protocoloPostoService.getAll(params)`

- Consumido por:
  - `useProtocoloPostoListStore`
  - `ProtocoloPostoListPage.vue`
- Params:
  - `page?: number`
  - `per_page?: number`
  - `search?: string`
- Fonte dos dados:
  - array local `protocoloPostoMock`
- Regras aplicadas pelo service:
  - `search` faz match local em `codigo` e `status`
  - paginacao e feita por `slice`
- Resposta esperada:
  - `data: ProtocoloPostoServiceItem[]`
  - `meta: PaginationMeta`
- Campos obrigatorios por item:
  - `uuid: string`
  - `codigo: string`
  - `data_emissao: string`
  - `quantidade_documentos: number`
  - `status: "Em aberto" | "Enviado" | "Chegou na APROMS" | "Finalizado"`

### "GET" local `protocoloPostoService.getCreateItems(params)`

- Consumido por:
  - `useProtocoloPostoCreateStore`
  - `ProtocoloPostoCreatePage.vue`
  - `ProtocoloPreTriagemSemIdentificacaoCreatePage.vue`
- Params:
  - `page?: number`
  - `per_page?: number`
  - `search?: string`
  - `data_inicial?: string`
  - `data_final?: string`
  - `produto?: string`
- Fonte dos dados:
  - array local `protocoloPostoCreateMock`
- Regras aplicadas pelo service:
  - `data_inicial` remove itens com `item.data < data_inicial`
  - `data_final` remove itens com `item.data > data_final`
  - `produto` exige igualdade exata com `item.produto_nome`
  - `search` faz match local em `produto_nome`, `numero_doc` e `tipo_documento_descricao`
  - paginacao e feita por `slice`
- Resposta esperada:
  - `data: ProtocoloPostoCreateItem[]`
  - `meta: PaginationMeta`
- Campos obrigatorios por item:
  - `uuid: string`
  - `produto_nome: string`
  - `numero_doc: string`
  - `tipo_documento_descricao: string`
  - `data: string`
  - `lancamento_status: "L" | "A" | "R" | "F" | "C"`
  - `valor: number`

## 3. Acoes de tela que existem, mas nao fazem requisicao

### ProtocoloPostoListPage

As acoes abaixo existem na tabela, mas hoje nao chamam backend:

- `Visualizar`
- `Etiqueta`
- `Cancelar`

Comportamento atual:

- cada acao apenas executa `alerts.showAlert(...)`
- nenhuma delas monta params, payload ou endpoint

### ProtocoloPostoCreatePage

O botao `Finalizar` chama `store.finalizarSelecionados()`.

Comportamento atual:

- sem itens selecionados: alerta de erro local
- com itens selecionados: alerta de warning informando que a finalizacao ainda nao foi implementada
- nenhuma requisicao HTTP e disparada

### ProtocoloPreTriagemSemIdentificacaoCreatePage

Essa tela usa `useProtocoloPostoCreateStore`, mas o submit tambem nao integra:

- valida apenas `remetente`
- reaproveita a mesma tabela local de documentos
- ao finalizar, mostra alerta de warning
- nenhuma requisicao HTTP e disparada

## 4. Contrato local atual do mock

### `getAll(params)`

- Params:
  - `page?: number`
  - `per_page?: number`
  - `search?: string`
- Retorno:
  - `data: Array<{ uuid: string; codigo: string; data_emissao: string; quantidade_documentos: number; status: "Em aberto" | "Enviado" | "Chegou na APROMS" | "Finalizado" }>`
  - `meta: PaginationMeta`

### `getCreateItems(params)`

- Params:
  - `page?: number`
  - `per_page?: number`
  - `search?: string`
  - `data_inicial?: string`
  - `data_final?: string`
  - `produto?: string`
- Retorno:
  - `data: Array<{ uuid: string; produto_nome: string; numero_doc: string; tipo_documento_descricao: string; data: string; lancamento_status: "L" | "A" | "R" | "F" | "C"; valor: number }>`
  - `meta: PaginationMeta`

## 5. Requisicoes HTTP reais no modulo

Nenhuma.

Isso vale para:

- listagem de protocolos
- listagem de documentos para montar protocolo
- finalizacao do protocolo
- visualizar protocolo
- emitir etiqueta
- cancelar protocolo

## 6. Gaps e riscos encontrados

### 1. O modulo ainda nao tem integracao HTTP real

Impacto:

- qualquer validacao de contrato com backend ainda e teorica
- o comportamento atual depende integralmente de mocks em memoria

### 2. A tela de pre-triagem sem identificacao depende do mock do posto

Arquivo:

- `src/modules/ProtocoloPreTriagem/pages/ProtocoloPreTriagemSemIdentificacaoCreatePage.vue`

Impacto:

- o fluxo de pre-triagem sem identificacao nao conversa com uma API propria
- mudancas no mock do posto afetam essa tela indiretamente

### 3. As acoes principais do fluxo ainda sao placeholders

Acoes afetadas:

- `Finalizar`
- `Visualizar`
- `Etiqueta`
- `Cancelar`

Impacto:

- a UI existe, mas o fluxo operacional ainda nao esta implementado
- ainda nao ha contrato minimo para payload/resposta dessas acoes

### 4. Os filtros do create ainda operam apenas sobre dataset local reduzido

Impacto:

- `produto`, `data_inicial`, `data_final` e `search` hoje filtram apenas o mock
- esse comportamento pode divergir do backend real quando a integracao existir

## 7. Sugestao de evolucao do contrato

Se a intencao for transformar `PostoProtocolo` em integracao real, o frontend
ja deixa claro que os contratos minimos necessarios sao:

1. listagem paginada de protocolos em `{ data, meta }`
2. listagem paginada de documentos disponiveis para compor protocolo em `{ data, meta }`
3. endpoint de finalizacao/criacao de protocolo com payload baseado nos documentos selecionados
4. endpoints especificos para `visualizar`, `etiqueta` e `cancelar`, caso essas acoes sejam ativadas
5. retirada da dependencia de `useProtocoloPostoCreateStore` no fluxo de pre-triagem sem identificacao

Como ponto de partida, o backend pode manter os mesmos shapes ja usados pelo
mock local para evitar retrabalho nas stores e tabelas atuais.
