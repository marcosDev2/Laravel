# PRD Frontend - Posto Protocolo: Salvar e Continuar

## 1. Contexto

O backend do modulo de posto agora suporta salvar protocolos em aberto e continuar
o preenchimento depois. O frontend deve substituir o comportamento mock/local do
modulo `PostoProtocolo` por chamadas HTTP reais para permitir:

- salvar a selecao atual de lancamentos sem finalizar;
- listar protocolos em aberto;
- continuar um protocolo salvo pela tela de criacao;
- finalizar um protocolo novo ou um protocolo em aberto existente.

## 2. Objetivo

Implementar no frontend o fluxo de `Salvar` e `Continuar protocolo` usando os
contratos reais da API de posto.

## 3. Rotas Frontend Envolvidas

- Listagem: `posto/protocolo`
- Criacao: `posto/protocolo/create`
- Continuacao: `posto/protocolo/create?protocolo_uuid=<uuid-do-protocolo>`

Nao deve ser criada uma rota separada para edicao/continuacao.

## 4. Contratos HTTP Disponiveis

Todas as rotas abaixo usam o prefixo base da API ja configurado no projeto.

### 4.1 Listar Protocolos

```http
GET /api/posto/protocolos
```

Params suportados:

```ts
{
  page?: number
  per_page?: number
  search?: string
}
```

Resposta paginada:

```json
{
  "data": [
    {
      "uuid": "protocolo-uuid",
      "codigo": "PROTO-000001",
      "data_emissao": "2026-04-23 12:00:00",
      "quantidade_documentos": 2,
      "status": "Em aberto",
      "remetente": "AUTO POSTO TESTE",
      "transportadora": "TRANSPORTADORA TESTE",
      "observacoes": "Observacao opcional"
    }
  ],
  "meta": {}
}
```

Status possiveis para a tela:

- `Em aberto`
- `Enviado`
- `Chegou na APROMS`
- `Finalizado`

### 4.2 Carregar Itens Para Criacao/Continuacao

```http
GET /api/posto/protocolos/criar-itens
```

Params suportados:

```ts
{
  page?: number
  per_page?: number
  search?: string
  data_inicial?: string
  data_final?: string
  produto?: string
  empresa_uuid?: string
  transportadora_uuid?: string
  tipo_documento_uuid?: string
  numero_doc?: string
  status?: string | string[]
  protocolo_uuid?: string
}
```

Quando `protocolo_uuid` estiver presente na query string da pagina, o frontend
deve repassar esse valor para o endpoint.

Resposta paginada:

```json
{
  "data": [
    {
      "uuid": "lancamento-item-uuid",
      "produto_nome": "FRETE DIGITAL",
      "numero_doc": "12345",
      "tipo_documento_descricao": "SALDO",
      "data": "2026-04-23 12:00:00",
      "lancamento_status": "A",
      "valor": 123.45,
      "selecionado": true
    }
  ],
  "meta": {}
}
```

Campo novo:

- `selecionado`: indica que o lancamento ja pertence ao protocolo em aberto.

O frontend deve usar esse campo para iniciar a selecao da tabela quando estiver
continuando um protocolo.

### 4.3 Criar Protocolo Em Aberto

```http
POST /api/posto/protocolos
```

Payload minimo:

```json
{
  "uuids": ["lancamento-item-uuid-1", "lancamento-item-uuid-2"]
}
```

Payload completo suportado:

```json
{
  "uuids": ["lancamento-item-uuid-1", "lancamento-item-uuid-2"],
  "transportadora_uuid": "transportadora-pessoa-uuid",
  "remetente": "AUTO POSTO TESTE",
  "observacoes": "Texto opcional"
}
```

Resposta:

```json
{
  "data": {
    "uuid": "protocolo-uuid",
    "status": "Em aberto",
    "quantidade_documentos": 2,
    "dados_envio": {
      "posto": {
        "uuids": ["lancamento-item-uuid-1", "lancamento-item-uuid-2"]
      }
    },
    "protocolo_lancamentos": []
  }
}
```

O frontend deve guardar `data.uuid` como `protocolo_uuid` atual quando presente.

### 4.4 Atualizar Protocolo Em Aberto

```http
PUT /api/posto/protocolos/:uuid
```

Payload:

