# PRD: Frontend do Fluxo `Posto > Protocolo`

## Entradas consideradas

- Rotas publicadas em `routes/api/api_posto.php`
- Controller e service do fluxo posto:
  - `app/Http/Controllers/Posto/ProtocoloController.php`
  - `app/Services/Posto/ProtocoloService.php`
- Contexto ativo via Sanctum:
  - `GET /api/auth/contextos-disponiveis`
  - `POST /api/auth/contexto-ativo`
- Fonte de itens do posto:
  - `GET /api/posto/consulta-lancamento`
  - `GET /api/posto/consulta-lancamento/resumo`
  - `GET /api/posto/consulta-lancamento/{uuid}`
  - `GET /api/posto/consulta-lancamento/{uuid}/logs`

## Resumo executivo

O frontend deve tratar essa funcionalidade como cadastro e acompanhamento de **protocolos do posto**. Lote permanece detalhe interno do domínio `protocolo` e não deve aparecer como contrato público do posto.

O fluxo permite:

- consultar lancamentos elegiveis
- montar um protocolo a partir de um ou mais lancamentos
- cadastrar protocolo com ou sem identificacao do remetente
- listar e abrir detalhes dos protocolos criados no contexto atual do posto

## Objetivo

Permitir que o usuario do posto envie protocolos com documentos/lancamentos selecionados e acompanhe os protocolos ja criados, usando o contexto operacional correto.

## Nao objetivos

- nao expor CRUD de lote no contrato do posto
- nao recalcular barcode, sequencia ou status no frontend
- nao usar as rotas canonicas de `/api/protocolo/*` como contrato principal desta tela
- nao implementar expedicao, triagem ou recepcao nesta fase

## Principios do contrato

- `uuid` e o identificador tecnico principal
- `codigo` e o identificador visual do protocolo
- `barcode` vem pronto do backend
- o frontend deve respeitar o contexto `posto`
- o frontend nao deve consumir rotas ou permissoes de lote para o fluxo do posto

## Rotas principais

### Contrato preferencial

- `GET /api/posto/protocolos`
- `GET /api/posto/protocolos/resumo`
- `GET /api/posto/protocolos/criar-itens`
- `POST /api/posto/protocolos`
- `POST /api/posto/protocolos/finalizar`
- `POST /api/posto/protocolos/sem-identificacao`
- `PUT /api/posto/protocolos/{uuid}`
- `PATCH /api/posto/protocolos/{uuid}/cancelar`
- `GET /api/posto/protocolos/{uuid}`

### Rotas internas fora do contrato do posto

- `/api/protocolo/lotes/*` pertence ao fluxo interno do modulo `protocolo`
- o posto nao deve chamar `/api/posto/lotes/*`
- o frontend do posto deve usar somente `/api/posto/protocolos/*`

## Telas

### 1. Selecao de contexto

Finalidade:

- garantir que o usuario esteja operando como posto

Comportamento:

- exibir os contextos retornados por `/api/auth/contextos-disponiveis`
- permitir ativacao por `/api/auth/contexto-ativo`
- bloquear o modulo se o contexto ativo nao for `posto`

### 2. Lancamentos do posto

Finalidade:

- mostrar os lancamentos que podem compor protocolo

Endpoints:

- `GET /api/posto/consulta-lancamento`
- `GET /api/posto/consulta-lancamento/resumo`
- `GET /api/posto/consulta-lancamento/{uuid}`
- `GET /api/posto/consulta-lancamento/{uuid}/logs`

Filtros:

- `page`
- `per_page`
- `search`
- `data_inicial`
- `data_final`
- `produto`
- `empresa_uuid`
- `transportadora_uuid`
- `tipo_documento_uuid`
- `numero_doc`
- `status`

Campos principais:

- `uuid`
- `produto_nome`
- `numero_doc`
- `tipo_documento_descricao`
- `data`
- `lancamento_status`
- `valor`

### 3. Itens para gerar protocolo

