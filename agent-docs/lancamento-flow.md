# lancamento-flow

## Objetivo

Padronizar a criacao e o consumo de lancamentos para que novos produtos reutilizem o mesmo fluxo base.

## Estrutura Esperada

- `Controller`
  - recebe a requisicao e chama a action principal.
- `FormRequest`
  - valida o contrato de entrada.
- `GerarLancamentosAction`
  - coordena validacao padrao e resolve a action do produto.
- `ValidarLancamentoPadraoAction`
  - resolve usuario, contexto de empresa e validacoes comuns.
- `Produtos/<Produto>/GerarLancamento<Produto>Action`
  - aplica regras especificas do produto.
  - nao deve conter a persistencia completa do lancamento.
- `Core/GerarLancamentoPadraoAction`
  - centraliza persistencia de lancamento, item, anexos e log.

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

## Testes Minimos

- Teste unitario da action do produto.
- Teste unitario do core comum.
- Teste feature do controller para o fluxo completo.
- Teste de bootstrap das rotas do modulo.

## Observacao

- Este padrao deve ser seguido pelos proximos fluxos de lancamento para manter consistencia entre produtos.
