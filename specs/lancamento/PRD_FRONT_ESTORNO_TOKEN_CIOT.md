# PRD - Frontend Estorno com Token CIOT

## Objetivo
Permitir que o frontend solicite e confirme o estorno de uma operacao de `CIOT` usando token de validacao enviado ao beneficiado.

O fluxo possui 2 etapas:
1. posto solicita o token de estorno
2. beneficiado informa o token para confirmar o estorno

## Escopo atual
- Produto suportado agora: `CIOT`
- Produto preparado para futuro: `DFD`
- Push notification nao faz parte do contrato do front neste momento
- O backend ja faz auditoria e renomeacao de anexos internamente

## Autenticacao
- Todas as rotas exigem `auth:sanctum`
- O usuario precisa estar com contexto ativo de `posto`

## Endpoint 1 - Solicitar token

### Rota
`POST /api/lancamento/estorno/token`

### Body
```json
{
  "produto": "CIOT",
  "operacao_uuid": "3d43d220-4c47-4f62-9e43-6ee7c6ef2e5a"
}
```

### Regras para o front
- `produto` deve ser enviado como `CIOT`
- `operacao_uuid` deve ser o UUID da operacao consumida/utilizada
- Ao solicitar token com sucesso, o front nao recebe o token; ele sera enviado ao beneficiado por WhatsApp

### Resposta de sucesso
HTTP `200`

```json
{
  "message": "Token gerado!"
}
```

### Erros esperados

#### 401
```json
{
  "message": "Unauthenticated."
}
```

#### 403
Quando nao houver contexto de posto ativo.

```json
{
  "message": "Selecione um contexto de posto antes de continuar."
}
```

#### 422 - produto invalido
```json
{
  "message": "Produto indisponivel para estorno"
}
```

#### 422 - operacao nao encontrada
```json
{
  "message": "Operação não encontrada para o estorno!"
}
```

#### 422 - cooldown de reemissao
```json
{
  "message": "É necessário um intervalo de 5 minutos para gerar um novo token!"
}
```

#### 503 - falha no envio do WhatsApp
```json
{
  "message": "Nao foi possivel enviar o token de estorno por WhatsApp."
}
```

## Endpoint 2 - Confirmar estorno

### Rota
`PATCH /api/lancamento/estorno/confirmar`

### Body
```json
{
  "produto": "CIOT",
  "operacao_uuid": "3d43d220-4c47-4f62-9e43-6ee7c6ef2e5a",
  "token": "AB12CD",
  "motivo": "Solicitado pelo beneficiado"
}
```

### Regras para o front
- `produto` deve ser enviado como `CIOT`
- `token` deve ter exatamente `6` caracteres
- O token expira em `5 minutos`
- `motivo` e obrigatorio

### Resposta de sucesso
HTTP `200`

```json
{
  "message": "Estorno realizado com sucesso"
}
```

### Observacao importante de comportamento
- Depois da confirmacao com sucesso, o backend efetiva o estorno primeiro.
- Efeitos secundarios como notificacao de sucesso e marcacao fisica dos anexos acontecem depois.
- Se algum desses efeitos secundarios falhar, a API continua retornando sucesso para o front, porque o estorno principal ja foi concluido.
- O front deve tratar a resposta `200` como operacao concluida e atualizar a UI normalmente.

### Erros esperados

#### 401
```json
{
  "message": "Unauthenticated."
}
```

#### 403
```json
{
  "message": "Selecione um contexto de posto antes de continuar."
}
```

#### 422 - token nao encontrado ou expirado
```json
{
  "message": "Nenhum token encontrado"
}
```

#### 422 - documento faturado
```json
{
  "message": "Documento já faturado!"
}
```

#### 422 - status do lancamento invalido
```json
{
  "message": "Lancamento nao esta aprovado para estorno"
}
```

#### 422 - status do posto invalido
```json
{
  "message": "Status lancamento posto errado"
}
```

#### 422 - validacao de campos
Exemplo:

```json
{
  "message": "The given data was invalid.",
  "errors": {
    "token": [
      "The token field must be 6 characters."
    ]
  }
}
```

## Fluxo esperado de UX

### Etapa 1 - solicitar token
1. usuario clica em `Solicitar estorno`
2. front chama `POST /api/lancamento/estorno/token`
3. backend envia token ao beneficiado via WhatsApp
4. front exibe mensagem de sucesso e abre etapa de confirmacao

### Etapa 2 - confirmar token
1. usuario informa token recebido e motivo
2. front chama `PATCH /api/lancamento/estorno/confirmar`
3. backend efetiva o estorno
4. front exibe mensagem de sucesso
5. front deve atualizar a listagem/detalhe da tela para refletir que a operacao foi estornada
6. front nao deve tentar repetir automaticamente a confirmacao apos receber `200`, mesmo que o usuario relate atraso em notificacoes externas

## Regras de interface recomendadas
- Botao `Solicitar token` deve ficar desabilitado enquanto a request estiver em andamento
- Depois de solicitar token com sucesso, exibir campo de token e campo de motivo
- Se retornar erro de cooldown, mostrar mensagem clara ao usuario e nao reabrir nova solicitacao imediatamente
- O front pode exibir texto auxiliar como:
  - `O token foi enviado ao beneficiado por WhatsApp.`
  - `O token expira em 5 minutos.`

## Estado minimo sugerido no front
```ts
type EstornoTokenState = {
  solicitando: boolean
  confirmando: boolean
  tokenSolicitado: boolean
  token: string
  motivo: string
  errorMessage: string | null
  successMessage: string | null
}
```

## Contratos TypeScript sugeridos

### Request de solicitacao
```ts
type SolicitarEstornoTokenRequest = {
  produto: "CIOT"
  operacao_uuid: string
}
```

### Response de solicitacao
```ts
type SolicitarEstornoTokenResponse = {
  message: string
}
```

### Request de confirmacao
```ts
type ConfirmarEstornoTokenRequest = {
  produto: "CIOT"
  operacao_uuid: string
  token: string
  motivo: string
}
```

### Response de confirmacao
```ts
type ConfirmarEstornoTokenResponse = {
  message: string
}
```

## Exemplo de integracao

### Solicitar token
```json
POST /api/lancamento/estorno/token
{
  "produto": "CIOT",
  "operacao_uuid": "3d43d220-4c47-4f62-9e43-6ee7c6ef2e5a"
}
```

### Confirmar token
```json
PATCH /api/lancamento/estorno/confirmar
{
  "produto": "CIOT",
  "operacao_uuid": "3d43d220-4c47-4f62-9e43-6ee7c6ef2e5a",
  "token": "AB12CD",
  "motivo": "Solicitado pelo beneficiado"
}
```

## Checklist para o front
- Implementar chamada autenticada de `POST /api/lancamento/estorno/token`
- Implementar chamada autenticada de `PATCH /api/lancamento/estorno/confirmar`
- Garantir envio de `operacao_uuid`
- Garantir envio de `motivo` na confirmacao
- Tratar `401`, `403`, `422` e `503`
- Atualizar tela apos estorno concluido
