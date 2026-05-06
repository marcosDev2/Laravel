# SPEC - Migracao das APIs de Protocolos

## Objetivo
Implementar no novo sistema as rotas definidas no PRD de protocolos, usando `app/Protocolo/` como referencia funcional e mantendo o banco legado como contrato de dados.

## Fontes de verdade
- PRD base: `specs/PRD_PROTOCOLOS_API (1).md`
- Referencia legado: `app/Protocolo/`

## Regras globais
1. As rotas publicas devem seguir o contrato do PRD, nao o caminho legado `/protocolo/...`.
2. O banco permanece no schema antigo.
3. `id_protocolo` pode ser exposto como `uuid` em string quando o frontend exigir identificador textual.
4. Listas devem responder sempre em formato paginado `{ data, meta }`.
5. Se o legado retornar vazio, a API nova deve responder lista vazia com `meta` zerado, nao erro.
6. Endpoints de detalhe/contexto podem responder `T` ou `{ data: T }`.
7. `POST` e `PUT` precisam retornar `2xx`; recomendacao: `{ data: entidade }`.
8. Rotas de imagem/arquivo mantem `Content-Type` apropriado.

## Mapeamento de identificadores
- `uuid` do PRD: usar `id_protocolo` legado em string, salvo se o novo sistema exigir outra chave.
- `codigo`: usar o identificador funcional do protocolo; na pratica, o mesmo `id_protocolo` ou o codigo derivado do barcode.
- `barcode`: gerar EAN-13 a partir do `id_protocolo`, com DV.
- `lote_codigo`: usar o agrupador do protocolo. Se nao houver campo proprio, repetir `codigo`.

## Estrutura de dados legado esperada
### Protocolo base
- `tb_protocolo`
- `tb_recepcao_protocolo`
- `rl_protocolo_lancamento`
- `rl_protocolo_protocolo`

### Documentos e lancamentos
- `tb_lancamento_doc_frete`
- `tb_lancamento_ciot`
- `tb_lancamento_dfd`
- `tb_tipo_documento`
- `tb_ciot_antt`
- `tb_operacoes_ciot`
- `tb_operacoes_dfd`
- `tb_dfd`

### Pessoas e transportadoras
- `tb_pessoa`
- `tb_pessoa_juridica`
- `tb_pessoa_posto`
- `tb_pessoa_transportadora`
- `tb_transportadora`

### Faturamento posto
- `rl_fat_posto_doc`
- `rl_fat_posto_ciot`
- `rl_fat_posto_dfd`
- `tb_fat_posto_doc_frete`
- `tb_fat_posto_ciot`
- `tb_fat_posto_dfd`

### Usuarios e permissao
- `tb_usuario`
- `tb_permissao`
- `rl_grupo_permissao`

## Contrato minimo por tipo de resposta
### Lista paginada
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

### Resposta unitaria
```ts
type UnitResponse<T> = T | { data: T }
```

## Rotas por modulo

### 1. ProtocoloRecepcao
Base: `faturamento/protocolo-recepcao`

#### GET `/faturamento/protocolo-recepcao`
- Origem no legado: `ProtocoloAproms::ProtocolosRecepcionados`, `ProtocoloAproms::ConsultaProtocolos`
- Função: listar protocolos de recepcao com agrupamento e barcode.
- Query: `page`, `per_page`, `search` e filtros adicionais se necessario.
- Resposta: `PaginatedResponse<ProtocoloRecepcaoListItem>`.
- Campos relevantes: `uuid`, `lote_codigo`, `barcode`, `remetente`, `dados_envio`, `identificado`, `status`.

#### POST `/faturamento/protocolo-recepcao`
- Origem no legado: `ProtocoloAproms::Recepcao`
- Função: criar protocolo de recepcao.
- Payload: `quantidade_total`, `via_recebimento`, `nome_entregador`, `documento_entregador`, `funcionario_responsavel`, `observacoes`, `envelopes_identificados`.
- Resposta minima: `HTTP 2xx`.
- Resposta recomendada: `{ data: ProtocoloRecepcaoDTO }`.

#### GET `/faturamento/protocolo-recepcao/{uuid}`
- Origem no legado: derivar de `tb_protocolo` e `tb_recepcao_protocolo`.
- Função: detalhe para edicao.

#### PUT `/faturamento/protocolo-recepcao/{uuid}`
- Origem no legado: atualizar `tb_recepcao_protocolo` e `tb_protocolo`.
- Função: editar recepcao.

