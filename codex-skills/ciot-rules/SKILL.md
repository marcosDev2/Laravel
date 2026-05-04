---
name: ciot-rules
description: Regras e workflow para trabalhar no fluxo CIOT do backend Laravel. Use quando Codex alterar, revisar ou testar emissao, consulta, cancelamento, encerramento, integracao ANTT, tokens de integracao, payload mapper, estado operacional, idempotencia, validacoes de pagamento/viagem ou arquivos em app/Actions/Lancamento/Ciot, app/Services/Lancamento/Ciot, app/Repositories/Lancamento/Ciot, app/Http/Requests/Lancamento/Ciot, routes/api/api_lancamento.php, tests/Feature/Lancamento/Ciot ou tests/Unit/Services/Lancamento/Ciot.
---

# Ciot Rules

## Overview

Use esta skill para preservar as regras de negocio e integracao do CIOT no modulo `lancamento`.
Ela complementa os documentos do projeto e evita regressao em autenticacao por token central, fluxo padrao de lancamento, mapper ANTT, estados, pagamento, duplicidade e testes.

## Workflow

1. Ler `AGENTS.md`, `agent-docs/architecture.md` e `agent-docs/lancamento-flow.md` antes de mudar comportamento de dominio.
2. Ler `docs/ciot-integracao-prd.md` para regra alvo e `docs/lancamento_ciot_postman.md` para contrato atual de teste externo.
3. Para detalhes resumidos e checklist operacional, carregar `references/ciot-domain-rules.md`.
4. Localizar o fluxo atual antes de editar: controller/request, action, repository, gateway/mapper, migrations e testes relacionados.
5. Manter controller fino, regra em actions/services, consulta/persistencia em repository e montagem ANTT em `AnttPayloadMapper`.
6. Incluir ou atualizar testes no mesmo fluxo da alteracao.
7. Validar com Laravel Sail quando possivel: `./vendor/bin/sail test` ou filtro especifico.

## Guardrails

- Nao executar `migrate`, `db:seed`, `db:fresh`, `db:refresh` ou comandos equivalentes sem confirmacao explicita do usuario.
- Nao chamar ANTT real, enviar webhooks externos ou testar certificado real sem confirmacao operacional.
- Nao salvar certificado, senha, token completo, chave privada, XML/SOAP bruto sensivel ou payload com dados pessoais alem do necessario.
- Nao criar cliente HTTP paralelo para ANTT quando existir `AnttHttpClient`, `AnttCiotGateway`, `AnttGateway` ou contrato de gateway reutilizavel.
- Nao montar payload ANTT em controller/action; usar `AnttPayloadMapper`.
- Nao segurar lock/transacao enquanto espera resposta externa da ANTT.
- Nao gerar segundo CIOT automaticamente em retry, timeout ou estado incerto; consultar/reconciliar primeiro.

## Current Code Map

- Rotas CIOT: `routes/api/api_lancamento.php`.
- Requests: `app/Http/Requests/Lancamento/Ciot`.
- Actions: `app/Actions/Lancamento/Ciot`.
- DTOs: `app/DTOs/Lancamento/Ciot`.
- Repositories: `app/Repositories/Lancamento/Ciot`.
- Gateways, HTTP client e support: `app/Services/Lancamento/Ciot`.
- Testes feature: `tests/Feature/Lancamento/Ciot`.
- Testes unitarios: `tests/Unit/Services/Lancamento/Ciot`.
- Migrations atuais: procurar por `lancamento_detalhado_ciot`, `lancamento_integracao` e CIOT em `database/migrations`.

## Minimum Test Bias

- Mapper/gateway: cobrir `AnttPayloadMapper`, `AnttOperationIdGenerator`, deadline e normalizacao de resposta com teste unitario.
- Actions: cobrir emissao, consulta, cancelamento e encerramento com regra de estado e erro esperado.
- Controller/rotas: cobrir token de integracao, ability correta e escopo de transportadora.
- Persistencia: cobrir lancamento, detalhe CIOT, integracao/auditoria e atualizacao de status quando a ANTT aceita.
