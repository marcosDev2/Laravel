# PRD: Integracao CIOT

## Contexto

O backend ja possui uma primeira versao da integracao de emissao de CIOT no modulo `lancamento`.
Este PRD estende o fluxo para cobrir o ciclo completo do CIOT: emissao, consulta, cancelamento e encerramento.

O fluxo atual expõe a rota:

- `POST /api/lancamento/ciot`

Essa rota pode ser consumida de duas formas:

- por usuario interno autenticado com Sanctum
- por integracao externa usando token central de integracao criado em `POST /api/lancamento/integracao-tokens`

O produto `CIOT` deve existir em `comercial.produto_servicos` com codigo `CIOT`.

### Estado atual confirmado no sistema

- A emissao de CIOT ja existe em `POST /api/lancamento/ciot`.
- A rota atual de emissao usa o middleware `integracao.access:CIOT,lancamento.ciot.store`, que aceita usuario Sanctum ou token central de integracao.
- A gestao de acessos de integracao ainda existe para resolver o fluxo interno via Sanctum.
- A gestao nova de tokens centrais possui listagem, detalhe, criacao e invalidacao em `lancamento.integracao_tokens`.
- O token central e armazenado por hash, pode ser vinculado a um ou mais produtos e e retornado em texto plano apenas na criacao.
- Consulta, cancelamento e encerramento de CIOT ainda sao escopo alvo, nao rotas implementadas.
- A persistencia atual do retorno CIOT fica em `lancamento.lancamento_integracao`.
- O estado operacional canonico (`PENDENTE`, `EMITIDO`, `CANCELADO`, `ENCERRADO`), idempotencia formal e reconciliacao ainda precisam ser implementados para o ciclo completo.

## Objetivo

Permitir que parceiros/sistemas externos e usuarios internos emitam, consultem, cancelem e encerrem CIOT pela API, validando dados operacionais, consultando regras da ANTT, persistindo o lancamento e mantendo o estado operacional correto.

### Objetivos mensuraveis

- Reduzir risco de duplicidade de CIOT em retry, timeout ou reenvio do integrador.
- Permitir rastrear cada operacao por `ciot_numero`, documento, contratante, contratado, placa, protocolo ANTT e `correlation_id`.
- Manter status local consistente mesmo quando a ANTT estiver indisponivel ou responder fora do tempo esperado.
- Separar regra de negocio do fluxo HTTP para permitir testes unitarios das transicoes e dos mappers.
- Permitir evolucao gradual do gateway real sem bloquear o uso do fake gateway em testes e homologacao interna.
- Garantir que emissao, consulta, cancelamento e encerramento sejam liberados por abilities separadas.
- Manter compatibilidade com o fluxo padrao de lancamento ja documentado em `agent-docs/lancamento-flow.md`.

### Nao objetivos do PRD

- Definir layout de tela operacional completa.
- Substituir o contrato oficial/WSDL vigente da ANTT.
- Executar migrations, seeds ou chamadas reais ANTT durante a implementacao inicial sem aprovacao operacional.
- Resolver regras financeiras fora da formula de pagamento CIOT descrita neste documento.
- Criar reemissao automatica sem etapa explicita de reconciliacao.
- Armazenar certificado, senha, chave privada ou payload bruto sensivel no repositorio.

## Usuarios e atores

- Sistema integrador externo: envia dados da viagem, contratado, motorista, veiculos e pagamento.
- Usuario interno: pode emitir CIOT autenticado via Sanctum.
- Transportadora contratante: pessoa vinculada ao acesso de integracao.
- Empresa emitente: empresa autorizada no acesso de integracao.
- ANTT: sistema externo usado para validacao e declaracao do CIOT.
- Operacao/backoffice: acompanha lancamentos, erros e rastreabilidade.

## Escopo alvo

### Rotas de apoio para integracao existentes

- `GET /api/lancamento/integracao-acessos`
- `POST /api/lancamento/integracao-acessos`
- `GET /api/lancamento/integracao-acessos/{uuid}`
- `PATCH /api/lancamento/integracao-acessos/{uuid}`
- `POST /api/lancamento/integracao-acessos/{uuid}/gerar-token`
- `DELETE /api/lancamento/integracao-acessos/{uuid}`

Essas rotas controlam quais transportadoras e produtos podem usar o fluxo interno autenticado via Sanctum. O endpoint de geracao de token desse bloco e legado para o fluxo atual de CIOT.

### Rotas de token central de integracao

- `GET /api/lancamento/integracao-tokens`
- `POST /api/lancamento/integracao-tokens`
- `GET /api/lancamento/integracao-tokens/{uuid}`
- `DELETE /api/lancamento/integracao-tokens/{uuid}`

Essas rotas controlam o token externo recomendado para integradores. O token e criado por transportadora, TMS e lista de produtos permitidos.

### Rotas de CIOT

- `POST /api/lancamento/ciot`
  - emite CIOT; rota existente
- `GET /api/lancamento/ciot/{ciot_numero}`
  - consulta CIOT localmente e, opcionalmente, sincroniza com a ANTT; rota alvo
- `POST /api/lancamento/ciot/{ciot_numero}/cancelar`
  - cancela CIOT; rota alvo
- `POST /api/lancamento/ciot/{ciot_numero}/encerrar`
  - encerra CIOT; rota alvo

Headers:

```http
Authorization: Bearer {token}
Content-Type: application/json
```

O token pode ser:

- Sanctum interno
- token central de integracao vinculado ao produto `CIOT`

Na implementacao atual, a rota de emissao nao esta dentro do grupo `auth:sanctum` direto; ela usa `integracao.access` para unificar autenticacao interna e token central de integracao.

## Arquitetura de integracao ANTT

A integracao com a ANTT deve ser isolada em uma camada propria de gateway/adapter, sem regra de negocio em controller.

### Componentes obrigatorios

- `CiotController`
  - recebe a requisicao HTTP
  - delega para action
- `FormRequest`
  - valida contrato de entrada
- `Action`
  - aplica regras de negocio e transicao de estado
- `Repository`
  - consulta e persiste dados locais
- `CiotGatewayInterface`
  - contrato unico para operacoes ANTT de CIOT
- `AnttCiotGateway`
  - implementacao real usando client HTTP ANTT
- `AnttHttpClient`
  - client HTTP com mTLS, timeout, retry e logging tecnico
- `AnttPayloadMapper`
  - mapeia DTO interno para payload ANTT
- `AnttResponse`
  - representa a resposta normalizada da ANTT no dominio interno

Observacao: se o ciclo completo exigir normalizacao mais complexa de consulta, cancelamento e encerramento, pode ser criado um `AnttResponseMapper`, mas ele nao existe na primeira versao.

### Decisoes arquiteturais recomendadas

- Manter `CiotController` fino, com metodos `store`, `show`, `cancel` e `close` delegando para actions dedicadas.
- Reutilizar `integracao.access` nas novas rotas para preservar a autenticacao unificada de usuario interno e token de integracao.
- Tratar `CiotAuthContext` como fonte de verdade para escopo autorizado da operacao.
- Manter validacao de contrato no `FormRequest` e validacao de regra de negocio nas actions.
- Concentrar consulta/persistencia de CIOT em repository especializado, evitando queries duplicadas entre actions.
- Manter o fluxo padrao de lancamento como responsavel pela persistencia comum de lancamento e item.
- Usar tabela especializada de CIOT para estado operacional e auditoria, mesmo que `lancamento.lancamento_integracao` continue existindo por compatibilidade.
- Nao chamar ANTT dentro de transacao que segure lock de sequencial ou lock de idempotencia.
- Fazer retry somente no `AnttHttpClient` ou em camada tecnica equivalente, nunca espalhado por actions.
- Normalizar todos os erros de gateway em excecoes/DTOs previsiveis antes de chegar ao controller.

### Contratos internos entre camadas

| Camada | Entrada | Saida | Responsabilidade |
| --- | --- | --- | --- |
| `FormRequest` | HTTP payload, headers e route params | array validado | validar tipos, obrigatoriedade basica e formato |
| `ResolveCiotAuthContextAction` | contexto do middleware + payload | `CiotAuthContext` completo | resolver contratante, emitente, token/usuario e escopo |
| Action de operacao | DTO interno + contexto | array/DTO de resposta | aplicar regra, transicao e orquestracao |
| Repository | DTOs e filtros de dominio | models/arrays persistidos | consultar e persistir estado local |
| Gateway | DTO interno normalizado | `CiotAnttResult`/`AnttResponse` | encapsular comunicacao ANTT ou simulacao |
| Mapper | DTO interno | payload ANTT | traduzir contrato interno para contrato externo |

### Compatibilidade com a primeira versao

- A emissao atual pode continuar gravando `lancamento.lancamento_integracao` enquanto a tabela especializada nao estiver completa.
- A tabela especializada deve ser criada de forma incremental, com preenchimento para novos CIOTs primeiro.
- Backfill de CIOTs antigos deve ser separado da entrega de rotas para reduzir risco operacional.
- A resposta atual de emissao deve continuar trazendo `lancamento_uuid`, `lancamento_item_uuids`, `ciot_numero`, `inteiro_base`, `protocolo_antt` e `tipo_operacao`.
- Quando o estado canonico estiver ativo, a resposta deve incluir tambem `status` e `correlation_id`.
- O `AnttOperationIdGenerator` atual deve ser tratado como legado ate `GerarNumeroCiotAction` assumir codigo IPEF, sequencial e DV local.

### Certificado digital

A comunicacao real com a ANTT deve usar certificado digital ICP-Brasil.

Requisitos:

- suportar certificado A1 em ambiente servidor
- nao armazenar certificado em repositorio Git
- carregar certificado por variavel/configuracao segura
- proteger senha do certificado como segredo
- registrar metadados nao sensiveis do certificado usado:
  - alias/identificador interno
  - emissor
  - validade
  - ambiente
- bloquear chamada real quando certificado estiver ausente, vencido ou invalido
- nunca registrar senha, chave privada ou conteudo bruto do certificado em log

Observacao sobre A3:

- certificado A3 exige hardware/token e nao deve ser assumido como disponivel em worker/container
- se A3 for exigido por ambiente, deve haver desenho especifico de infraestrutura antes da implementacao

### Client HTTP com mTLS

O client ANTT deve:

- usar mTLS com certificado ICP-Brasil
- configurar CA bundle confiavel
- validar TLS do servidor
- definir timeout padrao
- aplicar retry somente em falhas transientes seguras
- nunca repetir operacao nao idempotente sem chave de idempotencia/local lock
- registrar request id/correlation id
- registrar operacao ANTT chamada:
  - declaracao
  - consulta
  - cancelamento
  - encerramento

Na primeira versao, `AnttHttpClient` ja centraliza `base_url`, timeout, connect timeout, certificado, chave e CA bundle via `config/services.php`. Retry, backoff, correlation id tecnico e idempotencia ainda fazem parte do estado alvo.

### Timeout, retry e fallback

Configuracao inicial recomendada:

- timeout de conexao: `5s`
- timeout total da requisicao ANTT: `10s`
- retry maximo: `2` tentativas adicionais
- backoff: `500ms`, depois `1500ms`
- retry apenas para:
  - timeout de conexao
  - erro HTTP `502`, `503`, `504`
  - erro de rede sem resposta da ANTT
- nao fazer retry automatico quando a ANTT respondeu com erro funcional
- em timeout apos envio de declaracao, marcar como estado operacional incerto e exigir consulta/reconciliacao antes de nova emissao

Fallback:

- se a ANTT estiver indisponivel, retornar erro claro ao cliente
- opcionalmente enfileirar reconciliacao/consulta quando houver duvida se a operacao foi recebida
- nunca gerar segundo CIOT automaticamente para a mesma chave operacional sem verificar estado anterior

### SLA e resiliencia

Requisitos operacionais minimos:

- chamada ANTT nao deve bloquear indefinidamente worker HTTP
- cada operacao deve ter timeout configuravel por ambiente
- retry deve ser restrito a erro transiente
- operacao com status incerto deve ser rastreavel e reconciliavel
- backoffice deve conseguir identificar operacoes com falha tecnica recorrente
- falha ANTT nao pode corromper estado local nem consumir novo sequencial indevidamente

## Modelo de estado

O CIOT deve possuir status operacional persistido no lancamento/detalhe do CIOT.

Estados:

```text
PENDENTE -> EMITIDO -> ENCERRADO
                 \-> CANCELADO
```

### Significado dos estados

- `PENDENTE`
  - CIOT criado localmente antes da confirmacao final da ANTT, ou fluxo ainda nao concluido.
- `EMITIDO`
  - CIOT declarado/aceito pela ANTT e disponivel para operacao.
- `ENCERRADO`
  - CIOT encerrado na ANTT e localmente.
- `CANCELADO`
  - CIOT cancelado na ANTT e localmente.

### Regras de transicao

- Transicoes validas:
  - `PENDENTE -> EMITIDO`
  - `EMITIDO -> CANCELADO`
  - `EMITIDO -> ENCERRADO`
- Transicoes invalidas:
  - `PENDENTE -> CANCELADO`
  - `PENDENTE -> ENCERRADO`
  - `CANCELADO -> ENCERRADO`
  - `ENCERRADO -> CANCELADO`
  - `CANCELADO -> EMITIDO`
  - `ENCERRADO -> EMITIDO`
