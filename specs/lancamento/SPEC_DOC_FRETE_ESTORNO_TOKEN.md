# SPEC - Estorno com Token em DocFrete

## Objetivo
Documentar a regra de negocio das rotas de estorno com token do legado:

- `POST /docFrete/geraToken/estorno`
- `PATCH /docFrete/confirmaToken/estorno`

Essa regra fica no modulo `DocFrete`, mas atende estorno de dois produtos:

- `CIOT`
- `DFD`

## Fontes de verdade
- Rotas: `app/DocFrete/subRoutes/DocFreteRouter.php`
- Controller: `app/DocFrete/Controller/LancamentoNovo.php`
- Regra principal: `app/DocFrete/Aplicacao/EstornoNovoLancamento.php`

## Resumo funcional
O estorno acontece em 2 etapas:

1. O posto solicita um token de estorno para uma operacao.
2. O beneficiado informa esse token para confirmar o estorno.

Quando o token e confirmado com sucesso, o sistema desfaz a utilizacao da operacao, restaura saldo no lancamento, apaga a operacao financeira vinculada, registra log de auditoria e envia notificacoes.

## Produtos suportados
- `CIOT`
- `DFD`

Qualquer outro valor deve falhar com erro.

## Autorizacao
As duas rotas usam middleware `jwt-auth`.

Regra implicita do legado:
- a operacao e sempre tratada no contexto do usuario autenticado;
- na geracao de token, o posto emissor e obtido a partir do header autenticado.

## Endpoint 1 - Gerar token de estorno

### Rota
`POST /docFrete/geraToken/estorno`

### Entrada esperada

```ts
type GerarTokenEstornoInput = {
  produto: "CIOT" | "DFD"
  id_operacao: number
}
```

### Saida de sucesso no legado

```json
{
  "sucesso": "Token gerado!"
}
```

### Regra de negocio
1. Ler `produto` e `id_operacao` do body.
2. Identificar o posto logado a partir do token JWT.
3. Buscar a razao social do posto.
4. Gerar um token aleatorio de 6 caracteres usando:
   - letras maiusculas `A-Z`
   - numeros `0-9`
5. Verificar se a operacao existe para o produto informado.
6. Verificar se ja houve geracao recente de token.
7. Se houve token nos ultimos 5 minutos, bloquear nova geracao.
8. Persistir `token_estorno` e `data_token_estorno` na tabela de operacoes do produto.
9. Enviar o token para o beneficiado por WhatsApp/webhook.
10. Se houver `id_usuario` no beneficiado, enviar push notification.

### Janela de bloqueio
O legado impede gerar novo token se `data_token_estorno` tiver menos de 300 segundos.

Regra:

```ts
if (now - data_token_estorno <= 300 segundos) {
  throw "É necessário um intervalo de 5 minutos para gerar um novo token!"
}
```

### Regra por produto

#### CIOT
- tabela de operacao atualizada: `tb_operacoes_ciot`
- chave da operacao: `id_operacoes_ciot`
- campos persistidos:
  - `token_estorno`
  - `data_token_estorno`

Dados consultados para montar a notificacao:
- `cte`: `tb_ciot_antt.num_documento`
- `tipo_doc`: `nome_tipo_documento`
- `valor`: `lc.valor_pag`
- `telefone`: conforme tipo do beneficiado

#### DFD
- tabela de operacao atualizada: `tb_operacoes_dfd`
- chave da operacao: `id_operacoes_dfd`
- campos persistidos:
  - `token_estorno`
  - `data_token_estorno`

Dados consultados para montar a notificacao:
- `cte`: `d.numero_dfd`
- `tipo_doc`: `td.nome_tipo_documento`
- `valor`: `ld.valor_pag`
- `telefone`: conforme tipo do beneficiado

### Descoberta do telefone do beneficiado
Nos 2 produtos, o telefone e resolvido assim:

- se `tipo_beneficiado = 'M'`: buscar em `tb_motorista`
- se `tipo_beneficiado = 'P'`: buscar em `tb_proprietario`

### Notificacoes enviadas na geracao

#### WhatsApp/Webhook
Metodo interno: `requestValota(..., "sendMessageRequestEstorno")`