### 2. ProtocoloPreTriagem
Base: `faturamento/protocolo-pre-triagem`

#### GET `/faturamento/protocolo-pre-triagem`
- Origem no legado: `ProtocoloAproms::AguardandoPreTriagem`, `ProtocoloAproms::ProtocolosRecepcionados`.
- Função: listar pendencias para pre-triagem.
- Campos: `uuid`, `lote_codigo`, `barcode`, `remetente`, `dados_envio`, `identificado`, `status`.

#### GET `/faturamento/protocolo-pre-triagem/contexto`
- Origem no legado: `ProtocoloAproms::ConsultaCompletaDocumento`, `ProtocoloAproms::ConsultaRemetentes`.
- Query: `item_uuid` opcional.
- Resposta: `ProtocoloPreTriagemContext`.

#### POST `/faturamento/protocolo-pre-triagem`
- Origem no legado: `ProtocoloAproms::PreTriagem`.
- Payload: `item_uuid`, `lote_codigo`, `origem`, `entregador`, `data_recebimento`, `envelopes_registrados`, `anexos`.
- Resposta minima: `HTTP 2xx`.

#### GET `/faturamento/protocolo-pre-triagem/{uuid}`
- Origem no legado: consulta do protocolo em `tb_protocolo` + docs vinculados.

#### PUT `/faturamento/protocolo-pre-triagem/{uuid}`
- Origem no legado: atualizar dados de pre-triagem e documentos associados.

### 3. ProtocoloTriagem
Base: `faturamento/protocolo-triagem`

#### GET `/faturamento/protocolo-triagem`
- Origem no legado: `ProtocoloAproms::DocumentosTriagem`.
- Função: listar protocolos em triagem.
- Campos: `uuid`, `codigo`, `lote_codigo`, `barcode`, `remetente`, `dados_envio`, `identificado`, `status`.

#### GET `/faturamento/protocolo-triagem/contexto`
- Origem no legado: `ProtocoloAproms::ConsultaCompletaDocumento`.
- Query: `codigo` opcional.
- Resposta: `ProtocoloTriagemContext` com `documents`.

#### GET `/faturamento/protocolo-triagem/documentos-extras`
- Origem no legado: `ProtocoloAproms::ConsultaCompletaDocumento` ou consulta direta de documento por tipo/numero.
- Query: `type`, `number`.

#### POST `/faturamento/protocolo-triagem`
- Origem no legado: `ProtocoloAproms::DocumentosOkTriagem` + `ProtocoloAproms::FinalizarTriagem`.
- Payload: `codigo`, `barcode`, `remetente`, `documents`.
- Resposta minima: `HTTP 2xx`.

#### GET/PUT `/faturamento/protocolo-triagem/{uuid}`
- Necessario apenas se o fluxo de edicao permanecer ativo no frontend.

### 4. ProtocoloPreExpedicao
Base: `faturamento/protocolo-pre-expedicao`

#### GET `/faturamento/protocolo-pre-expedicao`
- Origem no legado: `ProtocoloAproms::ConsultaPreExpedicao`, `ProtocoloAproms::ProtocolosExpedicao`, `ProtocoloAproms::ProtocolosParaDespacho`.
- Query: `page`, `per_page`, `documento`, `status`, `transportadora`, `fatura`, `data_inicial`, `data_final`.
- Resposta: `PaginatedResponse<ProtocoloPreExpedicaoRow>`.

#### POST `/faturamento/protocolo-pre-expedicao/por-ids`
- Origem no legado: montagem de docs a partir de IDs vinculados.
- Payload: `ids: string[]`.
- Resposta: `ProtocoloPreExpedicaoRow[]`.

### 5. ProtocoloExpedicao
Base: `faturamento/protocolo-expedicao`

#### GET `/faturamento/protocolo-expedicao`
- Origem no legado: `ProtocoloAproms::ProtocolosExpedicao`, `ProtocoloAproms::ConsultaProtocoloExpedicao`.
- Campos: `uuid`, `codigo`, `barcode`, `transportadora`, `quantidade_documentos`, `criado_em`, `concluido_em`, `status`.

#### GET `/faturamento/protocolo-expedicao/contexto`
- Origem no legado: `ProtocoloAproms::ConsultaProtocoloExpedicao`.
- Query: `selected_ids` opcional.