- Nao pode cancelar CIOT `ENCERRADO`.
- Nao pode encerrar CIOT `CANCELADO`.
- Nao pode cancelar CIOT `CANCELADO`.
- Nao pode encerrar CIOT `ENCERRADO`.
- Em `TAC-AGREGADO`, nao pode vincular veiculo a outro contratante enquanto houver CIOT aberto.
- Em `TAC-AGREGADO`, a mesma relacao `contratante + contratado + veiculo` admite no maximo 2 CIOTs abertos simultaneos.
- `VIAGEM PADRAO` nao deve bloquear nova emissao apenas por reaproveitamento de placa.
- `CANCELADO` e `ENCERRADO` nao devem bloquear nova emissao, salvo regra especifica da ANTT ou duplicidade documental.

### Tabela de transicao

| Estado atual | Operacao | Proximo estado | Permitido |
| --- | --- | --- | --- |
| `PENDENTE` | confirmacao ANTT de emissao | `EMITIDO` | Sim |
| `PENDENTE` | cancelar | `CANCELADO` | Nao |
| `PENDENTE` | encerrar | `ENCERRADO` | Nao |
| `EMITIDO` | cancelar | `CANCELADO` | Sim |
| `EMITIDO` | encerrar | `ENCERRADO` | Sim |
| `CANCELADO` | cancelar | `CANCELADO` | Nao |
| `CANCELADO` | encerrar | `ENCERRADO` | Nao |
| `ENCERRADO` | cancelar | `CANCELADO` | Nao |
| `ENCERRADO` | encerrar | `ENCERRADO` | Nao |

### Eventos esperados por transicao

| Evento | Quando registrar | Status anterior | Status novo |
| --- | --- | --- | --- |
| `CRIADO` | registro local criado antes da ANTT | Nao aplicavel | `PENDENTE` |
| `DECLARACAO_SOLICITADA` | antes da chamada de emissao | `PENDENTE` | `PENDENTE` |
| `DECLARACAO_ACEITA` | ANTT aceita emissao | `PENDENTE` | `EMITIDO` |
| `DECLARACAO_REJEITADA` | ANTT retorna erro funcional | `PENDENTE` | `PENDENTE` ou `ERRO_FUNCIONAL` de integracao |
| `DECLARACAO_TIMEOUT` | timeout apos tentativa de envio | `PENDENTE` | `PENDENTE` com integracao `INCERTO` |
| `CONSULTA_SOLICITADA` | consulta local ou externa | qualquer | sem mudanca obrigatoria |
| `CONSULTA_SYNC_ACEITA` | consulta ANTT sincroniza status | conforme status local | conforme resposta valida |
| `CANCELAMENTO_SOLICITADO` | antes da chamada de cancelamento | `EMITIDO` | `EMITIDO` |
| `CANCELAMENTO_ACEITO` | ANTT aceita cancelamento | `EMITIDO` | `CANCELADO` |
| `CANCELAMENTO_REJEITADO` | ANTT rejeita cancelamento | `EMITIDO` | `EMITIDO` |
| `ENCERRAMENTO_SOLICITADO` | antes da chamada de encerramento | `EMITIDO` | `EMITIDO` |
| `ENCERRAMENTO_ACEITO` | ANTT aceita encerramento | `EMITIDO` | `ENCERRADO` |
| `ENCERRAMENTO_REJEITADO` | ANTT rejeita encerramento | `EMITIDO` | `EMITIDO` |
| `RECONCILIACAO_SOLICITADA` | job ou usuario tenta resolver estado incerto | `PENDENTE` | sem mudanca obrigatoria |
| `RECONCILIACAO_CONCLUIDA` | status incerto foi resolvido | `PENDENTE` | `EMITIDO`, `ERRO_TECNICO` ou status equivalente |

### Maquina de estados tecnica da integracao

O status operacional (`status`) e o status tecnico (`status_integracao`) devem ser separados.

| Status integracao | Significado | Reprocessavel |
| --- | --- | --- |
| `NAO_ENVIADO` | registro local criado, chamada externa ainda nao iniciada | Sim, com controle |
| `ENVIANDO` | chamada externa em andamento ou ultima tentativa iniciada | Nao, ate expirar janela tecnica |
| `SUCESSO` | ANTT aceitou a operacao | Nao para a mesma operacao |
| `ERRO_FUNCIONAL` | ANTT respondeu erro de negocio | Nao automatico |
| `ERRO_TECNICO` | falha local/tecnica antes de confirmar envio | Sim, se regra operacional permitir |
| `INCERTO` | nao se sabe se a ANTT recebeu/processou | Somente por reconciliacao |
| `CANCELADO_LOCALMENTE` | uso excepcional para rollback tecnico antes de envio | Nao para fluxo real sem auditoria |

Regras:

- `status = EMITIDO` exige `status_integracao = SUCESSO` para declaracao.
- `status = CANCELADO` exige aceite de cancelamento da ANTT, salvo procedimento operacional documentado.
- `status = ENCERRADO` exige aceite de encerramento da ANTT, salvo procedimento operacional documentado.
- `status_integracao = INCERTO` bloqueia nova emissao para a mesma chave idempotente.
- `status_integracao = ERRO_FUNCIONAL` nao deve reservar novo sequencial automaticamente.
- `status_integracao = ERRO_TECNICO` pode permitir nova tentativa apenas quando houver evidencia de que a declaracao nao foi enviada.

## Pre-requisitos

- Produto `CIOT` cadastrado e ativo em `comercial.produto_servicos`.
- Para emissao interna via Sanctum, acesso de integracao ativo para `produto_codigo = CIOT`, vinculado a transportadora contratante e emitente autorizado.
- Para emissao por integracao externa, token central ativo em `lancamento.integracao_tokens`, vinculado a transportadora, TMS e produto `CIOT`.
- Configuracao ANTT valida no ambiente quando a emissao for real.
- Tipos de documento usados em `pagamento.valores.*.tipo` precisam existir em `faturamento.tipo_documento`.
- Para consulta, cancelamento e encerramento por integracao externa, o token central devera ter autorizacao explicita compativel com a operacao quando essas rotas forem implementadas.

## Geracao do numero CIOT

O numero do CIOT nao deve ser assumido como gerado pela ANTT.

O backend deve gerar o identificador da operacao antes da chamada de declaracao.

### Estado atual

A primeira versao gera uma base numerica local de `10` digitos em `AnttOperationIdGenerator`, envia essa base como `CodigoIdentificacaoOperacao` e concatena o `CodigoVerificador` retornado pela ANTT para formar `ciot_numero`.

Essa estrategia atende a primeira emissao, mas nao cobre ainda os requisitos alvo de codigo IPEF configurado, sequencial transacional, DV Luhn local, idempotencia e reconciliacao.

### Requisito funcional alvo

O sistema deve gerar o CIOT seguindo o padrao ANTT:

- codigo IPEF
- digito verificador por Luhn `mod10`
- sequencial numerico de `9` digitos

### Estrutura

```text
[Codigo IPEF][DV][Sequencial]
```

- `Codigo IPEF`: codigo configurado da instituicao/operadora.
- `DV`: digito verificador calculado pelo algoritmo Luhn `mod10`.
- `Sequencial`: numero sequencial de `9` digitos controlado pelo backend.

### Responsabilidade do backend

- gerar a base do CIOT antes da chamada externa
- garantir unicidade do sequencial no estado alvo
- controlar concorrencia na reserva do sequencial no estado alvo
- calcular DV valido por Luhn `mod10` no estado alvo, se confirmado pelo contrato ANTT vigente
- enviar o identificador para a ANTT em `CodigoIdentificacaoOperacao`
- persistir o numero retornado/confirmado junto com o lancamento
- impedir reutilizacao do mesmo identificador
- cobrir geracao, unicidade e reserva de sequencial com testes unitarios

### Mapeamento para ANTT

Payload interno:

```json
{
  "codigo_identificacao_operacao": "CIOT_GERADO_PELO_BACKEND"
}
```

Payload ANTT:

```json
{
  "CodigoIdentificacaoOperacao": "CIOT_GERADO_PELO_BACKEND"
}
```

Observacao: mesmo que o frontend/integrador nao envie `codigo_identificacao_operacao`, o backend deve gerar e preencher esse valor internamente.

## Contrato HTTP da emissao

### Payload base

```json
{
  "tipo_produto": "CIOT",
  "tipo_viagem": 1,
  "data_inicio": "2026-04-05",
  "data_fim": "2026-04-05",
  "cpf_cnpj_emitente": "10280806000134",
  "documento": {
    "tipo": "CTE",
    "numero": "123456",
    "serie": "1"
  },
  "cte": {
    "numero": "123456",
    "serie": "1"
  },
  "nfe": {
    "numero": "123456",
    "serie": "1"
  },
  "mercadoria": {
    "ncm": "27101921",
    "peso_carga": 1000,
    "valor": 5000
  },
  "veiculo": {
    "placa": "ABC1D23",
    "rntrc": "055851544",
    "carretas": [
      {
        "placa": "DEF4G56",
        "rntrc": "055851544"
      }
    ]
  },
  "contratado": {
    "cpf_cnpj": "29316596000468",
    "nome": "TRANSPORTADOR TESTE",
    "rntrc": "055851544",
    "categoria": "ETC",
    "celular": "67999999999"
  },
  "motorista": {
    "cpf": "12345678901",
    "nome": "MOTORISTA TESTE",
    "celular": "67999999999"
  },
  "remetente": {
    "cpf_cnpj": "72156267000183",
    "nome": "REMETENTE TESTE"
  },
  "destinatario": {
    "cpf_cnpj": "29316596000468",
    "nome": "DESTINATARIO TESTE"
  },
  "tomador": {
    "cpf_cnpj": "59542101000137",
    "nome": "TOMADOR TESTE",
    "endereco": "AV TESTE, 100",
    "cep": "78000000",
    "codigo_municipio": "5103403"
  },
  "codigo_municipio_origem": "5103403",
  "codigo_municipio_destino": "3550308",
  "obs": "Observacao opcional",
  "pagamento": {
    "beneficiado": "M",
    "tolerancia": 0,
    "tipo_quebra": "P",
    "valor_frete": 1000,
    "valor_acrescimo": 0,
    "gris": 0,
    "irrf": 0,
    "inss": 0,
    "sest": 0,
    "taxa": 0,
    "outros": 0,
    "icms": 0,
    "valor_pedagio": 0,
    "valor_estadia": 0,
    "valor_adiantamentos": 500,
    "ppt_motorista": 0,
    "frete_empresa": 0,
    "aplicar_quebra": false,
    "recalcular_frete": false,
    "valores": [
      {
        "tipo": "AD",
        "valor": 500,
        "data_liberacao": "2026-04-05"
      },
      {
        "tipo": "SD",
        "valor": 500,
        "data_liberacao": "2026-04-06"
      }
    ]
  }
}
```

### Campos principais

- `tipo_produto`: deve ser `CIOT`.
- `tipo_viagem`: aceita `1` ou `3`.
- `data_inicio`: obrigatoria para `tipo_viagem = 1`; proibida para `tipo_viagem = 3`.
- `data_fim`: obrigatoria.
- `cpf_cnpj_emitente`: empresa emitente autorizada no acesso.
- `documento.tipo`: tipo do documento principal, exemplo `CTE`.
- `documento.numero`: numero do documento principal.
- `documento.serie`: serie do documento principal.
- `veiculo.placa`: placa em formato Mercosul/antigo validado por regex.
- `veiculo.rntrc`: RNTRC do veiculo.
- `veiculo.carretas`: opcional, maximo 3 carretas.
- `contratado`: transportador contratado.
- `motorista`: motorista vinculado a viagem.
- `pagamento.valores`: parcelas/documentos de pagamento.

### Payload interno gerado pelo backend

Antes de chamar a ANTT, o backend deve enriquecer o payload com:

```json
{
  "codigo_identificacao_operacao": "CIOT_GERADO_PELO_BACKEND"
}
```

Esse campo nao deve ser exigido do cliente externo.

## Mapping DTO interno -> ANTT

O mapeamento para ANTT deve ficar centralizado em `AnttPayloadMapper`.

Nenhuma action/controller deve montar payload ANTT manualmente.

### Emissao / declaracao

