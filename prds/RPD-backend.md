# RPD - Modulo PostoLancamento - Contrato Backend

Documento gerado para alinhar com o backend todas as rotas, payloads e dados
que o frontend do modulo `PostoLancamento` precisa para listagens,
formularios, modais, anexos, historico, cancelamento/estorno, contestacao e
consumo digital.

## 1) Escopo do front

Rotas de tela do frontend:

- `/posto/lancamentos`: listagem de lancamentos do posto.
- `/posto/create`: novo lancamento manual ou via codigo/token.
- `/posto/anexar/:uuid`: anexar documento pendente.
- `/posto/documentos-digitais`: selecao de documento digital para consumo.
- `/posto/documentos-digitais/:uuid/consumo`: consumo/finalizacao digital.

Fluxos cobertos:

- Listar lancamentos agrupados por transportadora.
- Validar codigo recebido via WhatsApp.
- Buscar/validar transportadora.
- Criar lancamento com anexo.
- Criar pre-lancamento sem anexo quando permitido.
- Anexar documento posteriormente.
- Visualizar/editar resumo do documento em modal.
- Listar, visualizar e excluir anexos.
- Abrir historico em modal.
- Cancelar documento de frete.
- Gerar token de contestacao para documento digital faturado.
- Cancelar/estornar documento digital com token.
- Buscar documentos digitais e selecionar parcelas.
- Gerar/validar token de consumo digital.
- Finalizar consumo digital com ou sem anexo, conforme regra.

## 2) Convencoes gerais

- Base URL: a base configurada no `api` compartilhado do front.
- Autenticacao: sessao/cookie do usuario autenticado.
- Datas: retornar `string`, preferencialmente `YYYY-MM-DD HH:mm:ss`.
- Valores monetarios e pesos: retornar `number`, nunca string formatada.
- Identificadores: usar `uuid` como chave principal dos recursos.
- Listas paginadas: aceitar `page`, `per_page` e `search` quando aplicavel.
- Respostas de sucesso de acoes: retornar ao menos `{ "message": "..." }`.
- Erros esperados: retornar `{ "message": "..." }` quando possivel.
- Para recurso inexistente: retornar `404`.

Formato esperado para listas:

```json
{
	"data": [],
	"meta": {
		"current_page": 1,
		"from": 1,
		"last_page": 1,
		"per_page": 30,
		"to": 30,
		"total": 100
	},
	"links": {
		"first": null,
		"last": null,
		"prev": null,
		"next": null
	}
}
```

## 3) Enums e regras que destravam a UI

### 3.1 Status de lancamento

O front espera estes codigos na listagem principal:

- `L`: Lancado.
- `A`: Aprovado.
- `R`: Reprovado.
- `F`: Faturado.
- `D`: Pendente em anexo.
- `C`: Cancelado.

Regras de acoes na listagem:

- `Editar`: visivel para `R`, `L` e `D`.
- `Visualizar`: sempre visivel.
- `Anexar Doc.`: visivel para `D`.
- `Contestar`: visivel para produto digital em status `F`.
- `Cancelar`: visivel para produto `FRETE` em status `L` ou `D`.
- `Historico`: sempre visivel.

### 3.2 Produtos

Produtos manuais:

- `FRETE` ou nome equivalente a `CARTA FRETE` / `DOCUMENTO DE FRETE`.

Produtos digitais:

- `CIOT`.
- `DFD`.
- `FRETE_DIGITAL` ou `FRETE DIGITAL`.

Para `/shared/produto-servicos`, o front filtra:

- manual: `tipo = "manual"` e `codigo = "FRETE"`;
- digital: `tipo = "digital"`.

### 3.3 Tipo de documento SALDO

O front hoje identifica o tipo SALDO pelo uuid:

```text
e1616344-d559-4ee7-9363-501de9e934e8
```

Se esse uuid mudar no backend, o front precisa ser atualizado ou o backend deve
preservar esse identificador para SALDO.

## 4) Mapa rapido de endpoints

