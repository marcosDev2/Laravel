# PRD: Integracao CIOT

## Contexto

O backend ja possui uma primeira versao da integracao de emissao de CIOT no modulo `lancamento`.
Este PRD estende o fluxo para cobrir o ciclo completo do CIOT: emissao, consulta, cancelamento e encerramento.

O fluxo atual expõe a rota:

- `POST /api/lancamento/ciot`

Essa rota pode ser consumida de duas formas:

- por usuario interno autenticado com Sanctum
- por integracao externa usando token de integracao com ability `lancamento.ciot.store`

O produto `CIOT` deve existir em `comercial.produto_servicos` com codigo `CIOT`.

## Objetivo

Permitir que parceiros/sistemas externos e usuarios internos emitam, consultem, cancelem e encerrem CIOT pela API, validando dados operacionais, consultando regras da ANTT, persistindo o lancamento e mantendo o estado operacional correto.

## Usuarios e atores

- Sistema integrador externo: envia dados da viagem, contratado, motorista, veiculos e pagamento.
- Usuario interno: pode emitir CIOT autenticado via Sanctum.
- Transportadora contratante: pessoa vinculada ao acesso de integracao.
- Empresa emitente: empresa autorizada no acesso de integracao.
- ANTT: sistema externo usado para validacao e declaracao do CIOT.
- Operacao/backoffice: acompanha lancamentos, erros e rastreabilidade.

## Escopo alvo

### Rotas de apoio para integracao

- `POST /api/lancamento/integracao-acessos`
- `PATCH /api/lancamento/integracao-acessos/{uuid}`
- `POST /api/lancamento/integracao-acessos/{uuid}/gerar-token`
- `DELETE /api/lancamento/integracao-acessos/{uuid}`

Essas rotas controlam quais transportadoras, emitentes e produtos podem usar a integracao externa.

### Rotas de CIOT

- `POST /api/lancamento/ciot`
  - emite CIOT
- `GET /api/lancamento/ciot/{ciot_numero}`
  - consulta CIOT localmente e, opcionalmente, sincroniza com a ANTT
- `POST /api/lancamento/ciot/{ciot_numero}/cancelar`
  - cancela CIOT
- `POST /api/lancamento/ciot/{ciot_numero}/encerrar`
  - encerra CIOT

Headers:

```http
Authorization: Bearer {token}
Content-Type: application/json
```

O token pode ser:

- Sanctum interno
- token de integracao gerado para o produto `CIOT`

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
- `AnttResponseMapper`
  - normaliza resposta e erros ANTT para o dominio interno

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
- Nao pode emitir novo CIOT com conflito de veiculo/contrato se houver CIOT `PENDENTE`.
- Conflitos de veiculo em CIOT aberto devem considerar ao menos `PENDENTE` e `EMITIDO`.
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

## Pre-requisitos

- Produto `CIOT` cadastrado e ativo em `comercial.produto_servicos`.
- Acesso de integracao ativo para `produto_codigo = CIOT`.
- Acesso vinculado a uma transportadora contratante.
- Acesso contendo `emitente_uuid` autorizado.
- Token com ability `lancamento.ciot.store`.
- Configuracao ANTT valida no ambiente quando a emissao for real.
- Tipos de documento usados em `pagamento.valores.*.tipo` precisam existir em `faturamento.tipo_documento`.
- Para cancelamento e encerramento por integracao externa, o token deve possuir ability compativel com a operacao. Sugestao:
  - `lancamento.ciot.read`
  - `lancamento.ciot.cancel`
  - `lancamento.ciot.close`

## Geracao do numero CIOT

O numero do CIOT nao deve ser assumido como gerado pela ANTT.

O backend deve gerar o identificador da operacao antes da chamada de declaracao.

### Requisito funcional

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

- gerar o CIOT antes da chamada externa
- garantir unicidade do sequencial
- controlar concorrencia na reserva do sequencial
- calcular DV valido por Luhn `mod10`
- enviar o identificador para a ANTT
- persistir o numero gerado junto com o lancamento
- impedir reutilizacao do mesmo identificador
- cobrir o algoritmo Luhn e a reserva de sequencial com testes unitarios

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

Tambem ha validacao de conflito de placas em CIOTs abertos.

### Tipo de viagem `3`

Para `tipo_viagem = 3`, estes campos sao proibidos:

- `destinatario.cpf_cnpj`
- `codigo_municipio_origem`
- `codigo_municipio_destino`
- `mercadoria.ncm`
- `mercadoria.peso_carga`
- `data_inicio`

O contratado precisa ser `TAC` ou `ETC` equiparada a TAC.

Nao pode haver CIOT pendente anterior para a mesma combinacao:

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

O modelo abaixo deve ser tratado como alvo tecnico para implementacao. Ele pode ser adaptado aos nomes finais das tabelas existentes, mas os conceitos precisam existir para garantir ciclo completo, auditoria e idempotencia.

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
| `emitente_pessoa_uuid` | uuid | Sim | Empresa emitente/autorizada |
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
- indice em `emitente_pessoa_uuid`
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

### ANTT

| Variavel | Exemplo | Obrigatorio | Observacao |
| --- | --- | --- | --- |
| `ANTT_CIOT_ENABLED` | `true` | Sim | Liga/desliga chamada real |
| `ANTT_CIOT_ENV` | `homologacao` | Sim | `homologacao` ou `producao` |
| `ANTT_CIOT_BASE_URL` | `https://...` | Sim | Endpoint base ANTT |
| `ANTT_CIOT_TIMEOUT_SECONDS` | `10` | Sim | Timeout total |
| `ANTT_CIOT_CONNECT_TIMEOUT_SECONDS` | `5` | Sim | Timeout de conexao |
| `ANTT_CIOT_RETRY_MAX` | `2` | Sim | Tentativas adicionais |
| `ANTT_CIOT_RETRY_BACKOFF_MS` | `500,1500` | Sim | Backoff progressivo |
| `ANTT_CIOT_CA_BUNDLE_PATH` | `/run/secrets/ca.pem` | Sim em prod | CA bundle confiavel |
| `ANTT_CIOT_CERT_PATH` | `/run/secrets/cert.pfx` | Sim em prod | Certificado A1 fora do repo |
| `ANTT_CIOT_CERT_PASSWORD` | secret | Sim em prod | Senha como segredo |
| `ANTT_CIOT_CERT_ALIAS` | `antt-a1-prod-2026` | Sim em prod | Identificador nao sensivel |
| `ANTT_CIOT_LOG_PAYLOADS` | `false` | Nao | Em prod, manter sanitizado |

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

## Contratos HTTP detalhados

### Autenticacao e autorizacao

Todas as rotas CIOT devem exigir `auth:sanctum`.

Abilities sugeridas para token de integracao:

| Rota | Ability |
| --- | --- |
| `POST /api/lancamento/ciot` | `lancamento.ciot.store` |
| `GET /api/lancamento/ciot/{ciot_numero}` | `lancamento.ciot.read` |
| `POST /api/lancamento/ciot/{ciot_numero}/cancelar` | `lancamento.ciot.cancel` |
| `POST /api/lancamento/ciot/{ciot_numero}/encerrar` | `lancamento.ciot.close` |

O token de integracao tambem precisa estar vinculado a:

- transportadora contratante autorizada
- emitente autorizada
- produto `CIOT`
- periodo de validade ativo
- status ativo

### Headers suportados

```http
Authorization: Bearer {token}
Content-Type: application/json
Accept: application/json
Idempotency-Key: chave-opcional-do-integrador
X-Correlation-Id: id-opcional-do-integrador
```

Regras:

- se `X-Correlation-Id` nao for enviado, o backend gera um
- se `Idempotency-Key` nao for enviado na emissao, o backend deriva uma chave operacional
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

- `app/Http/Controllers/Lancamento/CiotController.php`
- `app/Http/Requests/Lancamento/Ciot/StoreCiotRequest.php`
- `app/Http/Requests/Lancamento/Ciot/CancelCiotRequest.php`
- `app/Http/Requests/Lancamento/Ciot/CloseCiotRequest.php`
- `app/Actions/Lancamento/Ciot/EmitirCiotAction.php`
- `app/Actions/Lancamento/Ciot/ConsultarCiotAction.php`
- `app/Actions/Lancamento/Ciot/CancelarCiotAction.php`
- `app/Actions/Lancamento/Ciot/EncerrarCiotAction.php`
- `app/Actions/Lancamento/Ciot/GerarNumeroCiotAction.php`
- `app/Actions/Lancamento/Ciot/ReconciliarCiotAction.php`
- `app/Repositories/Lancamento/CiotRepository.php`
- `app/Models/Lancamento/CiotOperacao.php`
- `app/Models/Lancamento/CiotOperacaoEvento.php`
- `app/Services/Antt/Ciot/CiotGatewayInterface.php`
- `app/Services/Antt/Ciot/AnttCiotGateway.php`
- `app/Services/Antt/Ciot/AnttHttpClient.php`
- `app/Services/Antt/Ciot/AnttPayloadMapper.php`
- `app/Services/Antt/Ciot/AnttResponseMapper.php`
- `app/Services/Antt/Ciot/FakeCiotGateway.php`
- `app/Enums/Lancamento/CiotStatus.php`
- `app/Enums/Lancamento/CiotIntegracaoStatus.php`