| DTO interno | Campo ANTT |
| --- | --- |
| `codigo_identificacao_operacao` | `CodigoIdentificacaoOperacao` |
| `tipo_viagem` | `TipoViagem` |
| `data_inicio` | `DataInicioViagem` |
| `data_fim` | `DataFimViagem` |
| contexto `contratante_transportadora.rntrc` | `RntrcContratante` |
| contexto `contratante_transportadora.cpf_cnpj` | `CpfCnpjContratante` |
| `cpf_cnpj_emitente` | `CpfCnpjEmitente` |
| `documento.tipo` | `Documentos[].TipoDocumento` |
| `documento.numero` | `Documentos[].Numero` |
| `documento.serie` | `Documentos[].Serie` |
| `cte.numero` | `Documentos[].Numero` quando tipo `CTE` |
| `cte.serie` | `Documentos[].Serie` quando tipo `CTE` |
| `nfe.numero` | `Documentos[].Numero` quando tipo `NFE` |
| `nfe.serie` | `Documentos[].Serie` quando tipo `NFE` |
| `mercadoria.ncm` | `Mercadoria.Ncm` |
| `mercadoria.peso_carga` | `Mercadoria.PesoCarga` |
| `mercadoria.valor` | `Mercadoria.Valor` |
| `codigo_municipio_origem` | `Rota.CodigoMunicipioOrigem` |
| `codigo_municipio_destino` | `Rota.CodigoMunicipioDestino` |
| `veiculo.placa` | `Veiculos[].Placa` |
| `veiculo.rntrc` | `Veiculos[].Rntrc` |
| `veiculo.carretas.*.placa` | `Veiculos[].Carretas[].Placa` |
| `veiculo.carretas.*.rntrc` | `Veiculos[].Carretas[].Rntrc` |
| `contratado.cpf_cnpj` | `CpfCnpjContratado` |
| `contratado.nome` | `NomeContratado` |
| `contratado.rntrc` | `RntrcContratado` |
| `contratado.categoria` | `CategoriaContratado` |
| `contratado.celular` | `CelularContratado` |
| `motorista.cpf` | `Motorista.Cpf` |
| `motorista.nome` | `Motorista.Nome` |
| `motorista.celular` | `Motorista.Celular` |
| `remetente.cpf_cnpj` | `Remetente.CpfCnpj` |
| `remetente.nome` | `Remetente.Nome` |
| `destinatario.cpf_cnpj` | `Destinatario.CpfCnpj` |
| `destinatario.nome` | `Destinatario.Nome` |
| `tomador.cpf_cnpj` | `Tomador.CpfCnpj` |
| `tomador.nome` | `Tomador.Nome` |
| `tomador.endereco` | `Tomador.Endereco` |
| `tomador.cep` | `Tomador.Cep` |
| `tomador.codigo_municipio` | `Tomador.CodigoMunicipio` |
| `pagamento.beneficiado` | `Pagamento.Beneficiado` |
| `pagamento.tolerancia` | `Pagamento.Tolerancia` |
| `pagamento.tipo_quebra` | `Pagamento.TipoQuebra` |
| `pagamento.valor_frete` | `Pagamento.ValorFrete` |
| `pagamento.valor_acrescimo` | `Pagamento.ValorAcrescimo` |
| `pagamento.gris` | `Pagamento.Gris` |
| `pagamento.irrf` | `Pagamento.Irrf` |
| `pagamento.inss` | `Pagamento.Inss` |
| `pagamento.sest` | `Pagamento.Sest` |
| `pagamento.taxa` | `Pagamento.Taxa` |
| `pagamento.outros` | `Pagamento.Outros` |
| `pagamento.icms` | `Pagamento.Icms` |
| `pagamento.valor_pedagio` | `Pagamento.ValorPedagio` |
| `pagamento.valor_estadia` | `Pagamento.ValorEstadia` |
| `pagamento.valor_adiantamentos` | `Pagamento.ValorAdiantamentos` |
| `pagamento.ppt_motorista` | `Pagamento.PptMotorista` |
| `pagamento.frete_empresa` | `Pagamento.FreteEmpresa` |
| `pagamento.valores.*.tipo` | `Pagamento.Parcelas[].Tipo` |
| `pagamento.valores.*.valor` | `Pagamento.Parcelas[].Valor` |
| `pagamento.valores.*.data_liberacao` | `Pagamento.Parcelas[].DataLiberacao` |
| `obs` | `Observacao` |

Observacao: os nomes finais devem acompanhar o contrato oficial/WSDL vigente da ANTT. A tabela acima define a responsabilidade funcional do mapper e deve ser atualizada se o contrato ANTT exigir nomes ou estruturas diferentes.

### Cancelamento

| DTO interno | Campo ANTT |
| --- | --- |
| `ciot_numero` | `CodigoIdentificacaoOperacao` |
| `motivo` | `MotivoCancelamento` |

### Encerramento tipo `1`

| DTO interno | Campo ANTT |
| --- | --- |
| `ciot_numero` | `CodigoIdentificacaoOperacao` |
| `peso_carga_total` | `PesoCargaTotal` |

### Encerramento tipo `3`

| DTO interno | Campo ANTT |
| --- | --- |
| `ciot_numero` | `CodigoIdentificacaoOperacao` |
| `rotas.*.codigo_municipio_origem` | `Rotas[].CodigoMunicipioOrigem` |
| `rotas.*.codigo_municipio_destino` | `Rotas[].CodigoMunicipioDestino` |
| `rotas.*.codigo_natureza_carga` | `Rotas[].CodigoNaturezaCarga` |
| `rotas.*.peso_carga` | `Rotas[].PesoCarga` |
| `rotas.*.quantidade_viagens` | `Rotas[].QuantidadeViagens` |

### Consulta

| DTO interno | Campo ANTT |
| --- | --- |
| `ciot_numero` | `CodigoIdentificacaoOperacao` |

## Regras de negocio

### Tipo de viagem `1`

Para `tipo_viagem = 1`, estes campos sao obrigatorios:

- `data_inicio`
- `destinatario.cpf_cnpj`
- `mercadoria.ncm`
- `mercadoria.peso_carga`
- `codigo_municipio_origem`
- `codigo_municipio_destino`

Nao ha bloqueio de conflito de placas apenas por existir outro CIOT aberto com o mesmo veiculo.

### Tipo de viagem `3`

Para `tipo_viagem = 3`, estes campos sao proibidos:

- `destinatario.cpf_cnpj`
- `codigo_municipio_origem`
- `codigo_municipio_destino`
- `mercadoria.ncm`
- `mercadoria.peso_carga`
- `data_inicio`

O contratado precisa ser `TAC` ou `ETC` equiparada a TAC.

Existe bloqueio de conflito de placas em CIOTs abertos quando a nova emissao violar a exclusividade do `TAC-AGREGADO`.

Tambem nao pode haver CIOT pendente anterior para a mesma combinacao:

- contratante
- contratado

### Parcelas e pagamento

- `pagamento.valores` deve ter ao menos uma parcela.
- Cada item precisa ter `tipo` e `valor`.
- Nao pode haver tipo de parcela duplicado.
- Precisa existir pelo menos uma parcela `SD`.
- O tipo informado deve existir em `faturamento.tipo_documento`.
- A soma das parcelas deve bater com a formula:

```text
valor_frete
+ valor_acrescimo
- gris
- irrf
- inss
- sest
- taxa
- outros
- icms
= soma(pagamento.valores.valor)
```

### Documento duplicado

- Se ja existir documento principal para a mesma transportadora contratante, o backend bloqueia.
- Se o documento duplicado for CT-e, a mensagem esperada e:

```json
{
  "message": "Ciot já existente para o número do CT-e."
}
```

### Validacoes ANTT

Antes da declaracao final, o backend deve validar:

- situacao do transportador
- frota/veiculos
- RNTRC conforme contexto da transportadora contratante

Se a ANTT estiver indisponivel ou retornar erro, o backend deve responder `422` com mensagem clara.

## Consulta de CIOT

### Endpoint

`GET /api/lancamento/ciot/{ciot_numero}`

### Objetivo

Permitir que o frontend/integrador consulte o estado atual e os dados principais de um CIOT ja emitido ou em processamento.

### Retorno

```json
{
  "data": {
    "ciot_numero": "123456",
    "status": "EMITIDO",
    "protocolo_antt": "123456",
    "contratado": {},
    "veiculo": {},
    "datas": {},
    "pagamento": {}
  }
}
```

### Fonte dos dados

- A resposta deve partir da base local como fonte primaria.
- Opcionalmente, o backend pode consultar a ANTT com `ConsultarCIOTGerado` para sincronizar status/dados.
- Se houver consulta ANTT, a resposta da ANTT deve ser persistida como log/rastreabilidade.

### Query params

| Parametro | Tipo | Padrao | Regra |
| --- | --- | --- | --- |
| `sync_antt` | boolean | `false` | quando `true`, tenta sincronizar com ANTT se feature flag permitir |
| `include_payloads` | boolean | `false` | permitido apenas para usuario interno autorizado; nunca para token externo por padrao |
| `include_events` | boolean | `false` | retorna historico resumido de eventos |

Regras:

- `sync_antt=true` nao deve ser permitido quando `CIOT_ALLOW_CONSULTA_ANTT=false`.
- token de integracao deve receber apenas dados do CIOT dentro do seu escopo operacional.
- se o CIOT existir mas nao pertencer ao escopo do token, a API deve retornar `404` ou `403` conforme decisao de seguranca adotada para todo o modulo.
- consulta local nao altera estado.
- consulta com sincronizacao so altera estado quando a transicao for valida e registrada em evento.

### Snapshot minimo de consulta local

```json
{
  "data": {
    "ciot_numero": "12345678901",
    "status": "EMITIDO",
    "status_integracao": "SUCESSO",
    "lancamento_uuid": "uuid-do-lancamento",
    "documento": {
      "tipo": "CTE",
      "numero": "123456",
      "serie": "1"
    },
    "contratante": {
      "rntrc": "055851544"
    },
    "emitente": {
      "cpf_cnpj": "10280806000134"
    },
    "contratado": {
      "cpf_cnpj": "29316596000468",
      "nome": "TRANSPORTADOR TESTE",
      "rntrc": "055851544"
    },
    "veiculos": [
      {
        "placa": "ABC1D23",
        "rntrc": "055851544"
      }
    ],
    "datas": {
      "inicio": "2026-04-05",
      "fim": "2026-04-05",
      "emissao": "2026-04-05T10:00:00-04:00",
      "cancelamento": null,
      "encerramento": null
    },
    "protocolos": {
      "emissao": "PROTOCOLO-EMISSAO",
      "cancelamento": null,
      "encerramento": null
    },
    "correlation_id": "01HY..."
  }
}
```

## Cancelamento de CIOT

### Endpoint

`POST /api/lancamento/ciot/{ciot_numero}/cancelar`

### Payload

```json
{
  "motivo": "Erro operacional"
}
```

### Regras de negocio

- O CIOT precisa existir localmente.
- O CIOT precisa estar em status cancelavel.
- Nao pode cancelar se ja estiver `ENCERRADO`.
- Nao pode cancelar se ja estiver `CANCELADO`.
- Nao pode cancelar se ja tiver sido fiscalizado pela ANTT.
- Deve validar prazo de cancelamento conforme tipo de viagem:
  - tipo `1`: ate cerca de `20%` do tempo total da viagem
  - tipo `3`: ate `5` dias da emissao
- Deve validar motivo obrigatorio.
- Deve validar status atual antes de chamar a ANTT.
- Deve persistir a transicao somente se a ANTT aceitar o cancelamento.

### Integracao ANTT

Operacao:

```text
CancelamentoOperacaoTransporte
```

Campos obrigatorios:

- `CodigoIdentificacaoOperacao`: CIOT com DV
- `MotivoCancelamento`

### Resposta de sucesso

```json
{
  "data": {
    "ciot_numero": "123456",
    "status": "CANCELADO",
    "protocolo_antt": "123456789"
  }
}
```

### Persistencia

Salvar:

- `status = CANCELADO`
- motivo do cancelamento
- data/hora do cancelamento
- protocolo ANTT do cancelamento
- payload/resposta da ANTT para auditoria

### Campos e validacoes do cancelamento

| Campo | Obrigatorio | Validacao |
| --- | --- | --- |
| `motivo` | Sim | string com texto util, sem apenas espacos |

Regras adicionais:

- normalizar `motivo` com `trim`
- rejeitar motivo generico vazio como `-`, `.`, `n/a` quando a operacao definir lista de bloqueio
- limitar tamanho maximo do motivo conforme coluna de banco e contrato ANTT
- persistir exatamente o motivo normalizado enviado para ANTT
- nao permitir cancelamento quando houver operacao de encerramento `INCERTO`
- nao permitir cancelamento quando o ultimo sync ANTT indicar fiscalizacao/bloqueio operacional
- se a ANTT responder que o CIOT ja esta cancelado, o backend deve consultar/reconciliar antes de mudar status local automaticamente

### Calculo de prazo de cancelamento

O calculo exato deve ser confirmado no contrato/regra vigente da ANTT antes do go-live. Como regra de produto neste PRD:

- tipo `1`: calcular duracao total entre `data_inicio` e `data_fim`; permitir cancelamento ate o limite percentual definido pela regra vigente
- tipo `3`: permitir cancelamento ate `5` dias apos emissao, se a regra vigente confirmar esse prazo
- quando faltar dado para calcular prazo, bloquear cancelamento automatico e exigir atuacao operacional
- registrar no evento os valores usados no calculo: tipo viagem, emissao, inicio, fim, limite calculado e data da solicitacao
- usar timezone de negocio configurada, preferencialmente `America/Cuiaba`, ou timezone padrao do app se diferente
- evitar comparacao usando apenas data quando a regra exigir data/hora

Mensagem quando faltar dado para validar prazo:

```json
{
  "message": "Nao foi possivel validar o prazo de cancelamento do CIOT."
}
```

## Encerramento de CIOT

### Endpoint

`POST /api/lancamento/ciot/{ciot_numero}/encerrar`

### Payload para tipo `1`

```json
{
  "peso_carga_total": 1000
}
```

### Payload para tipo `3`

```json
{
  "rotas": [
    {
      "codigo_municipio_origem": "5103403",
      "codigo_municipio_destino": "3550308",
      "codigo_natureza_carga": "0001",
      "peso_carga": 500,
      "quantidade_viagens": 1
    }
  ]
}
```

### Regras de negocio

- O CIOT precisa existir localmente.
- Nao pode encerrar se ja estiver `ENCERRADO`.
- Nao pode encerrar se ja estiver `CANCELADO`.
- Para tipo `1`:
  - `peso_carga_total` e obrigatorio
  - `rotas` nao deve ser exigido
- Para tipo `3`:
  - `rotas` e obrigatorio
  - `peso_carga_total` nao deve ser informado
- Deve validar coerencia da viagem e dados minimos obrigatorios.
- Deve persistir a transicao somente se a ANTT aceitar o encerramento.

### Integracao ANTT

Operacao:

```text
EncerramentoOperacaoTransporte
```

### Resposta de sucesso

```json
{
  "data": {
    "ciot_numero": "123456",
    "status": "ENCERRADO",
    "protocolo_antt": "987654321"
  }
}
```

### Persistencia

Salvar:

- `status = ENCERRADO`
- data/hora do encerramento
- dados finais da viagem
- protocolo ANTT do encerramento
- payload/resposta da ANTT para auditoria

