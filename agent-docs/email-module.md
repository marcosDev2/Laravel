# email-module

## Objetivo

Documentar como reutilizar o modulo interno de e-mail do projeto com seguranca, consistencia e aderencia ao padrao atual de filas.

## Quando usar

- Antes de criar novo envio manual ou automatico de e-mail.
- Antes de alterar `App\Services\Email\BulkEmailService`.
- Antes de alterar filas, remetente, anexos, suppressions, retries ou idempotencia de e-mail.
- Antes de integrar um dominio novo com `SendEmailJob`.

## Quando nao usar

- Para mudancas especificas do envio de faturas sem antes revisar tambem `agent-docs/faturamento-email-flow.md`.
- Para documentacao de frontend ja coberta por `docs/*.md`.
- Para fluxos que usam o broker nativo de reset de senha do Laravel, como `App\Actions\Auth\SendPasswordResetLinkAction`, salvo se houver decisao explicita de migrar esse fluxo para o modulo interno.

## Visao Atual do Modulo

- O ponto de entrada reutilizavel e `App\Services\Email\BulkEmailService`.
- O service valida o payload, normaliza remetente, conteudo, anexos e destinatarios.
- O service persiste dados de campanha e destinatarios nas tabelas do schema `email`.
- O service enfileira `1` `SendEmailJob` por destinatario elegivel.
- O job `App\Jobs\Email\SendEmailJob` processa envio real, retries, suppressions, concorrencia e rate limit.
- O envio real usa a facade `Mail` do Laravel dentro do job.

## Filas do Modulo

As filas dedicadas estao em `config/queue.php`:

- `queue.email_queues.transactional`
- `queue.email_queues.campaign_dispatch`
- `queue.email_queues.campaign_send`
- `queue.email_queues.campaign_retry`

O ambiente local/container ja preve workers dedicados em `docker/worker/supervisord.conf`.

## Dependencias operacionais reais

O modulo de e-mail nao depende do proxy de WhatsApp nem de `URL_WHATS`.

Dependencias reais para envio pelo modulo:

- uma conexao de fila valida em `QUEUE_CONNECTION`
- worker consumindo a fila escolhida
- um mailer compativel com o ambiente

No ambiente Docker/Sail do projeto, existe um servico dedicado para workers de e-mail em `compose.yaml`:

- `mail.queue`

Em desenvolvimento local:

- com `MAIL_MAILER=log` ou `MAIL_MAILER=array`, o fluxo pode ser validado sem provedor externo de e-mail
- com `MAIL_MAILER=smtp`, passa a ser necessario um servidor SMTP acessivel, como Mailpit, Mailhog ou provedor real

Em outras palavras:

- fila precisa estar ativa para testar o comportamento assincromo real
- provedor externo de e-mail nao e obrigatorio em dev quando o mailer estiver em `log` ou `array`
- proxy local citado em outros docs pertence ao fluxo de WhatsApp/Meta, nao ao modulo de e-mail

## Regra Pratica de Arquitetura

- Persistencia da intencao e validacao do envio: sincronas.
- Disparo real do e-mail: assincromo via fila.
- Conteudo, destinatarios e anexos devem ser montados em `Action` ou `Service` de dominio, nao no `Controller`.
- `Controller` deve apenas receber a request, delegar para a `Action` e retornar a resposta.

## Quando usar cada fila

- `transactional`
  - e-mails acionados por usuario ou por fluxo operacional
  - exemplos: envio de fatura, envio comercial, notificacoes internas
- `campaign_send`
  - envio em massa ou campanhas com comportamento padrao do modulo
  - e a fila default do `BulkEmailService` quando `queue` nao e informada
- `campaign_dispatch`
  - usar apenas se o fluxo realmente separar fase de preparacao e fase de envio
- `campaign_retry`
  - reservada para reprocessamentos do modulo

Se houver duvida entre `transactional` e `campaign_send`, prefira:

- `transactional` para poucos destinatarios e expectativa de retorno rapido ao usuario
- `campaign_send` para trafego massivo, campanhas ou rotinas internas de lote

## Contrato esperado pelo BulkEmailService

Payload base:

```php
[
    'name' => 'Nome da campanha ou do envio',
    'type' => 'identificador_do_contexto',
    'queue' => (string) config('queue.email_queues.transactional', 'mail-transactional'),
    'respect_unsubscribe' => false,
    'correlation_id' => (string) Str::uuid(),
    'sender' => [
        'name' => (string) config('mail.from.name', config('app.name')),
        'email' => (string) config('mail.from.address', 'no-reply@example.com'),
        'reply_to_email' => (string) config('mail.from.address', 'no-reply@example.com'),
    ],
    'subject' => 'Assunto do e-mail',
    'content' => [
        'html' => '<p>Corpo HTML</p>',
        'text' => 'Corpo texto',
    ],
    'recipients' => [
        [
            'email' => 'destinatario@example.com',
            'name' => 'Nome do destinatario',
            'source' => 'origem_do_destinatario',
            'contact_origin' => 'contexto_do_contato',
            'metadata' => [
                'entidade_uuid' => '...',
            ],
        ],
    ],
    'attachments' => [],
]
```

## Campos importantes

- `sender`
  - obrigatorio
  - deve usar remetente configurado no projeto, salvo excecao justificada
- `subject`
  - obrigatorio
- `content`
  - obrigatorio
  - pode ser string ou array com `html` e `text`
- `recipients`
  - obrigatorio
  - aceita string simples ou estrutura expandida
