# Prompt curto para o frontend sobre contrato

Use a rota `GET /api/comercial/pipelines/{uuid}/contrato/preview` para abrir o PDF do contrato antes do envio.

Use a rota `POST /api/comercial/pipelines/{uuid}/contrato/enviar` somente quando a pipeline estiver no funil `5`.

O detalhe de `GET /api/comercial/pipelines/{uuid}` devolve:

```json
{
  "contrato": {
    "status": "sent|delivered|completed|declined",
    "assinado_em": "2026-04-16T18:30:00Z|null"
  }
}
```

Regras:

- `contrato = null` significa que ainda nao foi enviado
- `sent` e `delivered` significam contrato em andamento
- `completed` significa contrato concluido e a pipeline sera movida pelo backend para o funil `6`
- o preview nao envia nada para a DocuSign
- o frontend nao deve integrar com DocuSign diretamente
- o frontend nao deve avancar manualmente o funil por causa do contrato
- o frontend deve apenas enviar, exibir status e atualizar o detalhe da pipeline
