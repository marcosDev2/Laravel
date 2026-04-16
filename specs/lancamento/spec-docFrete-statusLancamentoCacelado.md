# Spec da rota `docFrete/statusLancamentoCacelado`

## Objetivo

Cancelar um lancamento de DocFrete pelo seu `id_lancamento_doc_frete`.

## Rota

- `PATCH /docFrete/statusLancamentoCacelado/{id}`

## Autenticacao e permissao

- Requer `Authorization: Bearer <token>`.
- Middleware: `jwt-auth`.
- Permissao: `DOCFRETE_CANCELADOC_WRITE`.

## Entrada

- Path param obrigatorio: `id`
- Body: nao e necessario

## Fluxo

1. Buscar o lancamento em `tb_lancamento_doc_frete` pelo `id`.
2. Ler os campos:
   - `conferido`
   - `status_lancamento`
   - `id_lancamento_contabil`
3. Validar regras de cancelamento.
4. Atualizar o status do lancamento para cancelado.
5. Registrar log em `tb_log_doc_frete`.
6. Se o usuario logado for do tipo `A`, registrar tambem produtividade.

## Regras de negocio

### Cancelamento permitido

- Se `status_lancamento = 'L'`, o lancamento pode ser cancelado.
- Neste caso, atualizar para:
  - `status_lancamento = 'C'`
  - `id_lancamento_contabil = null`

### Cancelamento nao permitido

- Se `status_lancamento = 'C'`, retornar erro de ja cancelado.
- Se `conferido = true`, retornar erro de ja conferido.
- Na implementacao atual, a rotina principal aceita apenas lancamentos em `L`.
- A variante de posto/conferencia tem a mesma finalidade, mas filtra pelo posto do usuario.

## Validacoes e erros

- Se o lancamento nao for encontrado, a variante de posto/conferencia retorna `404`.
- Para a rota principal, o comportamento historico nao trata `404` explicitamente.
- Se o lancamento ja estiver cancelado, retornar erro.
- Se o lancamento ja estiver conferido, retornar erro.
- Se o token for invalido, retornar `403`.

## Persistencia

### Atualizacao do lancamento

Tabela: `tb_lancamento_doc_frete`

Campos atualizados:

- `status_lancamento = 'C'`
- `id_lancamento_contabil = null`

### Log

Tabela: `tb_log_doc_frete`

Campos gravados:

- `id_usuario`
- `id_lancamento_doc_frete`
- `data_log`
- `acao = 'C'`
- `descricao = null`

### Produtividade

Se `tipo_usuario = 'A'`, gravar produtividade com:

- `data_conferencia`
- `situacao_aprovado = 'C'`
- `id_lancamento_doc_frete`
- `id_usuario`

## Resposta de sucesso

- HTTP `200`

```json
{
  "sucesso": "Lançamento cancelado com sucesso!"
}
```

## Observacoes para reimplementar em Laravel

- Usar `Request` com JWT no header.
- Validar permissao antes de executar a regra.
- Ideal usar transacao para manter update, log e produtividade consistentes.
- Manter o nome da rota com `Cacelado` se quiser compatibilidade com o legado.
- Existe uma segunda rota equivalente para conferencia de posto:
  - `PATCH /docFrete/posto/conferencia/statusLancamentoCacelado/{id}`
  - Mesma regra, mas limitada ao posto do usuario logado.
