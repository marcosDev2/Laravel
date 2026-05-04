# PRD - Posto Protocolo: Salvar e Continuar Protocolo

## 1. Contexto

No modulo de posto, a rota `posto/protocolo/create` permite selecionar
lancamentos elegiveis e finalizar um protocolo. Antes desta feature, o usuario
so tinha a acao de finalizar. Isso obrigava o usuario a concluir o protocolo em
uma unica sessao, mesmo quando ainda precisava revisar documentos, interromper o
trabalho ou completar a selecao depois.

Esta feature adiciona a possibilidade de salvar um protocolo em aberto antes da
finalizacao e retomar esse protocolo pela listagem.

## 2. Objetivo

Permitir que o usuario do contexto posto:

- selecione lancamentos na tela de criacao de protocolo;
- salve o protocolo em aberto sem finalizar;
- visualize esse protocolo na listagem;
- use a acao `Continuar protocolo` para voltar para a tela de criacao;
- finalize o protocolo depois, mantendo o fluxo existente de finalizacao.

## 3. Personas

- Usuario de posto: responsavel por agrupar lancamentos/documentos em
  protocolos e enviar/finalizar o protocolo quando a selecao estiver pronta.

## 4. Rotas Envolvidas

- Listagem: `posto/protocolo`
- Criacao/continuacao: `posto/protocolo/create`

A continuacao de protocolo usa a mesma rota de criacao com query string:

```text
posto/protocolo/create?protocolo_uuid=<uuid-do-protocolo>
```

## 5. Requisitos Funcionais

### RF01 - Botao Salvar na criacao

Na rota `posto/protocolo/create`, deve existir um botao `Salvar` ao lado do
botao `Finalizar`.

O botao deve:

- ficar desabilitado quando nenhum lancamento estiver selecionado;
- ficar desabilitado enquanto houver submissao em andamento;
- mostrar loading proprio durante o salvamento;
- salvar os lancamentos selecionados como protocolo em aberto;
- exibir feedback de sucesso ao usuario;
- retornar para a listagem apos a confirmacao do feedback.

### RF02 - Criar protocolo em aberto

Quando o usuario clicar em `Salvar` sem haver `protocolo_uuid` em andamento, o
frontend deve enviar os UUIDs dos lancamentos selecionados para criacao de um
novo protocolo em aberto.

Contrato esperado:

```http
POST posto/protocolos
```

Payload:

```json
{
	"uuids": ["lancamento-uuid-1", "lancamento-uuid-2"]
}
```

O retorno pode conter `uuid` ou `protocolo_uuid`. O frontend deve guardar esse
identificador como protocolo atual quando ele estiver presente.

### RF03 - Atualizar protocolo em aberto

Quando o usuario estiver continuando um protocolo existente, a tela de criacao
deve receber `protocolo_uuid` pela query string e manter esse UUID como contexto
do protocolo atual.

Ao salvar novamente, o frontend deve atualizar o protocolo em aberto.

Contrato esperado:

```http
PUT posto/protocolos/:uuid
```

Payload:

```json
{
	"uuids": ["lancamento-uuid-1", "lancamento-uuid-2"]
}
```

### RF04 - Carregar tela de criacao em contexto de continuacao

Quando a rota `posto/protocolo/create` receber `protocolo_uuid`, a listagem de
lancamentos elegiveis deve ser carregada considerando esse protocolo em
andamento.

Contrato esperado:

```http
GET posto/protocolos/criar-itens?protocolo_uuid=<uuid-do-protocolo>
```

O objetivo e permitir que o backend retorne os lancamentos disponiveis e/ou ja
relacionados ao protocolo salvo.

### RF05 - Botao Continuar protocolo na listagem

Na listagem `posto/protocolo`, cada protocolo com status `Em aberto` deve exibir
a acao `Continuar protocolo`.

Ao clicar, o usuario deve ser direcionado para:

```text
posto/protocolo/create?protocolo_uuid=<uuid-do-protocolo>
```

Protocolos com status diferente de `Em aberto` nao devem exibir essa acao.

### RF06 - Finalizacao preservada

O comportamento existente de `Finalizar` deve ser preservado.

Quando houver protocolo em andamento, a finalizacao deve considerar o
`protocolo_uuid` atual, alem dos lancamentos selecionados.

Contrato esperado:

```http
POST posto/protocolos/finalizar
```

Payload sem protocolo em andamento:

```json
{
	"uuids": ["lancamento-uuid-1", "lancamento-uuid-2"]
}
```

Payload com protocolo em andamento:

```json
{
	"uuids": ["lancamento-uuid-1", "lancamento-uuid-2"],
	"protocolo_uuid": "protocolo-uuid"
}
```

## 6. Requisitos Nao Funcionais

