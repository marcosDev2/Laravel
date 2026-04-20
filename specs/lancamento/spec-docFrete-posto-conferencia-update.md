# Spec da rota `docFrete/posto/conferencia/{id}`

## Objetivo

Atualizar um lancamento de DocFrete no contexto de conferencia de posto.

## Rota

- `POST /docFrete/posto/conferencia/{id}`

## Autenticacao e permissao

- Requer `Authorization: Bearer <token>`.
- Middleware: `jwt-auth`.
- Permissao: `DOCFRETE_LANCADIGITAL_WRITE`.

## Entrada

- Path param obrigatorio: `id`
- O corpo deve vir em `$_POST['json']`
- Pode haver anexos em `$_FILES`

### Campos esperados no JSON

- `numero_doc` obrigatorio
- `id_tipo_documento` obrigatorio
- `peso_chegada` obrigatorio apenas quando `id_tipo_documento = 1`
- `valor_pag` obrigatorio para a atualizacao

## Fluxo

1. Validar que existe `$_POST['json']`.
2. Ler o JSON das alteracoes.
3. Validar `numero_doc`.
4. Remover zeros a esquerda de `numero_doc`.
5. Validar a regra de `peso_chegada` conforme `id_tipo_documento`.
6. Buscar o lancamento pelo `id` e pelo posto do usuario logado.
7. Verificar se o lancamento pode ser alterado.
8. Verificar se nao houve alteracao recente nos ultimos 5 minutos.
9. Validar se o usuario e o lancamento pertencem ao contexto de posto.
10. Atualizar o lancamento.
11. Gravar log da alteracao.

## Regras de negocio

### Perfil do usuario

- Apenas usuario do tipo `P` pode alterar lancamentos de posto.
- Se o lancamento nao for de posto, a operacao deve ser recusada.

### Status permitido

- O lancamento precisa estar com `status_lancamento = 'L'`.
- Se estiver conferido ou cancelado, a atualizacao deve ser bloqueada.

### Periodo de alteracao

- O lancamento so pode ser alterado dentro do periodo permitido de conferencia.
- Se o periodo expirou, retornar erro informando que nao e possivel alterar.

### Limite temporal de alteracao

- Se a ultima alteracao do lancamento tiver menos de 5 minutos, a rota deve retornar erro.

### Arquivos

- Se existirem arquivos em `$_FILES`, eles devem ser validados e vinculados ao lancamento.

## Atualizacao executada

Campos alterados:

- `numero_doc`
- `id_tipo_documento`
- `status_lancamento = 'L'`
- `peso_chegada` quando aplicavel
- `valor_pag`

## Log

O sistema grava um log em `tb_log_doc_frete` com:

- `id_usuario`
- `id_lancamento_doc_frete`
- `data_log`
- `acao = 'A'`
- `valor_antigo` com os dados anteriores serializados em JSON

## Resposta de sucesso

- HTTP `200`

```json
{
  "sucesso": "Lançamento alterado com sucesso!",
  "arquivos": []
}
```

## Erros esperados

- `Por favor, informe as alterações que devem ser realizadas!`
- `O numero do documento não foi preenchido corretamente!`
- `O campo Peso Chegada é obrigatório!`
- `O campo Peso Chegada não pode ser preenchido!`
- `Lançamento não foi encontrado!`
- `Já existe um lançamento com o mesmo CTE, transportadora e tipo.`
- `Este lançamento já passou do período de conferência, impossível realizar alteração!`
- `Não é possivel alterar esse documento`
- `Apenas usuarios posto podem alterar lançamentos de posto.`
- `Ainda não passaram 5 minutos desde a última alteração.`

## Observacoes para reimplementar em Laravel

- O legado espera o payload dentro de `$_POST['json']`, nao como JSON puro no body.
- A parte de contabilidade existe no codigo legado, mas esta spec ignora essa etapa por pedido.
- Idealmente, use transacao para atualizar lancamento, gravar log e anexos de forma atomica.
- A validacao por posto depende da associacao do usuario autenticado.