```json
{
  "uuids": ["lancamento-item-uuid-1", "lancamento-item-uuid-2"]
}
```

Regras:

- usar este endpoint quando a tela possuir `protocolo_uuid` atual;
- o backend substitui a selecao anterior pelos UUIDs enviados;
- somente protocolos em aberto podem ser atualizados;
- em caso de protocolo nao aberto, a API pode retornar conflito HTTP `409`.

### 4.5 Finalizar Protocolo

```http
POST /api/posto/protocolos/finalizar
```

Payload sem protocolo em andamento:

```json
{
  "uuids": ["lancamento-item-uuid-1", "lancamento-item-uuid-2"]
}
```

Payload com protocolo em andamento:

```json
{
  "protocolo_uuid": "protocolo-uuid",
  "uuids": ["lancamento-item-uuid-1", "lancamento-item-uuid-2"]
}
```

Resposta esperada:

```json
{
  "data": {
    "uuid": "protocolo-uuid",
    "status": "Enviado",
    "quantidade_documentos": 2
  }
}
```

## 5. Arquivos Frontend Esperados

Arquivos citados no modulo frontend:

- `src/modules/PostoProtocolo/pages/ProtocoloPostoCreatePage.vue`
- `src/modules/PostoProtocolo/pages/ProtocoloPostoListPage.vue`
- `src/modules/PostoProtocolo/stores/useProtocoloPostoCreateStore.ts`
- `src/modules/PostoProtocolo/stores/useProtocoloPostoListStore.ts`
- `src/modules/PostoProtocolo/services/protocolo-posto.service.ts`
- `src/modules/PostoProtocolo/types/protocoloPostoTypes.ts`
- `src/modules/PostoProtocolo/domain/protocoloPosto.mapper.ts`
- `src/modules/PostoProtocolo/routes.ts`

## 6. Requisitos Funcionais Frontend

### RF01 - Service HTTP Real

O arquivo `protocolo-posto.service.ts` deve centralizar as chamadas:

```ts
getAll(params)
getCreateItems(params)
saveOpen(payload)
updateOpen(uuid, payload)
finalize(payload)
```

As chamadas devem usar as rotas `/api/posto/protocolos/*` e nao devem manter mock
local como fonte principal de dados.

### RF02 - Estado De Criacao

A store `useProtocoloPostoCreateStore` deve manter:

```ts
{
  protocoloUuidAtual: string | null
  selectedUuids: string[]
  isLoading: boolean
  isSaving: boolean
  isFinalizing: boolean
}
```

Ao montar a pagina de criacao:

- ler `protocolo_uuid` da query string;
- armazenar em `protocoloUuidAtual`;
- chamar `getCreateItems` incluindo `protocolo_uuid` quando existir;
- inicializar a selecao com os itens que vierem com `selecionado: true`.

### RF03 - Botao Salvar

Na pagina `ProtocoloPostoCreatePage.vue`, adicionar o botao `Salvar` ao lado de
`Finalizar`.

Regras:

- desabilitar quando `selectedUuids.length === 0`;
- desabilitar durante `isSaving` ou `isFinalizing`;
- mostrar loading proprio usando `isSaving`;
- se `protocoloUuidAtual` for `null`, chamar `saveOpen`;
- se `protocoloUuidAtual` existir, chamar `updateOpen`;
- apos sucesso, exibir `Protocolo salvo com sucesso.`;
- apos confirmacao/fechamento do feedback, navegar para `posto/protocolo`.

### RF04 - Botao Finalizar

O comportamento atual de finalizar deve ser preservado e integrado ao backend.

Regras:

- desabilitar quando `selectedUuids.length === 0`;
- desabilitar durante `isSaving` ou `isFinalizing`;
- mostrar loading proprio usando `isFinalizing`;
- chamar `finalize` com `uuids`;
- incluir `protocolo_uuid` quando `protocoloUuidAtual` existir;
- apos sucesso, exibir `Protocolo gerado com sucesso.`;
- apos confirmacao/fechamento do feedback, navegar para `posto/protocolo`.

### RF05 - Continuar Protocolo Na Listagem

Na store/listagem, adicionar a action `Continuar protocolo` somente para linhas
com:

```ts
item.status === 'Em aberto'
```

Ao clicar, navegar para:

```text
posto/protocolo/create?protocolo_uuid=<uuid-do-protocolo>
```

Protocolos com qualquer outro status nao devem exibir essa action.

## 7. Mensagens

Mensagens esperadas:

- Sucesso ao salvar: `Protocolo salvo com sucesso.`
- Erro ao salvar: `Erro ao salvar protocolo.`
- Sucesso ao finalizar: `Protocolo gerado com sucesso.`
- Erro ao finalizar: `Erro ao finalizar protocolo.`

## 8. Estados De UI

### Nenhum Lancamento Selecionado

- `Salvar`: desabilitado
- `Finalizar`: desabilitado

### Salvando

- `Salvar`: loading
- `Finalizar`: desabilitado

### Finalizando

- `Finalizar`: loading
- `Salvar`: desabilitado

## 9. Criterios De Aceite

- Ao abrir `posto/protocolo/create` sem `protocolo_uuid`, a tela carrega itens via
  `GET /api/posto/protocolos/criar-itens`.
- Ao abrir `posto/protocolo/create?protocolo_uuid=<uuid>`, a tela carrega itens
  via `GET /api/posto/protocolos/criar-itens?protocolo_uuid=<uuid>`.
- Itens retornados com `selecionado: true` aparecem selecionados na tabela.
- Com nenhum item selecionado, `Salvar` e `Finalizar` ficam desabilitados.
- Ao clicar em `Salvar` sem protocolo atual, o frontend chama
  `POST /api/posto/protocolos`.
- Ao clicar em `Salvar` com protocolo atual, o frontend chama
  `PUT /api/posto/protocolos/:uuid`.
- Ao salvar com sucesso, o frontend guarda `data.uuid` como protocolo atual.
- Ao finalizar com protocolo atual, o payload inclui `protocolo_uuid`.
- Na listagem, apenas protocolos com status `Em aberto` exibem
  `Continuar protocolo`.
- A action `Continuar protocolo` navega para a tela de criacao com
  `protocolo_uuid` na query string.

## 10. Testes Frontend Esperados

### Service

- `saveOpen` chama `POST /api/posto/protocolos` com `{ uuids }`.
- `updateOpen` chama `PUT /api/posto/protocolos/:uuid` com `{ uuids }`.
- `getCreateItems` envia `protocolo_uuid` quando informado.
- `finalize` envia `protocolo_uuid` quando informado.

### Store De Criacao

- inicializa `protocoloUuidAtual` a partir da query string;
- inicializa selecao com itens `selecionado: true`;
- chama `saveOpen` quando nao ha protocolo atual;
- chama `updateOpen` quando ha protocolo atual;
- memoriza `data.uuid` apos salvar;
- inclui `protocolo_uuid` ao finalizar em contexto de continuacao;
- controla `isSaving` e `isFinalizing` separadamente.

### Store/Listagem

- exibe `Continuar protocolo` somente para status `Em aberto`;
- navega para `protocolo-posto.create` com `query.protocolo_uuid`.

## 11. Fora De Escopo

- Criar rota frontend separada de edicao.
- Alterar permissoes do modulo.
- Alterar cancelamento, etiqueta ou visualizacao de protocolo.
- Criar fluxo novo para protocolo sem identificacao.
- Alterar nomes de status exibidos na listagem.

## 12. Observacoes De Integracao

- O identificador dos itens selecionados deve ser o `uuid` retornado em
  `criar-itens`, que representa o UUID do item de lancamento.
- A API retorna `status` ja formatado para exibicao na tela.
- A API substitui os itens vinculados ao atualizar/salvar/finalizar um protocolo
  existente; portanto o frontend deve sempre enviar a selecao completa atual.
- Em erro HTTP `409` ao atualizar/finalizar, exibir mensagem de erro padrao de
  salvamento/finalizacao e recarregar a listagem se fizer sentido para o fluxo.

## 13. Backend Ja Disponivel

Os contratos acima foram implementados e validados no backend com:

```bash
./vendor/bin/sail test tests/Feature/Posto/ProtocoloControllerTest.php
```

Resultado da validacao backend:

- 5 testes passaram;
- 52 assertions;
- cobertura de criacao em aberto, atualizacao em aberto, carregamento com
  `protocolo_uuid` e finalizacao reutilizando protocolo existente.
