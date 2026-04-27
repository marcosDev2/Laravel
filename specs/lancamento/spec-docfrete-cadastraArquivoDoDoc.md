# Spec da rota `POST /docFrete/utilizacaoDocumento/cadastraArquivoDoDoc`

## Objetivo

Essa rota **nao faz apenas anexo de documento**. No comportamento atual ela:

1. recebe um ou mais arquivos;
2. valida e atualiza um lancamento de `DocFrete`;
3. muda status do lancamento para `L`;
4. grava log;
5. salva os arquivos no storage;
6. gera lancamento contabil;
7. vincula o `id_lancamento_contabil` ao lancamento.

Ou seja: hoje ela representa uma **acao de efetivacao de lancamento com upload de anexos**, nao apenas um "upload de arquivo".

## Rota atual

- Metodo: `POST`
- Path: `/docFrete/utilizacaoDocumento/cadastraArquivoDoDoc`
- Middleware: `jwt-auth`
- Controller de entrada: `App\DocFrete\Controller\LancamentoNovo::cadastraArquivoDoDoc`
- Regra principal: `App\DocFrete\Controller\CadastraArquivoDoDoc::executa`

## Formato da requisicao

A implementacao atual espera `multipart/form-data`.

### Campos esperados

- `json`: string JSON enviada em `$_POST['json']`
- arquivos: enviados em `$_FILES` com um ou mais campos

### Payload logico esperado dentro do `json`

```json
{
  "codigo": 123,
  "numero_doc": "CTE-0001",
  "id_tipo_documento": 2,
  "valor_pag": 1500.00,
  "peso_chegada": "",
  "tipo_empresa": "M",
  "id_transportadora": 999,
  "id_posto": 10
}
```

## O que a rota faz

### 1. Valida arquivos recebidos

- Todos os arquivos precisam existir.
- Todos precisam chegar sem erro de upload.
- Cada arquivo pode ter no maximo `5 MB`.
- Se qualquer arquivo falhar, a operacao inteira falha.

### 2. Identifica o usuario autenticado

- Usa os headers da requisicao para descobrir o usuario via `pegaDadosUsuario`.
- Esse usuario eh usado no log do lancamento.

### 3. Busca o lancamento base

Busca em `tb_lancamento_doc_frete` pelo `codigo` informado e junta com `tb_transportadora` para obter:

- `id_lancamento_doc_frete`
- `status_lancamento`
- `peso_chegada`
- `valor_pag`
- `id_tipo_documento`
- `numero_doc`
- `cnpj_cpf`

Se nao encontrar o lancamento, retorna erro.

### 4. Impede duplicidade funcional

Ela consulta outros lancamentos com o mesmo `numero_doc`.

Se encontrar outro registro com:

- mesmo `numero_doc`;
- mesmo `id_tipo_documento`;
- status `L` ou `A`;

entoa bloqueia a operacao com erro de documento ja existente para aquele tipo.

Na pratica, essa rota protege contra duplicidade de documento "ativo" para o mesmo numero e tipo.

### 5. Valida campos de negocio

- `id_tipo_documento` eh obrigatorio.
- `valor_pag` eh obrigatorio.
- Se `id_tipo_documento = 1`, `peso_chegada` eh obrigatorio.
- Se `id_tipo_documento != 1`, `peso_chegada` nao pode ser enviado.
- `peso_chegada` nao pode ser maior que `99999`.
- Se `id_tipo_documento = 2`, `valor_pag` maximo = `28000`.
- Para outros tipos, `valor_pag` maximo = `20000`.
- Se o lancamento ja estiver com status `A`, a rota bloqueia a alteracao.

## Efeitos colaterais da rota

### 1. Atualiza o lancamento

Atualiza `tb_lancamento_doc_frete` no registro indicado por `codigo` com:

- `status_lancamento = 'L'`
- `data_lancamento = now()`
- `conferido = false`
- `numero_doc = numero_doc informado`
- `valor_pag = valor_pag informado`
- `peso_chegada = peso_chegada informado ou null`
- `id_tipo_documento = id_tipo_documento informado`
- `valor_taxa_posto = percentual do posto sobre valor_pag`
- `valor_taxa_transp = percentual da transportadora sobre valor_pag`

