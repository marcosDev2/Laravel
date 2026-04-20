# Permissoes Por Nivel De Acesso

## Objetivo

Definir a regra de hierarquia que controla quem pode ver e administrar grupos de permissao e usuarios acima do proprio nivel.

## Regra Principal

- Apenas usuarios `SUPER_ADMIN` podem acessar a gestao de grupos de permissao.
- Usuarios com nivel inferior nao devem visualizar nem modificar grupos de permissao.
- `SUPER_ADMIN` pode atribuir o status de `SUPER_ADMIN` a outros usuarios, se necessario.
- Usuarios com nivel inferior nao podem promover, editar ou vincular recursos de um usuario acima do proprio nivel.

## Escala De Nivel

O sistema continua usando `nivel_acesso` numerico de `1` a `5`.

- `1` = Base
- `2` = Operacional
- `3` = Supervisao
- `4` = Gestao
- `5` = SUPER_ADMIN

## Fluxos Impactados

Esta regra deve ser aplicada, no minimo, em:

- `GET /api/autorizacao/grupos-permissoes`
- `POST /api/autorizacao/grupos-permissoes`
- `PUT /api/autorizacao/grupos-permissoes/{id}`
- `GET /api/usuarios`
- `GET /api/usuarios/{id}`
- `POST /api/usuarios`
- `PATCH /api/usuarios/{id}`
- `PUT /api/usuarios/{id}/grupos-permissao`

## Comportamento Esperado

- A listagem de grupos de permissao deve ser vazia ou negada para niveis abaixo de `SUPER_ADMIN`, conforme o contrato da API.
- Operacoes de leitura e escrita sobre usuarios acima da hierarquia do solicitante devem ser bloqueadas.
- O front nao deve ser a unica barreira de seguranca.

## Testes Minimos

- bloquear acesso a grupos de permissao para usuarios abaixo de `SUPER_ADMIN`
- permitir acesso total a grupos de permissao para `SUPER_ADMIN`
- permitir promocao de usuario para `SUPER_ADMIN` quando o ator for `SUPER_ADMIN`
- impedir listagem, detalhe e edicao de usuarios acima da hierarquia do solicitante
