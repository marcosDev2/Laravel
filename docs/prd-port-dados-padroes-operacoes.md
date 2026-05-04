# PRD: Port do Modulo de Dados Padroes

## Objetivo

Documentar o port do modulo de "dados padroes" para outro software, preservando o comportamento funcional hoje existente no backend Laravel.

## Assuncao de escopo

Neste documento, "dados padroes" significa o modulo de:

- `controladoria.operacao_padrao`
- `controladoria.operacao_padrao_empresa`

Justificativa:

- esse conjunto forma um modulo funcional completo, com rotas, regras de negocio, replicacao e consumo por contabilizacao
- o recurso `shared.campos-padroes` existe no projeto, mas hoje funciona como storage generico de JSON e nao como modulo principal de dados padroes

## Objetivo de negocio

Permitir que o sistema mantenha um catalogo de operacoes padrao e, para cada empresa, configure um vinculo operacional que resolve:

- historico contabil
- conta de debito
- conta de credito
- conta fluxo, quando obrigatoria
- centro de custo opcional
- status ativo/inativo

Esse vinculo e usado como preset operacional para automatizar contabilizacao e reduzir configuracao manual repetitiva por empresa.

## Resultado esperado no software destino

O software destino deve permitir:

1. listar operacoes padrao por contexto empresarial
2. listar os vinculos de uma operacao padrao para empresas
3. criar vinculo entre operacao padrao e empresa
4. atualizar vinculo existente
5. excluir vinculo
6. gerar resumo consolidado por empresa
7. replicar os vinculos de uma empresa base para uma empresa destino
8. disponibilizar esses vinculos para consumo por rotinas de contabilizacao

## Contexto atual no projeto

Dominio principal:

- `controladoria`

Camadas atuais:

- `Controller -> Action -> Service/Repository -> Model`

Schemas envolvidos:

- `controladoria`
- `crm`

Entidades relacionadas:

- `controladoria.operacao_padrao`
- `controladoria.operacao_padrao_empresa`
- `controladoria.historico`
- `controladoria.plano_de_contas`
- `controladoria.centro_de_custo`
- `crm.empresa`
- `crm.pessoa`

## Modelo de dominio

### 1. Operacao Padrao

Representa o catalogo mestre de operacoes reaproveitaveis.

Campos principais identificados no codigo:

- `uuid`
- `descricao`
- `precisa_fluxo`
- `ativo`

Responsabilidade:

- definir o tipo de operacao que pode ser usada por varias empresas
- indicar se a operacao exige `conta_fluxo_uuid`

### 2. Operacao Padrao por Empresa

Representa o vinculo entre uma operacao padrao e uma empresa especifica.

Campos principais identificados no codigo:

- `uuid`
- `operacao_padrao_uuid`
- `empresa_uuid`
- `uuid_pessoa`
- `historico_uuid`
- `historico_conta_debito_uuid`
- `historico_conta_credito_uuid`
- `conta_fluxo_uuid`
- `centro_de_custo_uuid`
- `ativo`

Responsabilidade:

- especializar a operacao padrao para uma empresa concreta
- materializar no vinculo as contas de debito e credito herdadas do historico

## Identificador externo canonico

Para representar empresa no contrato HTTP, o identificador externo canonico atual e:

- `uuid_pessoa`

Regras:

- nao usar `empresa_uuid` como chave externa principal no software novo
- `empresa_uuid` pode continuar existindo apenas como chave interna/relacional

## Contratos HTTP atuais

Todas as rotas atuais do modulo ficam sob:

- `auth:sanctum`
- prefixo `/api/controladoria`

### 1. Listar operacoes padrao

`GET /api/controladoria/operacoes-padrao`

Query params:

- `uuid_pessoa` obrigatorio
- `per_page` opcional, default `15`, max `100`
- `search` opcional

Comportamento:

- lista o catalogo de operacoes
- para cada operacao, tenta anexar o primeiro vinculo encontrado da empresa informada

Exemplo de resposta:

```json
{
  "data": [
    {
      "id": 1,
      "descricao": "ADIANTAMENTO",
      "precisa_fluxo": true,
      "historico": "ADIANTAMENTO PADRAO",
      "operacao_padrao_uuid": "uuid-da-operacao",
      "operacao_padrao_empresa_uuid": "uuid-do-vinculo"
    }
  ],
  "meta": {
    "per_page": 30
  }
}
```

