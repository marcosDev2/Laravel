# PRD: Envio de Faturas por E-mail

## Resumo

O objetivo não é mais expor um produto de campanhas para usuário final. O caso de uso prioritário passa a ser o envio transacional de faturas para clientes a partir do módulo de `Faturamento`.

O núcleo reutilizável de envio de e-mail continua existindo, mas `Faturamento` passa a ser o consumidor principal desse serviço no curto prazo.

## Problema

- hoje a fatura pode ser gerada e consultada, mas não existe fluxo interno padronizado para disparo por e-mail
- o envio de fatura não deve depender de lógica de campanha, importação CSV ou unsubscribe promocional
- o processo precisa ser rastreável por fatura, destinatário e tentativa

## Escopo

- endpoint autenticado em `Faturamento` para enviar uma fatura por e-mail
- resolução automática de destinatários a partir dos e-mails da `pessoa` da fatura
- possibilidade de sobrescrever destinatários manualmente no request
- envio em fila transacional `mail-transactional`
- idempotência por `fatura + destinatários + assunto`

## Fora de Escopo Inicial

- editor de template por usuário
- campanhas em massa via UI
- unsubscribe promocional para esse fluxo
- geração de PDF/anexo da fatura nesta primeira etapa

## Regras de Negócio

- uma fatura deve ser enviada pela fila transacional, nunca pela fila de campanha
- se o request não informar `emails`, o sistema usa os e-mails ativos da pessoa vinculada à fatura
- se não houver destinatário elegível, o endpoint deve falhar com validação
- supressão por bounce continua válida
- unsubscribe promocional não bloqueia envio de fatura

## Contrato Inicial

- rota: `POST /api/faturamento/faturas/{uuid}/enviar-email`
- payload opcional:
  - `emails[]`
  - `assunto`
  - `mensagem`

## Resultado Esperado

- o endpoint retorna resumo do envio enfileirado
- cada destinatário gera um `SendEmailJob`
- o histórico operacional fica no módulo de e-mail reutilizável