### Campos e validacoes do encerramento

#### Tipo `1`

| Campo | Obrigatorio | Validacao |
| --- | --- | --- |
| `peso_carga_total` | Sim | numerico positivo, escala compativel com ANTT |
| `rotas` | Nao | deve ser rejeitado se informado, salvo decisao explicita em contrato |

#### Tipo `3`

| Campo | Obrigatorio | Validacao |
| --- | --- | --- |
| `rotas` | Sim | array com pelo menos uma rota |
| `rotas.*.codigo_municipio_origem` | Sim | codigo IBGE valido |
| `rotas.*.codigo_municipio_destino` | Sim | codigo IBGE valido |
| `rotas.*.codigo_natureza_carga` | Sim | codigo aceito pela ANTT |
| `rotas.*.peso_carga` | Sim | numerico positivo |
| `rotas.*.quantidade_viagens` | Sim | inteiro positivo |
| `peso_carga_total` | Nao | deve ser rejeitado |

Regras adicionais:

- o CIOT deve estar `EMITIDO`
- nao encerrar CIOT com cancelamento `INCERTO`
- nao encerrar CIOT com encerramento `INCERTO` anterior sem reconciliacao
- validar se as rotas finais sao coerentes com contratante, contratado e tipo de viagem declarados
- registrar snapshot dos dados finais em `dados_encerramento`
- se a ANTT responder que o CIOT ja esta encerrado, o backend deve consultar/reconciliar antes de mudar status local automaticamente
- retornar o protocolo de encerramento somente apos aceite confirmado

Mensagem para encerramento duplicado:

```json
{
  "message": "Nao e possivel encerrar CIOT ja encerrado."
}
```

## Resposta de sucesso

Status:

`201 Created`

Body:

```json
{
  "data": {
    "lancamento_uuid": "uuid-do-lancamento",
    "lancamento_item_uuids": [
      "uuid-do-item"
    ],
    "ciot_numero": "CIOT123456",
    "status": "EMITIDO",
    "inteiro_base": "123456",
    "protocolo_antt": "PROTOCOLO-ANTT",
    "tipo_operacao": "DECLARACAO"
  }
}
```

## Persistencia esperada

Ao emitir com sucesso, o backend deve persistir:

- lancamento principal
- itens de lancamento
- dados detalhados de CIOT
- informacoes de saldo
- rota
- produtos
- periodo da viagem
- beneficiario/contratado
- motorista
- referencias documentais
- veiculos
- resposta da integracao externa
- status atual do CIOT
- data de emissao
- data de cancelamento, quando houver
- data de encerramento, quando houver
- motivo de cancelamento, quando houver
- protocolos ANTT por operacao
- dados finais de encerramento, quando houver

O backend deve manter rastreabilidade suficiente para auditoria e reprocessamento operacional.

## Erros esperados

### Token invalido

```json
{
  "message": "Token invalido."
}
```

### Produto ausente

```json
{
  "message": "Produto de CIOT nao encontrado."
}
```

### Transportadora nao liberada

```json
{
  "message": "Transportadora não liberada para emissão de ciot."
}
```

### CIOT tipo 3 pendente

```json
{
  "message": "Nao pode haver CIOT pendente anterior para o mesmo contratado + contratante."
}
```

### Conflito de veiculos

```json
{
  "message": "Existe conflito de veiculos em CIOTs abertos."
}
```

### Duplicidade de CT-e

```json
{
  "message": "Ciot já existente para o número do CT-e."
}
```

### Falha ANTT

```json
{
  "message": "Falha ao declarar CIOT na ANTT."
}
```

### Cancelamento invalido por status

```json
{
  "message": "Nao e possivel cancelar CIOT encerrado."
}
```

### Encerramento invalido por status

```json
{
  "message": "Nao e possivel encerrar CIOT cancelado."
}
```

### Cancelamento fora do prazo

```json
{
  "message": "Prazo de cancelamento do CIOT expirado."
}
```

## Tratamento de erro ANTT

O backend deve normalizar erros ANTT para respostas API previsiveis.

### Formato interno de erro normalizado

```json
{
  "antt_codigo": "205",
  "antt_mensagem": "Mensagem retornada pela ANTT",
  "operacao": "DECLARACAO",
  "retryable": false
}
```

### Resposta API

Erros funcionais da ANTT devem retornar `422`:

```json
{
  "message": "Mensagem de negocio normalizada.",
  "errors": {
    "antt": [
      {
        "codigo": "205",
        "mensagem": "Mensagem retornada pela ANTT"
      }
    ]
  }
}
```

Falhas tecnicas devem retornar `503` quando a ANTT estiver indisponivel:

```json
{
  "message": "ANTT indisponivel no momento. Tente novamente mais tarde."
}
```

### Mapeamento inicial

| Codigo ANTT | Categoria API | HTTP | Retry |
| --- | --- | --- | --- |
| `205` | validacao funcional ANTT | `422` | Nao |
| `244` | validacao funcional ANTT | `422` | Nao |
| `270` | validacao funcional ANTT | `422` | Nao |
| timeout sem resposta | indisponibilidade | `503` | Sim, conforme politica |
| HTTP `502/503/504` | indisponibilidade | `503` | Sim, conforme politica |
| resposta malformada | erro tecnico de integracao | `502` | Nao automatico |

Regras:

- preservar codigo e mensagem original da ANTT em log de integracao
- expor ao cliente apenas mensagem segura
- nao expor XML/SOAP bruto, certificado, headers sensiveis ou tokens
- todos os erros ANTT devem ter correlation id

### Categorias de erro internas

| Categoria interna | Origem | HTTP sugerido | Exemplo de acao |
| --- | --- | --- | --- |
| `VALIDACAO_LOCAL` | FormRequest/action | `422` | corrigir payload antes de reenviar |
| `AUTORIZACAO` | middleware/contexto | `401`/`403` | revisar token, ability ou escopo |
| `CONFLITO_IDEMPOTENTE` | repository/idempotencia | `409` | consultar operacao existente |
| `ANTT_FUNCIONAL` | resposta de negocio ANTT | `422` | corrigir dados ou regra operacional |
| `ANTT_INDISPONIVEL` | timeout/rede/502/503/504 | `503` | tentar depois ou reconciliar |
| `ANTT_RESPOSTA_INVALIDA` | parser/mapper | `502` | acionar suporte tecnico |
| `CONFIGURACAO_INCOMPLETA` | config/secrets/certificado | `500`/`503` | corrigir ambiente antes de nova tentativa |
| `ESTADO_INVALIDO` | maquina de estados | `422` | consultar status atual |

### Regras para resposta segura

- resposta externa nao deve incluir stack trace, classe de exception ou payload bruto
- resposta externa pode incluir `correlation_id`
- logs internos podem incluir classe tecnica da falha sem segredo
- payloads armazenados devem passar por sanitizacao antes de persistir
- XML/SOAP bruto so pode ser armazenado se houver sanitizacao e decisao explicita de seguranca
- erro de certificado deve informar indisponibilidade/configuracao, nao caminho local nem senha
- erro de permissao nao deve confirmar existencia de CIOT fora do escopo do token

### Sanitizacao obrigatoria

Campos ou padroes que devem ser removidos/mascarados em logs e eventos:

- `Authorization`
- bearer token completo
- hash do token de integracao, salvo identificador interno necessario
- senha de certificado
- chave privada
- conteudo bruto do certificado
- headers de cookie
- CPF/CNPJ completo quando nao for necessario para diagnostico
- telefone completo quando nao for necessario para diagnostico
- payload ANTT bruto com dados pessoais alem do minimo operacional

Formato sugerido para mascaramento:

| Tipo | Exemplo original | Exemplo mascarado |
| --- | --- | --- |
| CPF | `12345678901` | `123******01` |
| CNPJ | `10280806000134` | `1028********34` |
| Telefone | `67999999999` | `679*****999` |
| Token | `abcdef...` | `token_redacted` |

## Idempotencia e duplicidade

A emissao de CIOT precisa ser segura contra retry e timeout.

### Chave idempotente

O backend deve aceitar ou derivar uma chave operacional idempotente.

Ordem recomendada:

1. header `Idempotency-Key`, quando enviado pelo integrador
2. chave derivada por:
   - transportadora contratante
   - emitente
   - documento tipo
   - documento numero
   - documento serie
   - contratado

### Regras

- nao emitir dois CIOTs para a mesma chave idempotente
- em retry com mesma chave e mesma carga, retornar o resultado ja conhecido
- em retry com mesma chave e payload diferente, retornar `409`
- em timeout apos chamada ANTT, marcar operacao como `PENDENTE`/incerta e exigir consulta antes de nova declaracao
- bloquear nova emissao enquanto houver CIOT `PENDENTE` para a mesma chave operacional
- manter lock transacional durante reserva de sequencial e criacao do registro local

### Resposta para conflito idempotente

```json
{
  "message": "Ja existe uma operacao CIOT em andamento para esta chave operacional."
}
```

### Canonicalizacao do payload para idempotencia

Para comparar retries com seguranca, o `payload_hash` deve ser calculado sobre uma representacao canonica do payload de entrada.

Regras recomendadas:

- remover campos volateis que nao alteram a operacao, como `X-Correlation-Id` e metadados de transporte HTTP
- preservar campos que mudam o contrato juridico/operacional, como documento, veiculos, contratado, rota, datas e valores
- normalizar CPF/CNPJ, RNTRC, placa e CEP para formato sem mascara antes do hash
- normalizar strings com `trim`
- normalizar `tipo_produto`, `documento.tipo` e placas para uppercase
- normalizar datas para `YYYY-MM-DD`
- normalizar valores monetarios para escala decimal fixa, preferencialmente centavos ou string decimal com duas casas
- ordenar chaves de objetos recursivamente
- ordenar arrays somente quando a ordem nao tiver significado; em `pagamento.valores` a chave funcional deve ser `tipo`
- gerar hash com algoritmo estavel, exemplo `sha256`

Campos minimos para chave derivada quando `Idempotency-Key` nao for enviado:

| Campo | Normalizacao |
| --- | --- |
| contratante | `contratante_transportadora_uuid` ou CPF/CNPJ normalizado |
| emitente | CPF/CNPJ normalizado |
| documento tipo | uppercase |
| documento numero | trim sem mascara adicional |
| documento serie | trim ou vazio |
| contratado | CPF/CNPJ normalizado |
| tipo viagem | inteiro/string canonica |

Mensagem para mesma chave e payload diferente:

```json
{
  "message": "A chave de idempotencia ja foi usada com payload diferente."
}
```

### Idempotencia por operacao posterior

Cancelamento e encerramento tambem devem ser idempotentes:

- chave de cancelamento: `ciot_numero + CANCELAMENTO + hash(motivo normalizado)`
- chave de encerramento tipo `1`: `ciot_numero + ENCERRAMENTO + hash(peso_carga_total)`
- chave de encerramento tipo `3`: `ciot_numero + ENCERRAMENTO + hash(rotas canonicas)`
- retry com mesmo payload e operacao ja concluida deve retornar o snapshot persistido
- retry com mesmo CIOT e payload diferente apos conclusao deve retornar erro de estado ou conflito, conforme regra da operacao
- timeout de cancelamento/encerramento deve gerar estado tecnico `INCERTO` para aquela operacao, sem alterar `status` para final ate conciliacao

### Locking e concorrencia

Regras minimas para evitar corrida:

- criar ou consultar idempotencia dentro de transacao curta
- reservar sequencial dentro da mesma transacao curta ou em transacao imediatamente anterior, com lock de linha
- usar `SELECT ... FOR UPDATE` ou metodo equivalente do query builder/Eloquent no registro de sequencial
- garantir unique constraint em `idempotency_key`
- garantir unique constraint em `ciot_numero`
- garantir unique constraint em `codigo_ipef + sequencial`
- bloquear conflito de placa com indice/consulta consistente antes de chamada ANTT
- nao segurar lock enquanto aguarda resposta da ANTT
- em caso de violacao de unique constraint, recarregar registro existente e aplicar regra idempotente ao inves de retornar erro tecnico generico

## Observabilidade e operacao

Todas as chamadas ANTT devem gerar registro de integracao auditavel.

### Log de integracao

Registrar:

- correlation id
- operacao ANTT
- CIOT
- transportadora contratante
- emitente
- status local antes/depois
- payload normalizado sem dados sensiveis
- codigo HTTP/tecnico
- codigo/mensagem ANTT
- protocolo ANTT
- tempo de resposta
- numero da tentativa
- resultado:
  - sucesso
  - erro funcional
  - erro tecnico
  - timeout
  - pendente de reconciliacao

### Rastreabilidade operacional

O backoffice deve conseguir localizar uma operacao por:

- `ciot_numero`
- `lancamento_uuid`
- documento principal
- protocolo ANTT
- contratante
- contratado
- placa
- correlation id

### Reprocessamento

Reprocessamento deve ser controlado e auditado:

- permitir consulta/reconciliacao de CIOT `PENDENTE`
- nao permitir redeclaracao automatica sem validar ANTT/local
- registrar usuario ou token de integracao que solicitou reprocessamento
- preservar historico de tentativas

## Modelo de dados proposto

O modelo abaixo deve ser tratado como alvo tecnico para implementacao do ciclo completo. Ele nao descreve integralmente o schema atual.

### Modelo atual

A primeira versao persiste os dados de integracao em `lancamento.lancamento_integracao`, vinculada a `lancamento.lancamento`.

Campos atuais principais:

- `lancamento_uuid`
- `integracao_acesso_uuid`
- `contratante_transportadora_uuid`
- `contratante_rntrc`
- `numero_integracao`
- `numero_base_integracao`
- `protocolo_integracao`
- `tipo_operacao_integracao`
- `payload_entrada_json`
- `payload_resposta_json`