| Metodo | Rota | Uso no front |
|---|---|---|
| `GET` | `/posto/consulta-lancamento` | Listagem principal e busca de documentos digitais |
| `GET` | `/posto/consulta-lancamento/{uuid}` | Hidratar fluxo de anexo/edicao |
| `GET` | `/posto/consulta-lancamento/{uuid}/logs` | Modal de historico |
| `GET` | `/posto/transportadora?codigo={codigo}` | Validar codigo/token recebido |
| `GET` | `/posto/transportadoras` | Modal de transportadora internacional |
| `GET` | `/posto/transportadoras/{cpf_cnpj}` | Validar transportadora por CPF/CNPJ |
| `GET` | `/shared/produto-servicos` | Opcoes de produto |
| `GET` | `/faturamento/tabela-de-apoio/tipos-documento` | Opcoes de tipo de documento |
| `GET` | `/faturamento/tabela-de-apoio/motivos-reprovacao` | Motivos para cancelamento/estorno |
| `POST` | `/lancamento` | Criar lancamento ou pre-lancamento |
| `POST` | `/lancamento/{uuid}/anexos` | Anexar documento pendente |
| `GET` | `/lancamento/{uuid}/anexos` | Buscar anexos para modal de resumo |
| `DELETE` | `/lancamento/{uuid}/anexos` | Excluir anexo pelo nome original |
| `PATCH` | `/lancamento/{uuid}/editar` | Editar resumo do documento |
| `PATCH` | `/lancamento/{uuid}/cancelar` | Cancelar/estornar com motivo e token opcional |
| `POST` | `/posto/consulta-lancamento/gerar-token-estorno` | Gerar token de contestacao |
| `GET` | `/posto/consulta-lancamento/documentos-digitais/{uuid}` | Detalhe de documento digital |
| `GET` | `/posto/consulta-lancamento/documentos-digitais/parcelas` | Parcelas disponiveis para consumo |
| `POST` | `/posto/consulta-lancamento/documentos-digitais/{uuid}/gerar-token` | Gerar token de consumo digital |
| `POST` | `/posto/consulta-lancamento/documentos-digitais/validar-token` | Validar token de consumo digital |
| `POST` | `/posto/consulta-lancamento/documentos-digitais/finalizar` | Finalizar consumo digital |

Observacao importante para o backend: cadastre rotas mais especificas de
`documentos-digitais/*` antes de rotas com `/{uuid}` para evitar conflito.

## 5) Contrato por endpoint

### 5.1 GET `/posto/consulta-lancamento`

Usos:

- Listagem principal em `/posto/lancamentos`.
- Busca de documentos digitais, quando os filtros indicarem produto digital.

Query comum:

- `page?: number`
- `per_page?: number`
- `search?: string`

Query para busca digital:

- `codigo?: string`
- `cpf_cnpj_motorista?: string`
- `cpf_cnpj_transportadora?: string`
- `numero_documento?: string`
- `placa?: string`
- `produto?: string` com valor recomendado `CIOT,FRETE_DIGITAL`

Resposta da listagem principal:

```json
{
	"data": [
		{
			"id_posto": 10,
			"razao_social_posto": "POSTO EXEMPLO LTDA",
			"cpf_cnpj_posto": "11222333000144",
			"transportadoras": {
				"transportadora-1": {
					"id_transportadora": 20,
					"razao_social_transportadora": "TRANSPORTADORA EXEMPLO",
					"cnpj_trasnportadora": "99888777000166",
					"cpf_cnpj_transportadora": "99888777000166",
					"docs": [
						{
							"codigo": 123,
							"uuid": "lancamento-uuid",
							"status": "L",
							"produto": "CARTA FRETE",
							"produto_codigo": "FRETE",
							"valor_pag": 1500.5,
							"peso_chegada": 32000,
							"numero_doc": "CTE-100",
							"data_lancamento": "2026-05-05 10:30:00",
							"tipo_documento": "Carta Frete",
							"tipo_documento_uuid": "tipo-doc-uuid",
							"nome_tipo_documento": "Carta Frete",
							"cpf_beneficiado": "12345678909",
							"nome_beneficiado": "MOTORISTA EXEMPLO",
							"nome_proprietario": "PROPRIETARIO EXEMPLO",
							"cpf_cnpj_proprietario": "12345678909",
							"placa": "ABC1D23",
							"fat_posto": null,
							"fat_transp": null
						}
					]
				}
			}
		}
	],
	"meta": {
		"current_page": 1,
		"from": 1,
		"last_page": 1,
		"per_page": 30,
		"to": 1,
		"total": 1
	},
	"links": null
}
```

