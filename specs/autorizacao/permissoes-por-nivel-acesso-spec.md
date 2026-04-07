# Permissoes Por Nivel De Acesso

## Objetivo

Definir uma hierarquia de acesso para os grupos de permissao, de forma que o backend consiga limitar visualizacao, atribuicao e administracao conforme o nivel do usuario autenticado.

A intencao e permitir regras do tipo:

- `Nível 5 - SuperAdmin` pode ver e administrar tudo
- `Nível 4 - Gestão` pode ver e administrar apenas grupos abaixo do seu nivel
- `Nível 3 - Supervisão`, `Nível 2 - Operacional` e `Nível 1 - Base` seguem a mesma logica, sempre respeitando o proprio teto de acesso

## Contexto Atual

O projeto ja possui:

- grupos de permissao em `autorizacao.permissao_grupo`
- fluxo de vinculo de grupos ao usuario
- filtros de contexto por tipo de pessoa, quando aplicavel
- enforcement de permissao no backend

Hoje, `autorizacao.permissao_grupo` nao possui uma hierarquia nativa de nivel de acesso.

## Proposta Preliminar

Adicionar uma camada de nivel hierarquico aos grupos de permissao para que a autorizacao nao dependa apenas de nome de grupo ou de tipo de pessoa.

Esta e uma proposta preliminar, nao uma decisao final. O formato da modelagem pode mudar depois da validacao da regra de negocio.

### Proposta De Modelagem Objetiva

A recomendacao mais simples e direta e:

- adicionar a coluna `nivel_acesso` em `autorizacao.permissao_grupo`
- usar `integer` como tipo
- considerar apenas os valores de `1` a `5`
- mapear esses valores para os nomes provisórios:
  - `1` = `Nível 1 - Base`
  - `2` = `Nível 2 - Operacional`
  - `3` = `Nível 3 - Supervisão`
  - `4` = `Nível 4 - Gestão`
  - `5` = `Nível 5 - SuperAdmin`
- manter o campo obrigatorio para todo grupo que participe da hierarquia
- criar indice na coluna para facilitar filtro por nivel

Se o projeto quiser manter grupos sem hierarquia, eles devem ser tratados como excecao explicitamente definida, nao como comportamento implcito.

### Catalogo De Niveis

O modelo adotado deve ser numerico, com os seguintes niveis fixos:

- `1` = `Nível 1 - Base`
- `2` = `Nível 2 - Operacional`
- `3` = `Nível 3 - Supervisão`
- `4` = `Nível 4 - Gestão`
- `5` = `Nível 5 - SuperAdmin`

Nesse modelo, `Nível 5 - SuperAdmin` nao precisa ser um tipo de pessoa. Ele passa a ser o nivel mais alto da hierarquia.

### Contrato Recomendado

Para evitar ambiguidade, a regra deve ser:

- o usuario autenticado possui um `nivel_acesso_maximo`
- cada grupo de permissao possui um `nivel_acesso`
- o backend so retorna ou permite vinculo quando `grupo.nivel_acesso <= usuario.nivel_acesso_maximo`
- `Nível 5 - SuperAdmin` e o maior nivel numerico aceito pelo sistema

Se o negocio quiser que apenas uma pessoa tenha acesso ao topo, esse topo ainda pode ser nivel numerico, mas com trava adicional por usuario autorizado.

## Regra De Exibicao

Quando o usuario autenticado tiver um nivel de acesso definido:

- ele so deve ver grupos com nivel menor ou igual ao seu nivel maximo
- um `admin` nao deve ver grupos de `superAdmin`
- um `superAdmin` deve ver todos os grupos

Se existir contexto ativo por tipo de pessoa, as duas regras devem trabalhar juntas:

- primeiro filtra pelo contexto permitido
- depois filtra pelo nivel de acesso permitido

Ou seja, um grupo so aparece se cumprir as duas condicoes quando ambas forem aplicaveis.

### Fluxo Pratico Esperado

1. o backend identifica o usuario autenticado
2. o backend calcula o nivel maximo permitido para esse usuario
3. o backend filtra `autorizacao.permissao_grupo` por nivel
4. se houver contexto de tipo de pessoa, aplica o filtro adicional
5. o front apenas renderiza o retorno filtrado

## Regra De Persistencia

Ao criar ou atualizar um grupo de permissao:

- o payload pode informar `nivel_acesso`
- o backend deve validar se o valor existe e se esta dentro da faixa permitida
- o backend deve impedir niveis fora da escala definida pelo negocio, isto e, fora de `1..5`
- o backend deve impedir que um usuario grave, associe ou distribua um grupo acima do seu proprio nivel

Ao vincular grupos a usuarios:

- o backend deve validar o nivel do grupo contra o nivel do usuario autenticado
- o usuario autenticado nao pode atribuir um grupo mais privilegiado do que ele mesmo

### Endpoints Impactados

