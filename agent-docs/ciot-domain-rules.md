# CIOT Domain Rules

## Sources To Re-read

- `docs/ciot-integracao-prd.md`: regra alvo completa do ciclo CIOT.
- `docs/lancamento_ciot_postman.md`: contrato atual para validacao externa via Postman.
- `agent-docs/lancamento-flow.md`: fluxo padrao de lancamento que CIOT deve preservar.
- `agent-docs/architecture.md`: camadas e padroes do backend.
- `agent-docs/ai-agent-governance.md`: usar quando envolver autenticacao, permissao, segredos, migrations, escritas persistentes, exclusoes ou integracoes externas.

## Authentication And Routes

- Produto obrigatorio: `CIOT` em `comercial.produto_servicos`.
- Emissao externa: `POST /api/lancamento/ciot`.
- Consulta externa: `GET /api/lancamento/ciot/{ciot_numero}`.
- Cancelamento externo: `POST /api/lancamento/ciot/{ciot_numero}/cancelar`.
- Encerramento externo: `POST /api/lancamento/ciot/{ciot_numero}/encerrar`.
- Usar `integracao.access:CIOT,<ability>` nas rotas externas, nao autenticar esse fluxo como usuario Sanctum no controller.
- Abilities atuais: `lancamento.ciot.store`, `lancamento.ciot.read`, `lancamento.ciot.cancel`, `lancamento.ciot.close`.
- `CiotAuthContext` e o escopo autorizado do token central devem ser a fonte de verdade para transportadora/contratante.
- Token central deve estar ativo, nao invalidado e vinculado ao produto `CIOT`; token completo so aparece na criacao.

## Architecture

- Controller deve delegar para action e nao conhecer regra operacional.
- `FormRequest` valida contrato HTTP, tipos, obrigatoriedade basica e formato.
- Actions aplicam regra de negocio, transicao de estado e orquestracao.
- Repository encapsula consultas e persistencia local de CIOT.
- Gateway encapsula ANTT ou simulacao; actions nao devem saber detalhes HTTP/SOAP.
- `AnttPayloadMapper` centraliza DTO interno para payload ANTT.
- Reutilizar o core do lancamento para persistencia comum de lancamento, item, anexos e log.
- Manter compatibilidade com `lancamento.lancamento_integracao` enquanto tabelas especializadas nao forem a fonte primaria completa.

## Operational Status

Estados canonicos:

```text
PENDENTE -> EMITIDO -> ENCERRADO
                 \-> CANCELADO
```

Transicoes permitidas:

- `PENDENTE -> EMITIDO` somente quando ANTT aceitar emissao.
- `EMITIDO -> CANCELADO` somente quando ANTT aceitar cancelamento.
- `EMITIDO -> ENCERRADO` somente quando ANTT aceitar encerramento.

Transicoes proibidas:

- `PENDENTE -> CANCELADO`.
- `PENDENTE -> ENCERRADO`.
- `CANCELADO -> ENCERRADO`.
- `ENCERRADO -> CANCELADO`.
- `CANCELADO -> EMITIDO`.
- `ENCERRADO -> EMITIDO`.

Regras de status:

- Nao cancelar CIOT `ENCERRADO`.
- Nao cancelar CIOT `CANCELADO`.
- Nao encerrar CIOT `CANCELADO`.
- Nao encerrar CIOT `ENCERRADO`.
- `status = EMITIDO` exige sucesso da declaracao.
- `status = CANCELADO` exige aceite de cancelamento da ANTT, salvo procedimento operacional documentado.
- `status = ENCERRADO` exige aceite de encerramento da ANTT, salvo procedimento operacional documentado.

## Technical Integration Status

Separar status operacional de status tecnico:

- `NAO_ENVIADO`: registro local criado, chamada externa ainda nao iniciada.
- `ENVIANDO`: chamada em andamento ou ultima tentativa iniciada.
- `SUCESSO`: ANTT aceitou a operacao.
- `ERRO_FUNCIONAL`: erro de negocio ANTT; nao reprocessar automaticamente.
- `ERRO_TECNICO`: falha tecnica antes de confirmar envio; reprocessar so se regra permitir.
- `INCERTO`: nao se sabe se ANTT recebeu/processou; somente reconciliacao.
- `CANCELADO_LOCALMENTE`: excepcional para rollback tecnico antes de envio.

`INCERTO` bloqueia nova emissao para a mesma chave operacional.

## CIOT Number Generation

- O backend gera identificador antes da declaracao; nao assumir que ANTT gera o numero.
- Estado atual legado: `AnttOperationIdGenerator` gera base local de 10 digitos, envia `CodigoIdentificacaoOperacao` e concatena `CodigoVerificador` retornado.
- Estado alvo: codigo IPEF + DV Luhn mod10 + sequencial numerico de 9 digitos.
- Nao reutilizar identificador.
- Reservar sequencial com controle transacional e concorrencia quando o estado alvo for implementado.
- Cobrir geracao, unicidade e reserva com testes unitarios.

## Emission Rules

- `tipo_produto` deve ser `CIOT`.
- `tipo_viagem` aceita `1` ou `3`.
- `cpf_cnpj_emitente` e campo operacional do payload, mas nao autoriza token por si so.
- `veiculo.carretas` e opcional e deve respeitar limite atual do request/PRD.
- Validar situacao do transportador, frota/veiculos e RNTRC via gateway ANTT antes da declaracao final quando aplicavel.
- Se ANTT indisponivel ou retorno invalido, responder erro claro e nao corromper estado local.

Tipo viagem `1`:

- Exigir `data_inicio`, `destinatario.cpf_cnpj`, `mercadoria.ncm`, `mercadoria.peso_carga`, `codigo_municipio_origem`, `codigo_municipio_destino`.
- Nao bloquear nova emissao somente por reaproveitamento de placa em outro CIOT aberto.

Tipo viagem `3`:

- Proibir `data_inicio`, `destinatario.cpf_cnpj`, `mercadoria.ncm`, `mercadoria.peso_carga`, `codigo_municipio_origem`, `codigo_municipio_destino`.
- Contratado precisa ser `TAC` ou `ETC` equiparada a TAC.
- Bloquear conflito de placas em CIOT aberto quando violar exclusividade de `TAC-AGREGADO`.
- Nao pode haver CIOT pendente anterior para a mesma combinacao contratante + contratado.

## Payment Rules

- `pagamento.valores` deve ter ao menos uma parcela.
- Cada parcela precisa de `tipo` e `valor`.
- Nao permitir tipo de parcela duplicado.
- Exigir pelo menos uma parcela `SD`.
- Tipo de parcela deve existir em `faturamento.tipo_documento`.
- Soma das parcelas deve bater com:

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

## Duplicate Document And Idempotency

- Bloquear documento principal duplicado para a mesma transportadora contratante.
- Para CT-e duplicado, mensagem esperada: `Ciot ja existente para o numero do CT-e.` ou a variante acentuada ja existente em teste/codigo.
- Aceitar ou derivar chave idempotente.
- Ordem recomendada: header `Idempotency-Key`; senao derivar por transportadora, emitente, documento tipo/numero/serie, contratado e tipo de viagem.
- Retry com mesma chave e mesmo payload deve retornar resultado conhecido.
- Retry com mesma chave e payload diferente deve retornar `409`.
- Timeout apos envio deve ficar `PENDENTE`/`INCERTO` e exigir consulta/reconciliacao antes de nova declaracao.
- Nao manter lock enquanto aguarda ANTT.

## Query Rules

