# usuarios-contexto-ativo-spec

## Objetivo

Definir uma visao unica de `Usuarios` para o front, com o backend responsavel por resolver o escopo de dados conforme o usuario autenticado, o contexto ativo e o nivel de acesso.

## Motivacao

- O front nao deve decidir regra de negocio espalhando condicoes por rota, tipo de pessoa ou grupo.
- A experiencia de usuario fica mais simples quando existe uma unica area visual de `Usuarios`.
- `nivel_acesso` resolve hierarquia de administracao, nao escopo de dados de usuarios.
- O backend ja possui contexto ativo na sessao e relacoes empresariais capazes de delimitar o conjunto visivel.
- `superAdmin` precisa continuar vendo tudo, sem depender de filtro local no front.

## Decisao de Produto

O produto deve tratar `Usuarios` como uma unica area funcional no front.

O backend continua sendo a fonte de verdade para:

- definir se o usuario autenticado pode ver tudo
- definir se o usuario autenticado deve ser filtrado por contexto ativo
- impedir vazamento de usuarios fora do escopo

Regra principal:

- `superAdmin` pode ver todos os usuarios
- qualquer outro usuario ve somente os usuarios permitidos pelo seu contexto ativo e pelos seus vinculos de autorizacao

## Direcao Recomendada de API

O contrato preferencial para o front deve ser unico na operacao de usuarios.

Exemplo de comportamento esperado:

- `GET /api/usuarios`
- `GET /api/usuarios/{id}`
- `POST /api/usuarios`
- `PATCH /api/usuarios/{id}`
- `PUT /api/usuarios/{id}/senha`
- `DELETE /api/usuarios/{id}`
- `PUT /api/usuarios/{id}/grupos-permissao`
- `GET /api/usuarios/{id}/permissoes`
- `GET /api/usuarios/{id}/empresas` quando a tela precisar detalhar relacoes empresariais

Durante transicao interna, o backend pode manter mais de uma implementacao de consulta, mas o front nao deve precisar decidir entre "interno" e "empresarial".

## Regra de Escopo de Usuario

O backend deve resolver o escopo sempre no servidor.

No fluxo de listagem e detalhe:

- se o usuario autenticado for `superAdmin`, o backend nao aplica filtro de escopo empresarial
- se o usuario autenticado nao for `superAdmin`, o backend filtra os usuarios pelo contexto ativo e pelas relacoes autorizadas do usuario autenticado
- a API nao deve aceitar parametro externo para "trocar contexto" de consulta de usuarios
- o front nao deve enviar identificador de empresa, posto ou transportadora para decidir o subconjunto de usuarios visivel

Operacoes afetadas pelo escopo:

- listagem
- detalhe
- atualizacao
- alteracao de senha
- exclusao
- consultas auxiliares ligadas ao usuario, como empresas relacionadas

## Regra de Autorizacao

Separar claramente:

- permissao para acessar a area de usuarios
- nivel de acesso para administrar grupos de permissao
- escopo de dados do usuario autenticado

O nivel de acesso nao deve ser usado como substituto do escopo de usuarios.

Em outras palavras:

- `nivel_acesso` responde "o que eu posso administrar em permissao"
- contexto ativo e relacoes empresariais respondem "quais usuarios eu posso ver"
- `superAdmin` responde "posso ver tudo"

## Regra de Visibilidade De Grupos

Quando o backend expuser grupos de permissao dentro da tela de usuarios, a visibilidade desses grupos continua sujeita a:

- nivel de acesso do usuario autenticado
- contexto ativo do token, quando aplicavel

Essa regra vale para a administracao de grupos de permissao, mas nao substitui o escopo de usuarios.

## Regra de Persistencia

Ao criar ou atualizar usuarios:

- o backend deve validar que os grupos vinculados estao dentro do nivel e do contexto permitidos
- o backend deve validar que a mutacao nao referencia usuarios fora do escopo
- o backend deve manter a mesma regra de visibilidade na listagem, no detalhe e nas mutacoes

Se o usuario autenticado nao tiver contexto util para a operacao, a API nao deve inferir acesso ampliado.

## Politica De Resposta

Para operacoes em usuario fora do escopo:

- preferencia por `404` em `show`, `update`, `delete` e similares, para nao expor existencia de usuario fora do escopo

Para tentativas de vinculo ou mutacao com grupo fora do nivel ou contexto permitidos:

- `403` quando o problema for autorizacao do solicitante
- `422` quando o problema for contrato ou validacao do payload

## Testes Minimos

Cobertura minima esperada:

- `superAdmin` ve todos os usuarios
- usuario nao `superAdmin` ve apenas usuarios do proprio contexto ativo
- detalhe de usuario fora do escopo retorna `404`
- atualizacao de usuario fora do escopo retorna `404`
- alteracao de senha fora do escopo retorna `404`
- exclusao fora do escopo retorna `404`
- grupos de permissao continuam respeitando `nivel_acesso`
- o front nao depende de decidir entre rota interna e rota empresarial para montar a tela

## Fora De Escopo Agora

- criar regra de `created_by` para usuarios
- redefinir toda a hierarquia de permissao do sistema
- trocar o modelo de contexto ativo
- migrar o frontend neste pacote de entrega

## Resultado Esperado

Ao final, o front opera com uma unica area de `Usuarios`, enquanto o backend aplica:

- bypass total para `superAdmin`
- filtro por contexto ativo para os demais usuarios
- hierarquia de permissao separada para administracao de grupos

O resultado e uma interface mais simples, sem deslocar regra de negocio para o front e sem usar `nivel_acesso` como escopo de dados.
