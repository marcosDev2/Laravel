# AGENTS.md

Este arquivo centraliza os agentes do projeto e quando cada um deve ser usado.

## Regras Gerais

- Sempre manter consistência com padrões existentes em `app/`, `routes/`, `tests/` e `database/`.
- Evitar criar novo padrão sem necessidade; priorizar convenções já usadas.
- Sempre que possível, incluir ou atualizar testes no mesmo fluxo da alteração.
- Quando o ambiente usar Laravel Sail, validar testes com `./vendor/bin/sail test` (ou `./vendor/bin/sail artisan test`) em vez de `php artisan test` local.
- Nunca executar comandos que alterem o banco de dados, como `db:seed`, `migrate`, `db:fresh`, `db:refresh` ou scripts equivalentes, sem confirmação explícita do usuário.
- Antes de editar comportamento de domínio, revisar `agent-docs/architecture.md`.
- Antes de definir comportamento de agente/IA, revisar `agent-docs/ai-agent-governance.md`, principalmente em tarefas com autenticacao, permissao, segredos, seeds, migrations, escritas, exclusoes ou integracoes externas.
- Antes de alterar o fluxo de lancamento, revisar `agent-docs/lancamento-flow.md`.
- Antes de alterar emissao, consulta, cancelamento, encerramento, integracao ANTT ou regras de CIOT, usar a skill `ciot-rules` em `codex-skills/ciot-rules/SKILL.md`.
- Antes de alterar upload, download, remocao ou armazenamento de arquivos, revisar `agent-docs/arquivos-storage-service.md`.
- Antes de alterar o modulo geral de e-mail, revisar `agent-docs/email-module.md`.
- Antes de alterar o envio de e-mail de faturas, revisar `agent-docs/faturamento-email-flow.md`.
- Antes de alterar o vinculo empresarial do usuario, revisar `docs/auth_usuario_empresarial_empresas.md` e os testes em `tests/Feature/Auth/UserCrudTest.php`.
- Antes de alterar o onboarding mobile de motorista, revisar `docs/mobile-register-init-prd.md`.
- Em alteracoes do fluxo mobile que disparem WhatsApp/webhook Meta, reutilizar `App\Services\WhatsApp\MetaWebhookService` e a configuracao em `config/services.php`; nao criar cliente HTTP paralelo nem usar `curl` direto em controller/action.
- No port do fluxo `MobileRegisterInit`, preservar compatibilidade explicita com o legado enquanto nao houver alinhamento funcional para mudar contrato, especialmente em `multipart/form-data` com campo `json`, validacao de token desacoplada do cadastro e semantica real de `usuariosPendentes`.
- Para novos modulos e novos contratos HTTP que representem vinculo empresarial, usar `uuid_pessoa` como identificador externo canonico; nao criar novas chaves derivadas para o mesmo conceito, como `empresa_uuid` ou `pessoa_uuid`, salvo quando houver exigencia de compatibilidade com contrato legado ja publicado.
- Quando um modulo novo precisar manter compatibilidade com legado, tratar `empresa_uuid` e `pessoa_uuid` apenas como aliases de entrada/saida e documentar `uuid_pessoa` como chave preferencial do contrato.


## Agentes Disponíveis

| Agente | Quando acionar | Documento |
| --- | --- | --- |
| `laravel-crud-module-generator` | Criar novo CRUD padrão ou acelerar bootstrap de módulo com estrutura Laravel | `agent-docs/laravel-crud-module-generator.md` |
| `test-suite-generator` | Criar ou expandir testes Feature/Unit com cobertura mínima de fluxos e regras de negócio | `agent-docs/test-suite-generator.md` |
| `documentation-writer` | Criar e manter documentação técnica de módulos, endpoints, fluxos e mudanças relevantes | `agent-docs/documentation-writer.md` |
| `legacy-to-current-adaptation` | Traduzir tabelas, campos e contratos do legado para a nomenclatura e padrao atuais | `agent-docs/legacy-to-current-adaptation.md` |
| `architecture` | Decisões de modelagem, organização de camadas, impacto entre domínios e integração entre módulos | `agent-docs/architecture.md` |
| `arquivos-storage-service` | Uso correto do modulo de upload/download/remoção de arquivos e contratos de storage | `agent-docs/arquivos-storage-service.md` |
| `email-module` | Reutilizar o modulo interno de e-mail, escolher filas, destinatários, idempotência, unsubscribe e anexos | `agent-docs/email-module.md` |
| `comercial-business-rules` | Mudanças no módulo Comercial que exigem contexto de regra de negócio, funis, tabelas de apoio e integração com Faturamento | `agent-docs/comercial-business-rules.md` |
| `faturamento-email-flow` | Mudanças no envio de e-mail de faturas, incluindo payload, destinatários, assunto, fila e conteúdo enviado | `agent-docs/faturamento-email-flow.md` |
| `ai-agent-governance` | Definir limites, risco, policies, evals e comportamento seguro de agentes de IA | `agent-docs/ai-agent-governance.md` |
| `ciot-rules` | Mudancas no fluxo CIOT: emissao, consulta, cancelamento, encerramento, ANTT, token central, estados, idempotencia e testes | `codex-skills/ciot-rules/SKILL.md` |

## Ordem Recomendada de Uso

1. `architecture` (entender contexto e restrições)
2. `ciot-rules` (preservar regras de CIOT quando o escopo envolver esse produto)
3. `email-module` (alinhar fila, payload, anexos, idempotencia e rastreabilidade quando houver envio de e-mail)
4. `comercial-business-rules` (mapear regras de negócio do Comercial quando o escopo envolver esse domínio)
5. `laravel-crud-module-generator` (gerar base)
6. `test-suite-generator` (garantir cobertura mínima e regressão)
7. `documentation-writer` (registrar contrato e decisões)
8. `arquivos-storage-service` (padronizar uso de storage, anexos e download de arquivos)

## Regras da Feature MobileRegisterInit

- O PRD de referencia do port esta em `docs/mobile-register-init-prd.md`.
- Para envios de WhatsApp do fluxo mobile, usar `App\Services\WhatsApp\MetaWebhookService`.
- O client do webhook Meta deve usar:
  - base URL em `URL_WHATS`
  - bearer JWT assinado com `JWT_KEY_WEB_HOOK_META`
  - body JSON
  - POST para a rota logica remota
- Os chamadores continuam responsaveis por montar o telefone com prefixo `55`, conforme compatibilidade do legado.
- Ao portar o fluxo, evitar side effects no `__construct`; instanciar o service nao deve disparar requisicao externa.

## Governanca de IA

- Use `ai-agent-governance` antes de criar, revisar ou expandir comportamento de agentes de IA.
- Priorize esse documento quando a tarefa envolver permissoes, contexto ativo, dados sensiveis, seeds, migrations, escritas persistentes, exclusoes ou integracoes externas.
- Se houver conflito entre pedido, codigo e seguranca operacional, a governance vem antes da autonomia do agente.

## Convenções de Entrega dos Agentes

- Explicitar entradas consideradas (schema, domínio, rota, tabela, requests).
- Informar arquivos criados/alterados.
- Validar sintaxe e, quando possível, testes relacionados.
- Destacar pendências manuais (se houver).