Limites do modelo atual para o ciclo completo:

- nao possui `status` operacional canonico do CIOT
- nao possui `status_integracao`
- nao possui `idempotency_key`
- nao possui `correlation_id`
- nao separa protocolos de emissao, cancelamento e encerramento
- nao possui tabela de eventos imutaveis
- nao possui tabela de sequencial CIOT

O modelo alvo pode evoluir a tabela generica atual ou criar tabelas especializadas, desde que preserve compatibilidade com o fluxo padrao de lancamento.

### Estrategia de evolucao do modelo

Opcoes consideradas:

| Opcao | Vantagem | Risco | Recomendacao |
| --- | --- | --- | --- |
| Evoluir `lancamento.lancamento_integracao` | menor numero de tabelas novas | tabela generica fica sobrecarregada e com regras especificas de CIOT | usar apenas como compatibilidade/auditoria legada |
| Criar `ciot_operacoes` e eventos | estado canonico claro e auditavel | exige migrations e backfill opcional | recomendado para ciclo completo |
| Criar somente eventos sem tabela principal | historico rico | consultas operacionais ficam caras e complexas | nao recomendado como fonte primaria |
| Criar tabela de idempotencia separada | bloqueio transacional mais explicito | mais uma tabela para manter | recomendado se a action ficar complexa |

Decisao recomendada:

- criar `lancamento.ciot_operacoes` como fonte primaria de estado CIOT
- criar `lancamento.ciot_operacao_eventos` para historico imutavel
- criar `lancamento.ciot_sequenciais` para reserva concorrente
- manter `lancamento.lancamento_integracao` como registro de integracao legado e/ou espelho tecnico enquanto houver dependencia existente
- usar backfill opcional para registros antigos, sem bloquear a entrega de novos endpoints

### Plano de migracao incremental

1. Criar tabelas novas sem remover colunas/tabelas atuais.
2. Adicionar models, enums e repository sem alterar comportamento da rota atual.
3. Fazer a emissao nova gravar tanto o legado necessario quanto `ciot_operacoes`.
4. Ativar leitura de consulta local a partir de `ciot_operacoes`.
5. Criar comandos ou jobs de backfill para registros historicos em `lancamento.lancamento_integracao`.
6. Validar quantidade de registros migrados, duplicidades e inconsistencias.
7. Somente depois de estabilizar, decidir se o legado continua como historico ou se passa a ser somente tabela auxiliar.

### Backfill de dados historicos

O backfill deve ser explicito e auditavel.

Campos derivaveis de `lancamento.lancamento_integracao`:

- `lancamento_uuid`
- `integracao_acesso_uuid`
- `contratante_transportadora_uuid`
- `contratante_rntrc`
- `ciot_numero` a partir de `numero_integracao`
- `ciot_base` a partir de `numero_base_integracao`
- `protocolo_antt_emissao` a partir de `protocolo_integracao`
- `payload_original` a partir de `payload_entrada_json`
- `resposta_antt_emissao` a partir de `payload_resposta_json`

Campos que podem exigir inferencia ou fallback:

- `status`, inicialmente `EMITIDO` quando houver `numero_integracao` e protocolo de emissao
- `status_integracao`, inicialmente `SUCESSO` quando houver resposta aceita
- `idempotency_key`, derivada dos dados disponiveis ou preenchida com chave tecnica `legacy:{lancamento_uuid}`
- `payload_hash`, calculado do payload legado sanitizado
- `correlation_id`, gerado no backfill se nao existir
- `codigo_ipef`, `sequencial` e `ciot_dv`, somente se puderem ser extraidos do numero com regra confirmada

Regras:

- backfill nao deve chamar ANTT por padrao
- registros ambiguos devem ficar em relatorio de pendencias
- backfill deve ser idempotente
- nenhuma linha historica deve ser removida
- executar primeiro em ambiente de homologacao/staging com snapshot de banco

### Tabela principal de CIOT

Sugestao: `lancamento.ciot_operacoes`

Responsabilidade:

- armazenar o estado canonico do CIOT
- vincular o CIOT ao lancamento criado pelo fluxo padrao
- manter chaves de consulta e idempotencia
- manter snapshots minimos dos dados usados na declaracao

Campos sugeridos:

| Campo | Tipo | Obrigatorio | Observacao |
| --- | --- | --- | --- |
| `uuid` | uuid | Sim | Identificador publico interno |
| `lancamento_uuid` | uuid | Sim | FK para `lancamento.lancamento` ou tabela equivalente |
| `lancamento_item_uuid` | uuid | Nao | FK para item quando o detalhe ficar no item |
| `ciot_numero` | string | Sim | Codigo identificacao operacao com DV |
| `ciot_base` | string | Sim | Codigo IPEF + sequencial, sem DV, quando aplicavel |
| `ciot_dv` | string | Sim | Digito verificador Luhn mod10 |
| `codigo_ipef` | string | Sim | Codigo IPEF usado no ambiente |
| `sequencial` | bigint | Sim | Sequencial reservado para o CIOT |
| `tipo_operacao_transporte` | string | Sim | `1` ou `3` |
| `status` | string | Sim | `PENDENTE`, `EMITIDO`, `CANCELADO`, `ENCERRADO` |
| `status_integracao` | string | Sim | `NAO_ENVIADO`, `ENVIANDO`, `SUCESSO`, `ERRO_FUNCIONAL`, `ERRO_TECNICO`, `INCERTO` |
| `idempotency_key` | string | Sim | Chave enviada ou derivada |
| `payload_hash` | string | Sim | Hash canonico do payload recebido |
| `correlation_id` | string | Sim | Rastreamento ponta a ponta |
| `contratante_pessoa_uuid` | uuid | Sim | Pessoa contratante no dominio interno |
| `emitente_transportadora_uuid` | uuid | Sim | Transportadora emitente/autorizada |
| `contratado_documento` | string | Sim | CPF/CNPJ do contratado |
| `motorista_documento` | string | Nao | CPF do motorista quando existir |
| `documento_tipo` | string | Sim | Ex.: `CTE`, `MDFE`, `OUTRO` |
| `documento_numero` | string | Sim | Documento principal da viagem |
| `documento_serie` | string | Nao | Serie quando aplicavel |
| `veiculos_placas` | jsonb | Sim | Lista normalizada de placas |
| `protocolo_antt_emissao` | string | Nao | Protocolo de declaracao |
| `protocolo_antt_cancelamento` | string | Nao | Protocolo de cancelamento |
| `protocolo_antt_encerramento` | string | Nao | Protocolo de encerramento |
| `motivo_cancelamento` | text | Nao | Motivo informado no cancelamento |
| `dados_encerramento` | jsonb | Nao | Peso total ou rotas finais |
| `payload_original` | jsonb | Sim | Payload interno recebido, sanitizado |
| `payload_antt_emissao` | jsonb | Nao | Payload enviado para ANTT, sanitizado |
| `resposta_antt_emissao` | jsonb | Nao | Resposta normalizada da ANTT |
| `resposta_antt_cancelamento` | jsonb | Nao | Resposta normalizada da ANTT |
| `resposta_antt_encerramento` | jsonb | Nao | Resposta normalizada da ANTT |
| `erro_antt_ultimo` | jsonb | Nao | Ultimo erro normalizado |
| `emitido_em` | timestamp | Nao | Data/hora da emissao aceita |
| `cancelado_em` | timestamp | Nao | Data/hora do cancelamento aceito |
| `encerrado_em` | timestamp | Nao | Data/hora do encerramento aceito |
| `ultimo_sync_antt_em` | timestamp | Nao | Ultima consulta/reconciliacao |
| `created_by_user_uuid` | uuid | Nao | Usuario interno, quando houver |
| `created_by_token_uuid` | uuid | Nao | Token de integracao, quando houver |
| `created_at` | timestamp | Sim | Auditoria |
| `updated_at` | timestamp | Sim | Auditoria |
| `deleted_at` | timestamp | Nao | Soft delete, se padrao do modulo exigir |

Indices e constraints obrigatorios:

- unico em `ciot_numero`
- unico em `idempotency_key`
- unico em `codigo_ipef + sequencial`
- indice em `status`
- indice em `status_integracao`
- indice em `contratante_pessoa_uuid`
- indice em `emitente_transportadora_uuid`
- indice em `contratado_documento`
- indice GIN ou normalizado para consulta por placa, se PostgreSQL/jsonb for usado
- indice em `documento_tipo + documento_numero + documento_serie + contratante_pessoa_uuid`

### Tabela de eventos/historico

Sugestao: `lancamento.ciot_operacao_eventos`

Responsabilidade:

- preservar historico imutavel de transicoes
- registrar tentativas de integracao
- permitir auditoria operacional

Campos sugeridos:

| Campo | Tipo | Obrigatorio | Observacao |
| --- | --- | --- | --- |
| `uuid` | uuid | Sim | Identificador do evento |
| `ciot_operacao_uuid` | uuid | Sim | FK para operacao CIOT |
| `correlation_id` | string | Sim | Mesmo id da operacao/tentativa |
| `evento` | string | Sim | Ex.: `CRIADO`, `DECLARACAO_SOLICITADA`, `DECLARACAO_ACEITA`, `CANCELAMENTO_ACEITO` |
| `status_anterior` | string | Nao | Status antes da transicao |
| `status_novo` | string | Nao | Status depois da transicao |
| `operacao_antt` | string | Nao | `DECLARACAO`, `CONSULTA`, `CANCELAMENTO`, `ENCERRAMENTO` |
| `codigo_antt` | string | Nao | Codigo funcional retornado |
| `mensagem_antt` | text | Nao | Mensagem funcional retornada |
| `protocolo_antt` | string | Nao | Protocolo retornado |
| `http_status` | integer | Nao | Status tecnico, quando houver |
| `duracao_ms` | integer | Nao | Tempo de resposta |
| `tentativa` | integer | Sim | Numero da tentativa |
| `request_sanitizado` | jsonb | Nao | Sem token/certificado/senhas |
| `response_sanitizado` | jsonb | Nao | Sem dados sensiveis desnecessarios |
| `erro_tecnico` | text | Nao | Classe/mensagem tecnica segura |
| `ator_tipo` | string | Sim | `USER`, `INTEGRATION_TOKEN`, `JOB`, `SYSTEM` |
| `ator_uuid` | uuid | Nao | Usuario/token quando aplicavel |
| `created_at` | timestamp | Sim | Data do evento |

### Tabela de sequenciais

Sugestao: `lancamento.ciot_sequenciais`

Responsabilidade:

- garantir reserva concorrente do sequencial
- separar ambiente e codigo IPEF

Campos sugeridos:

| Campo | Tipo | Obrigatorio | Observacao |
| --- | --- | --- | --- |
| `uuid` | uuid | Sim | Identificador |
| `ambiente` | string | Sim | `homologacao`, `producao` |
| `codigo_ipef` | string | Sim | Codigo IPEF do ambiente |
| `ultimo_sequencial` | bigint | Sim | Ultimo numero reservado |
| `updated_at` | timestamp | Sim | Auditoria |

Constraint:

- unico em `ambiente + codigo_ipef`

Regra de concorrencia:

- reservar sequencial dentro de transacao curta usando lock de linha
- persistir o registro `PENDENTE` antes da chamada externa
- nao manter transacao aberta durante chamada ANTT
- ao falhar tecnicamente antes de envio, manter registro como `PENDENTE` ou `ERRO_TECNICO` conforme ponto da falha
- ao timeout depois do envio, marcar `status_integracao = INCERTO`

### Tabela de locks/idempotencia, se separada

Se o projeto preferir separar idempotencia da operacao principal, criar `lancamento.ciot_idempotencias`.

Campos minimos:

- `idempotency_key`
- `payload_hash`
- `ciot_operacao_uuid`
- `status`
- `expires_at`
- `created_at`
- `updated_at`

Mesmo usando tabela separada, `ciot_operacoes.idempotency_key` deve continuar preenchido para rastreabilidade.

## Configuracoes e variaveis de ambiente

As configuracoes devem ficar em `config/services.php` ou arquivo de config dedicado, lendo variaveis `.env`.

### ANTT atual

| Variavel | Exemplo | Obrigatorio | Observacao |
| --- | --- | --- | --- |
| `ANTT_BASE_URL` | `https://...` | Sim | Endpoint base ANTT usado por `config/services.php` |
| `ANTT_TIMEOUT` | `30` | Sim | Timeout total atual |
| `ANTT_CONNECT_TIMEOUT` | `10` | Sim | Timeout de conexao atual |
| `ANTT_CERT_PATH` | `/run/secrets/cert.pem` | Sim em prod | Certificado fora do repo |
| `ANTT_KEY_PATH` | `/run/secrets/key.pem` | Sim em prod | Chave privada fora do repo |
| `ANTT_CA_PATH` | `/run/secrets/ca.pem` | Sim em prod | CA bundle confiavel |
| `ANTT_VERIFY_SSL` | `true` | Sim | Validacao TLS do servidor |

### ANTT alvo para ciclo completo

| Variavel | Exemplo | Obrigatorio | Observacao |
| --- | --- | --- | --- |
| `ANTT_CIOT_ENABLED` | `true` | Sim | Liga/desliga chamada real, caso seja necessario feature flag dedicada |
| `ANTT_CIOT_ENV` | `homologacao` | Sim | `homologacao` ou `producao` |
| `ANTT_CIOT_RETRY_MAX` | `2` | Sim | Tentativas adicionais para falhas transientes |
| `ANTT_CIOT_RETRY_BACKOFF_MS` | `500,1500` | Sim | Backoff progressivo |
| `ANTT_CIOT_CERT_ALIAS` | `antt-a1-prod-2026` | Sim em prod | Identificador nao sensivel do certificado |
| `ANTT_CIOT_LOG_PAYLOADS` | `false` | Nao | Em prod, manter sanitizado |

