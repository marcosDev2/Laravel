# Postman - Autorizacao / Grupos Empresariais

## Arquivo para importar

- `postman/autorizacao_grupos_empresariais.postman_collection.json`

## Como importar

1. Abra o Postman.
2. Clique em `Import`.
3. Selecione o arquivo `postman/autorizacao_grupos_empresariais.postman_collection.json`.
4. Ajuste as variaveis da collection antes de executar as requisicoes.

## Variaveis da collection

- `url_api`: URL base da API com `/api`
  - Exemplo: `http://localhost:8000/api`
- `token`: token Bearer de autenticacao
- `tipo_uuid`: UUID de um tipo permitido ja criado
- `grupo_uuid`: UUID de um grupo empresarial ja criado
- `pessoa_uuid_1`: UUID de uma pessoa juridica valida
- `pessoa_uuid_2`: UUID de outra pessoa juridica valida

## O que a collection cobre

### Tipos de Pessoas Permitidos

- Listar
- Criar
- Detalhar
- Atualizar
- Inativar
- Select de tipos ativos
- Listar colunas de validacao
- Listar empresas disponiveis por tipo

### Grupos Empresariais

- Listar
- Select
- Criar
- Detalhar
- Atualizar
- Excluir
- Show empresas
- Sync empresas

## Observacoes

- A rota de `DELETE` de tipos permitidos apenas inativa o registro.
- A rota de empresas por tipo aceita `grupo_uuid` para edicao de um grupo que ja usa um tipo inativo.
- As requisicoes usam `Authorization: Bearer {{token}}`.
