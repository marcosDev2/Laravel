# Fluxo Padrão de Lançamento

## Objetivo

Padronizar a criação e o consumo de lançamentos para que novos produtos reutilizem o mesmo fluxo base.

## Estrutura Esperada

- `Controller`
  - recebe a requisição e chama a action principal.
- `FormRequest`
  - valida o contrato de entrada.
- `GerarLancamentosAction`
  - coordena validação padrão e resolve a action do produto.
- `ValidarLancamentoPadraoAction`
  - resolve usuário, contexto de empresa e validações comuns.
- `Produtos/<Produto>/GerarLancamento<Produto>Action`
  - aplica regras específicas do produto.
  - não deve conter a persistência completa do lançamento.
- `Core/GerarLancamentoPadraoAction`
  - centraliza persistência de lançamento, item, anexos e log.

## Sequência Recomendada

1. Controller recebe a requisição.
2. FormRequest valida campos obrigatórios e tipos.
3. Action do produto executa regras específicas.
4. Action do produto chama o core padrão.
5. Core grava os dados e devolve a resposta padrão.

## Regras Para Novos Produtos

- Não repetir a lógica de persistência em cada produto.
- Não acoplar o controller diretamente a repositórios ou services de domínio.
- Reutilizar o core para criar lançamento e item.
- Manter validações específicas dentro da pasta do produto.
- Se houver anexo, o core deve continuar sendo o responsável pelo armazenamento.

## Resposta Padrão

- Sucesso: `Documento lancado com sucesso!`
- Chave de retorno: `lancamento_uuid`

## Testes Mínimos

- Teste unitário da action do produto.
- Teste unitário do core comum.
- Teste feature do controller para o fluxo completo.
- Teste de bootstrap das rotas do módulo.

## Observação

- Este padrão deve ser seguido pelos próximos fluxos de lançamento para manter consistência entre produtos.