Se o projeto migrar para variaveis `ANTT_CIOT_*`, a alteracao deve ser feita junto com `config/services.php` para evitar drift entre documentacao e runtime.

### Geracao CIOT

| Variavel | Exemplo | Obrigatorio | Observacao |
| --- | --- | --- | --- |
| `CIOT_IPEF_CODIGO` | `12345678` | Sim | Codigo oficial por ambiente |
| `CIOT_SEQUENCIAL_DIGITOS` | `9` | Sim | Sequencial com padding a esquerda |
| `CIOT_IDEMPOTENCY_TTL_DAYS` | `30` | Sim | Retencao da chave idempotente |
| `CIOT_RECONCILIATION_ENABLED` | `true` | Nao | Habilita job de conciliacao |
| `CIOT_RECONCILIATION_DELAY_MINUTES` | `5` | Nao | Delay para consultar status incerto |

### Feature flags recomendadas

- `CIOT_GATEWAY_MODE=mock|antt`
- `CIOT_ALLOW_CANCELAMENTO=true|false`
- `CIOT_ALLOW_ENCERRAMENTO=true|false`
- `CIOT_ALLOW_CONSULTA_ANTT=true|false`

Em producao, o modo `mock` nao deve ser permitido para rotas reais.

### Configuracao de produto e preset de abilities

O preset de produto `CIOT` deve evoluir junto com as rotas novas.

Estado atual:

```php
[
    'produto_codigo' => 'CIOT',
    'abilities' => ['lancamento.ciot.store'],
]
```

Estado alvo quando o ciclo completo estiver disponivel:

```php
[
    'produto_codigo' => 'CIOT',
    'abilities' => [
        'lancamento.ciot.store',
        'lancamento.ciot.read',
        'lancamento.ciot.cancel',
        'lancamento.ciot.close',
    ],
]
```

Regras:

- nao adicionar ability antes da rota correspondente estar protegida e testada
- permitir tokens com subconjunto de abilities para integradores que so emitem ou so consultam
- registrar abilities emitidas no momento da geracao do token
- alteracao de abilities de token existente deve exigir nova geracao de token ou fluxo explicito de rotacao
- documentar no Postman quais requests exigem cada ability

## Contratos HTTP detalhados

### Autenticacao e autorizacao

A emissao atual de CIOT usa o middleware `integracao.access:CIOT,lancamento.ciot.store`.

Esse middleware aceita:

- usuario interno autenticado via Sanctum
- token central de integracao vinculado a `lancamento.integracao_tokens`

Para as rotas futuras de consulta, cancelamento e encerramento, o mesmo padrao deve ser reutilizado com autorizacoes especificas por operacao, mantendo o controller livre de regra de autenticacao.

Autorizacoes sugeridas para token de integracao:

| Rota | Autorizacao |
| --- | --- |
| `POST /api/lancamento/ciot` | produto `CIOT` vinculado ao token central |
| `GET /api/lancamento/ciot/{ciot_numero}` | leitura de CIOT alvo |
| `POST /api/lancamento/ciot/{ciot_numero}/cancelar` | cancelamento de CIOT alvo |
| `POST /api/lancamento/ciot/{ciot_numero}/encerrar` | encerramento de CIOT alvo |

O token de integracao tambem precisa estar vinculado a:

- transportadora contratante autorizada
- produto `CIOT`
- status ativo

Observacao: o middleware ainda recebe o argumento `lancamento.ciot.store`, mas a regra nova de token central valida o produto vinculado ao token, nao uma ability Sanctum do token legado.

### Headers suportados

```http
Authorization: Bearer {token}
Content-Type: application/json
Accept: application/json
Idempotency-Key: chave-opcional-do-integrador
X-Correlation-Id: id-opcional-do-integrador
```

Regras:

- `Authorization`, `Content-Type` e `Accept` sao suportados pelo fluxo atual
- `Idempotency-Key` e `X-Correlation-Id` sao alvo do ciclo completo
- no estado alvo, se `X-Correlation-Id` nao for enviado, o backend gera um
- no estado alvo, se `Idempotency-Key` nao for enviado na emissao, o backend deriva uma chave operacional
- cancelamento e encerramento devem ser idempotentes por `ciot_numero + operacao + payload_hash`

### Status HTTP padrao

| Caso | HTTP |
| --- | --- |
| Emissao aceita | `201` |
| Consulta encontrada | `200` |
| Cancelamento aceito | `200` |
| Encerramento aceito | `200` |
| Validacao local | `422` |
| Erro funcional ANTT | `422` |
| Conflito idempotente | `409` |
| CIOT nao encontrado | `404` |
| Sem ability/permissao | `403` |
| Token ausente/invalido | `401` |
| ANTT indisponivel | `503` |
| Resposta ANTT malformada | `502` |

### Formato de erro padrao

```json
{
  "message": "Mensagem segura para o consumidor.",
  "correlation_id": "01HY...",
  "errors": {
    "campo": [
      "Mensagem de validacao."
    ]
  }
}
```

Quando houver erro ANTT:

```json
{
  "message": "Falha funcional retornada pela ANTT.",
  "correlation_id": "01HY...",
  "errors": {
    "antt": [
      {
        "codigo": "205",
        "mensagem": "Mensagem normalizada da ANTT",
        "operacao": "DECLARACAO"
      }
    ]
  }
}
```

## Sequencias operacionais

### Emissao com sucesso

1. Receber payload e gerar `correlation_id`.
2. Validar contrato no `FormRequest`.
3. Validar token/contexto de integracao.
4. Validar produto `CIOT`.
5. Validar transportadora, emitente, contratado, motorista, veiculos, rota, documentos e pagamento.
6. Construir chave idempotente e hash canonico do payload.
7. Abrir transacao curta.
8. Verificar idempotencia e conflitos de CIOT aberto.
9. Reservar sequencial com lock.
10. Gerar `ciot_numero` com DV Luhn mod10.
11. Criar registro local `PENDENTE` e evento `CRIADO`.
12. Persistir lancamento pelo fluxo padrao, se o desenho final exigir persistencia antes da ANTT.
13. Encerrar transacao curta.
14. Montar payload ANTT por mapper.
15. Chamar ANTT.
16. Em caso de aceite, abrir nova transacao.
17. Atualizar status para `EMITIDO`.
18. Salvar protocolo, payload/resposta sanitizados e evento `DECLARACAO_ACEITA`.
19. Retornar `201`.

Observacao:

- chamada externa nao deve ocorrer dentro de transacao longa com locks de sequencial
- se o core atual de lancamento exigir atomicidade com itens, criar primeiro uma operacao CIOT `PENDENTE` e reconciliar estado do lancamento depois da resposta

### Emissao com timeout apos envio

1. ANTT nao responde dentro do timeout.
2. Backend registra evento `DECLARACAO_TIMEOUT`.
3. Operacao fica `PENDENTE` com `status_integracao = INCERTO`.
4. Retorno ao cliente deve informar indisponibilidade/reconciliacao, sem gerar novo CIOT.
5. Job ou consulta manual deve chamar `ConsultarCIOTGerado`.
6. Se ANTT confirmar CIOT, atualizar para `EMITIDO`.
7. Se ANTT nao reconhecer e regra operacional permitir, marcar como `ERRO_TECNICO` e liberar nova tentativa controlada.

### Cancelamento

1. Localizar CIOT por `ciot_numero`.
2. Validar permissao do token/usuario sobre contratante/emitente.
3. Validar status cancelavel.
4. Validar prazo de cancelamento por tipo.
5. Validar se ha indicador local de fiscalizacao ANTT.
6. Registrar evento `CANCELAMENTO_SOLICITADO`.
7. Chamar `CancelamentoOperacaoTransporte`.
8. Em aceite, atualizar para `CANCELADO`.
9. Salvar motivo, protocolo e timestamp.
10. Registrar evento `CANCELAMENTO_ACEITO`.
11. Retornar `200`.

### Encerramento

1. Localizar CIOT por `ciot_numero`.
2. Validar permissao do token/usuario.
3. Validar status encerravel.
4. Validar payload conforme tipo `1` ou `3`.
5. Validar coerencia com dados declarados na emissao.
6. Registrar evento `ENCERRAMENTO_SOLICITADO`.
7. Chamar `EncerramentoOperacaoTransporte`.
8. Em aceite, atualizar para `ENCERRADO`.
9. Salvar dados finais, protocolo e timestamp.
10. Registrar evento `ENCERRAMENTO_ACEITO`.
11. Retornar `200`.

### Consulta

1. Localizar CIOT localmente.
2. Validar permissao do token/usuario.
3. Retornar snapshot local por padrao.
4. Se a rota aceitar parametro de sincronizacao, exemplo `?sync_antt=true`, chamar `ConsultarCIOTGerado`.
5. Atualizar status local apenas se a transicao for valida e auditada.
6. Registrar evento de consulta externa quando houver chamada ANTT.

## Validacoes detalhadas

### Emissao

Validacoes locais obrigatorias:

- `tipo_produto = CIOT`
- `tipo_operacao_transporte` em `1`, `3`
- contratante existe e esta autorizado
- emitente existe e esta autorizado
- contratado possui CPF/CNPJ valido
- motorista possui CPF valido quando obrigatorio pelo tipo
- placa em formato valido
- veiculos sem duplicidade no payload
- rota possui municipio origem e destino validos por codigo IBGE
- natureza da carga informada quando exigida
- dados de pagamento coerentes com a formula do produto
- documento principal possui tipo e numero
- CT-e nao duplicado quando o documento for CT-e
- nao ha CIOT `PENDENTE` para a mesma chave operacional
- nao ha conflito de placa em CIOT aberto quando a regra local exigir

### Cancelamento

Validacoes locais obrigatorias:

- CIOT existe
- status atual e `EMITIDO`
- nao esta `ENCERRADO`
- nao esta `CANCELADO`
- motivo tem texto util
- prazo ANTT nao expirou
- nao existe indicador local de fiscalizacao ANTT
- token/usuario tem permissao sobre o CIOT

### Encerramento

Validacoes locais obrigatorias:

- CIOT existe
- status atual e `EMITIDO`
- nao esta `CANCELADO`
- nao esta `ENCERRADO`
- tipo `1` exige `peso_carga_total`
- tipo `3` exige `rotas`
- tipo `3` nao aceita `peso_carga_total`
- rotas possuem origem, destino, natureza de carga, peso e quantidade de viagens
- peso e quantidade sao positivos
- dados finais sao coerentes com dados da emissao
- token/usuario tem permissao sobre o CIOT

## DTOs internos recomendados

### `CiotDeclaracaoData`

Campos principais:

- `correlation_id`
- `idempotency_key`
- `tipo_operacao_transporte`
- `codigo_identificacao_operacao`
- `contratante`
- `emitente`
- `contratado`
- `motorista`
- `veiculos`
- `rota`
- `documentos`
- `pagamento`
- `carga`
- `periodo_viagem`
- `payload_original`

### `CiotCancelamentoData`

Campos principais:

- `correlation_id`
- `ciot_numero`
- `motivo`
- `solicitante`

### `CiotEncerramentoData`

Campos principais:

- `correlation_id`
- `ciot_numero`
- `tipo_operacao_transporte`
- `peso_carga_total`
- `rotas`
- `solicitante`

### `CiotAnttResult`

Campos principais:

- `success`
- `operacao`
- `ciot_numero`
- `protocolo_antt`
- `status_antt`
- `codigo_antt`
- `mensagem_antt`
- `payload_resposta_normalizado`
- `retryable`

## Estrutura de codigo recomendada

Seguir `Controller -> FormRequest -> Action -> Repository -> Model`.

Sugestao de arquivos:

- `app/Http/Controllers/Lancamento/Ciot/CiotController.php`
- `app/Http/Requests/Lancamento/Ciot/EmitCiotRequest.php`
- `app/Http/Requests/Lancamento/Ciot/CancelCiotRequest.php`
- `app/Http/Requests/Lancamento/Ciot/CloseCiotRequest.php`
- `app/Actions/Lancamento/Ciot/EmitCiotAction.php`
- `app/Actions/Lancamento/Ciot/ConsultarCiotAction.php`
- `app/Actions/Lancamento/Ciot/CancelarCiotAction.php`
- `app/Actions/Lancamento/Ciot/EncerrarCiotAction.php`
- `app/Actions/Lancamento/Ciot/GerarNumeroCiotAction.php`
- `app/Actions/Lancamento/Ciot/ReconciliarCiotAction.php`
- `app/Repositories/Lancamento/Ciot/CiotRepository.php`
- `app/Models/Lancamento/CiotOperacao.php`
- `app/Models/Lancamento/CiotOperacaoEvento.php`
- `app/Services/Lancamento/Ciot/Contracts/CiotGatewayInterface.php`
- `app/Services/Lancamento/Ciot/AnttCiotGateway.php`
- `app/Services/Lancamento/Ciot/AnttHttpClient.php`
- `app/Services/Lancamento/Ciot/Support/AnttPayloadMapper.php`
- `app/Services/Lancamento/Ciot/Support/AnttResponse.php`
- `app/Services/Lancamento/Ciot/SimulatedCiotGateway.php`
- `app/Enums/Lancamento/CiotStatus.php`
- `app/Enums/Lancamento/CiotIntegracaoStatus.php`

Rotas em `routes/api/api_lancamento.php`:

```php
Route::prefix('ciot')->group(function () {
    Route::post('/', [CiotController::class, 'store'])
        ->middleware('integracao.access:CIOT,lancamento.ciot.store');
    Route::get('{ciot_numero}', [CiotController::class, 'show'])
        ->middleware('integracao.access:CIOT,lancamento.ciot.read');
    Route::post('{ciot_numero}/cancelar', [CiotController::class, 'cancel'])
        ->middleware('integracao.access:CIOT,lancamento.ciot.cancel');
    Route::post('{ciot_numero}/encerrar', [CiotController::class, 'close'])
        ->middleware('integracao.access:CIOT,lancamento.ciot.close');
});
```

As rotas especificas devem ser declaradas antes de qualquer rota variavel que possa capturar o mesmo caminho.

## Segurança e LGPD

Dados sensiveis envolvidos:

- CPF/CNPJ
- dados de motorista
- dados de contratado
- documentos fiscais
- certificado digital
- token de integracao

Requisitos:

- mascarar CPF/CNPJ em logs de aplicacao quando o valor completo nao for necessario
- nunca logar bearer token
- nunca logar certificado, senha ou chave privada
- armazenar payload ANTT sanitizado
- restringir consulta de CIOT ao dono operacional do registro
- manter auditoria de usuario/token em todas as operacoes
- aplicar rate limit em token de integracao quando exposto para parceiros
- retornar mensagens sem vazar informacao de outra transportadora

Exemplo:

- se CIOT existe, mas pertence a outra transportadora, retornar `404` ou `403` conforme padrao de seguranca adotado pelo projeto
- a decisao deve ser consistente em todas as rotas

## Jobs e conciliacao

### `ReconciliarCiotPendenteJob`

Responsabilidade:

- consultar CIOTs com `status_integracao = INCERTO`
- chamar `ConsultarCIOTGerado`
- atualizar status local conforme resposta
- registrar evento de reconciliacao

Politica:

- primeira tentativa apos `CIOT_RECONCILIATION_DELAY_MINUTES`
- novas tentativas com backoff progressivo
- maximo de tentativas configuravel
- apos limite, manter pendencia para atuacao operacional

### `VerificarCertificadoAnttJob`

Responsabilidade:

- validar validade do certificado configurado
- gerar alerta operacional antes do vencimento
- registrar status de saude da integracao

Janelas recomendadas de alerta:

- 30 dias antes do vencimento
- 15 dias antes
- 7 dias antes
- diariamente nos ultimos 3 dias

## Gateway fake, fixtures e ambientes

### Objetivo do fake gateway

O fake gateway deve permitir desenvolver e testar o ciclo completo sem depender de certificado, disponibilidade da ANTT ou massa externa.

Requisitos:

- implementar o mesmo contrato de `CiotGatewayInterface`
- simular declaracao, consulta, cancelamento e encerramento
- permitir simular erro funcional por codigo ANTT
- permitir simular timeout
- permitir simular resposta malformada
- permitir simular latencia controlada
- gerar protocolos deterministicos quando possivel em testes
- nunca ser usado em producao para rotas reais

### Modos recomendados

| Modo | Uso | Permissao em producao |
| --- | --- | --- |
| `fake_success` | testes automatizados e dev local | Nao |
| `fake_functional_error` | testes de erro ANTT | Nao |
| `fake_timeout` | testes de timeout/reconciliacao | Nao |
| `fake_malformed` | testes de parser/502 | Nao |
| `antt` | homologacao/producao real | Sim, com secrets validos |

### Fixtures minimas

Criar fixtures sanitizadas para:

- declaracao aceita tipo `1`
- declaracao aceita tipo `3`
- consulta de CIOT emitido
- consulta de CIOT inexistente
- cancelamento aceito
- cancelamento rejeitado por prazo/status
- encerramento aceito tipo `1`
- encerramento aceito tipo `3`
- erro funcional `205`
- erro funcional `244`
- erro funcional `270`
- resposta malformada
- timeout/rede sem resposta

### Guardrails de ambiente

- `CIOT_GATEWAY_MODE=mock` deve falhar se `app()->environment('production')`.
- `ANTT_CIOT_ENABLED=true` com certificado ausente deve falhar antes da chamada externa.
- `ANTT_VERIFY_SSL=false` nao deve ser aceito em producao.
- timeout e retry devem ser exibidos em endpoint/health interno ou log de boot seguro.
- certificado vencido deve bloquear chamada real e gerar alerta operacional.
- secrets devem vir de ambiente/secret manager/volume seguro, nunca de arquivo versionado.

## Operacao e suporte

### Tela ou endpoint operacional minimo

Mesmo que a tela completa esteja fora do escopo inicial, o backend deve permitir diagnostico por dados.

Filtros recomendados:

- `ciot_numero`
- `status`
- `status_integracao`
- `contratante_pessoa_uuid`
- `emitente_transportadora_uuid`
- `contratado_documento`
- `placa`
- `documento_numero`
- `protocolo_antt`
- `correlation_id`
- periodo de criacao

Campos de retorno operacional:

- CIOT
- status local
- status integracao
- ultima operacao ANTT
- ultimo codigo ANTT
- ultima mensagem ANTT segura
- protocolo
- tentativa atual
- criado em
- atualizado em

### Alertas

Criar alerta operacional para:

- aumento de `503` na ANTT
- aumento de timeouts
- CIOTs `INCERTO` acima de limite
- certificado proximo do vencimento
- falha recorrente de mapper/resposta malformada
- alto volume de conflito idempotente

### Retencao de dados

Recomendacao inicial:

- manter payloads e respostas sanitizados pelo prazo fiscal/operacional definido pelo negocio
- manter eventos de integracao enquanto o lancamento existir
- permitir expurgo controlado apenas de dados tecnicos redundantes, nunca do historico fiscal obrigatorio

## Plano de implementacao

### Principios do plano

- Implementar em fases pequenas e testaveis.
- Nao ligar gateway real antes de fake gateway, mappers e tratamento de erro estarem cobertos.
- Nao alterar contrato publico da emissao atual sem atualizar Postman e testes.
- Nao rodar migrations/seeds em ambiente compartilhado sem confirmacao operacional.
- Priorizar compatibilidade com `lancamento.lancamento_integracao` enquanto o novo modelo estabiliza.
- Separar deploy de schema, deploy de codigo e ativacao de feature flag.
- Fazer rollout com `CIOT_GATEWAY_MODE` e flags de consulta/cancelamento/encerramento.

### Ordem tecnica recomendada

1. Adicionar enums e helpers puros sem tocar rota.
2. Criar migrations de tabelas novas.
3. Criar models e repository especializado.
4. Criar gerador de CIOT com IPEF, sequencial e DV.
5. Criar fake gateway completo.
6. Criar mappers de declaracao, consulta, cancelamento e encerramento.
7. Criar normalizador de erro ANTT.
8. Adaptar emissao para gravar estado canonico.
9. Implementar consulta local.
10. Implementar consulta com sync opcional.
11. Implementar cancelamento.
12. Implementar encerramento.
13. Implementar reconciliacao de incertos.
14. Atualizar Postman/documentacao de integrador.
15. Fazer homologacao controlada com certificado real.

### Checkpoints de qualidade por fase

| Checkpoint | Evidencia minima |
| --- | --- |
| Schema pronto | migrations criam indices, FKs e unique constraints esperadas |
| Numero CIOT pronto | testes unitarios de Luhn, padding e concorrencia de sequencial |
| Gateway pronto | fake cobre sucesso, erro funcional, timeout e resposta malformada |
| Emissao resiliente | feature test cobre `PENDENTE -> EMITIDO`, idempotencia e timeout |
| Consulta pronta | feature test cobre snapshot local e sync opcional |
| Cancelamento pronto | feature test cobre aceite, status invalido e prazo expirado |
| Encerramento pronto | feature test cobre tipo `1`, tipo `3` e status invalido |
| Observabilidade pronta | eventos possuem `correlation_id`, payload sanitizado e protocolo |
| Rollout pronto | flags, Postman, pendencias e rollback documentados |

### Fase 1: Base local

Objetivo:

- preparar estado, sequencial, idempotencia e persistencia local

Entregas:

- migrations das tabelas CIOT
- enums de status
- repository
- action de geracao de numero CIOT com Luhn mod10
- testes unitarios do DV e sequencial
- testes de idempotencia local

### Fase 2: Gateway ANTT

Objetivo:

- isolar comunicacao externa

Entregas:

- `CiotGatewayInterface`
- `AnttCiotGateway`
- `FakeCiotGateway`
- `AnttHttpClient` com mTLS
- config/env
- tratamento de erro normalizado
- logs de integracao
- testes com fake HTTP/fixture

### Fase 3: Emissao

Objetivo:

- tornar `POST /api/lancamento/ciot` completo e resiliente

Entregas:

- request de emissao
- action de emissao
- mapper declaracao DTO -> ANTT
- persistencia `PENDENTE` -> `EMITIDO`
- resposta `201`
- bloqueios de duplicidade e conflitos
- testes feature principais

### Fase 4: Consulta, cancelamento e encerramento

Objetivo:

- fechar ciclo operacional

Entregas:

- `GET /api/lancamento/ciot/{ciot_numero}`
- `POST /api/lancamento/ciot/{ciot_numero}/cancelar`
- `POST /api/lancamento/ciot/{ciot_numero}/encerrar`
- validacao de status
- validacao de prazo
- mapper cancelamento/encerramento
- persistencia de protocolos e timestamps
- testes de transicao de estado

### Fase 5: Reconciliacao e operacao

Objetivo:

- reduzir risco de timeout e falha parcial

Entregas:

- job de reconciliacao
- consulta manual de status incerto
- eventos historicos completos
- filtros operacionais
- alertas basicos

### Fase 6: Homologacao e rollout

Objetivo:

- liberar com controle operacional

Entregas:

- teste em homologacao ANTT com certificado real
- massa de dados homologada
- checklist de certificados/secrets
- feature flags por ambiente
- plano de rollback
- documentacao para integradores

## Matriz de testes

### Unitarios

- gera CIOT com codigo IPEF + sequencial + DV valido
- Luhn mod10 retorna DV esperado para exemplos conhecidos
- sequencial aplica padding de 9 digitos
- mapper de emissao gera campos ANTT corretos
- mapper de cancelamento gera campos ANTT corretos
- mapper de encerramento tipo `1` gera payload correto
- mapper de encerramento tipo `3` gera payload correto
- response mapper normaliza sucesso
- response mapper normaliza codigos `205`, `244`, `270`
- regra de transicao bloqueia estados invalidos

### Feature/API

- emite CIOT tipo `1` com sucesso
- emite CIOT tipo `3` com sucesso, se suportado na primeira entrega
- retorna `401` sem token
- retorna `403` sem ability
- bloqueia transportadora nao liberada
- bloqueia produto CIOT ausente/inativo
- bloqueia CT-e duplicado
- bloqueia placa em CIOT aberto
- bloqueia CIOT pendente para mesma chave operacional
- retry com mesma `Idempotency-Key` e mesmo payload retorna resultado existente
- retry com mesma `Idempotency-Key` e payload diferente retorna `409`
- timeout ANTT marca status incerto
- consulta retorna snapshot local
- consulta com sync atualiza status quando ANTT confirmar
- cancelamento dentro do prazo atualiza `CANCELADO`
- cancelamento fora do prazo retorna `422`
- cancelamento de CIOT encerrado retorna `422`
- cancelamento de CIOT ja cancelado retorna `422`
- encerramento tipo `1` exige `peso_carga_total`
- encerramento tipo `3` exige `rotas`
- encerramento tipo `3` rejeita `peso_carga_total`
- encerramento de CIOT cancelado retorna `422`
- encerramento de CIOT ja encerrado retorna `422`

### Integracao com fake gateway

- fake gateway simula aceite ANTT
- fake gateway simula erro funcional
- fake gateway simula timeout
- fake gateway simula resposta malformada
- fake gateway simula consulta de CIOT emitido

### Integracao homologacao ANTT

Executar apenas com confirmacao operacional e secrets configurados:

- declaracao real em homologacao
- consulta real em homologacao
- cancelamento real em homologacao
- encerramento real em homologacao
- validacao de certificado expirado/invalido em ambiente controlado

### Concorrencia

- duas emissoes simultaneas nao usam o mesmo sequencial
- duas emissoes simultaneas com mesma idempotencia retornam um unico CIOT
- conflito de placa em corrida e bloqueado
- timeout nao permite emissao duplicada antes da reconciliacao

### Contratos e regressao

- rota atual `POST /api/lancamento/ciot` continua retornando `201`
- emissao via Sanctum continua aceita
- emissao via token central ativo e vinculado ao produto `CIOT` continua aceita
- token central sem vinculo com o produto `CIOT` continua retornando `403`
- token invalido continua retornando `401`
- erro de produto ausente continua retornando mensagem atual
- erro de transportadora nao liberada continua retornando mensagem atual
- `lancamento.lancamento_integracao` continua preenchida enquanto houver dependencia legada
- mapper atual de declaracao nao perde campos ja enviados hoje
- Postman continua executando fluxo basico de emissao

### Seguranca e LGPD

- resposta de consulta nao vaza CIOT de outra transportadora
- payload sanitizado nao contem bearer token
- payload sanitizado nao contem senha/certificado/chave privada
- logs mascaram CPF/CNPJ quando valor completo nao for necessario
- `include_payloads=true` e bloqueado para token de integracao, salvo decisao explicita
- `CIOT_GATEWAY_MODE=mock` falha em producao
- `ANTT_VERIFY_SSL=false` falha em producao

### Dados de teste recomendados

