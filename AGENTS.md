# AGENTS.md

Este arquivo centraliza os agentes do projeto e quando cada um deve ser usado.

## Regras Gerais

- Sempre manter consistência com padrões existentes em `app/`, `routes/`, `tests/` e `database/`.
- Evitar criar novo padrão sem necessidade; priorizar convenções já usadas.
- Sempre que possível, incluir ou atualizar testes no mesmo fluxo da alteração.
- Quando o ambiente usar Laravel Sail, validar testes com `./vendor/bin/sail test` (ou `./vendor/bin/sail artisan test`) em vez de `php artisan test` local.
- Antes de editar comportamento de domínio, revisar `agent-docs/architecture.md`.
- Antes de definir comportamento de agente/IA, revisar `agent-docs/ai-agent-governance.md`, principalmente em tarefas com autenticacao, permissao, segredos, seeds, migrations, escritas, exclusoes ou integracoes externas.
- Antes de alterar o fluxo de lancamento, revisar `agent-docs/lancamento-flow.md`.
- Antes de alterar upload, download, remocao ou armazenamento de arquivos, revisar `agent-docs/arquivos-storage-service.md`.
- Antes de alterar o envio de e-mail de faturas, revisar `agent-docs/faturamento-email-flow.md`.
- Antes de alterar o vinculo empresarial do usuario, revisar `docs/auth_usuario_empresarial_empresas.md` e os testes em `tests/Feature/Auth/UserCrudTest.php`.


## Agentes Disponíveis

| Agente | Quando acionar | Documento |
| --- | --- | --- |
| `laravel-crud-module-generator` | Criar novo CRUD padrão ou acelerar bootstrap de módulo com estrutura Laravel | `agent-docs/laravel-crud-module-generator.md` |
| `test-suite-generator` | Criar ou expandir testes Feature/Unit com cobertura mínima de fluxos e regras de negócio | `agent-docs/test-suite-generator.md` |
| `documentation-writer` | Criar e manter documentação técnica de módulos, endpoints, fluxos e mudanças relevantes | `agent-docs/documentation-writer.md` |
| `architecture` | Decisões de modelagem, organização de camadas, impacto entre domínios e integração entre módulos | `agent-docs/architecture.md` |
| `arquivos-storage-service` | Uso correto do modulo de upload/download/remoção de arquivos e contratos de storage | `agent-docs/arquivos-storage-service.md` |
| `comercial-business-rules` | Mudanças no módulo Comercial que exigem contexto de regra de negócio, funis, tabelas de apoio e integração com Faturamento | `agent-docs/comercial-business-rules.md` |
| `faturamento-email-flow` | Mudanças no envio de e-mail de faturas, incluindo payload, destinatários, assunto, fila e conteúdo enviado | `agent-docs/faturamento-email-flow.md` |
| `ai-agent-governance` | Definir limites, risco, policies, evals e comportamento seguro de agentes de IA | `agent-docs/ai-agent-governance.md` |

## Ordem Recomendada de Uso

1. `architecture` (entender contexto e restrições)
2. `comercial-business-rules` (mapear regras de negócio do Comercial quando o escopo envolver esse domínio)
3. `laravel-crud-module-generator` (gerar base)
4. `test-suite-generator` (garantir cobertura mínima e regressão)
5. `documentation-writer` (registrar contrato e decisões)
6. `arquivos-storage-service` (padronizar uso de storage, anexos e download de arquivos)

## Governanca de IA

- Use `ai-agent-governance` antes de criar, revisar ou expandir comportamento de agentes de IA.
- Priorize esse documento quando a tarefa envolver permissoes, contexto ativo, dados sensiveis, seeds, migrations, escritas persistentes, exclusoes ou integracoes externas.
- Se houver conflito entre pedido, codigo e seguranca operacional, a governance vem antes da autonomia do agente.

## Convenções de Entrega dos Agentes

- Explicitar entradas consideradas (schema, domínio, rota, tabela, requests).
- Informar arquivos criados/alterados.
- Validar sintaxe e, quando possível, testes relacionados.
- Destacar pendências manuais (se houver).
