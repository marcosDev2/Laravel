# Faturamento: Envio de Faturas por E-mail

## Objetivo

Adicionar um envio transacional de faturas por e-mail dentro do domínio de `Faturamento`, reutilizando o serviço interno de dispatch de e-mails sem depender da lógica de campanhas.

## Endpoint

- `POST /api/faturamento/faturas/{uuid}/enviar-email`

## Payload

```json
{
  "emails": ["financeiro@cliente.com"],
  "assunto": "Fatura 123",
  "mensagem": "Segue a fatura para conferência."
}
```

Todos os campos são opcionais.

## Regras

- se `emails` não for informado, o sistema usa os e-mails ativos da `pessoa` da fatura
- o envio usa a fila `mail-transactional`
- o fluxo ignora unsubscribe promocional
- o fluxo mantém supressão por bounce ou endereço inválido
- a correlação do envio é determinística por `fatura + assunto + destinatários`

## Camadas

- `FaturaController::enviarEmail`
- `SendFaturaEmailRequest`
- `SendFaturaEmailAction`
- `BulkEmailService`
- `SendEmailJob`

## Observações Técnicas

- o corpo do e-mail é montado a partir de dados básicos da fatura
- nesta etapa não há geração nem anexo de PDF
- o serviço genérico de e-mail foi ajustado para aceitar:
  - `type`
  - `queue`
  - `respect_unsubscribe`

## Resposta Esperada

```json
{
  "data": {
    "fatura_uuid": "uuid",
    "fatura_serial": 123,
    "pessoa_uuid": "uuid",
    "pessoa_nome": "CLIENTE",
    "assunto": "Fatura #123 - PRODUTO",
    "fila": "mail-transactional",
    "destinatarios": [
      {
        "email": "financeiro@cliente.com",
        "nome": "CLIENTE"
      }
    ],
    "envio": {
      "campaign_id": 1,
      "campaign_uuid": "uuid",
      "correlation_id": "uuid",
      "queued": 1,
      "suppressed": 0,
      "total_recipients": 1
    }
  }
}
```
