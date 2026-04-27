# Push Notification Payload para o App Mobile

Este documento define como o backend deve montar o campo `data` das notificações push enviadas para o app mobile.

## Objetivo

O app usa o payload `data` para decidir:

- qual rota abrir quando o usuário tocar na notificação
- quais parâmetros devem ser enviados para essa rota

O app não usa o payload para decidir autenticação.

Autorização e acesso à rota são responsabilidade do próprio sistema de rotas do app.

## Campos suportados

### Obrigatório para navegação

`path`

Caminho absoluto da rota no app.

Exemplos:

- `/home`
- `/profile`
- `/onboarding-pf/personal-data`
- `/home/bank-data/create`

### Opcionais para parâmetros

Há 2 formas suportadas para mandar query params.

#### Forma 1: campo `query` como querystring

Exemplo:

```json
{
  "path": "/login",
  "query": "document=12345678900"
}
```

Isso vira no app:

```text
/login?document=12345678900
```

#### Forma 2: campos com prefixo `query.`

Exemplo:

```json
{
  "path": "/onboarding-pf/personal-data",
  "query.document": "12345678900",
  "query.flowMode": "re_onboarding"
}
```

Isso vira no app:

```text
/onboarding-pf/personal-data?document=12345678900&flowMode=re_onboarding
```

## Regras

- `path` deve ser uma rota válida do app
- preferir sempre caminhos absolutos começando com `/`
- se não houver `path`, o app não faz navegação automática ao tocar
- `query` e `query.*` podem ser usados juntos, mas o ideal é o backend escolher um padrão único
- se houver conflito entre `query` e `query.algumaChave`, o app monta tudo no mesmo mapa de parâmetros; evite conflito
- não enviar regra de autenticação no payload
- não enviar lógica de negócio em `title` ou `body`; esses campos são apenas visuais

## Estrutura recomendada

### Exemplo mínimo

```json
{
  "notification": {
    "title": "Nova atualização",
    "body": "Toque para abrir"
  },
  "data": {
    "path": "/home"
  }
}
```

### Exemplo com parâmetros

```json
{
  "notification": {
    "title": "Cadastro pendente",
    "body": "Continue seu cadastro"
  },
  "data": {
    "path": "/onboarding-pf/personal-data",
    "query.document": "12345678900",
    "query.flowMode": "re_onboarding"
  }
}
```

### Exemplo com querystring

```json
{
  "notification": {
    "title": "Recuperação de senha",
    "body": "Finalize a alteração da sua senha"
  },
  "data": {
    "path": "/login/forgot-password",
    "query": "document=12345678900"
  }
}
```

## Diretriz para o backend

- o backend deve tratar `notification.title` e `notification.body` como conteúdo visual
- o backend deve tratar `data.path` e `data.query*` como contrato de navegação
- sempre que o push precisar abrir uma tela específica, o `data` deve seguir este padrão
- para payloads mais complexos, prefira `query.chave` em vez de embutir lógica no texto da notificação
