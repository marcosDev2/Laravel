# Permissoes Por Tipo De Pessoa

## Objetivo

Definir uma forma de exibir e administrar grupos de permissao de acordo com o tipo de contexto ativo da empresa, usando os tipos ja existentes no sistema, como `empresa`, `posto` e `transportadora`.

## Contexto Atual

O projeto ja possui:

- contexto ativo com `contexto_tipo_pessoa` no token
- catalogo de tipos de pessoa permitidos em `autorizacao.grupo_empresarial_tipo_pessoa_permitido`
- relacao entre grupo empresarial e tipo de pessoa permitido
- regras de visibilidade empresarial baseadas no contexto do usuario autenticado

Hoje, `autorizacao.permissao_grupo` nao guarda relacao com tipo de pessoa.

## Proposta Preliminar

Adicionar um vinculo direto entre grupo de permissao e tipo de pessoa permitido, para que o backend consiga filtrar os grupos de permissao exibidos para o front com base no contexto ativo.

Esta e uma proposta preliminar, nao uma decisao final. O formato pode mudar depois de validada a regra de negocio.

### Direcao sugerida

Usar uma coluna em `autorizacao.permissao_grupo` apontando para `autorizacao.grupo_empresarial_tipo_pessoa_permitido`, por exemplo:

- `tipo_pessoa_permitido_uuid`

Com isso, cada grupo de permissao passa a declarar explicitamente para qual tipo ele vale.

## Regra de Exibicao

Quando o usuario autenticado tiver um contexto ativo:

- se o contexto for `posto`, o backend deve retornar apenas os grupos de permissao marcados para `posto`
- se o contexto for `transportadora`, o backend deve retornar apenas os grupos de permissao marcados para `transportadora`
- se o contexto for `empresa`, o backend deve retornar apenas os grupos de permissao marcados para `empresa`

Opcionalmente, grupos sem tipo vinculado podem ser tratados como globais, caso o produto realmente precise disso.

## Regra de Persistencia

Ao criar ou atualizar um grupo de permissao:

- o payload pode informar `tipo_pessoa_permitido_uuid`
- o backend deve validar se o UUID existe e se o tipo esta ativo
- o backend nao deve confiar apenas no front para aplicar esse filtro

## Regra Para O Front

O front nao deve montar a lista completa de grupos e filtrar localmente como regra principal.

Ele deve:

1. consultar o contexto ativo
2. consultar o endpoint de grupos de permissao ja filtrado
3. renderizar apenas o que vier do backend

Se o front filtrar localmente tambem, isso deve ser apenas ajuste visual, nunca medida de seguranca.

## Direcao Recomendada De API

Manter a consulta de grupos de permissao dentro do dominio atual de autorizacao.

Exemplo de comportamento esperado:

- `GET /api/autorizacao/grupos-permissoes`
- `POST /api/autorizacao/grupos-permissoes`
- `PUT /api/autorizacao/grupos-permissoes/{id}`

O retorno deve respeitar o `contexto_tipo_pessoa` do token quando a tela for empresarial.

## Recomendacao De Implementacao

- reutilizar `autorizacao.grupo_empresarial_tipo_pessoa_permitido`
- manter a validacao centralizada no backend
- evitar criar um enum novo se o catalogo atual ja resolve o caso
- manter a regra de autorizacao separada da regra de exibicao, quando possivel

## Ponto De Atencao

Esta proposta e util para filtrar exibicao e organizar a administracao de permissao por tipo de empresa, mas ela pode nao ser a modelagem ideal para todos os casos.

Motivos para questionar antes de implementar:

- permissao de sistema e contexto de empresa sao conceitos diferentes
- um grupo de permissao pode precisar servir mais de um tipo no futuro
- a regra pode ficar rigida demais se o negocio crescer
- a coluna unica pode ser boa para simples filtro, mas pode limitar evolucao

## Duvias Que Devem Ser Confirmadas

Antes de codificar, confirmar:

- o tipo de pessoa deve ser obrigatorio em todo grupo de permissao?
- existe grupo de permissao global, sem tipo?
- uma mesma permissao pode valer para mais de um tipo?
- o filtro deve valer so para exibicao no front ou tambem para enforcement real no backend?
- o mesmo grupo de permissao pode ser reutilizado por empresa, posto e transportadora ao mesmo tempo?
- a tela de administracao de permissao vai operar com contexto ativo ou com visao global?

## Testes Minimos

- criar grupo de permissao com tipo de pessoa
- listar grupos filtrando por contexto ativo
- impedir retorno de grupos de outro tipo
- validar atualizacao com tipo inexistente ou inativo
- manter comportamento atual para permissao sem contexto, se isso for aprovado como regra

## Resultado Esperado

Ao final, o backend consegue responder quais grupos de permissao fazem sentido para o tipo de empresa atual, e o front apenas renderiza a lista filtrada.

Essa spec e propositalmente conservadora: ela aponta a direcao, mas nao fecha a modelagem como verdade absoluta. Como existe chance de mudanca nos requisitos, as duvidas de negocio acima devem ser discutidas antes da implementacao.
