# Spec do consumo `POST /docCiot/utilizacaoDocumento/cadastraOperacao`

## Objetivo

Esta spec descreve a regra de negocio atual do endpoint `docCiot/utilizacaoDocumento/cadastraOperacao` para que ela seja reimplementada em outro sistema.

O novo sistema pode usar o banco refatorado dele, mas deve preservar a mesma logica funcional do legado.

## Escopo funcional

O endpoint registra a utilizacao de um ou mais lancamentos CIOT por um posto.

Ele cobre 3 cenarios de negocio:

1. utilizacao de parcelas de adiantamento;
2. utilizacao de documento do tipo saldo;
3. utilizacao de outros tipos de documento com liquidacao integral.

Tambem pode haver envio de anexos no fluxo em que a utilizacao exige comprovacao via QR Code.

## Rota atual

- Metodo: `POST`
- URL: `/docCiot/utilizacaoDocumento/cadastraOperacao`
- Autenticacao: `jwt-auth`
- Permissao: `CIOT_CONSOMECREDITOBENEFICIADO_WRITE`

## Contrato de entrada

No legado, a requisicao chega como `multipart/form-data` com um campo textual chamado `json` e, opcionalmente, arquivos em `$_FILES`.

Para o novo sistema, o formato pode ser modernizado, mas o contrato funcional deve continuar equivalente.

### Payload logico

```json
{
  "num_doc": "string",
  "token": "string",
  "documentos": [
    {
      "id_documento": 123,
      "valor_utilizado": 100.50,
      "peso_chegada": 27500
    }
  ]
}
```

### Campos

- `num_doc`: numero do CIOT/documento pai.
- `token`: token informado pelo beneficiario/motorista.
- `documentos`: lista de lancamentos a utilizar.
- `documentos[].id_documento`: identificador do lancamento CIOT.
- `documentos[].valor_utilizado`: valor informado quando a utilizacao for parcial ou por adiantamento.
- `documentos[].peso_chegada`: obrigatorio para recalculo de saldo quando o documento for do tipo saldo.

### Anexos

- Arquivos sao opcionais no contrato tecnico.
- Na regra atual, eles so fazem sentido no fluxo com QR Code e saldo ainda nao liberado.
- Cada arquivo deve ter no maximo `5 MB`.

## Contexto obrigatorio obtido do usuario logado

O sistema precisa identificar, a partir do token JWT:

- `id_posto` do posto logado;
- `id_usuario` responsavel pela operacao.

Tambem precisa carregar a configuracao do produto CIOT do posto:

- taxa do posto para calcular `valor_taxa_posto`.

Se o posto nao tiver produto/configuracao CIOT cadastrada, a operacao deve falhar.

## Validacoes iniciais por documento

Cada item de `documentos` deve ser validado individualmente antes de ser efetivado.

### 1. Validacao do token

Para cada `id_documento`, buscar o token salvo no lancamento e validar:

- se o documento nao existir, retornar erro;
- se `tipo_beneficiado = P`:
  - o token no banco deve existir;
  - o token informado deve ser igual ao token salvo;
  - o token expira em `10 minutos`;
- se `tipo_beneficiado = M`:
  - se o token informado for diferente do token salvo, executar a validacao TOTP do motorista;
  - se o token informado for igual ao token salvo, validar expiracao de `10 minutos`.

### 2. Validacao do lancamento

Carregar o lancamento apenas se `status_lancamento != 'C'`.

Se nao encontrar, retornar:

- `O lançamento escolhido não existe!`

### 3. Bloqueio por data

Se existir `data_bloqueio` futura, impedir utilizacao com a mensagem:

- `A parcela de {nome_tipo_documento} está bloqueada até dia {dd-mm-aaaa}`

### 4. Status do posto

Se `status_lancamento_posto = 'B'`, retornar:

- `Este lançamento está bloqueado!`

Se `status_lancamento_posto = 'U'`, retornar:

- `Este lançamento já foi utilizado!`

### 5. Validacao de valor

Para documentos cujo `id_tipo_documento != 1`:

- `valor_utilizado` deve ser maior que zero;
- `saldo_residual` deve ser suficiente para o valor informado.

Mensagens atuais:

- `Informe um valor positivo!`
- `O saldo desse documento não é suficiente para o valor informado!`

## Classificacao da regra por tipo de documento

No legado, a classificacao nao e feita por categoria formal, e sim por combinacao de campos.