- `queue`
  - opcional, mas deve ser explicitada em fluxos transacionais
- `respect_unsubscribe`
  - `false` para envio transacional/operacional
  - `true` para envio promocional/campanha
- `correlation_id`
  - opcional, mas recomendado
  - use valor deterministico quando o mesmo envio puder ser repetido sem querer
- `attachments`
  - lista de anexos em base64

## Formato recomendado de destinatario

Use sempre a estrutura expandida quando o envio fizer parte do dominio:

```php
[
    'email' => 'financeiro@cliente.com',
    'name' => 'CLIENTE XPTO',
    'source' => 'fatura_cadastro_pessoa',
    'contact_origin' => 'faturamento_fatura',
    'metadata' => [
        'fatura_uuid' => $fatura->uuid,
        'fatura_serial' => $fatura->serial,
        'email_uuid' => $email->uuid ?? null,
    ],
]
```

Padroes esperados:

- `source` descreve de onde saiu o destinatario
- `contact_origin` descreve em qual fluxo o e-mail esta sendo usado
- `metadata` guarda rastreabilidade de dominio

## Idempotencia e correlation_id

- O modulo evita duplicacao por `correlation_id` e por destinatario normalizado dentro da mesma campanha.
- Para envios que podem ser reenviados pelo usuario por timeout, clique duplo ou retry de frontend, prefira `correlation_id` deterministico.
- Para notificacoes pontuais sem risco de colisao funcional, um `Str::uuid()` costuma ser suficiente.

Exemplos atuais:

- `App\Actions\Faturamento\Fatura\SendFaturaEmailAction`
  - gera `correlation_id` deterministico com base em `fatura + assunto + destinatarios`
- `App\Actions\Comercial\Pipeline\SendPipelineEmailAction`
  - usa `Str::uuid()` para um envio manual pontual

## Suppression e unsubscribe

- O modulo sempre considera suppressions tecnicas, como bounce ou endereco invalido.
- `respect_unsubscribe = false`
  - use para e-mails transacionais, operacionais ou internos
- `respect_unsubscribe = true`
  - use para e-mails promocionais, campanhas ou comunicacao nao essencial

Nao desabilite suppressions tecnicas.

## Anexos

- O modulo aceita anexos em `attachments`.
- Cada anexo deve conter:
  - `filename`
  - `mime` opcional
  - `content_base64`
- Gere o conteudo em um service de dominio antes de chamar o `BulkEmailService`.
- Nao gere PDF pesado diretamente no `Controller`.

## Exemplo recomendado em Action

```php
$summary = $this->bulkEmailService->dispatch([
    'name' => sprintf('Envio operacional %s', $entidade->uuid),
    'type' => 'meu_contexto',
    'queue' => (string) config('queue.email_queues.transactional', 'mail-transactional'),
    'respect_unsubscribe' => false,
    'correlation_id' => (string) Str::uuid(),
    'sender' => [
        'name' => (string) config('mail.from.name', config('app.name')),
        'email' => (string) config('mail.from.address', 'no-reply@example.com'),
        'reply_to_email' => (string) config('mail.from.address', 'no-reply@example.com'),
    ],
    'subject' => $subject,
    'content' => [
        'html' => $html,
        'text' => $text,
    ],
    'recipients' => $recipients,
    'attachments' => $attachments,
]);
```

## Fluxos do projeto que ja reutilizam esse padrao

- `App\Actions\Faturamento\Fatura\SendFaturaEmailAction`
- `App\Actions\Comercial\Pipeline\SendPipelineEmailAction`
- `App\Services\Comercial\PipelineAltaDirecaoNotificationService`
- `App\Console\Commands\SimulateEmailCampaignCommand`

## Fluxos que nao seguem esse modulo por desenho atual

- `App\Actions\Auth\SendPasswordResetLinkAction`
  - usa o broker nativo de reset de senha do Laravel

Nao migrar esses fluxos automaticamente sem alinhar contrato, seguranca e comportamento esperado.

## Cuidados antes de alterar

- Confirmar se o envio e transacional ou de campanha.
- Confirmar qual fila deve processar o job.
- Confirmar se o fluxo deve respeitar unsubscribe.
- Confirmar se a origem dos destinatarios esta rastreavel em `source`, `contact_origin` e `metadata`.
- Confirmar se o `correlation_id` precisa ser deterministico.
- Confirmar se existe worker para a fila escolhida.
- Confirmar se o mailer configurado no ambiente exige infraestrutura externa ou nao.
- Evitar `QUEUE_CONNECTION=sync` quando a validacao depender do comportamento real de worker.

## Testes e validacao

- Para novos fluxos, cobrir ao menos:
  - payload invalido
  - ausencia de destinatarios elegiveis
  - fila usada
  - quantidade de jobs enfileirados
  - anexos, quando existirem
- Em ambiente local, a command `email:simulate-campaign` ajuda a validar filas e workers com seguranca controlada.

## Arquivos de referencia

- `app/Services/Email/BulkEmailService.php`
- `app/Jobs/Email/SendEmailJob.php`
- `config/queue.php`
- `docker/worker/supervisord.conf`
- `app/Actions/Faturamento/Fatura/SendFaturaEmailAction.php`
- `app/Actions/Comercial/Pipeline/SendPipelineEmailAction.php`
- `app/Services/Comercial/PipelineAltaDirecaoNotificationService.php`
- `app/Console/Commands/SimulateEmailCampaignCommand.php`