Campos usados na tabela e modais:

- Posto: `cpf_cnpj_posto`, `razao_social_posto`.
- Transportadora: `razao_social_transportadora`, `cnpj_trasnportadora`,
  `cpf_cnpj_transportadora`.
- Documento: `uuid`, `codigo`, `status`, `produto`, `produto_codigo`,
  `valor_pag`, `peso_chegada`, `numero_doc`, `data_lancamento`,
  `tipo_documento`, `tipo_documento_uuid`, `nome_tipo_documento`,
  `cpf_beneficiado`, `nome_beneficiado`, `nome_proprietario`,
  `cpf_cnpj_proprietario`, `placa`.

Resposta para busca/listagem digital:

```json
{
	"data": [
		{
			"uuid": "doc-digital-uuid",
			"codigo": "TOKEN123",
			"numero_documento": "CTE-900",
			"tipo_documento": "SALDO",
			"valor": 1000,
			"valor_pag": 1000,
			"valor_pago": 0,
			"cpf_cnpj_motorista": "12345678909",
			"razao_social": "TRANSPORTADORA EXEMPLO",
			"telefone_beneficiado": "65999999999",
			"produto": "CIOT",
			"placa": "ABC1D23",
			"observacoes": "",
			"rede": "REDE EXEMPLO",
			"permite_pre_lancamento": true,
			"valor_total": 1000,
			"parcelas_count": 2,
			"tem_saldo": true
		}
	],
	"meta": {
		"current_page": 1,
		"from": 1,
		"last_page": 1,
		"per_page": 30,
		"to": 1,
		"total": 1
	},
	"links": null
}
```

Alinhamento necessario: em alguns caminhos o front chama esta rota para tela
digital sem enviar `produto`. O backend deve tolerar os filtros informados e
retornar documentos digitais compativeis, ou o front deve ser ajustado para
sempre enviar `produto=CIOT,FRETE_DIGITAL`.

### 5.2 GET `/posto/consulta-lancamento/{uuid}`

Usado para hidratar a tela `/posto/anexar/:uuid`.

Resposta recomendada:

```json
{
	"data": {
		"uuid": "lancamento-uuid",
		"codigo": "TOKEN123",
		"data_lancamento": "2026-05-05 10:30:00",
		"produto": "CARTA FRETE",
		"produto_nome": "CARTA FRETE",
		"origem_integracao": true,
		"documento_internacional": false,
		"numero_doc": "CTE-100",
		"numero_documento": "CTE-100",
		"placa": "ABC1D23",
		"cpf_cnpj_transportadora": "99888777000166",
		"transportadora_uuid": "transportadora-uuid",
		"razao_social_transportadora": "TRANSPORTADORA EXEMPLO",
		"status_atividade": "A",
		"limite": 50000,
		"saldo": 12000,
		"nome_proprietario": "PROPRIETARIO EXEMPLO",
		"nome_beneficiado": "MOTORISTA EXEMPLO",
		"cpf_cnpj_proprietario": "12345678909",
		"cpf_beneficiado": "12345678909",
		"cnpj_trasnportadora": "99888777000166",
		"tipo_documento": "Carta Frete",
		"tipo_documento_uuid": "tipo-doc-uuid",
		"peso_chegada": 32000,
		"valor": 1500.5,
		"valor_pag": 1500.5,
		"valor_pago": 1500.5
	}
}
```

### 5.3 GET `/posto/consulta-lancamento/{uuid}/logs`

Usado no modal `Historico Lancamentos`.

Resposta aceita: array direto ou `{ "data": [] }`.

```json
{
	"data": [
		{
			"uuid": "log-uuid",
			"acao": "cancelado",
			"usuario_nome": "Usuario Exemplo",
			"usuario_email": "usuario@exemplo.com",
			"data": "2026-05-05 11:00:00",
			"mudancas": {
				"data_faturamento": "2026-05-05 10:40:00",
				"faturado_em": null,
				"motivo": "Motivo informado"
			}
		}
	]
}
```

