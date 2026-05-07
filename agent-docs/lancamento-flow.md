# lancamento-flow

## Objetivo

Padronizar a criacao e o consumo de lancamentos para que novos produtos reutilizem o mesmo fluxo base.

## Estrutura Esperada

- `Controller`
  - recebe a requisicao e chama a action principal.
- `FormRequest`
  - valida o contrato de entrada.
- `Anexos/*`
  - concentra listagem, preview, download, remocao e resolucao de anexos do modulo.
  - usa `ArquivoStorageService` apenas como infraestrutura de disco.
- `Consulta/*`
  - concentra a montagem da consulta publica de lancamentos consumida por outros modulos.
- `GerarLancamentosAction`
  - coordena validacao padrao e resolve a action do produto.
- `ValidarLancamentoPadraoAction`
  - resolve usuario, contexto de empresa e validacoes comuns.
- `Produtos/<Produto>/GerarLancamento<Produto>Action`
  - aplica regras especificas do produto.
  - nao deve conter a persistencia completa do lancamento.
- `Core/GerarLancamentoPadraoAction`
  - centraliza persistencia de lancamento, item, anexos e log.

## Organizacao Atual Recomendada

- raiz de `Actions/Lancamento`
  - manter apenas actions orquestradoras do fluxo principal, `DTOs`, `Factories`, `Support`, `Validators` e `Contratos`.
- `Anexos`
  - manter regras de dominio para localizar e servir anexos vinculados a `lancamento_item`.
- `Consulta`
  - manter a montagem da listagem/resumo de consulta.
- `Produtos/<Produto>`
  - manter regras especificas de cada produto.
- `Core`
  - manter persistencia compartilhada do fluxo.

## Regra Para Anexos

- O modulo deve persistir em `lancamento.lancamento_anexos` os metadados retornados pelo `ArquivoStorageService`, nao apenas o nome fisico do arquivo.
- O resolvedor de anexos deve continuar aceitando payload legado para manter compatibilidade com registros antigos.
- Regra de pertencimento do anexo ao item continua no modulo de `Lancamento`, nao no `ArquivoStorageService`.

## Sequencia Recomendada

1. Controller recebe a requisicao.
2. FormRequest valida campos obrigatorios e tipos.
3. Action do produto executa regras especificas.
4. Action do produto chama o core padrao.
5. Core grava os dados e devolve a resposta padrao.

## Regras Para Novos Produtos

- Nao repetir a logica de persistencia em cada produto.
- Nao acoplar o controller diretamente a repositorios ou services de dominio.
- Reutilizar o core para criar lancamento e item.
- Manter validacoes especificas dentro da pasta do produto.
- Se houver anexo, o core deve continuar sendo o responsavel pelo armazenamento.

## Resposta Padrao

- Sucesso: `Documento lancado com sucesso!`
- Chave de retorno: `lancamento_uuid`

## Evolucao Planejada: Consulta de Lancamentos

- Normalizar a consulta principal para retornar uma linha por lancamento/documento, independente do produto.
- Evitar que o campo `uuid` represente conceitos diferentes entre produtos; expor explicitamente `lancamento_uuid` e, quando aplicavel, `lancamento_item_uuid`.
- Manter na listagem apenas campos estaveis de tabela: produto, tipo de produto, numero do documento, data, status, valor total, quantidade de parcelas, posto e transportadora.
- Retornar `produto_codigo`, `produto_nome` e `tipo_produto` de forma explicita para o front nao depender de sobrescritas especificas por produto.
- Alinhar resumo e listagem para contarem a mesma unidade de negocio, preferencialmente lancamento/documento, e nao item/parcela.
- Mover dados especificos de produto para uma consulta detalhada por lancamento.
- Para CIOT, a consulta detalhada deve expor parcelas, motorista, veiculo, beneficiario, saldo, integracao e demais dados especificos.
- Preservar compatibilidade do contrato atual enquanto houver consumo publicado pelo front, usando campos legados apenas como aliases quando necessario.

## Testes Minimos

- Teste unitario da action do produto.
- Teste unitario do core comum.
- Teste feature do controller para o fluxo completo.
- Teste de bootstrap das rotas do modulo.

## Observacao

- Este padrao deve ser seguido pelos proximos fluxos de lancamento para manter consistencia entre produtos.