Para o novo sistema, a recomendacao e modelar explicitamente uma categoria de documento, mas mantendo o comportamento abaixo.

### 1. Adiantamentos

No legado, entram nesta regra os documentos cujo `nome_tipo_documento` seja:

- `ADIANTAMENTO`
- `ADIANTAMENTO 1`
- `ADIANTAMENTO 2`
- `ADIANTAMENTO 3`
- `ADIANTAMENTO 4`
- `ADIANTAMENTO 5`

#### Regra

Para cada documento:

1. somar `valor_utilizado` no total da operacao;
2. calcular `saldo_residual_atualizado = saldo_residual - valor_utilizado`;
3. definir `status_lancamento_posto`:
   - `P` quando ainda restar saldo;
   - `U` quando zerar o saldo;
4. inserir uma operacao de utilizacao;
5. atualizar o lancamento original;
6. gerar lancamento contabil.

#### Persistencia funcional

Criar uma operacao contendo:

- `valor_utilizado` = valor informado;
- `valor_taxa_posto` = `valor_utilizado * taxa_posto / 100`;
- `data_utilizacao` = data/hora atual;
- `id_tipo_documento`;
- `id_posto_saque`;
- `id_lancamento_ciot`.

Atualizar o lancamento CIOT:

- `status_lancamento = 'A'`
- `saldo_residual = saldo_residual_atualizado`
- `data_token = null`
- `status_lancamento_posto = 'P'` ou `'U'`

#### Regra contabil

Se o status anterior do lancamento no posto era:

- `D`: contabilizar com `valor_pag` original no credito/debito da transportadora e `valor_utilizado` no posto;
- `P`: contabilizar como reutilizacao parcial, usando `0.00` no lado da transportadora e `valor_utilizado` no posto.

## 2. Saldo

No legado, saldo e identificado por `nome_tipo_documento = 'SALDO'` e tambem pela validacao `id_tipo_documento = 1` em pontos auxiliares.

#### Regra

1. carregar informacoes complementares do saldo;
2. se `peso_chegada` ainda nao existir no registro auxiliar, usar o valor recebido na requisicao;
3. recalcular o saldo via calculadora interna;
4. determinar o status final conforme `liberacao` e presenca de anexos;
5. inserir a operacao;
6. atualizar o lancamento com os valores recalculados;
7. gerar contabilizacao normal ou contabilizacao com quebra.

#### Determinacao de status

Usar a flag de liberacao do lancamento:

- se `liberacao = true`:
  - `status_lancamento = 'A'`;
  - usar `valor_pag` ja liberado no lugar do valor recalculado;
  - restaurar `peso_chegada` anterior na tabela auxiliar;
- se `liberacao = false` e houver anexos na requisicao:
  - `status_lancamento = 'L'`;
- se `liberacao = false` e nao houver anexos:
  - `status_lancamento = 'D'`.

Em todos os casos, o lancamento fica com:

- `saldo_residual = 0.00`
- `status_lancamento_posto = 'U'`

#### Taxa da transportadora

Carregar a configuracao CIOT da transportadora.

Se o lancamento tiver `porcentagem_taxa_transportadora` preenchida, ela sobrescreve a taxa padrao da transportadora.

Calcular:

- `valor_taxa_transportadora = valor_final_utilizado * taxa_transportadora / 100`

#### Regra de quebra

Se `valor_pagar_recalculado != valor_pag_original`:

1. gerar um lancamento contabil padrao para o valor recalculado;
2. gerar um segundo lancamento contabil de quebra com a diferenca `valor_pag_original - valor_pagar_recalculado`.

Se nao houver diferenca, gerar apenas o lancamento contabil padrao.

#### Upload de anexos

Quando houver anexos e `liberacao = false`:

1. validar que todos os arquivos existem e nao vieram com erro;
2. validar limite maximo de `5 MB` por arquivo;
3. armazenar os arquivos no diretorio logico:
   - `docCiot/{yyyy-mm}/{cnpj_cpf_transportadora}`
4. nomear o arquivo com prefixo do `id_documento` seguido de identificador unico.

## 3. Outros tipos de documento

Para qualquer documento que nao seja classificado como adiantamento nem saldo:

1. inserir operacao com utilizacao integral de `valor_pag`;
2. atualizar o lancamento para utilizado integralmente.

#### Persistencia funcional