### 5.4 GET `/posto/transportadora?codigo={codigo}`

Usado para validar o codigo/token recebido via WhatsApp.

Resposta quando encontrado:

```json
{
	"exists": true,
	"encontrado": true,
	"produto": "CARTA FRETE",
	"data": {
		"numero_documento": "CTE-100",
		"numero_doc": "CTE-100",
		"cpf_cnpj_transportadora": "99888777000166",
		"razao_social_transportadora": "TRANSPORTADORA EXEMPLO",
		"transportadora_uuid": "transportadora-uuid",
		"tipo_documento_uuid": "tipo-doc-uuid",
		"peso_chegada": 32000,
		"valor": 1500.5
	}
}
```

Resposta quando nao encontrado:

- Preferencial: `404` com `{ "message": "Codigo nao encontrado." }`.
- Tambem aceito: `200` com `{ "exists": false, "encontrado": false }`.

Se `produto` for `CIOT`, `DFD` ou `FRETE DIGITAL`, o front tenta redirecionar
para a selecao de documentos digitais usando os dados retornados.

### 5.5 GET `/posto/transportadoras`

Usado pelo modal de transportadoras internacionais.

Query:

- `internacional=1`
- outros filtros podem ser aceitos pelo backend.

Resposta:

```json
{
	"data": [
		{
			"transportadora_uuid": "transportadora-uuid",
			"razao_social_transportadora": "TRANSPORTADORA EXEMPLO",
			"nome_fantasia_transportadora": "TRANS EXEMPLO",
			"cpf_cnpj_transportadora": "99888777000166",
			"internacional": true,
			"status_atividade": "A"
		}
	],
	"meta": null,
	"links": null
}
```

### 5.6 GET `/posto/transportadoras/{cpf_cnpj_transportadora}`

Usado para validar a transportadora informada no formulario.

Resposta preferencial:

```json
{
	"data": {
		"transportadora_uuid": "transportadora-uuid",
		"cpf_cnpj_transportadora": "99888777000166",
		"razao_social_transportadora": "TRANSPORTADORA EXEMPLO",
		"status_atividade": "A",
		"limite": 50000,
		"validacao": true,
		"saldo": 12000
	}
}
```

O front tambem aceita array direto ou objeto direto. Regras:

- `status_atividade = "A"` indica ativa.
- `limite > 0` e necessario quando `validacao` nao vier.
- `saldo > 0` e necessario quando o backend enviar informacao de saldo.
- Se `validacao` for boolean, ela prevalece como resultado da validacao.

### 5.7 GET `/shared/produto-servicos`

Usado para carregar produtos do lancamento.

Resposta:

```json
{
	"data": [
		{
			"uuid": "produto-frete-uuid",
			"nome": "CARTA FRETE",
			"tipo": "manual",
			"codigo": "FRETE",
			"ativo": true,
			"empresa_uuid": null
		},
		{
			"uuid": "produto-ciot-uuid",
			"nome": "CIOT",
			"tipo": "digital",
			"codigo": "CIOT",
			"ativo": true,
			"empresa_uuid": null
		}
	]
}
```

### 5.8 GET `/faturamento/tabela-de-apoio/tipos-documento?ativo=false`

Usado no formulario e no modal de resumo.

Resposta:

```json
{
	"data": [
		{
			"uuid": "tipo-doc-uuid",
			"nome": "Carta Frete",
			"descricao": "Carta Frete",
			"sigla": "CF",
			"ativo": true
		}
	]
}
```

Campos usados pelo front:

- `uuid` como value.
- `nome` como label.

### 5.9 GET `/faturamento/tabela-de-apoio/motivos-reprovacao`

Usado nos modais de cancelamento/estorno.

Query:

- `ativo=true`
- `per_page=99999`

Resposta:

```json
{
	"data": [
		{
			"uuid": "motivo-uuid",
			"descricao": "Documento incorreto",
			"ativo": true
		}
	]
}
```

Campos usados pelo front:

- `uuid` como value.
- `descricao` como label.

### 5.10 POST `/lancamento`

Usado para criar lancamento.

O endpoint precisa aceitar dois formatos.

#### Criacao com anexo

Content-Type: `multipart/form-data`.

