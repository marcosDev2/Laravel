# Usuarios internos do Protocolo

## Objetivo

Retornar os usuarios internos da APROMS disponiveis para selecao no modulo de Protocolo.

## Rota

- `GET /api/protocolo/usuarios-internos`

## Regra de escopo

- o contexto precisa ser do tipo `empresa`
- o contexto ativo autoriza o uso da rota, mas nao define quais usuarios sao listados
- admin nao amplia o escopo da rota por grupo empresarial
- somente usuarios vinculados a pessoas com CNPJ APROMS sao retornados
- CNPJs APROMS considerados: `04369329000185`, `37168145000106`
- somente usuarios ativos sao listados

## Filtros aceitos

- `search`
- `per_page`

## Resposta

Cada item retorna:

- `uuid`
- `pessoa_uuid`
- `nome`
- `email`
- `cpf`
- `ativo`

## Uso esperado

Essa rota pode alimentar selects e campos de responsavel interno da APROMS, sem depender do grupo empresarial selecionado no contexto ativo.
