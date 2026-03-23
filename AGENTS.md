# AGENTS.md

Este arquivo centraliza os agentes do projeto e quando cada um deve ser usado.

## Regras Gerais

- Sempre manter consistência com padrões existentes em `app/`, `routes/`, `tests/` e `database/`.
- Evitar criar novo padrão sem necessidade; priorizar convenções já usadas.
- Sempre que possível, incluir ou atualizar testes no mesmo fluxo da alteração.
- Antes de editar comportamento de domínio, revisar `agent-docs/architecture.md`.

## Agentes Disponíveis

| Agente | Quando acionar | Documento |
| --- | --- | --- |
| `laravel-crud-module-generator` | Criar novo CRUD padrão ou acelerar bootstrap de módulo com estrutura Laravel | `agent-docs/laravel-crud-module-generator.md` |
| `test-suite-generator` | Criar ou expandir testes Feature/Unit com cobertura mínima de fluxos e regras de negócio | `agent-docs/test-suite-generator.md` |
| `documentation-writer` | Criar e manter documentação técnica de módulos, endpoints, fluxos e mudanças relevantes | `agent-docs/documentation-writer.md` |
| `architecture` | Decisões de modelagem, organização de camadas, impacto entre domínios e integração entre módulos | `agent-docs/architecture.md` |
| `comercial-business-rules` | Mudanças no módulo Comercial que exigem contexto de regra de negócio, funis, tabelas de apoio e integração com Faturamento | `agent-docs/comercial-business-rules.md` |

## Ordem Recomendada de Uso

1. `architecture` (entender contexto e restrições)
2. `comercial-business-rules` (mapear regras de negócio do Comercial quando o escopo envolver esse domínio)
3. `laravel-crud-module-generator` (gerar base)
4. `test-suite-generator` (garantir cobertura mínima e regressão)
5. `documentation-writer` (registrar contrato e decisões)

## Convenções de Entrega dos Agentes

- Explicitar entradas consideradas (schema, domínio, rota, tabela, requests).
- Informar arquivos criados/alterados.
- Validar sintaxe e, quando possível, testes relacionados.
- Destacar pendências manuais (se houver).