### 2. Listar vinculos de uma operacao padrao

`GET /api/controladoria/operacoes-padrao/{operacao_padrao}/empresas`

Comportamento:

- retorna os vinculos existentes da operacao informada

### 3. Resumo dos dados padrao por empresa

`GET /api/controladoria/operacoes-padrao-empresas/resumo/{uuid_pessoa}`

Comportamento:

- consolida operacoes, contas e centros de custo usados pela empresa

Exemplo resumido de resposta:

```json
{
  "data": {
    "uuid_pessoa": "uuid-da-pessoa",
    "empresa_nome": "EMPRESA TESTE",
    "total_operacoes": 2,
    "contas_debito": [],
    "contas_credito": [],
    "contas_fluxo": [],
    "centros_de_custo": [],
    "operacoes": []
  }
}
```

### 4. Replicar configuracao entre empresas

`POST /api/controladoria/operacoes-padrao-empresas/replicar`

Payload:

```json
{
  "uuid_pessoa_base": "uuid-da-empresa-base",
  "uuid_pessoa_destino": "uuid-da-empresa-destino"
}
```

Comportamento:

- copia todos os vinculos da empresa base para a empresa destino
- se o vinculo ja existir no destino, atualiza
- se nao existir, cria

Exemplo resumido de resposta:

```json
{
  "data": {
    "uuid_pessoa_base": "uuid-base",
    "empresa_base_nome": "EMPRESA BASE",
    "uuid_pessoa_destino": "uuid-destino",
    "empresa_destino_nome": "EMPRESA DESTINO",
    "total_replicadas": 1,
    "operacoes": [
      {
        "acao": "criado",
        "operacao_padrao_empresa_uuid": "uuid-vinculo",
        "operacao_padrao_uuid": "uuid-operacao"
      }
    ]
  }
}
```

### 5. Criar vinculo de operacao padrao por empresa

`POST /api/controladoria/operacoes-padrao-empresas`

Payload:

```json
{
  "operacao_padrao_uuid": "uuid-da-operacao",
  "uuid_pessoa": "uuid-da-empresa",
  "historico_uuid": "uuid-do-historico",
  "centro_de_custo_uuid": "uuid-opcional",
  "conta_fluxo_uuid": "uuid-opcional-ou-obrigatorio-se-precisa-fluxo",
  "ativo": true
}
```

Resposta:

```json
{
  "data": {
    "uuid": "uuid-do-vinculo",
    "uuid_pessoa": "uuid-da-empresa",
    "empresa_nome": "EMPRESA TESTE",
    "historico_uuid": "uuid-do-historico",
    "historico_nome": "HISTORICO TESTE",
    "historico_conta_debito_uuid": "uuid-debito",
    "historico_conta_credito_uuid": "uuid-credito",
    "conta_fluxo_uuid": "uuid-fluxo",
    "centro_de_custo_uuid": "uuid-centro",
    "ativo": true
  }
}
```

### 6. Atualizar vinculo existente

`PATCH /api/controladoria/operacoes-padrao-empresas/{operacao_padrao_empresa}`

Payload:

```json
{
  "historico_uuid": "uuid-do-historico",
  "centro_de_custo_uuid": "uuid-opcional",
  "conta_fluxo_uuid": "uuid-opcional-ou-obrigatorio-se-precisa-fluxo",
  "ativo": true
}
```

### 7. Excluir vinculo existente

`DELETE /api/controladoria/operacoes-padrao-empresas/{operacao_padrao_empresa}`

Resposta:

- `204 No Content`

## Regras de negocio atuais

### Regra 1: unicidade por operacao e empresa

Nao pode existir mais de um vinculo ativo/logico para a combinacao:

- `operacao_padrao_uuid`
- `empresa_uuid`

Se ja existir, a criacao falha com:

- `Operação padrão já vinculada à empresa.`

### Regra 2: `uuid_pessoa` e obrigatorio para criar novo vinculo

Para novos vinculos:

- `uuid_pessoa` e obrigatorio
- a empresa interna e resolvida a partir desse identificador

### Regra 3: operacao com fluxo exige conta fluxo

Se `operacao_padrao.precisa_fluxo = true`:

- `conta_fluxo_uuid` torna-se obrigatorio

### Regra 4: historico obrigatorio e precisa ter debito e credito

O `historico_uuid` informado:

- precisa existir
- precisa ter `conta_debito_uuid`
- precisa ter `conta_credito_uuid`