- transportadora contratante ativa com RNTRC valido no ambiente
- emitente autorizado no acesso de integracao
- contratado TAC
- contratado ETC equiparado a TAC, quando tipo `3` for testado
- motorista com CPF valido
- cavalo com placa Mercosul
- cavalo com placa antiga
- ate tres carretas
- documento CT-e sem duplicidade
- documento CT-e duplicado
- parcelas com `AD` e `SD`
- parcelas com tipo duplicado
- parcelas sem `SD`
- pagamento com soma correta
- pagamento com soma incorreta
- CIOT `PENDENTE`
- CIOT `EMITIDO`
- CIOT `CANCELADO`
- CIOT `ENCERRADO`
- CIOT com `status_integracao = INCERTO`

## Rollout

### Antes de producao

Checklist:

- codigo IPEF oficial confirmado
- certificado A1 instalado em secret manager/volume seguro
- senha do certificado em secret manager
- URL ANTT de producao configurada
- CA bundle validado
- feature flag real desligada por padrao
- fake gateway bloqueado em producao
- alertas configurados
- dashboard minimo de erros/latencia
- integradores avisados sobre idempotencia
- Postman/documentacao atualizados

### Liberacao gradual

1. Ativar em homologacao com fake gateway.
2. Ativar em homologacao com gateway ANTT real.
3. Validar emissao, consulta, cancelamento e encerramento com massa controlada.
4. Ativar em producao para um integrador piloto.
5. Monitorar `status_integracao`, timeouts e erros ANTT.
6. Expandir para demais integradores.

### Rollback

Rollback deve:

- desligar `ANTT_CIOT_ENABLED`
- manter consulta local funcionando
- impedir novas emissoes reais
- preservar cancelamento/encerramento apenas se operacao decidir manter
- nao apagar CIOTs ja emitidos
- manter reconciliacao de pendencias se necessario

## Riscos e mitigacoes

| Risco | Impacto | Mitigacao |
| --- | --- | --- |
| Timeout apos ANTT receber declaracao | CIOT duplicado ou estado incerto | idempotencia, status `INCERTO`, reconciliacao antes de nova emissao |
| Certificado vencido | Integracao para de funcionar | job de validade, alerta antecipado, procedimento de troca |
| Mapper incompleto | Erro funcional ou declaracao incorreta | testes unitarios por campo, fixtures de homologacao |
| Sequencial concorrente | CIOT duplicado/invalido | lock transacional e unique constraint |
| Regras ANTT mudam | Bloqueio operacional | isolar gateway/mapper e manter documentacao versionada |
| Logs vazam dados sensiveis | Risco LGPD/seguranca | sanitizacao obrigatoria e testes de log |
| Retry nao idempotente | Duplicidade externa | retry restrito e chave idempotente |
| Falha apos ANTT aceitar e antes de persistir resposta | Divergencia local/externa | registro `PENDENTE` antes da chamada e job de consulta |

## Definition of Done

A integracao CIOT so deve ser considerada pronta quando:

- CIOT for gerado internamente com DV valido
- sequencial for concorrente e unico
- rotas de emissao, consulta, cancelamento e encerramento estiverem implementadas
- gateway ANTT estiver isolado atras de interface
- client real usar mTLS com certificado ICP-Brasil
- erros ANTT forem normalizados
- status local respeitar maquina de estados
- idempotencia impedir duplicidade em retry
- timeout gerar estado reconciliavel
- logs de integracao existirem sem dados sensiveis
- testes unitarios e feature cobrirem casos principais
- homologacao ANTT tiver sido executada com certificado real
- documentacao de integrador estiver atualizada

## Checklist para implementacao pelo chat

Ao passar este PRD para outro chat/agente, pedir explicitamente:

1. Ler `agent-docs/architecture.md`.
2. Ler `agent-docs/lancamento-flow.md`.
3. Inspecionar rotas e actions atuais de `lancamento`.
4. Confirmar se ja existe tabela local de integracao CIOT antes de criar migrations.
5. Implementar em fases, sem fazer chamada real ANTT no primeiro commit.
6. Criar fake gateway testavel.
7. Adicionar testes antes de ligar o gateway real.
8. Nao rodar migrations/seeds sem confirmacao.
9. Usar Sail para testes.
10. Documentar pendencias de certificado, codigo IPEF e homologacao.

## Fora de escopo inicial

- Tela frontend completa para emissao de CIOT.
- Reemissao automatica.
- Rotina de contingencia operacional completa.
- Mudancas no faturamento gerado a partir de CIOT.
- Regras financeiras fora da formula atual de pagamento.

## Pontos em aberto para alinhamento

1. A consulta `GET /api/lancamento/ciot/{ciot_numero}` deve sempre consultar a ANTT ou apenas retornar base local com opcao de sincronizacao?
2. Qual codigo IPEF oficial deve ser usado por ambiente?
3. Onde o sequencial do CIOT deve ser armazenado para garantir concorrencia segura?
4. A integracao precisa suportar webhook ou polling de status da ANTT?
5. A UI interna vai usar a mesma rota `POST /api/lancamento/ciot` ou tera um fluxo assistido com pre-validacao?
6. Quais campos do retorno da ANTT precisam ser exibidos para operacao?
7. Qual SLA esperado para timeout/retry na comunicacao com ANTT?
8. Como a operacao deve tratar falha parcial depois da ANTT declarar CIOT, mas antes da persistencia local?
9. Como identificar localmente que um CIOT ja foi fiscalizado pela ANTT?

## Decisoes recomendadas para fechar os pontos em aberto

| Ponto | Recomendacao inicial | Motivo |
| --- | --- | --- |
| Consulta ANTT | consulta local por padrao, `sync_antt=true` opcional | reduz latencia e dependencia externa |
| Codigo IPEF | configurar por ambiente via secret/config e validar no boot | evita hardcode e erro em homologacao/producao |
| Sequencial | tabela `lancamento.ciot_sequenciais` com lock de linha | garante concorrencia segura |
| Webhook ou polling | iniciar com polling/reconciliacao job | reduz dependencia de callback externo |
| UI interna | usar mesma rota no inicio | evita duplicar regra; pre-validacao pode vir depois |
| Retorno ANTT exibido | protocolo, codigo, mensagem segura e status | suficiente para operacao sem expor payload bruto |
| Timeout/retry | `5s` conexao, `10s` total, ate `2` retries transientes | alinhado a resiliencia sem segurar worker indefinidamente |
| Falha parcial | manter `PENDENTE/INCERTO` e reconciliar antes de nova emissao | evita duplicidade externa |
| Fiscalizacao ANTT | campo/flag local atualizado por consulta ANTT quando disponivel | bloqueia cancelamento com base rastreavel |

Essas recomendacoes podem ser adotadas como defaults de implementacao enquanto negocio/operacao nao definirem alternativa.

## Pendencias externas antes do go-live

- confirmar codigo IPEF oficial de homologacao
- confirmar codigo IPEF oficial de producao
- obter contrato/WSDL/API vigente da ANTT para declaracao, consulta, cancelamento e encerramento
- confirmar algoritmo e composicao do CIOT com a documentacao tecnica vigente
- confirmar prazos exatos de cancelamento por tipo de viagem
- confirmar regra de fiscalizacao que bloqueia cancelamento
- confirmar obrigatoriedade de vinculo com MDF-e conforme norma vigente
- confirmar campos exigidos para validacao de piso minimo de frete
- confirmar certificados, cadeia ICP-Brasil, formato aceito e procedimento de rotacao
- confirmar massa de homologacao aceita pela ANTT
- definir responsavel operacional por reconciliacao manual
- definir politica de retencao de payloads sanitizados

## Criterios de aceite

- Criar acesso de integracao para produto `CIOT`.
- Criar token central de integracao para transportadora, TMS e produto `CIOT`.
- Emitir CIOT tipo `1` via Sanctum.
- Emitir CIOT tipo `1` via token central de integracao.
- Usar gateway/adapter ANTT isolado do controller/action.
- Configurar client HTTP ANTT com mTLS e certificado ICP-Brasil.
- Bloquear integracao real quando certificado estiver ausente, vencido ou invalido.
- Validar obrigatoriedade e proibicao de campos por `tipo_viagem`.
- Bloquear CT-e duplicado para a mesma transportadora contratante.
- Bloquear CIOT tipo `3` quando houver pendencia anterior para contratado + contratante.
- Bloquear conflitos de veiculos em CIOT aberto.
- Persistir lancamento e detalhes rastreaveis apos sucesso.
- Retornar `ciot_numero`, `inteiro_base`, `protocolo_antt` e `tipo_operacao`.
- Gerar CIOT internamente com DV valido por Luhn `mod10`.
- Gerar sequencial de `9` digitos com controle de unicidade e concorrencia.
- Enviar `CodigoIdentificacaoOperacao` corretamente para a ANTT.
- Cobrir mapping DTO -> ANTT em teste unitario.
- Normalizar erros ANTT com codigo, mensagem segura e correlation id.
- Implementar idempotencia para retry seguro.
- Registrar logs de integracao ANTT com protocolo, operacao, tempo e resultado.
- Aplicar timeout/retry conforme politica definida.
- Persistir status inicial e transicao para `EMITIDO` apos sucesso.
- Consultar CIOT por `GET /api/lancamento/ciot/{ciot_numero}`.
- Cancelar CIOT dentro das regras ANTT.
- Bloquear cancelamento fora do prazo.
- Bloquear cancelamento de CIOT encerrado ou ja cancelado.
- Encerrar CIOT tipo `1` com `peso_carga_total`.
- Encerrar CIOT tipo `3` com `rotas`.
- Bloquear encerramento de CIOT cancelado ou ja encerrado.
- Persistir `CANCELADO` e `ENCERRADO` corretamente.
- Garantir transicoes de estado validas.
- Cobrir testes de feature da rota e testes unitarios de mapeamento ANTT.

## Referencias locais e arquivos alvo

Antes de implementar, validar se estes arquivos ja existem no branch atual. Se nao existirem, usar como estrutura alvo alinhada ao padrao `Controller -> FormRequest -> Action -> Repository -> Model`.

- Rotas: `routes/api/api_lancamento.php`
- Controller atual/alvo: `app/Http/Controllers/Lancamento/Ciot/CiotController.php`
- Requests alvo:
  - `app/Http/Requests/Lancamento/Ciot/EmitCiotRequest.php`
  - `app/Http/Requests/Lancamento/Ciot/CancelCiotRequest.php`
  - `app/Http/Requests/Lancamento/Ciot/CloseCiotRequest.php`
- Actions alvo:
  - `app/Actions/Lancamento/Ciot/EmitCiotAction.php`
  - `app/Actions/Lancamento/Ciot/ConsultarCiotAction.php`
  - `app/Actions/Lancamento/Ciot/CancelarCiotAction.php`
  - `app/Actions/Lancamento/Ciot/EncerrarCiotAction.php`
  - `app/Actions/Lancamento/Ciot/GerarNumeroCiotAction.php`
- Repository atual/alvo: `app/Repositories/Lancamento/Ciot/CiotRepository.php`
- Models alvo:
  - `app/Models/Lancamento/CiotOperacao.php`
  - `app/Models/Lancamento/CiotOperacaoEvento.php`
- Gateway alvo:
  - `app/Services/Lancamento/Ciot/Contracts/CiotGatewayInterface.php`
  - `app/Services/Lancamento/Ciot/Contracts/AnttGatewayInterface.php`
  - `app/Services/Lancamento/Ciot/AnttCiotGateway.php`
  - `app/Services/Lancamento/Ciot/AnttGateway.php`
  - `app/Services/Lancamento/Ciot/AnttHttpClient.php`
  - `app/Services/Lancamento/Ciot/Support/AnttPayloadMapper.php`
  - `app/Services/Lancamento/Ciot/Support/AnttResponse.php`
  - `app/Services/Lancamento/Ciot/SimulatedCiotGateway.php`
- Postman/documentacao alvo: `docs/lancamento_ciot_postman.md`
- Testes alvo:
  - `tests/Feature/Lancamento/Ciot/CiotControllerTest.php`
  - `tests/Unit/Services/Lancamento/Ciot/AnttPayloadMapperTest.php`
  - `tests/Unit/Action/Lancamento/Ciot/GerarNumeroCiotActionTest.php`

## Referencias externas

- ANTT - CIOT: `https://www.gov.br/antt/pt-br/assuntos/cargas/pagamento-eletronico-de-fretes-pef-ciot/ciot`
- ANTT - Pagamento Eletronico de Frete/CIOT: `https://www.gov.br/antt/pt-br/assuntos/cargas/pagamento-eletronico-de-fretes-pef-ciot`
- ANTT - noticia sobre Portaria SUROC nº 6/2026: `https://www.gov.br/antt/pt-br/assuntos/ultimas-noticias/frete-irregular-e-barrado-antes-de-existir-antt-transforma-ciot-em-filtro-obrigatorio-e-reforca-o-cumprimento-do-piso-minimo`

### Observacoes sobre referencias externas

- A pagina oficial de CIOT da ANTT informa que o CIOT e gerado por Instituicao de Pagamento integrada ao sistema da ANTT e referencia a Resolucao ANTT nº 5.862/2019 e o Comunicado SUCAR nº 002/2012.
- A mesma pagina oficial informa consulta publica de CIOT por CIOT e RNTRC do transportador vinculado.
- A noticia da ANTT publicada em 24/04/2026 informa a Portaria SUROC nº 6/2026 e a entrada em vigor em 24/05/2026 de mecanismo de bloqueio de registro quando o frete estiver abaixo do piso minimo.
- Antes da implementacao real, o time deve validar o contrato tecnico vigente diretamente com a ANTT, pois este PRD nao substitui WSDL/manual/ato normativo oficial.
- Verificacao web feita em 25/04/2026.