Finalidade:

- mostrar os lancamentos elegiveis para montar o protocolo

Endpoint:

- `GET /api/posto/protocolos/criar-itens`

Comportamento:

- usar esta listagem como base de selecao para cadastro do protocolo
- a listagem oculta lancamentos que ja estejam em vinculo ativo de outro protocolo
- ao editar um protocolo, enviar `protocolo_uuid` para manter seus itens ativos visiveis e marcados como `selecionado`
- manter a selecao local enquanto o usuario navega
- recarregar a listagem apos sucesso

### 4. Cadastro de protocolo

Finalidade:

- agrupar lancamentos selecionados em um protocolo do posto

Endpoint:

- `POST /api/posto/protocolos`
- `POST /api/posto/protocolos/finalizar`

Payload:

- `uuids` obrigatorio
- `transportadora_uuid` opcional
- `remetente` opcional
- `observacoes` opcional

Regras de tela:

- exigir ao menos um item selecionado
- desabilitar a acao sem selecao
- tratar erro `409` quando um lancamento ja estiver em outro protocolo ativo
- ao concluir, salvar o `protocolo_uuid` retornado como identificador do protocolo no frontend
- atualizar listagens apos sucesso

### 5. Protocolo sem identificacao

Finalidade:

- cadastrar um protocolo sem identificacao do remetente

Endpoint:

- `POST /api/posto/protocolos/sem-identificacao`

Payload:

- `uuids` obrigatorio
- `remetente` obrigatorio
- `transportadora_uuid` opcional
- `observacoes` opcional

Regras de tela:

- exigir `remetente`
- manter a mesma selecao de itens do fluxo identificado

### 6. Protocolos do posto

Finalidade:

- listar os protocolos criados no contexto atual do posto

Endpoints:

- `GET /api/posto/protocolos`
- `GET /api/posto/protocolos/resumo`
- `GET /api/posto/protocolos/{uuid}`
- `PATCH /api/posto/protocolos/{uuid}/cancelar`

Campos de listagem:

- `uuid`
- `codigo`
- `data_emissao`
- `quantidade_documentos`
- `status`
- `remetente`
- `transportadora`
- `observacoes`

### 7. Cancelamento de protocolo

Finalidade:

- cancelar protocolo do posto antes de ele avancar para estados recebidos pela APROMS

Endpoint:

- `PATCH /api/posto/protocolos/{uuid}/cancelar`

Payload:

- `observacoes` opcional

Regras:

- permitido somente para protocolos `ABERTO`, `PRE_TRIAGEM` ou `TRIAGEM`
- bloqueado para protocolos recebidos, expedidos, finalizados ou ja cancelados
- protocolo cancelado libera seus lancamentos para aparecerem novamente em `criar-itens`
- a resposta retorna `status` como `Cancelado`

Campos do detalhe:

- `uuid`
- `codigo`
- `barcode`
- `data_emissao`
- `quantidade_documentos`
- `status`
- `dados_envio`
- `protocolo_lancamentos`
- `observacoes`

## Estados de UI

- vazio: mostrar mensagem de nenhum protocolo ou nenhum lancamento disponivel
- carregando: skeleton em listas e detalhe
- erro de contexto: orientar selecao de posto
- erro de validacao: mostrar mensagens por campo
- erro 404: mostrar protocolo nao encontrado

## Critérios de aceite

- o usuario acessa o modulo apenas com contexto `posto`
- o usuario consegue listar lancamentos e filtrar itens
- o usuario consegue montar e cadastrar um protocolo com lancamentos selecionados
- o usuario consegue cadastrar um protocolo sem identificacao do remetente
- o usuario consegue listar e abrir detalhes dos protocolos criados
- o frontend usa `protocolos` como contrato preferencial do posto

## Observacao final

O backend atual pode usar lote internamente para persistencia do modulo `protocolo`, mas a superficie funcional para o frontend deve ser consumida como **protocolo do posto**.