Esta regra deve ser aplicada, no minimo, nos fluxos abaixo:

- `POST /api/usuarios`
- `PATCH /api/usuarios/{id}`
- `PUT /api/usuarios/{id}/grupos-permissao`
- `POST /api/autorizacao/grupos-permissoes`
- `PUT /api/autorizacao/grupos-permissoes/{id}`

## Regra Para O Front

O front nao deve carregar todos os grupos e esconder parte deles como unica regra.

Ele deve:

1. consultar o backend com o contexto e o perfil autenticado
2. receber uma lista ja filtrada por nivel de acesso
3. renderizar somente o que vier autorizado

Se o front aplicar filtro local, isso deve ser apenas ajuste visual, nunca medida de seguranca.

## Direcao Recomendada De API

Manter a consulta de grupos de permissao dentro do dominio atual de autorizacao.

Exemplo de comportamento esperado:

- `GET /api/autorizacao/grupos-permissoes`
- `POST /api/autorizacao/grupos-permissoes`
- `PUT /api/autorizacao/grupos-permissoes/{id}`
- `PUT /api/usuarios/{id}/grupos-permissao`

O retorno das consultas deve respeitar:

- nivel do usuario autenticado
- contexto ativo, quando existir

## Recomendacao De Implementacao

- manter a regra de contexto por tipo de pessoa separada da regra de nivel
- centralizar a validacao no backend
- evitar usar nome de grupo como regra principal de seguranca
- preferir um nivel numerico ou um catalogo ordenado em vez de comparacao por string
- tratar `superAdmin` como o topo da hierarquia, nao como excecao de front
- implementar primeiro no backend e depois refletir no front
- manter a migracao e o backfill de dados no mesmo pacote de entrega

### Estrategia De Migracao Sugerida

1. adicionar a coluna `nivel_acesso`
2. preencher os grupos existentes com niveis coerentes
3. revisar os grupos mais sensiveis, como `admin` e `superAdmin`
4. ativar a validacao nos requests e actions
5. ajustar listagem, select, preview e vinculo de usuarios

### Estrutura De Niveis Sugerida

Os nomes finais definidos para a hierarquia sao:

- `Nível 1 - Base`
- `Nível 2 - Operacional`
- `Nível 3 - Supervisão`
- `Nível 4 - Gestão`
- `Nível 5 - SuperAdmin`

A ordem precisa continuar crescente e numerica, com `1` sendo o menor nivel e `5` sendo o maior.

## Ponto De Atencao

Hierarquia de acesso e contexto de empresa sao conceitos diferentes.

Motivos para nao misturar os dois na mesma regra:

- contexto responde onde o grupo pode ser usado
- nivel responde quao privilegiado o grupo e
- um grupo pode ser valido para um contexto e ainda assim estar acima do nivel do usuario
- exclusividade de `Nível 5 - SuperAdmin` pode exigir trava adicional, se a regra for que apenas um usuario especifico possa receber esse grupo

Se o negocio quiser que apenas uma pessoa tenha `Nível 5 - SuperAdmin`, a hierarquia por nivel so nao resolve isso sozinha. Nesse caso, pode ser necessario complementar com:

- allowlist de usuarios autorizados
- grupo reservado
- validacao server-side por `user_uuid`, `email` ou outro identificador confiavel

Recomendacao objetiva:

- usar `nivel_acesso` para a hierarquia
- usar allowlist apenas para o caso de exclusividade absoluta do topo
- nao misturar a regra de exclusividade com a regra de visibilidade por nivel

## Duvidas Que Devem Ser Confirmadas

Antes de codificar, confirmar:

- o nivel de acesso vai ser inteiro ou catalogo separado?
- `Nível 5 - SuperAdmin` sera apenas um nivel ou tambem um grupo reservado?
- o administrador pode ver apenas niveis abaixo dele ou tambem o proprio nivel?
- o usuario pode atribuir grupos do mesmo nivel que o dele?
- o filtro por nivel vale tambem para alteracao de usuario ou so para listagem?
- o nivel vai coexistir com o filtro por tipo de pessoa na mesma tela?
- grupos sem nivel serao globais ou serao bloqueados?

## Testes Minimos

- criar grupo de permissao com nivel
- listar grupos filtrando por nivel do usuario autenticado
- impedir retorno de grupos acima do nivel do usuario
- impedir atribuicao de grupo acima do nivel do usuario
- validar comportamento com `Nível 5 - SuperAdmin` como nivel mais alto
- manter comportamento atual de contexto, caso a regra de tipo de pessoa continue ativa

## Resultado Esperado

Ao final, o backend consegue responder quais grupos de permissao cada usuario pode ver e administrar com base no nivel de acesso, sem depender apenas de front-end ou de nome de grupo.

Essa spec e propositalmente conservadora: ela separa hierarquia de acesso de contexto de pessoa e deixa as duvidas de modelagem para validacao antes da implementacao.
