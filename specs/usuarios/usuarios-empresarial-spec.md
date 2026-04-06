# usuarios-empresarial-spec

## Objetivo

Definir uma separacao clara entre gestao interna/global de usuarios e gestao empresarial de usuarios, sem misturar regras de escopo multitenant na mesma implementacao de forma ambigua.

## Motivacao

- O sistema pertence a plataforma, entao deve existir um fluxo interno que consiga administrar usuarios sem restricao empresarial.
- Empresas clientes devem conseguir administrar apenas usuarios do proprio escopo empresarial.
- O nome de um grupo de permissao como `ADMIN` nao e suficiente para representar ao mesmo tempo papel e escopo.
- A implementacao futura deve evitar hardcodes espalhados e reduzir risco de vazamento entre empresas.

## Decisao de Produto

O dominio continua em `usuarios`.

Devem existir dois fluxos distintos e explicitamente nomeados:

1. `usuarios` interno/global
2. `usuarios empresariais`

Nao implementar isso em `shared`.

## Direcao Recomendada de API

Manter o fluxo atual como administrativo interno:

- `GET /api/usuarios`
- `GET /api/usuarios/{id}`
- `POST /api/usuarios`
- `PATCH /api/usuarios/{id}`
- `PUT /api/usuarios/{id}/senha`
- `DELETE /api/usuarios/{id}`
- rotas auxiliares atuais de grupos/permissoes/empresarial

Criar um fluxo empresarial explicito dentro do mesmo dominio `usuarios`, usando um namespace proprio:

- `GET /api/usuarios/empresarial`
- `GET /api/usuarios/empresarial/{id}`
- `POST /api/usuarios/empresarial`
- `PATCH /api/usuarios/empresarial/{id}`
- `PUT /api/usuarios/empresarial/{id}/senha`
- `DELETE /api/usuarios/empresarial/{id}` se o produto realmente permitir exclusao por cliente
- `GET /api/usuarios/empresarial/{id}/empresas` quando a tela precisar resolver as empresas relacionadas

Essa passa a ser a direcao preferencial do contrato HTTP.

Racional:

- o frontend identifica claramente quando esta no contexto empresarial
- o backend aplica escopo automaticamente sem misturar regra de cliente com fluxo interno
- evita criar um segundo dominio como `shared` ou um recurso paralelo como `usuarios-empresariais`

## Regra de Escopo Empresarial

No fluxo empresarial:

- o usuario autenticado so pode listar usuarios que compartilhem ao menos um `grupo_empresarial` com ele
- `show`, `update`, `updatePassword` e `destroy` so podem operar em usuarios dentro desse mesmo escopo
- `store` so pode criar usuario com `usuario_empresarial_grupo` dentro do escopo do solicitante
- qualquer alteracao de grupos empresariais no fluxo empresarial so pode vincular grupos que estejam no escopo do solicitante
- `syncPessoasJuridicasNegadas` continua respeitando o escopo empresarial do usuario-alvo

Importante:

- o escopo e derivado do usuario autenticado
- a rota empresarial nunca deve aceitar um parametro externo para definir o escopo
- o frontend nao precisa informar "empresa atual" para a consulta funcionar

## Regra de Autorizacao

Separar claramente:

- permissao para gerenciar usuarios empresariais
- escopo empresarial permitido

O fluxo empresarial nao deve depender de um unico grupo hardcoded chamado `ADMIN` para representar tudo.

Recomendacao:

- criar uma permissao de capacidade, por exemplo algo equivalente a `USUARIOS_EMPRESARIAIS`
- manter o escopo vindo das relacoes em `autorizacao.usuario_empresarial_grupo`

Em outras palavras:

- permissao responde "pode administrar usuarios empresariais?"
- grupos empresariais respondem "de quais empresas ele pode administrar usuarios?"

## Regra do Fluxo Interno

O fluxo interno/global continua separado do empresarial.

Pendencia de definicao:

- quem acessa o fluxo interno
- se esse fluxo sera protegido por permissao dedicada
- se existira papel interno especial da plataforma

Essa decisao pode ser resolvida depois, mas nao deve contaminar o fluxo empresarial.

Resumo pratico:

- `/api/usuarios` = fluxo interno/global
- `/api/usuarios/empresarial` = fluxo do cliente, sempre escopado

## Arquitetura Recomendada

Criar uma camada dedicada para o fluxo empresarial, sem duplicar regra de payload desnecessariamente.

Sugestao:

- `Controller` proprio para usuarios empresariais
- `FormRequest` proprio para listagem e mutacoes empresariais quando o contrato divergir do fluxo interno
- `Actions` proprias apenas quando houver comportamento diferente
- `Repository` compartilhado com metodos reutilizaveis de payload, mas com consultas separadas para interno e empresarial
- `Service` de escopo empresarial para:
  - filtrar listagem
  - validar alvo
  - validar grupos empresariais permitidos

Evitar:

- colocar condicoes de escopo empresarial espalhadas dentro do `UserController` interno
- depender apenas de nome de grupo como `ADMIN`
- misturar rotas internas e empresariais no mesmo controller sem separacao semantica

## Politica de Resposta

Para operacoes em usuario fora do escopo empresarial:

- preferencia por `404` em `show`, `update`, `delete` e similares, para nao expor existencia de usuario fora do escopo

Para tentativa de vincular grupos empresariais fora do escopo do solicitante:

- usar `403` ou `422`

Recomendacao:

- `403` quando o problema for autorizacao do solicitante
- `422` quando o problema for contrato/validacao do payload

## Testes Minimos

Cobertura minima do fluxo empresarial:

- lista apenas usuarios do mesmo grupo empresarial
- nao retorna usuario de outro grupo empresarial
- detalha apenas usuario do mesmo grupo empresarial
- cria usuario apenas com grupos empresariais permitidos
- rejeita vinculacao fora do escopo
- atualiza usuario apenas dentro do escopo
- altera senha apenas dentro do escopo
- remove usuario apenas dentro do escopo
- consulta empresas relacionadas apenas quando o usuario alvo estiver no mesmo escopo

Cobertura minima do fluxo interno:

- continua funcionando sem aplicar escopo empresarial do cliente

## Fora de Escopo Agora

- implementar `SUPER_ADMIN`
- migrar frontend
- redefinir todas as permissoes do sistema
- alterar fluxos de autenticacao/contexto

## Resultado Esperado da Refatoracao Futura

- um fluxo interno/global de usuarios
- um fluxo empresarial explicitamente separado em `/api/usuarios/empresarial`
- nenhuma regra ambigua baseada apenas em nome de grupo como `ADMIN`
- escopo empresarial aplicado somente onde faz sentido