#### GET `/faturamento/protocolo-expedicao/contexto-por-codigo`
- Origem no legado: `ProtocoloAproms::ValidaBarCode`, `ProtocoloAproms::ConsultaCompletaDocumento`.

#### GET `/faturamento/protocolo-expedicao/documentos-extras`
- Origem no legado: consultas de documento e anexo para o fluxo de expedicao.

#### POST `/faturamento/protocolo-expedicao`
- Origem no legado: `ProtocoloAproms::CadastroProtocoloExpedicao`, `ProtocoloAproms::AdicionarDocumentosProtocoloExpedicao`, `ProtocoloAproms::DespachoExpedicao`.
- Payload: `codigo`, `barcode`, `documents`.

#### POST `/faturamento/protocolo-expedicao/sem-identificacao`
- Origem no legado: fluxo de expedicao sem identificacao.
- Payload: `remetente`, `observacoes`.

#### GET/PUT `/faturamento/protocolo-expedicao/{uuid}`
- Necessario apenas se edicao continuar habilitada.

### 6. ProtocoloFinalizacao
Base: `faturamento/protocolo-finalizacao`

#### GET `/faturamento/protocolo-finalizacao`
- Origem no legado: `ProtocoloAproms::ProtocolosRecepcionados`, `ProtocoloAproms::ConsultaProtocolos`.
- Campos: `uuid`, `codigo`, `barcode`, `transportadora`, `quantidade_documentos`, `criado_em`, `chegada_em`, `finalizado_em`, `status`.

#### GET `/faturamento/protocolo-finalizacao/buscar-por-codigo`
- Origem no legado: `ProtocoloAproms::ValidaBarCode`.
- Resposta: objeto do protocolo ou `null`.

#### POST `/faturamento/protocolo-finalizacao/finalizar`
- Origem no legado: `ProtocoloAproms::FinalizarTriagem` e fechamento do protocolo.
- Payload: `uuids: string[]`.
- Resposta: `{ updated: number, ignored: number }`.

#### POST `/faturamento/protocolo-finalizacao/registrar-chegada`
- Origem no legado: `ProtocoloAproms::Recepcao`, `ProtocoloAproms::DespachoRecepecao`.
- Payload: `codes: string[]`.
- Resposta: `{ updated: number, alreadyProcessed: number, missingCodes: string[] }`.

### 7. PostoProtocolo
Status do PRD: mock local, sem HTTP real.

#### Observacao
- Se a nova plataforma quiser transformar isso em API real, usar como referencia `ProtocoloPosto`, `DocumentosProtocoloPosto`, `CadastroProtocoloPosto`, `ProtocolosPosto`.
- Caso contrario, manter fora do escopo do backend migrado.

## Regras de autorizacao
- Manter `jwt-auth` nas rotas que o legado protege.
- Respeitar permissao por perfil quando existir no legado.
- Se a rota do PRD nao especificar permissao, manter autenticacao basica e validar perfil na aplicacao quando necessario.

## Regras de resposta
- Lista vazia nunca deve virar erro.
- `404` somente para detalhe inexistente ou busca especifica sem resultado, quando o PRD permitir null.
- `400` para payload invalido.
- `409` para conflito de estado, por exemplo documento ja vinculado.

## Barcode e etiqueta
- O barcode deve ser gerado em EAN-13 a partir de `id_protocolo`.
- O calculo do DV deve seguir a regra do legado (`BarCode::calcularDigitoVerificadorEAN13`).
- Se houver endpoint de imagem, responder `image/png`.

## Implementacao sugerida
1. Criar camada de service do novo sistema com o mesmo comportamento do legado.
2. Criar controllers finos apenas repassando request para o service.
3. Criar mapper para traduzir schema antigo para o contrato do PRD.
4. Centralizar paginaicao e normalizacao de resposta.
5. Centralizar geracao de barcode e identificadores.
6. Evitar SQL duplicado entre rotas que consultam o mesmo dominio.

## Critérios de aceite
1. As rotas do PRD respondem com o shape esperado pelo frontend.
2. O fluxo usa o banco antigo sem precisar criar schema novo.
3. Os principais fluxos de recepcao, pre-triagem, triagem, pre-expedicao, expedicao e finalizacao ficam operacionais.
4. Nenhuma listagem principal depende de mock.
5. O contrato de barcode e consistente entre lista, contexto e scanner.

## Nota final
Este spec deve ser usado como guia de implementacao do backend novo, tendo `app/Protocolo/` como referencia de regra de negocio e o PRD como referencia de contrato de API.