Rotas em `routes/api/api_lancamento.php`:

```php
Route::prefix('ciot')->group(function () {
    Route::post('/', [CiotController::class, 'store']);
    Route::get('{ciot_numero}', [CiotController::class, 'show']);
    Route::post('{ciot_numero}/cancelar', [CiotController::class, 'cancel']);
    Route::post('{ciot_numero}/encerrar', [CiotController::class, 'close']);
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

## Operacao e suporte

### Tela ou endpoint operacional minimo

Mesmo que a tela completa esteja fora do escopo inicial, o backend deve permitir diagnostico por dados.

Filtros recomendados:

- `ciot_numero`
- `status`
- `status_integracao`
- `contratante_pessoa_uuid`
- `emitente_pessoa_uuid`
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

## Criterios de aceite

- Criar acesso de integracao para produto `CIOT`.
- Gerar token com ability `lancamento.ciot.store`.
- Emitir CIOT tipo `1` via Sanctum.
- Emitir CIOT tipo `1` via token de integracao.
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
- Controller alvo: `app/Http/Controllers/Lancamento/CiotController.php`
- Requests alvo:
  - `app/Http/Requests/Lancamento/Ciot/StoreCiotRequest.php`
  - `app/Http/Requests/Lancamento/Ciot/CancelCiotRequest.php`
  - `app/Http/Requests/Lancamento/Ciot/CloseCiotRequest.php`
- Actions alvo:
  - `app/Actions/Lancamento/Ciot/EmitirCiotAction.php`
  - `app/Actions/Lancamento/Ciot/ConsultarCiotAction.php`
  - `app/Actions/Lancamento/Ciot/CancelarCiotAction.php`
  - `app/Actions/Lancamento/Ciot/EncerrarCiotAction.php`
  - `app/Actions/Lancamento/Ciot/GerarNumeroCiotAction.php`
- Repository alvo: `app/Repositories/Lancamento/CiotRepository.php`
- Models alvo:
  - `app/Models/Lancamento/CiotOperacao.php`
  - `app/Models/Lancamento/CiotOperacaoEvento.php`
- Gateway alvo:
  - `app/Services/Antt/Ciot/CiotGatewayInterface.php`
  - `app/Services/Antt/Ciot/AnttCiotGateway.php`
  - `app/Services/Antt/Ciot/FakeCiotGateway.php`
  - `app/Services/Antt/Ciot/AnttPayloadMapper.php`
  - `app/Services/Antt/Ciot/AnttResponseMapper.php`
- Postman/documentacao alvo: `docs/lancamento_ciot_postman.md`
- Testes alvo:
  - `tests/Feature/Lancamento/Ciot/CiotControllerTest.php`
  - `tests/Unit/Services/Antt/Ciot/AnttPayloadMapperTest.php`
  - `tests/Unit/Actions/Lancamento/Ciot/GerarNumeroCiotActionTest.php`

## Referencias externas

- ANTT - CIOT: `https://www.gov.br/antt/pt-br/assuntos/cargas/pagamento-eletronico-de-fretes-pef-ciot/ciot`
- ANTT - Pagamento Eletronico de Frete/CIOT: `https://www.gov.br/antt/pt-br/assuntos/cargas/pagamento-eletronico-de-fretes-pef-ciot`
- ANTT - noticia sobre Portaria SUROC nº 6/2026: `https://www.gov.br/antt/pt-br/assuntos/ultimas-noticias/frete-irregular-e-barrado-antes-de-existir-antt-transforma-ciot-em-filtro-obrigatorio-e-reforca-o-cumprimento-do-piso-minimo`