Criar a operacao com:

- `valor_utilizado = valor_pag`
- `valor_taxa_posto = valor_pag * taxa_posto / 100`
- `data_utilizacao = agora`
- `id_tipo_documento`
- `id_posto_saque`
- `id_lancamento_ciot`

Atualizar o lancamento com:

- `status_lancamento = 'L'`
- `saldo_residual = 0.00`
- `status_lancamento_posto = 'U'`

## Logs e efeitos colaterais

Para cada documento processado com sucesso:

1. registrar log em `tb_log_doc_frete` com:
   - `id_usuario`
   - `id_lancamento_doc_frete = id_documento`
   - `data_log`
   - `acao = 'D'`
   - `id_produto = 3`
2. gravar no registro da operacao os IDs dos lancamentos contabeis gerados.

Ao final da operacao:

1. buscar telefone do beneficiario:
   - motorista, quando `tipo_beneficiado = 'M'`;
   - proprietario, quando `tipo_beneficiado = 'P'`;
2. montar resumo com parcelas utilizadas e parcelas restantes;
3. salvar log de envio de WhatsApp;
4. enviar webhook/WhatsApp de confirmacao para o beneficiario.

## Transacao

A operacao deve ser transacional.

Se qualquer validacao, persistencia, contabilizacao ou upload falhar:

- desfazer a transacao principal;
- desfazer transacoes contabeis auxiliares;
- propagar o erro.

## Resposta de sucesso

```json
{
  "sucesso": "Cadastro realizado com sucesso!",
  "num_doc": "123456",
  "id_lancamento": 999,
  "produto": "CIOT",
  "data": "2026-05-06 14:30:00",
  "valor_total": 1500.75
}
```

### Regras do retorno

- `id_lancamento` no legado retorna o `id_documento` do ultimo item iterado;
- `valor_total` representa:
  - soma dos `valor_utilizado` em adiantamentos;
  - valor recalculado do saldo, quando o fluxo for saldo;
  - para outros tipos, o legado nao acumula explicitamente no retorno, entao esse comportamento deve ser definido de forma consistente no novo sistema.

## Mensagens de erro mapeadas do legado

- `Não foi possível encontrar o documento!`
- `Não foi encontrado nenhum token!`
- `Token invalido!`
- `Token expirado!`
- `O lançamento escolhido não existe!`
- `A parcela de {nome_tipo_documento} está bloqueada até dia {dd-mm-aaaa}`
- `Este lançamento está bloqueado!`
- `Este lançamento já foi utilizado!`
- `Informe um valor positivo!`
- `O saldo desse documento não é suficiente para o valor informado!`
- `Produto não cadastrado!`
- `Sem arquivos para enviar!`
- `O arquivo excede o tamanho de 5 MB!`
- `Erro na contabilidade, contate suporte!`

## Mapeamento funcional sugerido para o sistema novo

O banco novo nao precisa copiar os nomes do legado, mas precisa ter entidades equivalentes a:

1. `lancamento_ciot`
2. `operacao_utilizacao_ciot`
3. `configuracao_produto_posto_ciot`
4. `configuracao_produto_transportadora_ciot`
5. `informacao_saldo_ciot`
6. `log_operacao_documento`
7. `log_envio_confirmacao`
8. `anexo_operacao` ou `documento_comprobatorio`
9. `lancamento_contabil_relacionado`

## Recomendacoes para a reimplementacao

1. modelar uma categoria formal do documento em vez de depender de `nome_tipo_documento`;
2. separar claramente os conceitos de `status_lancamento` e `status_lancamento_posto` com enums nomeados;
3. tornar explicita a regra de quando anexos sao obrigatorios;
4. evitar retorno dependente do ultimo item do loop;
5. substituir o campo textual `json` por payload JSON real, se o novo integrador permitir;
6. manter compatibilidade funcional com token, recalculo de saldo, contabilizacao e notificacao.

## Observacoes importantes

1. o legado mistura regra de negocio com detalhes de infraestrutura, especialmente upload, contabilizacao e envio de WhatsApp;
2. para o novo sistema, a prioridade deve ser preservar o resultado funcional, nao a estrutura tecnica interna;
3. se houver necessidade de fechar contrato externo, vale transformar esta spec em OpenAPI com exemplos separados para:
   - adiantamento;
   - saldo sem anexo;
   - saldo com anexo;
   - outros tipos.