Campos:

- `data`: JSON string.
- `arquivos[]`: um ou mais arquivos.

Exemplo do JSON dentro de `data`:

```json
{
	"codigo": "TOKEN123",
	"produto_uuid": "produto-frete-uuid",
	"numero_doc": "CTE-100",
	"tipo_documento_uuid": "tipo-doc-uuid",
	"transportadora_uuid": "transportadora-uuid",
	"valor": 1500.5,
	"peso_chegada": 32000
}
```

#### Pre-lancamento sem anexo

Content-Type: `application/json`.

```json
{
	"codigo": "",
	"produto_uuid": "produto-frete-uuid",
	"numero_doc": "CTE-100",
	"tipo_documento_uuid": "tipo-doc-uuid",
	"transportadora_uuid": "transportadora-uuid",
	"valor": 1500.5,
	"peso_chegada": 32000
}
```

Resposta:

```json
{
	"message": "Lancamento criado com sucesso.",
	"data": {
		"uuid": "lancamento-uuid"
	}
}
```

### 5.11 POST `/lancamento/{uuid}/anexos`

Usado para anexar arquivos em documento pendente.

Content-Type: `multipart/form-data`.

Campos:

- `arquivos[]`: um ou mais arquivos.

Resposta:

```json
{
	"message": "Anexo salvo com sucesso."
}
```

### 5.12 GET `/lancamento/{uuid}/anexos`

Usado para carregar anexos no modal de visualizar/editar documento.

Resposta aceita: array direto ou `{ "data": [] }`, `{ "anexos": [] }`,
`{ "arquivos": [] }`.

```json
{
	"data": [
		{
			"uuid": "anexo-uuid",
			"id": "anexo-uuid",
			"nome": "comprovante.pdf",
			"name": "comprovante.pdf",
			"nome_original": "comprovante.pdf",
			"arquivo_nome": "comprovante.pdf",
			"mime_type": "application/pdf",
			"type": "application/pdf",
			"tamanho": 123456,
			"size": 123456,
			"url": "https://...",
			"preview_url": "https://...",
			"arquivo_url": "https://...",
			"download_url": "https://..."
		}
	]
}
```

Para visualizacao, o front prioriza `preview_url`, depois `arquivo_url`, depois
`url`.

### 5.13 DELETE `/lancamento/{uuid}/anexos`

Usado para excluir anexo a partir do modal de resumo.

Payload:

```json
{
	"nome_original": "comprovante.pdf"
}
```

Resposta:

```json
{
	"message": "Documento excluido com sucesso."
}
```

### 5.14 PATCH `/lancamento/{uuid}/editar`

Usado pelo modal de editar documento.

Se nao houver arquivo novo, o front envia JSON:

```json
{
	"numero_doc": "CTE-101",
	"tipo_documento_uuid": "tipo-doc-uuid",
	"peso_chegada": 33000,
	"valor": 1600.75
}
```

Se houver arquivo novo, o front envia `multipart/form-data` com campos simples:

- `numero_doc`
- `tipo_documento_uuid`
- `peso_chegada`
- `valor`
- `arquivos[]`

Resposta:

```json
{
	"message": "Documento atualizado com sucesso."
}
```

### 5.15 PATCH `/lancamento/{uuid}/cancelar`

Usado para cancelamento/estorno.

Cancelamento direto de produto `FRETE`:

```json
{
	"motivo_reprovacao_uuid": "motivo-uuid"
}
```

Cancelamento/estorno com token:

```json
{
	"motivo_reprovacao_uuid": "motivo-uuid",
	"token": "123456"
}
```

Resposta:

```json
{
	"message": "Documento cancelado com sucesso."
}
```

### 5.16 POST `/posto/consulta-lancamento/gerar-token-estorno`

Usado atualmente para gerar token de contestacao de documento digital faturado.

Payload:

```json
{
	"documentos": ["lancamento-uuid"],
	"motivo": "Motivo da contestacao informado pelo usuario"
}
```

Resposta:

```json
{
	"message": "Token de contestacao gerado com sucesso."
}
```

## 6) Fluxo digital

### 6.1 GET `/posto/consulta-lancamento/documentos-digitais/{uuid}`