Payload enviado:

```ts
{
  to: string,
  posto: string,
  tipo_doc: string,
  cte: string,
  valor: number,
  token: string
}
```

#### Push notification
So e enviada se existir `id_usuario` do beneficiado em `VW_BENEFICIADO_MENSAGEMS`.

Mensagem:

```txt
Estorno Solicitado
Solicitação de ESTORNO de {tipo_doc}, CTE Nº {cte} de R$ {valor} pelo Posto {posto}, informe o token para confirmar a operação
```

### Erros esperados na geracao
- `Produto indisponivel para estorno`
- `Operação não encontrada para o estorno!`
- `É necessário um intervalo de 5 minutos para gerar um novo token!`

## Endpoint 2 - Confirmar token e efetivar estorno

### Rota
`PATCH /docFrete/confirmaToken/estorno`

### Entrada esperada

```ts
type ConfirmarEstornoInput = {
  produto: "CIOT" | "DFD"
  id_operacao: number
  token: string
  motivo: string
}
```

### Saida de sucesso no legado

```json
{
  "sucesso": "Estorno realizado com sucesso"
}
```

### Fluxo de alto nivel
1. Ler `produto`, `id_operacao`, `token` e `motivo`.
2. Validar se o produto e suportado.
3. Localizar a operacao pelo `id_operacao` e `token_estorno`.
4. Bloquear se o documento ja estiver faturado pelo posto ou pela transportadora.
5. Carregar dados completos do lancamento e da operacao.
6. Validar se o status do lancamento permite estorno.
7. Iniciar transacao.
8. Reverter os saldos e status do lancamento.
9. Registrar log do estorno com snapshot contabil e dos dados da operacao.
10. Excluir lancamentos contabeis associados.
11. Excluir a operacao utilizada.
12. Commit.
13. Renomear arquivos digitalizados ligados ao lancamento com prefixo `D_`.
14. Enviar notificacao de sucesso ao beneficiado.

## Validacoes da confirmacao

### 1. Produto valido
No controller:

- `CIOT` chama `confirmaEstorno()`
- `DFD` chama `confirmaEstornoDfd()`
- qualquer outro valor gera `Produto Invalido`

### 2. Token deve existir para a operacao
Se nao houver match entre `id_operacao` e `token_estorno`, retornar:

```txt
Nenhum token encontrado
```

### 3. Documento nao pode estar faturado
Se existir faturamento no posto ou na transportadora, bloquear estorno.

Mensagens:

```txt
Documento já faturado!
```

Tabelas checadas:
- CIOT:
  - `rl_fat_posto_ciot`
  - `rl_fat_transp_ciot`
- DFD:
  - `rl_fat_posto_dfd`
  - `rl_fat_transp_dfd`

### 4. Status do lancamento deve permitir estorno
Status aceitos em `status_lancamento`:

- `A`
- `D`
- `L`

Se for diferente disso:

```txt
Lancamento nao esta aprovado para estorno
```

### 5. Status do posto deve permitir estorno
Status aceitos em `status_lancamento_posto`:

- `U`
- `P`

Se for diferente disso:

```txt
Status lancamento posto errado
```

## Reversao de negocio na confirmacao

### Comportamento comum
Para os 2 produtos, o estorno faz:

- restauracao de saldo no lancamento
- retorno do status do lancamento para pendente no fluxo interno
- retorno do status do posto para digitalizado
- remocao da operacao usada no saque/utilizacao
- limpeza dos efeitos contabeis
- registro de auditoria em `tb_log_estorno`

### Regra especial para documento `SD`
Se `sigla_tipo_documento == 'SD'`, o legado reverte de forma diferente:

- `valor_pag` volta para `valor_antigo`
- `saldo_residual` volta para `valor_antigo`
- `peso_chegada` vira `null`
- `status_lancamento = 'P'`
- `status_lancamento_posto = 'D'`
- recalcula `valor_taxa_transportadora`

Tambem limpa tabela auxiliar de saldo:

- CIOT: `TB_INFORMACOES_SALDO_CIOT`
- DFD: `TB_INFORMACOES_SALDO_DFD`

### Regra para demais tipos de documento
Se nao for `SD`:

```ts
novo_saldo_residual = saldo_residual + valor_utilizado
status_lancamento = 'P'
status_lancamento_posto = 'D'
```

### Recalculo da taxa transportadora em `SD`

#### CIOT
Busca `taxa_prod` em `rl_produto_transp_ciot` por `id_transp`.

```ts
valor_taxa_transportadora = (valor_utilizado * taxa_prod) / 100
```

#### DFD
Busca `taxa_prod` em `rl_produto_transp_dfd` por `id_transp`.

```ts
valor_taxa_transportadora = (valor_utilizado * taxa_prod) / 100
```

## Auditoria do estorno
Antes de apagar os efeitos, o sistema registra log em `tb_log_estorno` com:

- `contabil`: snapshot JSON dos lancamentos contabeis
- `data_estorno`
- `id_usuario`: usuario autenticado que confirmou
- `produto`
- `motivo`
- `lancamento`: snapshot JSON do lancamento
- `operacao`: snapshot JSON da operacao

## Exclusao contabil
Se houver `id_lancamento_contabil`, o sistema:

1. carrega os dados contabeis consolidados;
2. registra esses dados em `tb_log_estorno`;
3. exclui de `contabil.tb_lancamento_contabil`.

Observacao:
- o legado monta a lista de IDs e executa `IN (...)` para leitura dos dados antes da exclusao.

## Exclusao da operacao de utilizacao
Ao final da transacao, a operacao usada e apagada:

- CIOT: `DELETE FROM tb_operacoes_ciot WHERE id_operacoes_ciot = ?`
- DFD: `DELETE FROM tb_operacoes_dfd WHERE id_operacoes_dfd = ?`

## Efeito em arquivos digitalizados
Depois do commit, o sistema localiza arquivos do lancamento e renomeia para prefixar `D_`.

### CIOT
Diretorio:

```txt
docCiot/{YYYY-MM}/{cnpj_cpf_transportadora}
```

### DFD
Diretorio:

```txt
docFreteDigital/{YYYY-MM}/{cnpj_cpf_transportadora}
```

Regra:
- para cada arquivo cujo nome comece com o ID do lancamento, renomear para `D_{arquivo}`.

Interpretacao:
- isso marca fisicamente os documentos como estornados/desativados sem apagar o arquivo.

## Notificacoes apos confirmacao
Depois que a confirmacao retorna com sucesso, o controller ainda envia duas notificacoes.

### Push notification
Se existir `id_usuario` em `VW_BENEFICIADO_MENSAGEMS`, enviar:

```txt
Estorno Realizado
O CTE Nº {cte} de R$ {valor_utilizado} foi ESTORNADO pelo Posto {razao_social}
```

### WhatsApp/Webhook
Webhook chamado: `sendMessageSuccessEstorno`

Payload enviado:

```ts
{
  to: string,
  posto: string,
  cte: string,
  valor: number
}
```

## Tabelas relevantes

### CIOT
- `tb_lancamento_ciot`
- `tb_operacoes_ciot`
- `tb_ciot_antt`
- `rl_fat_posto_ciot`
- `rl_fat_transp_ciot`
- `rl_produto_transp_ciot`
- `TB_INFORMACOES_SALDO_CIOT`

### DFD
- `tb_lancamento_dfd`
- `tb_operacoes_dfd`
- `tb_dfd`
- `rl_fat_posto_dfd`
- `rl_fat_transp_dfd`
- `rl_produto_transp_dfd`
- `TB_INFORMACOES_SALDO_DFD`

### Compartilhadas
- `tb_tipo_documento`
- `tb_transportadora`
- `tb_motorista`
- `tb_proprietario`
- `tb_posto`
- `tb_log_estorno`
- `VW_BENEFICIADO_MENSAGEMS`
- `contabil.tb_lancamento_contabil`
- `contabil.rl_lancamento_contas`

## Contrato sugerido para sistema novo

### Gerar token

```ts
type GerarTokenEstornoResponse = {
  message: string
}
```

### Confirmar estorno

```ts
type ConfirmarEstornoResponse = {
  message: string
}
```