### 2. Calcula taxas

As taxas sao recalculadas a partir de:

- produto `2` para transportadora/matriz/filial;
- produto `2` para posto;
- percentual configurado nas relacoes de produto.

### 3. Grava log

Insere em `tb_log_doc_frete`:

- `id_usuario`
- `id_lancamento_doc_frete`
- `data_log`
- `acao = 'L'`
- `id_produto = 2`

### 4. Salva anexos

Os arquivos sao enviados para o storage de documentos no caminho:

```text
docFrete/YYYY-MM/{cnpj_cpf_da_transportadora}
```

Nome base do arquivo:

```text
{sequencia}_{cnpj}_{codigo}_{timestamp}
```

Observacoes:

- a sequencia comeca em `0`;
- o timestamp usado no nome eh o instante da operacao;
- o mes usado na pasta vem da `data_lancamento` do registro.

### 5. Gera lancamento contabil

Tambem cria um lancamento contabil com:

- `id_empresa = 1`
- `id_historico = 272`
- observacao: `POSTO REALIZA LANÇAMENTO DE PARCELA - FRETE`

Movimentos:

- conta `1513`, operacao `C`, valor = `valor_pag`
- conta `1462`, operacao `D`, valor = `valor_pag`

Depois grava o `lastInsertId()` retornado na coluna `id_lancamento_contabil` do proprio lancamento de frete.

### 6. Usa transacao

A rotina trabalha com transacao.

Se qualquer etapa falhar:

- desfaz alteracoes no banco principal;
- desfaz alteracoes na transacao contabil;
- retorna erro.

## Resposta atual

Em caso de sucesso:

```json
{
  "sucesso": "Cadastro realizado com sucesso!"
}
```

Em caso de erro:

- a excecao eh propagada com a mensagem iniciando em:

```text
Erro ao cadastrar arquivo do Doc:
```

## Leitura semantica da rota

Pelo nome, parece ser apenas "anexar arquivo".

Na pratica, ela executa uma operacao composta:

- anexa arquivo;
- altera dados do lancamento;
- muda status;
- gera log;
- integra com contabil.

Entao, para a refatoracao em Laravel, o ideal eh decidir entre dois caminhos.

## Recomendacao de desenho HTTP

### Opcao recomendada: manter `POST`

Se a nova rota continuar fazendo **upload + mudanca de estado + efeitos colaterais**, `POST` eh o metodo mais coerente.

Motivos:

- cria anexos novos;
- dispara processamento de negocio;
- nao eh uma simples atualizacao parcial de um recurso;
- `multipart/form-data` com upload costuma ser mais natural com `POST`.

### Quando faria sentido usar `PATCH`

`PATCH` faria sentido se a responsabilidade fosse apenas:

- alterar parcialmente um lancamento ja existente;
- sem criar novos anexos;
- sem fluxo de "efetivacao" de negocio.

Exemplo:

- `PATCH /lancamentos-doc-frete/{id}` para trocar `status`, `valor_pag`, `peso_chegada` ou `id_tipo_documento`

## Recomendacao de refatoracao

Se o objetivo eh organizar melhor banco e responsabilidade, eu separaria em duas operacoes:

### 1. Upload de anexos

`POST /lancamentos-doc-frete/{id}/anexos`

Responsabilidade:

- receber arquivos;
- validar tamanho/tipo;
- persistir metadados de anexo;
- salvar arquivo no storage.

### 2. Atualizacao do lancamento

`PATCH /lancamentos-doc-frete/{id}`

Responsabilidade:

- atualizar `numero_doc`, `valor_pag`, `peso_chegada`, `id_tipo_documento`;
- recalcular taxas;
- trocar status;
- gravar log;
- disparar integracoes, se fizer parte da regra.

## Conclusao objetiva

Para o comportamento atual, **eu nao migraria essa rota para `PATCH`**.

Se ela continuar anexando arquivo e executando a efetivacao do lancamento, mantenha como `POST`.

Se quiser um desenho mais limpo no Laravel, separe:

- `POST` para anexos;
- `PATCH` para atualizacao parcial do lancamento.