- A feature deve seguir os padroes existentes do modulo `PostoProtocolo`.
- Componentes Vue devem permanecer leves, delegando fluxo para stores e
  services.
- Chamadas HTTP devem ficar centralizadas em
  `src/modules/PostoProtocolo/services/protocolo-posto.service.ts`.
- Regras de tela e estado devem ficar na store de criacao/listagem.
- A listagem deve continuar usando `BaseTable` e actions declaradas na store.
- O fluxo nao deve criar uma rota separada para continuar protocolo.

## 7. Estados e Mensagens

### Criacao

- Nenhum lancamento selecionado:
  - `Salvar` e `Finalizar` desabilitados.
- Salvando:
  - `Salvar` em loading.
  - `Finalizar` desabilitado.
- Finalizando:
  - `Finalizar` em loading.
  - `Salvar` desabilitado.

### Feedback

- Salvamento com sucesso:
  - `Protocolo salvo com sucesso.`
- Finalizacao com sucesso:
  - `Protocolo gerado com sucesso.`
- Erro ao salvar:
  - `Erro ao salvar protocolo.`
- Erro ao finalizar:
  - `Erro ao finalizar protocolo.`

## 8. Criterios de Aceite

- Dado que o usuario esta em `posto/protocolo/create` sem lancamentos
  selecionados, quando visualizar as acoes, entao `Salvar` e `Finalizar` devem
  estar desabilitados.
- Dado que o usuario selecionou lancamentos em `posto/protocolo/create`, quando
  clicar em `Salvar`, entao o frontend deve chamar o service de salvamento com
  os UUIDs selecionados.
- Dado que o backend retornou `uuid` ou `protocolo_uuid`, quando o salvamento
  terminar, entao a store deve guardar esse UUID como protocolo atual.
- Dado que existe um protocolo com status `Em aberto` na listagem, quando o
  usuario abrir as actions da linha, entao deve existir a acao
  `Continuar protocolo`.
- Dado que o usuario clicou em `Continuar protocolo`, quando a navegacao
  ocorrer, entao ele deve ir para `protocolo-posto.create` com
  `protocolo_uuid` na query string.
- Dado que o protocolo nao esta com status `Em aberto`, quando o usuario abrir
  as actions da linha, entao a acao `Continuar protocolo` nao deve aparecer.
- Dado que a tela de criacao recebeu `protocolo_uuid`, quando carregar os
  lancamentos, entao a chamada de `criar-itens` deve incluir esse UUID nos
  parametros.
- Dado que o usuario esta continuando um protocolo em aberto, quando clicar em
  `Salvar`, entao o frontend deve atualizar o protocolo existente via UUID.
- Dado que o usuario esta continuando um protocolo em aberto, quando clicar em
  `Finalizar`, entao o payload de finalizacao deve incluir o `protocolo_uuid`.

## 9. Fora de Escopo

- Criar uma nova rota de edicao para protocolo de posto.
- Alterar os status de protocolo alem da regra de exibicao para `Em aberto`.
- Implementar nova UI de detalhe ou edicao manual de metadados do protocolo.
- Alterar o fluxo de cancelamento de protocolo.
- Alterar permissoes ou regras de acesso do contexto posto.

## 10. Dependencias

- Backend deve aceitar criacao de protocolo em aberto em `POST posto/protocolos`.
- Backend deve aceitar atualizacao de protocolo em aberto em
  `PUT posto/protocolos/:uuid`.
- Backend deve aceitar `protocolo_uuid` nos parametros de
  `GET posto/protocolos/criar-itens`.
- Backend deve aceitar `protocolo_uuid` opcional em
  `POST posto/protocolos/finalizar`.

## 11. Arquivos Relacionados

- `src/modules/PostoProtocolo/pages/ProtocoloPostoCreatePage.vue`
- `src/modules/PostoProtocolo/pages/ProtocoloPostoListPage.vue`
- `src/modules/PostoProtocolo/stores/useProtocoloPostoCreateStore.ts`
- `src/modules/PostoProtocolo/stores/useProtocoloPostoListStore.ts`
- `src/modules/PostoProtocolo/services/protocolo-posto.service.ts`
- `src/modules/PostoProtocolo/types/protocoloPostoTypes.ts`
- `src/modules/PostoProtocolo/domain/protocoloPosto.mapper.ts`

## 12. Validacao Automatizada

Testes esperados para a feature:

- Store de criacao salva protocolo com lancamentos selecionados.
- Store de criacao memoriza o UUID retornado pelo backend.
- Store de criacao carrega itens com `protocolo_uuid` quando esta em contexto
  de continuacao.
- Store de listagem exibe `Continuar protocolo` apenas para status `Em aberto`.
- Service cria protocolo em aberto via `POST posto/protocolos`.
- Service atualiza protocolo em aberto via `PUT posto/protocolos/:uuid`.