Usado para abrir diretamente a tela de consumo digital.

Resposta:

```json
{
	"data": {
		"uuid": "doc-digital-uuid",
		"codigo": "TOKEN123",
		"numero_documento": "CTE-900",
		"tipo_documento": "SALDO",
		"valor": 1000,
		"valor_pag": 1000,
		"valor_pago": 0,
		"cpf_cnpj_motorista": "12345678909",
		"razao_social": "TRANSPORTADORA EXEMPLO",
		"telefone_beneficiado": "65999999999",
		"produto": "CIOT",
		"placa": "ABC1D23",
		"observacoes": "",
		"rede": "REDE EXEMPLO",
		"permite_pre_lancamento": true,
		"valor_total": 1000,
		"parcelas_count": 1,
		"tem_saldo": true
	}
}
```

### 6.2 GET `/posto/consulta-lancamento/documentos-digitais/parcelas`

Usado no modal de selecao de parcelas.

Query:

- `codigo?: string`
- `cpf_cnpj_motorista?: string`
- `cpf_cnpj_transportadora?: string`
- `numero_documento?: string`
- `placa?: string`

Resposta:

```json
{
	"data": [
		{
			"uuid": "parcela-uuid",
			"codigo": "TOKEN123",
			"numero_documento": "CTE-900",
			"tipo_documento": "SALDO",
			"valor": 1000,
			"valor_pag": 1000,
			"valor_pago": 0,
			"produto": "CIOT",
			"cpf_cnpj_motorista": "12345678909",
			"razao_social": "TRANSPORTADORA EXEMPLO",
			"telefone_beneficiado": "65999999999",
			"placa": "ABC1D23",
			"observacoes": "",
			"rede": "REDE EXEMPLO",
			"permite_pre_lancamento": true
		}
	]
}
```

O front permite selecionar uma ou mais parcelas. Se alguma parcela tiver
`tipo_documento = "SALDO"`, o usuario informa `peso_chegada`. Para as demais,
informa valor consumido por parcela.

### 6.3 POST `/posto/consulta-lancamento/documentos-digitais/{uuid}/gerar-token`

Usado para gerar token de consumo digital.

Payload: vazio.

Resposta:

```json
{
	"data": {
		"token_id": "token-gerado-uuid",
		"message": "Token enviado com sucesso."
	}
}
```

### 6.4 POST `/posto/consulta-lancamento/documentos-digitais/validar-token`

Usado para validar o token informado pelo usuario.

Payload:

```json
{
	"documento_uuid": "doc-digital-uuid",
	"token": "123456"
}
```

Resposta:

```json
{
	"valid": true,
	"message": "Token validado com sucesso."
}
```

### 6.5 POST `/posto/consulta-lancamento/documentos-digitais/finalizar`

Usado para finalizar consumo digital.

Content-Type: `multipart/form-data`.

Campos enviados:

- `token`: token validado.
- `documentos_uuid[]`: uma ou mais parcelas/documentos selecionados.
- `peso_chegada`: opcional, usado quando ha parcela SALDO.
- `valor`: opcional, usado quando ha uma unica parcela comum.
- `parcelas_consumo[index][documento_uuid]`.
- `parcelas_consumo[index][tipo_documento]`.
- `parcelas_consumo[index][peso_chegada]`: opcional para SALDO.
- `parcelas_consumo[index][valor]`: opcional para parcela comum.
- `arquivos[]`: opcional quando a regra permite finalizar sem anexo.

Exemplo logico do payload:

```json
{
	"token": "123456",
	"documentos_uuid": ["parcela-uuid-1", "parcela-uuid-2"],
	"peso_chegada": 32000,
	"parcelas_consumo": [
		{
			"documento_uuid": "parcela-uuid-1",
			"tipo_documento": "SALDO",
			"peso_chegada": 32000
		},
		{
			"documento_uuid": "parcela-uuid-2",
			"tipo_documento": "CTE",
			"valor": 500
		}
	]
}
```

Resposta:

```json
{
	"message": "Lancamento digital finalizado com sucesso.",
	"data": {
		"uuid": "lancamento-uuid"
	}
}
```

## 7) Dados por tela e modal

### 7.1 Listagem `/posto/lancamentos`

Precisa de:

