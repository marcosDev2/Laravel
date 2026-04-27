# Consulta de Faturas do Posto

## Objetivo

Definir o contrato da consulta de faturas para o contexto de `posto`, garantindo que a listagem e o detalhe retornem apenas registros do posto ativo autenticado.

## Problema Que Esta Spec Resolve

Hoje o dominio de faturas ja possui leitura administrativa em `controladoria` e leitura operacional em `faturamento`. Para o posto, a consulta precisa:

- respeitar o contexto ativo do token;
- impedir vazamento de faturas de outros postos;
- separar consulta geral de consulta especifica;
- manter um contrato estavel para a tela de listagem e para o clique no item.

## Escopo

- Listagem de faturas do posto autenticado.
- Detalhe de uma fatura especifica por `uuid`.
- Bloqueio de acesso a faturas fora do contexto atual.
- Reuso de regras e transformacao de dados quando possivel.

## Fora De Escopo

- Criacao de faturas.
- Baixa, renegociacao, estorno, anexos e anotacoes.
- Fluxos administrativos de `controladoria` sem filtro de posto.

## Contexto De Acesso

O endpoint deve exigir:

- `auth:sanctum`;
- token valido com `contexto_tipo_pessoa = posto`;
- `contexto_pessoa_uuid` preenchido.

Se o contexto ativo nao for de posto, o endpoint deve retornar `403`.

## Contrato De API

### Listagem

- `GET /api/posto/faturas`

Responsabilidade:

- listar faturas visiveis ao posto ativo;
- aceitar filtros basicos;
- nunca retornar itens de outro posto.

Filtros esperados:

- `uuid`
- `serial`
- `documento`
- `status`
- `data_inicio`
- `data_fim`
- `page`
- `per_page`

Regras:

- o filtro por `uuid` deve ser sempre limitado ao `contexto_pessoa_uuid` ativo;
- `per_page` deve ter limite maximo definido pelo padrao da API;
- qualquer fatura fora do contexto deve simplesmente nao aparecer na lista.

### Detalhe

- `GET /api/posto/faturas/{uuid}`

Responsabilidade:

- retornar o detalhe completo da fatura;
- validar se a fatura pertence ao posto ativo;
- responder `404` quando a fatura nao pertencer ao contexto ou nao existir.

## Regras De Negocio

1. A fatura consultada precisa pertencer ao posto do token atual.
2. A consulta nao pode depender apenas do `uuid` isolado.
3. Se a fatura estiver vinculada a outro posto, o retorno deve ser `404` para nao expor a existencia do registro.
4. A listagem e o detalhe precisam usar a mesma regra de ownership.
5. O contrato do posto pode expor apenas os campos necessarios para a tela, sem obrigar o payload administrativo completo.

## Estrutura Sugerida

- `app/Http/Controllers/Posto/FaturaController.php`
  - recebe a requisicao e resolve o contexto.
- `app/Actions/Posto/ListFaturaAction.php`
  - coordena a listagem do posto.
- `app/Actions/Posto/ShowFaturaAction.php`
  - coordena o detalhe do posto.
- `app/Actions/Shared/Fatura/...`
  - reuso de transformacao e consulta quando aplicavel.
- `app/Repositories/Controladoria/Financeiro/FinanceiroFaturaRepository.php`
  - reuso da persistencia/leitura base, com filtro adicional de ownership.

## Forma Recomendada De Validacao

### Listagem

- filtrar por `empresa_uuid` ou `pessoa_uuid` vinculada ao posto;
- validar o contexto antes de consultar;
- paginar com `per_page` maximo controlado;
- transformar a resposta com o mesmo padrao de faturas ja usado no sistema.

### Detalhe

- buscar por `uuid`;
- aplicar validação de ownership antes de montar a resposta;
- rejeitar qualquer item que nao esteja no posto atual.

## Resposta Esperada

### Sucesso Na Listagem

```json
{
  "data": [],
  "meta": {
    "current_page": 1,
    "from": 1,
    "last_page": 1,
    "path": "/api/posto/faturas",
    "per_page": 15,
    "to": 1,
    "total": 1
  },
  "links": {
    "first": "...",
    "last": "...",
    "prev": null,
    "next": null
  }
}
```

### Sucesso No Detalhe

```json
{
  "data": {
    "uuid": "uuid-da-fatura",
    "serial": 123,
    "documento": "000123",
    "status": "A",
    "empresa_uuid": "uuid-da-empresa-do-posto",
    "pessoa_uuid": "uuid-da-pessoa-do-posto"
  }
}
```

### Erros Esperados

- `401` quando nao autenticado.
- `403` quando nao houver contexto de posto valido.
- `404` quando a fatura nao existir ou nao pertencer ao posto atual.
- `422` para filtros invalidos.

## Regras Anti-Vazamento

- Nao retornar fatura de outro posto mesmo que o `uuid` exista.
- Nao aceitar filtro que ignore o contexto ativo.
- Nao listar registros por relacao administrativa sem aplicar ownership.
- Nao expor campos que permitam inferir faturas de outro posto por contagem, ordenacao ou paginação fora do contexto.

## Testes Minimos

### Feature

- listar faturas do posto autenticado.
- mostrar fatura do posto autenticado.
- negar fatura de outro posto no detalhe.
- negar fatura de outro posto na listagem.
- validar middleware `auth:sanctum`.

### Unitario

- validar a action de listagem com filtro de contexto.
- validar a action de detalhe com ownership.
- validar a transformacao do payload principal.

## Critério De Aceite

- A consulta do posto so retorna faturas do posto ativo.
- O detalhe por `uuid` nao permite acesso cruzado entre postos.
- O contrato da lista e do detalhe fica separado.
- Os testes cobrem os principais casos de regressao e isolamento.

## Observacao

Esta spec define o comportamento esperado para o posto. Se o payload administrativo de `controladoria` mudar, a consulta do posto deve continuar protegida por ownership e nao pode depender do contrato administrativo completo.
