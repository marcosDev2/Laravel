# comercial-business-rules

## Objetivo

Centralizar apenas as regras de negócio do módulo `Comercial`, para orientar mudanças de backend sem misturar documentação geral, rotas ou detalhes operacionais que não sejam regra.

## Quando Usar

- Alterações nas regras das tabelas de apoio do Comercial.
- Mudanças de fluxo da `pipeline`.
- Ajustes em transição de `funil`.
- Decisões que impactem a integração `Comercial -> Faturamento`.

## Tabelas de Apoio: Regras Centrais

### `CategoriaProdutoServicos`

- E um cadastro simples de apoio com `nome` unico global e flag `ativo`.
- Categoria inativa nao pode ser usada para cadastrar ou atualizar `ProdutoServico`.

### `ProdutoServico`

- No Comercial, `store` e `update` exigem `categoria_produto_servicos_uuid`.
- `ProdutoServico` nao deve mais carregar `empresa_uuid` no schema nem no contrato da API.
- O contrato do Comercial expõe a categoria como objeto `categoria_produto_servicos`.
- O contrato de `api/shared/produto-servicos` nao deve passar a expor categoria por efeito colateral.

### `MotivoReprovacao`

- No Comercial, o campo de negócio é `nome`.
- Não reutilizar a modelagem de `MotivoReprovacao` do Faturamento como se fosse o mesmo domínio.

### `TipoFaturamento`

- O contrato de negócio atual usa `origem` como array, não mais como string simples.
- As únicas origens válidas são `EMISSAO` e `CONSUMO`.
- Cada origem precisa receber ao menos um `documentos_uuid`.
- O mesmo `tipo_documento_uuid` não pode aparecer em duas origens do mesmo tipo.
- `nome` é único globalmente dentro do cadastro.
- Cada item de `dias` precisa informar `plano_pagamento_uuid`.
- Tipos legados sem `plano_pagamento_uuid` em todos os dias não podem ser usados em proposta, aprovação ou faturamento.
- O catálogo de `documentos_uuid` vem do Faturamento.

### `DocumentoTipo`

- O catálogo do Comercial diferencia tipos comuns e tipos exclusivos de transportadora.
- Tipos marcados como `somente_transportadora` não podem ser usados em pipeline apenas de posto.
- A `ordem` relevante do catálogo vale apenas para registros ativos e não deletados.
- Ao criar, ativar, mover, inativar ou excluir um tipo ativo, a sequência ativa deve ser reordenada para permanecer única e contínua.

## Pipeline: Regras de Fluxo

### Regras Gerais

- Pipeline só pode ser alterada ou avançar de funil quando estiver `ativa`.
- O avanço normal de funil é sempre sequencial.
- O funil `4` não fecha via avanço normal; depende do parecer da alta direção.
- Não pode ser criado novo card de prospecção para pessoa que já esteja em pipeline ativa nos funis `1` a `4`.
- Pipeline nova nasce com `visualizada = false` e a consulta detalhada marca `visualizada = true`.

### Funil `2` - Proposta

- Produtos da proposta só podem ser gerenciados pelas rotas específicas de produto.
- Não é permitido repetir o mesmo `produto_servicos_uuid` ativo na mesma pipeline.
- Cada produto precisa manter detalhe com:
  - `tipo_faturamento_uuid`
  - `taxa`
  - `taxa_pagamento_agencia`
- O envio de e-mail comercial da proposta é manual, via rota específica.
- O envio só pode ocorrer para pipeline ativa no funil `2`.
- O destinatário padrão é o e-mail principal ativo da pessoa da pipeline.
- O plano de pagamento deixa de ser informado diretamente na proposta e passa a ser resolvido pelo `tipo_faturamento_dia` aplicável.

### Funil `3` - Documentação

- Documentos do funil 3 só podem ser gerenciados quando a pipeline estiver nesse funil.
- Cada tipo aceita apenas um documento ativo por pipeline.

### Funil `4` - Análise de Crédito

- A análise técnica e o parecer da alta direção são operações separadas.
- A atualização da análise não pode aceitar `parecer_alta_direcao` no payload.
- Os anexos da análise são agrupados em:
  - análise financeira
  - parecer jurídico
  - análise de risco
  - análise contábil

## Parecer da Alta Direção

- Só pode ser informado para pipeline ativa no funil `4`.
- Estados possíveis:
  - `APROVADO`
  - `REPROVADO`
  - `ALTERAR`

### Efeito do parecer

- `APROVADO`
  - move a pipeline para o funil `5`
  - exige ao menos um produto ativo com detalhe completo
  - exige que todos os produtos ativos tenham `tipo_faturamento_uuid` e `taxa`
  - para pipeline de `transportadora`, exige tambem `taxa_pagamento_agencia`
  - exige que o `tipo_faturamento_uuid` de cada produto possua `plano_pagamento_uuid` configurado em todos os dias
  - efetiva os produtos em `faturamento.parametros_fatura`
- `ALTERAR`
  - `ALTERACAO_PRODUTO` volta para funil `2`
  - `ALTERACAO_DOCUMENTACAO` volta para funil `3`
  - `ALTERACAO_ANALISE` permanece no funil `4`
- `REPROVADO`
  - mantém a pipeline no funil `4`
  - marca a pipeline como inativa
  - não gera efetivação

## Efetivação em `Faturamento`

- A aprovação da alta direção transforma proposta em dado efetivo.
- A granularidade é por produto ativo da pipeline.
- Cada produto aprovado gera uma linha em `faturamento.parametros_fatura`.
- O mapeamento de negócio é:
  - `pessoa_uuid` <- pessoa da pipeline
  - `produto_servicos_uuid` <- produto da proposta
  - `tipo_faturamento_uuid`, `taxa`, `taxa_pagamento_agencia` <- detalhe do produto
  - `plano_pagamento_uuid` <- resolvido no faturamento pelo `tipo_faturamento_dia` casado na execução
- Se já existir registro ativo da mesma combinação `pessoa + produto`, o anterior é inativado e o novo passa a ser o ativo.
- `ALTERAR` e `REPROVADO` não devem tocar em `parametros_fatura`.

## Checklist de Validação

1. A regra depende do funil atual?
2. A pipeline precisa estar ativa para essa operação?
3. A regra mexe em produto, documento, análise ou parecer?
4. Existe impacto cruzado com `Faturamento`?
5. O teste de feature da regra foi atualizado no mesmo fluxo?