## Regras que merecem decisao no sistema novo
1. O legado nao expira o token por tempo na confirmacao; ele apenas limita reemissao em 5 minutos.
2. O token permanece gravado na operacao ate a operacao ser apagada; nao ha invalidacao explicita separada.
3. O legado retorna erro por excecao com mensagens de negocio em texto puro.
4. O legado mistura regra de dominio, persistencia, notificacao e arquivos na mesma classe.
5. A confirmacao executa notificacoes fora da transacao principal, no controller.

## Recomendacao para o sistema novo
1. Separar em use cases: `SolicitarEstornoComToken` e `ConfirmarEstornoComToken`.
2. Explicitar no contrato se o token expira por tempo, alem do cooldown de reemissao.
3. Usar resposta padronizada com `message`, `code` e talvez `data`.
4. Tratar notificacoes e renomeacao de arquivos como efeitos assincronos quando possivel.
5. Registrar auditoria de antes/depois de forma estruturada, mantendo compatibilidade com `tb_log_estorno` se necessario.

## Implementacao Atual Neste Projeto
- Rotas implementadas:
  - `POST /api/lancamento/estorno/token`
  - `PATCH /api/lancamento/estorno/confirmar`
- Autenticacao: `auth:sanctum`
- Contexto exigido: posto ativo no token
- Produto implementado agora: `CIOT`
- Contrato novo usa `operacao_uuid` no lugar de `id_operacao`
- Resposta padronizada:
  - `{"message":"Token gerado!"}`
  - `{"message":"Estorno realizado com sucesso"}`
- Token no sistema atual:
  - expira em `5 minutos`
  - reemissao tambem bloqueada por `5 minutos`
- Persistencia nova criada para suportar o fluxo atual:
  - `lancamento.estorno_tokens`
  - `lancamento.estorno_logs`
- Push notification do beneficiado foi adiado por decisao funcional; neste momento o fluxo envia apenas WhatsApp/webhook.
- Confirmacao atual ignora exclusao contabil do legado por falta de vinculo contabil no modelo atual.
  - Existe `TODO` explicito no codigo para ligar essa etapa quando houver integracao contabil disponivel.
- Renomeacao de anexos foi implementada no storage atual prefixando `D_` e atualizando o metadata salvo em `lancamento.lancamento_anexos`.

## Pseudocodigo - Geracao do token

```ts
function gerarTokenEstorno(input, user) {
  validarProduto(input.produto)
  operacao = buscarOperacao(input.produto, input.id_operacao)
  if (!operacao) throw new Error("Operação não encontrada para o estorno!")

  if (operacao.data_token_estorno && segundosDesde(operacao.data_token_estorno) <= 300) {
    throw new Error("É necessário um intervalo de 5 minutos para gerar um novo token!")
  }

  token = gerarTokenAleatorio(6, "A-Z0-9")
  salvarTokenNaOperacao(input.produto, input.id_operacao, token, now)

  enviarMensagemSolicitandoToken(operacao.beneficiado, token, user.posto)
  enviarPushSeHouverUsuario(operacao.beneficiado)

  return { message: "Token gerado!" }
}
```

## Pseudocodigo - Confirmacao do estorno

```ts
function confirmarEstorno(input, user) {
  validarProduto(input.produto)
  operacao = buscarOperacaoPorToken(input.produto, input.id_operacao, input.token)
  if (!operacao) throw new Error("Nenhum token encontrado")

  if (operacao.jaFaturadoPosto || operacao.jaFaturadoTransportadora) {
    throw new Error("Documento já faturado!")
  }

  lancamento = carregarLancamentoCompleto(input.produto, input.id_operacao)
  validarStatusParaEstorno(lancamento)

  beginTransaction()
  try {
    reverterSaldoEStatus(lancamento)
    registrarLogEstorno(lancamento, operacao, input.motivo, user)
    excluirLancamentosContabeisSeExistirem(lancamento)
    excluirOperacao(input.produto, input.id_operacao)
    commit()
  } catch (e) {
    rollback()
    throw e
  }

  marcarArquivosComoEstornados(lancamento)
  enviarNotificacoesDeSucesso(lancamento)

  return { message: "Estorno realizado com sucesso" }
}
```
