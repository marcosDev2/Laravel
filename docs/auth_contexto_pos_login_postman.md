# Postman - Auth / Contexto Pos-Login

## Arquivo para importar

- `postman/auth_contexto_pos_login.postman_collection.json`

## Objetivo

- Validar o fluxo novo de autenticacao com contexto empresarial.
- Testar o comportamento real do backend com `Set-Cookie` e cookie jar do Postman.
- Confirmar login, contexto pendente, listagem de contextos, ativacao manual do contexto, refresh e logout.

## Como importar

1. Abra o Postman.
2. Clique em `Import`.
3. Selecione o arquivo `postman/auth_contexto_pos_login.postman_collection.json`.
4. Abra a collection importada e ajuste as variaveis antes de executar as requisicoes.

## Variaveis da collection

- `url_api`: URL base da API com `/api`
  - Exemplo: `http://localhost/api`
- `cpf`: CPF do usuario que sera autenticado
- `password`: senha do usuario
- `grupo_uuid`: UUID do grupo empresarial escolhido no contexto
- `pessoa_uuid`: UUID da pessoa escolhida dentro do grupo

## Sequencia recomendada

1. Execute `Login`.
2. Confira se a resposta contem `contexto_login`.
3. Execute `Me (Sem Contexto)`.
4. Se `contexto_login.contexto_pendente` estiver `true`, execute `Contextos Disponiveis`.
5. Escolha manualmente uma combinacao valida e preencha `grupo_uuid` e `pessoa_uuid` nas variaveis da collection.
6. Execute `Contexto Ativo`.
7. Execute `Me (Com Contexto)` para confirmar o contexto salvo.
8. Execute `Refresh` para validar a rotacao do par de cookies.
9. Execute `Logout` para invalidar a sessao atual.

## Leitura esperada de `contexto_login`

- `contexto_pendente`
  - `true`: o usuario ainda precisa escolher uma combinacao de contexto
  - `false`: o usuario ja esta operando com um contexto ativo
- `contexto_tipo_pessoa`
  - Tipo salvo no token, por exemplo `empresa`, `transportadora` ou `posto`
- `contexto_pessoa_uuid`
  - UUID da pessoa escolhida no contexto ativo
- `opcoes_disponiveis.grupos`
  - Lista agrupada por grupo empresarial
  - Cada item traz `grupo_uuid`, `grupo_nome`, `tipo_pessoa`, `tipo_pessoa_permitido_uuid` e `pessoas`

## Como funciona a autenticacao no Postman

- Esta collection nao usa `Authorization: Bearer {{token}}`.
- O backend retorna `access_token` e `refresh_token` via `Set-Cookie`.
- O Postman deve armazenar esses cookies no cookie jar e reenvia-los automaticamente nas proximas requests.
- Se os cookies nao forem reenviados, as rotas autenticadas vao responder como nao autenticadas ou sem contexto.

## Observacao importante sobre localhost

- Nesta entrega nao foi alterada a configuracao local de cookies.
- O projeto usa `AUTH_COOKIE_SECURE=true` por padrao quando nenhuma variavel local sobrescreve isso.
- Em ambiente `http://localhost`, cookies com flag `Secure` normalmente nao sao reenviados pelo Postman.
- Se isso acontecer, o login pode responder com sucesso e ainda assim `Me`, `Contextos Disponiveis`, `Contexto Ativo`, `Refresh` e `Logout` nao funcionarem no Postman local.
- Nesse caso, a collection continua correta, mas o ambiente local precisa aceitar cookies nao seguros ou expor a API por HTTPS para o teste funcionar ponta a ponta.

## Compatibilidade com collections existentes

- Esta collection e dedicada ao fluxo novo de auth + contexto pos-login.
- A collection `postman/APROMSNET.postman_collection.json` nao foi alterada nesta entrega.
- A collection principal ainda reflete o fluxo antigo baseado em token manual e nao deve ser considerada a referencia para validar esse pos-login novo.
