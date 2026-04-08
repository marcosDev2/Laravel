# faturamento-email-flow

## Objetivo

Documentar o fluxo de envio de e-mails de fatura para que agentes e desenvolvedores alterem esse comportamento com contexto suficiente e sem inferencias incorretas.

## Quando usar

- Antes de alterar `POST /api/faturamento/faturas/{uuid}/enviar-email`.
- Antes de mudar validacoes de payload, destinatarios, assunto ou conteudo da mensagem.
- Antes de trocar fila, remetente ou estrategia de disparo do `BulkEmailService`.

## Rota

`POST /api/faturamento/faturas/{uuid}/enviar-email`

Arquivo de rota:

- `routes/api/api_faturamento.php`

Controller:

- `App\Http\Controllers\Faturamento\FaturaController::enviarEmail`

Action principal:

- `App\Actions\Faturamento\Fatura\SendFaturaEmailAction`

Request:

- `App\Http\Requests\Faturamento\Fatura\SendFaturaEmailRequest`

## Payload aceito

```json
{
  "emails": ["financeiro@cliente.com"],
  "assunto": "Fatura abril/2026",
  "mensagem": "Segue a fatura para conferência."
}
```

## Validacoes atuais

- `emails` e opcional e deve ser array.
- `emails.*` deve ser e-mail valido.
- `assunto` e opcional e aceita ate 255 caracteres.
- `mensagem` e opcional e aceita ate 5000 caracteres.

## Regras de negocio atuais

- A action carrega a fatura com `pessoa.juridica`, `pessoa.emails`, `produtoServico` e `tipoFaturamento`.
- Se `emails` for informado no payload, o envio usa apenas os destinatarios informados manualmente.
- Se `emails` nao for informado, o envio usa os e-mails ativos da pessoa da fatura.
- Os e-mails cadastrados sao ordenados priorizando `principal = true`.
- Se nenhum destinatario elegivel for encontrado, a action retorna erro de validacao no campo `emails`.
- Se `assunto` nao for informado, o backend gera `Fatura #{serial} - {produto/servico}`.
- O conteudo do e-mail e montado no backend em `html` e `text`.
- O envio usa a fila configurada em `queue.email_queues.transactional`, com fallback `mail-transactional`.
- O remetente usa `mail.from.name` e `mail.from.address`.
- O envio define `respect_unsubscribe = false`.

## Conteudo padrao enviado

O corpo padrao inclui:

- saudacao com nome fantasia ou nome da pessoa
- identificacao da fatura por `serial` ou `uuid`
- produto/servico
- periodo da fatura
- vencimento
- valor final
- mensagem complementar quando `mensagem` for enviada no payload

## Resposta esperada

```json
{
  "data": {
    "fatura_uuid": "uuid-da-fatura",
    "fatura_serial": 123,
    "pessoa_uuid": "uuid-da-pessoa",
    "pessoa_nome": "CLIENTE XPTO",
    "assunto": "Fatura #123 - PRODUTO",
    "fila": "mail-transactional",
    "destinatarios": [
      {
        "email": "financeiro@cliente.com",
        "nome": "CLIENTE XPTO"
      }
    ],
    "envio": {
      "queued": 1
    }
  }
}
```

## Limitacoes atuais

- O fluxo atual nao anexa PDF da fatura.
- O fluxo atual nao filtra por tipo de e-mail; usa os ativos da pessoa quando nao ha lista manual.
- O texto e o HTML sao gerados diretamente na action, sem template separado.

## Arquivos de referencia

- `app/Actions/Faturamento/Fatura/SendFaturaEmailAction.php`
- `app/Http/Requests/Faturamento/Fatura/SendFaturaEmailRequest.php`
- `app/Http/Controllers/Faturamento/FaturaController.php`
- `routes/api/api_faturamento.php`
- `tests/Feature/Faturamento/FaturaGenerationTest.php`

## Teste de referencia

O comportamento base do endpoint esta coberto em:

- `tests/Feature/Faturamento/FaturaGenerationTest::test_send_email_endpoint_dispatches_transactional_jobs_for_fatura_recipients`

## Cuidados antes de alterar

- Confirmar se a mudanca afeta fila, destinatarios ou remetente.
- Confirmar se o frontend ou integracoes dependem do formato atual da resposta.
- Validar se a mudanca exige novo teste feature cobrindo payload, fallback de destinatarios e fila.
