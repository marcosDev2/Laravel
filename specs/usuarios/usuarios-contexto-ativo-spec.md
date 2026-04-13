# usuarios-contexto-ativo-spec

## Objetivo

Definir uma visao unica de `Usuarios` para o front, com o backend responsavel por resolver o escopo de dados conforme o usuario autenticado, o contexto ativo e a hierarquia de acesso.

## Motivacao

- O front nao deve decidir regra de negocio espalhando condicoes por rota, tipo de pessoa ou grupo.
- A experiencia de usuario fica mais simples quando existe uma unica area visual de `Usuarios`.
- `nivel_acesso` resolve hierarquia de administracao e bloqueio de edicao, nao apenas filtros visuais.
- O backend ja possui contexto ativo na sessao e relacoes empresariais capazes de delimitar o conjunto visivel.
- `SUPER_ADMIN` precisa continuar vendo tudo e poder promover outros usuarios, sem depender de filtro local no front.

## Decisao de Produto

O produto deve tratar `Usuarios` como uma unica area funcional no front.

O backend continua sendo a fonte de verdade para:

- definir se o usuario autenticado pode ver tudo
- definir se o usuario autenticado deve ser filtrado por contexto ativo
- impedir vazamento de usuarios fora do escopo
- impedir acesso a usuarios acima da hierarquia do solicitante

Regra principal:

- `SUPER_ADMIN` pode ver todos os usuarios
- usuarios abaixo de `SUPER_ADMIN` nao devem listar, ver nem editar usuarios de nivel superior
- a API deve ocultar esses registros na listagem e responder `404` em detalhe, edicao, senha e exclusao quando o alvo estiver acima da hierarquia do solicitante
- `SUPER_ADMIN` pode promover outros usuarios para `SUPER_ADMIN` se o fluxo permitir essa mutacao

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

- se o usuario autenticado for `SUPER_ADMIN`, o backend nao aplica filtro de escopo empresarial nem bloqueio por hierarquia
- se o usuario autenticado nao for `SUPER_ADMIN`, o backend filtra os usuarios pelo contexto ativo, pelas relacoes autorizadas e pela hierarquia do usuario autenticado
- a API nao deve aceitar parametro externo para "trocar contexto" de consulta de usuarios
- o front nao deve enviar identificador de empresa, posto ou transportadora para decidir o subconjunto de usuarios visivel

Operacoes afetadas pelo escopo:

- listagem
- detalhe
- atualizacao
- alteracao de senha
- exclusao
- consultas auxiliares ligadas ao usuario, como empresas relacionadas

## Regra de Hierarquia

A hierarquia de acesso deve ser aplicada junto com o contexto ativo.

- `SUPER_ADMIN` ve e administra todos os usuarios
- usuarios abaixo de `SUPER_ADMIN` nao podem ver ou editar usuarios acima do proprio nivel
- ao editar um usuario, o backend deve bloquear alteracoes de nome, grupos de permissao, permissoes negadas e grupos empresariais quando o alvo estiver acima da hierarquia do solicitante
- a tela de usuarios nao deve exibir acoes de edicao para registros acima da hierarquia do usuario autenticado

## Regra de Autorizacao

Separar claramente:

- permissao para acessar a area de usuarios
- nivel de acesso para administrar grupos de permissao e usuarios
- escopo de dados do usuario autenticado

O nivel de acesso nao deve ser usado como substituto do escopo empresarial de usuarios.

Em outras palavras:

- `nivel_acesso` responde "o que eu posso administrar em permissao"
- `nivel_acesso` tambem responde "quais usuarios eu posso ver ou editar"
- contexto ativo e relacoes empresariais respondem "quais usuarios eu posso ver"
- `SUPER_ADMIN` responde "posso ver tudo e posso promover outros usuarios"

## Regra de Visibilidade De Grupos

Quando o backend expuser grupos de permissao dentro da tela de usuarios, a visibilidade desses grupos continua sujeita a:

- nivel de acesso do usuario autenticado
- contexto ativo do token, quando aplicavel
- somente `SUPER_ADMIN` deve acessar a gestao de grupos de permissao

Essa regra vale para a administracao de grupos de permissao, mas nao substitui o escopo de usuarios.

## Regra de Persistencia

Ao criar ou atualizar usuarios:

- o backend deve validar que os grupos vinculados estao dentro do nivel e do contexto permitidos
- o backend deve validar que a mutacao nao referencia usuarios fora do escopo
- o backend deve validar que a mutacao nao referencia usuarios acima da hierarquia do solicitante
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

- `SUPER_ADMIN` ve todos os usuarios
- usuario nao `SUPER_ADMIN` nao ve usuarios acima da propria hierarquia
- detalhe de usuario fora do escopo retorna `404`
- atualizacao de usuario fora do escopo retorna `404`
- alteracao de senha fora do escopo retorna `404`
- exclusao fora do escopo retorna `404`
- grupos de permissao continuam respeitando `nivel_acesso` e so aparecem para `SUPER_ADMIN`
- `SUPER_ADMIN` pode promover outro usuario para `SUPER_ADMIN`
- o front nao depende de decidir entre rota interna e rota empresarial para montar a tela

## Resultado Esperado

Ao final, o front opera com uma unica area de `Usuarios`, enquanto o backend aplica:

- bypass total para `SUPER_ADMIN`
- filtro por contexto ativo para os demais usuarios
- hierarquia de permissao separada para administracao de grupos e controle de edicao de usuarios

O resultado e uma interface mais simples, sem deslocar regra de negocio para o front e sem usar `nivel_acesso` como escopo de dados fora da hierarquia.
