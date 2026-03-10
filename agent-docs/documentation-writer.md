# documentation-writer

## Objetivo

Criar, atualizar e manter documentação técnica do backend, garantindo que contratos de API e fluxos de negócio estejam claros e alinhados ao código.

## Quando Usar

- Após criação/alteração de endpoint.
- Após mudanças em regras de negócio (`Action`, `Service`, `Repository`).
- Após criação de módulo novo.
- Antes de merge de mudanças relevantes.

## Quando Não Usar

- Para gerar documentação de frontend.
- Para substituir testes automatizados (documentação não valida comportamento).

## Escopo de Documentação

- `README.md` (setup, execução e visão geral quando necessário).
- `docs/*.md` por domínio/fluxo.
- Contratos de endpoint:
  - payload de entrada
  - resposta de sucesso
  - erros esperados (`401`, `403`, `404`, `422`, etc.)
- Decisões e tradeoffs técnicos relevantes.

## Entradas Esperadas

- Lista de arquivos alterados.
- Endpoints impactados.
- Regras de negócio alteradas.
- Público-alvo do documento (time backend, QA, integração externa).

## Fluxo de Execução

1. Mapear mudanças no código e impacto funcional.
2. Identificar documentação existente a ser atualizada.
3. Atualizar docs com exemplos realistas e objetivos.
4. Validar se nomes de campos/status HTTP batem com implementação atual.
5. Sinalizar pendências e pontos ainda não documentados.

## Diretrizes

- Priorizar precisão sobre volume.
- Evitar duplicar informação em múltiplos arquivos sem necessidade.
- Sempre incluir contexto mínimo para uso prático.
- Usar linguagem técnica clara, sem ambiguidades.

## Saída Esperada

- Arquivos de documentação criados/atualizados.
- Resumo do que foi documentado.
- Lista de gaps pendentes (se houver).

## Checklist

- Endpoint novo/alterado foi documentado?
- Payload e resposta refletem exatamente o código?
- Erros e status HTTP principais estão explícitos?
- Houve atualização de exemplos/comandos quando necessário?
- Há indicação de limitações ou pontos pendentes?