- Dados do posto para compor o resumo do modal.
- Dados da transportadora para agrupamento.
- Dados do documento para tabela e acoes.
- Status de cada documento.
- Produto e `produto_codigo` para saber se e frete manual ou digital.
- `uuid` sempre presente para abrir anexos, editar, historico e cancelar.

### 7.2 Modal `DocumentoResumoModal`

Abre com dados da linha da listagem:

- `cpf_cnpj_posto`
- `razao_social_posto`
- `cpf_cnpj_transportadora`
- `razao_social_transportadora`
- `numero_doc`
- `tipo_documento_uuid`
- `peso_chegada`
- `valor_pago`

Depois chama:

- `GET /lancamento/{uuid}/anexos` para arquivos remotos.
- `GET /faturamento/tabela-de-apoio/tipos-documento` para select.
- `PATCH /lancamento/{uuid}/editar` para salvar.
- `DELETE /lancamento/{uuid}/anexos` para excluir arquivo remoto.

### 7.3 Modal `EstornoModal`

Abre com dados da linha:

- `razao_social_transportadora`
- `cnpj_trasnportadora`
- `numero_doc`
- `tipo_documento`
- `valor`
- `placa`
- `data_lancamento`
- `produto`
- `nome_beneficiado`
- `cpf_cnpj_proprietario`
- `nome_proprietario`

Tambem precisa dos motivos:

- `GET /faturamento/tabela-de-apoio/motivos-reprovacao`.

Finaliza em:

- `PATCH /lancamento/{uuid}/cancelar`.

### 7.4 Modal `ContestacaoModal`

Abre para produto digital faturado (`status = F`).

Usa os mesmos dados de resumo da linha e envia:

- `POST /posto/consulta-lancamento/gerar-token-estorno`.

### 7.5 Modal `Historico`

Abre com:

- `GET /posto/consulta-lancamento/{uuid}/logs`.

Colunas mostradas:

- Usuario.
- Data.
- Data faturamento.
- Operacao.
- Motivo.

### 7.6 Modal `TranspInternacionalModal`

Abre com:

- `GET /posto/transportadoras?internacional=1`.

Campos mostrados:

- `nome_fantasia_transportadora`.
- `razao_social_transportadora`.
- `cpf_cnpj_transportadora`.

### 7.7 Modal `DigitalParcelSelectionModal`

Abre depois de selecionar um documento digital.

Precisa de:

- Documento origem: `numero_documento`, `razao_social`, `placa`.
- Parcelas: `uuid`, `tipo_documento`, `produto`, `valor`, `valor_pag`,
  `valor_pago`, `permite_pre_lancamento`.

## 8) Permissoes e regra de anexo

O front tambem consulta a permissao do usuario autenticado:

```text
user.permissao_design["POSTO_LANCAMENTO"]
user.permissao_design["POSTO-LANCAMENTO"]
user.permissao_design["POSTO LANCAMENTO"]
```

Flags que obrigam anexo:

- `OBRIGA_ANEXO`
- `ANEXO_OBRIGATORIO`
- `OBRIGA_ANEXO_DOCUMENTO`
- `REQUIRE_ATTACHMENT`

Quando uma dessas flags existir, o front nao permite finalizar sem arquivo.

## 9) Pontos de alinhamento com backend

- Confirmar se `/posto/consulta-lancamento` deve continuar servindo tanto a
  listagem agrupada quanto a busca digital. Se separar, o front precisa trocar
  o service.
- Confirmar se `POST /posto/consulta-lancamento/gerar-token-estorno` tambem e
  o endpoint correto para contestacao. O nome atual e de estorno, mas o front
  usa para gerar token de contestacao.
- Padronizar `cnpj_trasnportadora`: ha typo no contrato atual do front. O front
  consome esse nome, mas tambem aceita `cpf_cnpj_transportadora` em alguns
  pontos.
- Garantir que `uuid` venha em todo documento da listagem. Sem ele, modais,
  historico, anexos e acoes nao funcionam.
- Garantir `produto_codigo` para regras de acao. Sem ele, o front usa o texto
  de `produto` como fallback.
- Garantir `preview_url` ou `arquivo_url` nos anexos para visualizacao no modal.