- Consulta local deve usar base local como fonte primaria.
- Token de integracao so consulta CIOT dentro do escopo da transportadora vinculada.
- Fora do escopo deve retornar `404` ou `403` conforme decisao de seguranca do modulo, sem confirmar existencia indevidamente.
- `sync_antt=true` so pode sincronizar se feature flag/config permitir.
- Consulta local nao altera estado; consulta sincronizada so altera estado com transicao valida e evento/log.
- `include_payloads` deve ser administrativo e explicitamente controlado; nunca padrao para token externo.

## Cancellation Rules

- CIOT deve existir localmente e estar `EMITIDO`.
- Motivo obrigatorio, normalizado com `trim`, texto util e dentro do limite de coluna/ANTT.
- Validar status antes de chamar ANTT.
- Validar prazo de cancelamento:
- tipo `1`: limite proporcional ao tempo total da viagem conforme regra vigente.
- tipo `3`: ate 5 dias da emissao, se confirmado pela regra vigente.
- Se faltar dado para calcular prazo, bloquear com `Nao foi possivel validar o prazo de cancelamento do CIOT.`.
- Persistir `CANCELADO`, motivo, data/hora e protocolo somente se ANTT aceitar.
- Se ANTT disser que ja esta cancelado, consultar/reconciliar antes de mudar local automaticamente.

## Closing Rules

- CIOT deve existir localmente e estar `EMITIDO`.
- Nao encerrar com cancelamento ou encerramento tecnico `INCERTO` sem reconciliacao.
- Tipo `1`: exigir `peso_carga_total` numerico positivo; rejeitar `rotas` salvo decisao explicita.
- Tipo `3`: exigir `rotas` com origem, destino, natureza carga, peso e quantidade de viagens; rejeitar `peso_carga_total`.
- Persistir `ENCERRADO`, data/hora, dados finais e protocolo somente se ANTT aceitar.
- Se ANTT disser que ja esta encerrado, consultar/reconciliar antes de mudar local automaticamente.

## ANTT Integration And Security

- Comunicacao real deve usar certificado ICP-Brasil A1 configurado por segredo/ambiente.
- Nunca armazenar certificado, senha, chave privada ou token completo no repositorio.
- `AnttHttpClient` deve centralizar base URL, timeout, certificado, chave, CA bundle e retry tecnico.
- Retry somente em falhas transientes seguras: timeout de conexao, HTTP `502`, `503`, `504`, erro de rede sem resposta.
- Nao repetir operacao nao idempotente sem chave/local lock.
- Normalizar erros ANTT antes do controller.
- Erro funcional ANTT deve retornar `422`; indisponibilidade deve retornar `503`; resposta malformada pode retornar `502`.
- Sanitizar logs: Authorization, bearer token completo, hash de token quando nao necessario, senha/certificado/chave privada, cookies, CPF/CNPJ/telefone completos e payload bruto sensivel.

## Expected Messages To Preserve

- `Token invalido.`
- `Produto de CIOT nao encontrado.`
- `Transportadora nao liberada para emissao de ciot.` ou variante acentuada existente.
- `Nao pode haver CIOT pendente anterior para o mesmo contratado + contratante.`
- `Existe conflito de veiculos em CIOTs abertos.`
- `Ciot ja existente para o numero do CT-e.` ou variante acentuada existente.
- `Falha ao declarar CIOT na ANTT.`
- `Nao e possivel cancelar CIOT encerrado.`
- `Nao e possivel encerrar CIOT cancelado.`
- `Prazo de cancelamento do CIOT expirado.`
- `Nao e possivel encerrar CIOT ja encerrado.`

## Test Checklist

- Requests validam tipo viagem `1` e `3`, campos proibidos/obrigatorios e pagamento.
- Mapper cobre emissao, consulta, cancelamento e encerramento.
- Gateway nao vaza detalhes sensiveis e normaliza erro.
- Actions bloqueiam duplicidade, conflito de veiculo, pendencia, status invalido e prazo.
- Feature tests cobrem rotas com token central e abilities corretas.
- Testes de persistencia cobrem lancamento, detalhe CIOT, integracao/auditoria, status e protocolo.