Ao salvar o vinculo, essas contas sao materializadas em:

- `historico_conta_debito_uuid`
- `historico_conta_credito_uuid`

### Regra 5: compatibilidade por empresa

Antes de salvar, o sistema valida se os recursos informados suportam a empresa selecionada:

- historico
- conta de debito
- conta de credito
- conta fluxo
- centro de custo

Se algum recurso nao for compativel, a operacao falha.

### Regra 6: replicacao faz upsert logico

Na replicacao:

- se a operacao ja estiver vinculada na empresa destino, o registro e atualizado
- se nao existir, o registro e criado

### Regra 7: empresa base e destino devem ser diferentes

Na replicacao:

- `uuid_pessoa_base` deve ser diferente de `uuid_pessoa_destino`

### Regra 8: empresa base precisa ter configuracao para replicar

Se a empresa base nao possuir vinculos:

- a replicacao falha

## Integracao com contabilizacao

O modulo nao e apenas cadastro. Ele e consumido pela service:

- `App\Services\Controladoria\Contabilidade\GestaoContabil\ContabilizacaoPorOperacaoPadraoService`

Comportamento relevante:

- o caller informa `uuid_pessoa`
- informa `operacao_padrao_empresa_uuid` ou `operacao_padrao_uuid`
- o sistema resolve o vinculo ativo da empresa
- usa o historico presetado no vinculo
- opcionalmente aceita override de `historico_uuid`
- gera um lancamento com debito e credito

Implicacao para o port:

- se o software destino tambem tiver contabilizacao automatica, esse modulo deve ser preservado como fonte de configuracao operacional
- se o software destino nao tiver contabilizacao, ainda assim convem manter o modelo preparado para uso futuro

## Escopo minimo recomendado para o port

### Obrigatorio

- catalogo de operacoes padrao
- vinculo por empresa
- resumo por empresa
- replicacao base -> destino
- validacao de `precisa_fluxo`
- derivacao de contas de debito/credito a partir do historico
- `uuid_pessoa` como identificador externo canonico

### Recomendado

- integracao com contabilizacao automatica
- trilha de auditoria de quem criou, replicou, atualizou ou excluiu vinculos
- filtro por busca em `descricao`

## Fora do escopo deste PRD

- port do recurso `shared/campos-padroes`
- demais modulos de `controladoria`
- frontend completo
- migracoes de dados entre bancos

## Discrepancias e cuidados

### 1. CRUD latente de `OperacaoPadrao`

O projeto possui `Controller`, `Action` e `Repository` para CRUD completo de `OperacaoPadrao`, mas as rotas publicas atuais nao expõem esse CRUD.

No estado atual das rotas, o que esta publicado e:

- `GET /operacoes-padrao`
- operacoes de `operacoes-padrao-empresas`

Implicacao:

- o software destino precisa decidir se vai portar apenas o contrato hoje exposto
- ou se tambem vai abrir o CRUD mestre de `OperacaoPadrao`

### 2. `CampoPadrao` nao substitui este modulo

O recurso `shared.campos-padroes`:

- persiste JSON em `dados_json_controladoria`
- persiste JSON em `dados_json_crm`
- funciona como configuracao generica, nao como motor operacional de contabilizacao por empresa

## Requisitos nao funcionais

- manter idempotencia funcional na replicacao
- garantir consistencia entre empresa, historico, contas e centro de custo
- impedir referencias cruzadas invalidas entre empresas
- preservar soft delete dos registros

## Arquivos de referencia

- `routes/api/api_controladoria.php`
- `app/Models/Controladoria/OperacaoPadrao.php`
- `app/Models/Controladoria/OperacaoPadraoEmpresa.php`
- `app/Http/Controllers/Controladoria/OperacaoPadraoController.php`
- `app/Http/Controllers/Controladoria/OperacaoPadraoEmpresaController.php`
- `app/Services/Controladoria/OperacaoPadraoEmpresaService.php`
- `app/Services/Controladoria/Contabilidade/GestaoContabil/ContabilizacaoPorOperacaoPadraoService.php`
- `app/Repositories/Controladoria/OperacaoPadraoRepository.php`
- `app/Repositories/Controladoria/OperacaoPadraoEmpresaRepository.php`
- `docs/controladoria-uuid-pessoa-frontend-guide.md`
- `docs/contabilizacao-por-operacao-padrao.md`
