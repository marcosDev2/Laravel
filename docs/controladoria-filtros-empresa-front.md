# Controladoria: Filtros De Empresa Para O Front

Este arquivo define quais filtros de empresa o front deve enviar.

## Regra Geral

- O backend nao usa mais `contexto_pessoa_uuid` do token como filtro implicito.
- Quando a tela precisar recorte por empresa, o front deve enviar o filtro explicitamente.
- O identificador canonico do contrato e `uuid_pessoa`.
- Para listas multiempresa, usar `uuid_pessoas`.
- Nao usar `empresa_uuid` como filtro externo novo nessas telas.

## Cadastros Auxiliares

- `GET /api/controladoria/plano-de-contas`
  - filtro de empresa unica: `uuid_pessoa`
  - filtro de multiplas empresas: `uuid_pessoas`
  - exemplo unica: `/api/controladoria/plano-de-contas?uuid_pessoa=UUID_PESSOA`
  - exemplo multipla: `/api/controladoria/plano-de-contas?uuid_pessoas[]=UUID_1&uuid_pessoas[]=UUID_2`

- `GET /api/controladoria/historicos`
  - filtro de empresa unica: `uuid_pessoa`
  - filtro de multiplas empresas: `uuid_pessoas`
  - filtros adicionais existentes: `tipo`, `descricao`, `ativo`, `per_page`
  - exemplo unica: `/api/controladoria/historicos?uuid_pessoa=UUID_PESSOA`
  - exemplo multipla: `/api/controladoria/historicos?uuid_pessoas[]=UUID_1&uuid_pessoas[]=UUID_2`

- `GET /api/controladoria/centro-de-custos`
  - filtro de empresa unica: `uuid_pessoa`
  - filtro de multiplas empresas: `uuid_pessoas`
  - exemplo unica: `/api/controladoria/centro-de-custos?uuid_pessoa=UUID_PESSOA`
  - exemplo multipla: `/api/controladoria/centro-de-custos?uuid_pessoas[]=UUID_1&uuid_pessoas[]=UUID_2`

## Modulos Consumidores

- `GET /api/controladoria/operacoes-padrao`
  - filtro obrigatorio: `uuid_pessoa`
  - filtros adicionais: `search`, `per_page`
  - exemplo: `/api/controladoria/operacoes-padrao?uuid_pessoa=UUID_PESSOA`

- `GET /api/controladoria/parametros-por-empresas`
  - filtro recomendado: `uuid_pessoa`
  - exemplo: `/api/controladoria/parametros-por-empresas?uuid_pessoa=UUID_PESSOA`

- `GET /api/controladoria/contabilidade/gestao-contabil/lancamentos`
  - filtro de empresa: `uuid_pessoa`
  - filtros adicionais: `pessoa_uuid`, `data_inicio`, `data_fim`, `documento`, `per_page`
  - exemplo: `/api/controladoria/contabilidade/gestao-contabil/lancamentos?uuid_pessoa=UUID_PESSOA`

- `GET /api/controladoria/financeiro/financeiro-faturas`
  - filtro de empresa: `uuid_pessoa`
  - filtros adicionais dependem da tela: `pessoa_uuid`, `status`, `tipo`, datas, documento, numero_fatura`
  - exemplo: `/api/controladoria/financeiro/financeiro-faturas?uuid_pessoa=UUID_PESSOA`

- `GET /api/controladoria/financeiro/previsoes-despesas`
  - filtro de empresa: `uuid_pessoa`
  - filtros adicionais: `pessoa_uuid`, `status`, `per_page`
  - exemplo: `/api/controladoria/financeiro/previsoes-despesas?uuid_pessoa=UUID_PESSOA`

## Payloads De Persistencia Relacionados A Empresa

- `POST/PUT/PATCH /api/controladoria/historicos`
  - usar `uuid_pessoas`

- `POST/PUT/PATCH /api/controladoria/centro-de-custos`
  - usar `uuid_pessoas`

- `POST/PUT/PATCH /api/controladoria/plano-de-contas`
  - usar `uuid_pessoas`
  - em `saldos_iniciais[]`, usar `uuid_pessoa`

- `POST/PUT/PATCH /api/controladoria/parametros-por-empresas`
  - usar `uuid_pessoa`

- `POST/PUT/PATCH /api/controladoria/operacoes-padrao-empresas`
  - usar `uuid_pessoa`

- `POST /api/controladoria/contabilidade/gestao-contabil/lancamentos/historico`
  - usar `uuid_pessoa`

- `POST /api/controladoria/contabilidade/gestao-contabil/lancamentos/conta`
  - usar `uuid_pessoa`

- `PUT/PATCH /api/controladoria/contabilidade/gestao-contabil/lancamentos/{uuid}`
  - usar `uuid_pessoa` quando houver troca de empresa

- `POST/PUT/PATCH /api/controladoria/financeiro/financeiro-faturas`
  - usar `uuid_pessoa`

- `POST/PUT/PATCH /api/controladoria/financeiro/previsoes-despesas`
  - usar `uuid_pessoa`

## Regra De Multiempresa

- Para `Historicos`, `Centros de Custo` e `Plano de Contas`, quando a tela enviar `uuid_pessoas`, a lista retornada deve conter apenas registros compativeis com todas as empresas enviadas.
- Em formularios que salvam registro para empresa unica, enviar sempre um unico `uuid_pessoa`.
- Em formularios que salvam cadastro auxiliar multiempresa, enviar `uuid_pessoas` com todas as empresas selecionadas.

## Observacao

- Nao encontrei um endpoint explicito de `Calendario Financeiro` no modulo atual da API. Quando essa rota existir ou se estiver em outro modulo, o padrao a seguir deve continuar sendo `uuid_pessoa` para empresa unica.
