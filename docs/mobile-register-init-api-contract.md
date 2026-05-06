# Contrato de API: MobileRegisterInit

Documento operacional do baseline implementado em Laravel para onboarding PF/PJ, documentos dinamicos, analise APROMS e integracoes de notificacao.

## Envelope de resposta

Rotas nao paginadas retornam:

```json
{
  "data": {}
}
```

Rotas paginadas retornam:

```json
{
  "data": [],
  "meta": {
    "current_page": 1,
    "from": 1,
    "last_page": 1,
    "per_page": 15,
    "to": 1,
    "total": 1
  },
  "links": {
    "first": "http://...",
    "last": "http://...",
    "prev": null,
    "next": null
  }
}
```

## Rotas publicas

### `POST /api/mobile-register-init/pessoa-fisica/token`

Body JSON:

```json
{
  "cpf": "11144477735",
  "celular": "65999991111",
  "email": "pf@example.com"
}
```

Resposta:

- `success`
- `tipo_pessoa`
- `documento`
- `enviado.whatsapp`
- `enviado.email`
- `token` apenas quando `MOBILE_REGISTER_RETURN_TOKEN_IN_RESPONSE=true`

### `POST /api/mobile-register-init/pessoa-juridica/token`

Mesmo contrato da rota PF, com `tipo_pessoa = PJ`.

### `POST /api/mobile-register-init/validar-token`

Body JSON:

```json
{
  "cpf": "11144477735",
  "token": "123456"
}
```

### `POST /api/mobile-register-init/verificar-cadastro`

Body JSON:

```json
{
  "documento": "12345678901"
}
```

Resposta:

```json
{
  "data": {
    "documento": "12345678901",
    "tem_cadastro": false,
    "tipo_pessoa": null,
    "status": null,
    "profile_uuid": null,
    "user_uuid": null
  }
}
```

Resposta:

```json
{
  "data": {
    "valid": true
  }
}
```

### `POST /api/mobile-register-init/pessoa-fisica/cadastro`

Content-Type:

- `multipart/form-data`

Campos:

- `json`: string JSON com `cpf`, `nome_completo`, `email`, `celular`, `senha`, `aceitou_termos`
- `fcm_token`: opcional dentro do JSON
- `push_token`: alias legado aceito e normalizado para `fcm_token`
- arquivos dinamicos com a chave configurada em `auth.mobile_document_requirements`

Exemplo:

```json
{
  "cpf": "11144477735",
  "nome_completo": "Usuario PF",
  "email": "usuario.pf@example.com",
  "celular": "65999991111",
  "senha": "Senha@123",
  "aceitou_termos": true,
  "fcm_token": "fcm-device-token"
}
```

Resposta:

- `user_uuid`
- `profile_uuid`
- `status`

### `POST /api/mobile-register-init/pessoa-juridica/cadastro`

Content-Type:

- `multipart/form-data`

Campos:

- `json`: string JSON com `cpf`, `nome_completo`, `email`, `celular`, `senha`, `aceitou_termos`
- `cpf`: documento do cadastro PJ no mesmo campo do contrato legado
- `fcm_token`: opcional dentro do JSON
- arquivos dinamicos com a chave configurada em `auth.mobile_document_requirements`

Exemplo:

```json
{
  "cpf": "04369329000185",
  "nome_completo": "Empresa App",
  "email": "empresa@app.com",
  "celular": "65999994444",
  "senha": "Senha@123",
  "aceitou_termos": true,
  "fcm_token": "fcm-device-token"
}
```

Regras do baseline:

- no fluxo PJ, o `cpf` do payload pode ser CNPJ
- `auth.usuario.cpf` agora aceita CPF ou CNPJ
- a pessoa juridica do CRM e identificada pelo mesmo documento informado no campo `cpf`
- se a PJ ja existir no CRM e ainda nao tiver cadastro mobile, a rota reaproveita a mesma `pessoa`

### `GET /api/mobile-register-init/documentos-requeridos`

Query opcional:

- `tipo_pessoa=PF|PJ`

Resposta por item:

- `uuid`
- `chave`
- `nome`
- `descricao`
- `tipo_pessoa`
- `obrigatorio`
- `ativo`
- `ordem`

## Rotas autenticadas

Todas as rotas abaixo exigem `auth:sanctum`.

### `GET /api/mobile-register-init/bancos`

Disponivel para o app autenticado sem exigencia de permissao de rota.

Uso:

- alimentar seletor/autocomplete de banco no fluxo mobile

Query suportada:

- `q`
- `per_page`

Resposta paginada por item:

- `uuid`
- `codigo`
- `nome`
- `ativo`

### `GET /api/mobile-register-init/me/dados-bancarios`

Disponivel para cadastro mobile PF e PJ do app.

Resposta por item:

- `uuid`
- `banco_uuid`
- `banco`
- `agencia`
- `conta`
- `tipo_conta`
- `ativo`
- `created_at`
- `updated_at`

### `PATCH /api/mobile-register-init/me/dados-bancarios`

Body JSON:

```json
{
  "dados_bancarios": [
    {
      "uuid": "opcional-em-update",
      "banco_uuid": "uuid-do-banco",
      "agencia": "1234",
      "conta": "56789-0",
      "tipo_conta": "corrente",
      "ativo": true
    }
  ],
  "dados_bancarios_deleted_uuids": [
    "uuid-opcional"
  ]
}
```

Regras do baseline:

- disponivel para cadastro mobile PF e PJ
- opera sempre sobre a `pessoa` vinculada ao usuario autenticado
- nao aceita editar ou remover contas bancarias de outra pessoa

### `GET /api/mobile-register-init/me/pix`

Disponivel para cadastro mobile PF e PJ do app.

Resposta por item:

- `uuid`
- `tipo_chave`
- `chave`
- `ativo`
- `observacao`
- `created_at`
- `updated_at`

### `PATCH /api/mobile-register-init/me/pix`

Body JSON:

```json
{
  "pix": [
    {
      "uuid": "opcional-em-update",
      "tipo_chave": "cpf|cnpj|email|telefone|aleatoria",
      "chave": "valor-da-chave",
      "ativo": true,
      "observacao": "texto opcional"
    }
  ],
  "pix_deleted_uuids": [
    "uuid-opcional"
  ]
}
```

Regras do baseline:

- disponivel para cadastro mobile PF e PJ
- opera sempre sobre a `pessoa` vinculada ao usuario autenticado
- normaliza CPF, CNPJ, e-mail e telefone antes de salvar
- nao aceita editar ou remover chaves PIX de outra pessoa

### `GET /api/mobile-register-init/tipos-pagamento-consumo`

Consulta publica de apoio para o app descobrir os tipos aceitos no consumo de documentos liberados.

Resposta por item:

- `value`
- `label`

Exemplo:

```json
{
  "data": [
    {
      "value": "pix",
      "label": "PIX"
    },
    {
      "value": "deposito_conta",
      "label": "Depósito em conta"
    }
  ]
}
```

### `GET /api/mobile-register-init/me/max-consumo-dia`

Disponivel para motorista ou frotista autenticado no app.

Objetivo:

- devolver o limite diario maximo de consumo da pessoa autenticada
- devolver quantas solicitacoes essa pessoa ja realizou no dia

Resposta:

- `max_consumos_dia`
- `qtd_solicitacoes_realizadas_hoje`

Exemplo:

```json
{
  "data": {
    "max_consumos_dia": 2,
    "qtd_solicitacoes_realizadas_hoje": 1
  }
}
```

Regras atuais:

- a rota usa sempre a `pessoa` vinculada ao usuario autenticado
- o tipo de parceiro e inferido pelo profile mobile
- o valor vem do limite diario global da pessoa
- `qtd_solicitacoes_realizadas_hoje` considera todos os consumos do proprio parceiro na data atual, independente do produto
- se nao houver override da pessoa, o backend usa o default ativo do tipo de parceiro
- o retorno nao depende de produto nem de `lancamento_item_uuid`

### `GET /api/mobile-register-init/me/documentos-liberados/{lancamento_item_uuid}/parametros-consumo`

Disponivel para motorista ou frotista autenticado no app.

Objetivo:

- devolver os parametros efetivos do parceiro autenticado para o produto daquele documento liberado
- permitir que o app saiba a taxa, o limite diario e quantas solicitacoes ja foram feitas hoje
- devolver o valor maximo hoje aceito para uma solicitacao daquele documento

Resposta:

- `taxa`
- `qtd_maxima_solicitacoes_dia`
- `qtd_solicitacoes_realizadas_hoje`
- `valor_maximo_por_solicitacao`

Exemplo:

```json
{
  "data": {
    "taxa": "0.80",
    "qtd_maxima_solicitacoes_dia": 2,
    "qtd_solicitacoes_realizadas_hoje": 1,
    "valor_maximo_por_solicitacao": "35000.00"
  }
}
```

Regras atuais:

- a rota usa sempre a `pessoa` vinculada ao usuario autenticado
- o documento precisa estar disponivel para consumo para aquele parceiro
- a `taxa` e o `max_consumos_total` sao resolvidos pela configuracao ativa de `pessoa + produto`, com fallback no default
- `qtd_maxima_solicitacoes_dia` vem do limite diario global da pessoa
- `qtd_solicitacoes_realizadas_hoje` considera todos os consumos do proprio parceiro na data atual, independente do produto
- `valor_maximo_por_solicitacao` respeita a regra atual do dominio:
  - `SD`: limite de `25000.00`
  - demais tipos: limite de `35000.00`
  - o retorno final nao ultrapassa o valor do proprio documento liberado

### `POST /api/mobile-register-init/me/documentos-liberados/{lancamento_item_uuid}/consumir`

Disponivel para motorista ou frotista autenticado no app.

Body JSON:

```json
{
  "tipo_pagamento": "pix",
  "pix_uuid": "uuid-da-chave-pix-do-parceiro-logado",
  "peso_chegada": 123.45
}
```

Ou, para adiantamento parcial em PIX:

```json
{
  "tipo_pagamento": "pix",
  "pix_uuid": "uuid-da-chave-pix-do-parceiro-logado",
  "valor_consumo": 300.25
}
```

Ou, para deposito em conta:

```json
{
  "tipo_pagamento": "deposito_conta",
  "dado_bancario_uuid": "uuid-da-conta-bancaria-do-parceiro-logado"
}
```

Regras do baseline:

- `tipo_pagamento` e obrigatorio
- `pix_uuid` e obrigatorio e deve pertencer a `pessoa` vinculada ao usuario autenticado
- `dado_bancario_uuid` e obrigatorio quando `tipo_pagamento = deposito_conta` e deve pertencer a `pessoa` vinculada ao usuario autenticado
- a chave PIX informada precisa estar ativa
- a conta bancaria informada precisa estar ativa
- quando `tipo_pagamento = pix`, nao enviar `dado_bancario_uuid`
- quando `tipo_pagamento = deposito_conta`, nao enviar `pix_uuid`
- quando o documento for `AD`, `valor_consumo` e obrigatorio
- no `AD`, `valor_consumo` pode ser parcial, mas nao pode ser maior que o valor disponivel do documento
- para tipos diferentes de `AD`, `valor_consumo` nao deve ser enviado
- quando o documento for `SD`, `peso_chegada` continua obrigatorio apenas se esse valor ainda nao tiver sido informado na liberacao da transportadora
- se o `SD` ja tiver `peso_chegada` salvo na liberacao, o app pode omitir esse campo no consumo
- para tipos diferentes de `SD`, `peso_chegada` nao deve ser enviado
- o endpoint nao exige anexo
- o pagamento escolhido fica registrado em historico proprio vinculado a `operacao`
- quando o consumo do `AD` for parcial, o backend grava o valor consumido na operacao e preserva `saldo_residual` no item

### `GET /api/mobile-register-init/cadastro-reprovado/me`

Disponivel apenas para usuario com status `R`.

Resposta:

- `usuario`
- `tipo_pessoa`
- `status`
- `motivo_reprovacao`
- `observacao_analise`
- `campos_cadastro`
- `documentos_requeridos`
- `documentos_enviados`

### `POST /api/mobile-register-init/cadastro-reprovado/documentos`

Content-Type:

- `multipart/form-data`

Campos:

- `json`: string JSON com campos textuais opcionais
- `nome_completo`, `email`, `celular`: opcionais no JSON
- `fcm_token`: opcional no JSON para atualizar token do dispositivo
- `push_token`: alias legado aceito e normalizado para `fcm_token`
- arquivos dinamicos obrigatorios aplicaveis ao tipo de pessoa

Regras do baseline:

- so aceita status `R`
- atualiza campos textuais quando enviados
- substitui documentos reenviados com a mesma chave
- volta status para `P`

### `GET /api/mobile-register-init/usuarios`

Filtros:

- `status`
- `tipo_pessoa`
- `nome`
- `documento`
- `per_page`

Resposta por item:

- `uuid`
- `tipo_pessoa`
- `status`
- `motivo_reprovacao`
- `observacao_analise`
- `usuario`

### `GET /api/mobile-register-init/usuarios/{id}`

Resposta:

- dados basicos do perfil
- `documentos`
- `historico`

### `PATCH /api/mobile-register-init/usuarios/{id}/analise`

Body JSON:

```json
{
  "status": "A|R|I",
  "observacao": "texto opcional/obrigatorio conforme status",
  "motivo_reprovacao": "obrigatorio quando status=R"
}
```

Regras:

- `P -> A`
- `P -> R`
- `A -> I`
- `observacao` obrigatoria para `R` e `I`
- `motivo_reprovacao` obrigatorio para `R`

Resposta:

- payload completo do perfil
- `notificacoes.whatsapp`
- `notificacoes.email`
- `notificacoes.push`
- `notificacoes.inbox`
- `notificacoes.push_status`
- `notificacoes.notification_uuid`

### `POST /api/mobile-register-init/diagnostico/whatsapp`

Autenticada via `auth:sanctum`.

Body JSON:

```json
{
  "template": "sendRegisterTokenMotorista",
  "celular": "65999991111",
  "token": "123456"
}
```

Templates aceitos:

- `sendRegisterTokenMotorista`
- `sendMessageApproveUserMotorista`
- `sendMessageReproveUserMotorista`

Resposta de sucesso:

```json
{
  "data": {
    "success": true,
    "template": "sendRegisterTokenMotorista",
    "to": "5565999991111",
    "provider_status": 200,
    "provider_body": {
      "ok": true
    }
  }
}
```

Resposta com erro do provedor:

```json
{
  "data": {
    "success": false,
    "template": "sendMessageApproveUserMotorista",
    "to": "5565999991111",
    "provider_status": 401,
    "provider_body": {
      "message": "unauthorized"
    },
    "error": "HTTP request returned status code 401..."
  }
}
```

## Rotas legadas de notificacao Firebase

Todas exigem `auth:sanctum`.

### `PATCH /api/notificacaoFirebase/onChange`

Body JSON:

```json
{
  "fcm_token": "device-token"
}
```

Efeito:

- atualiza `auth.usuario.fcm_token`

### `GET /api/notificacaoFirebase/mensagem`

Resposta paginada das notificacoes locais do usuario.

### `GET /api/notificacaoFirebase/mensagem/{id}`

Resposta da notificacao especifica e marcacao de leitura no baseline atual.

### `PATCH /api/notificacaoFirebase/updateTotalLeitura`

Marca todas as notificacoes do usuario como lidas.

### `POST /api/mobile-register-init/usuarios/{id}/documentos`

Content-Type:

- `multipart/form-data`

Uso:

- upload administrativo de novos documentos para o usuario

### `GET /api/mobile-register-init/documentos-requeridos-admin`

Filtros:

- `tipo_pessoa`
- `ativo`
- `per_page`

### `POST /api/mobile-register-init/documentos-requeridos`

Body JSON:

- `chave`
- `nome`
- `descricao`
- `tipo_pessoa`
- `obrigatorio`
- `ativo`
- `ordem`

### `PATCH /api/mobile-register-init/documentos-requeridos/{id}`

Body JSON parcial com os mesmos campos da criacao.

## Multipart com campo `json`

O baseline preserva compatibilidade com o legado:

- os dados textuais nao vao em body JSON puro
- o frontend deve enviar `multipart/form-data`
- o campo `json` precisa conter uma string JSON valida
- os arquivos devem usar a chave logica do documento dinamico

Exemplo de chaves de arquivo:

- `selfie`
- `cnh`
- `contrato_social`
- `cartao_cnpj`

## Documentos dinamicos

Configuracao persistida em `auth.mobile_document_requirements`.

Campos relevantes:

- `chave`: identificador tecnico usado no upload
- `nome`: rotulo exibivel
- `tipo_pessoa`: `PF`, `PJ` ou `AMBOS`
- `obrigatorio`
- `ativo`
- `ordem`

Aplicacao no baseline:

- o cadastro consulta apenas requisitos ativos
- o tipo de pessoa filtra `PF`, `PJ` e `AMBOS`
- apenas requisitos obrigatorios bloqueiam cadastro/reenvio
- alteracoes futuras na configuracao ainda dependem de decisao funcional sobre efeito retroativo

## Regras de acesso por status

Status atual exposto em `cadastro_app` no fluxo de autenticacao.

Baseline implementado:

- `A`: acesso liberado sem bloqueio adicional do middleware
- `P`: allowlist configuravel em `config/mobile_register.php`
- `R`: acesso ao auth basico e fluxo de correcao/reenvio
- `I`: apenas auth basico

Rotas configuradas por status:

- `P`: `auth/me`, `auth/logout`, `mobile-register-init/*`, `notificacaoFirebase/*`
- `R`: `auth/me`, `auth/logout`, `mobile-register-init/cadastro-reprovado/*`, `mobile-register-init/documentos-requeridos*`, `notificacaoFirebase/*`
- `I`: `auth/me`, `auth/logout`, `notificacaoFirebase/*`

## Integracoes externas e politica de falha

### WhatsApp

- provider: `App\Services\WhatsApp\MetaWebhookService`
- envio: token, aprovacao e reprovacao
- comportamento: `best effort`
- producao: `URL_WHATS` deve apontar direto para o webhook real
- desenvolvimento local: pode ser usado um proxy local, como `scripts/whats-proxy.mjs`, com `URL_WHATS=http://host.docker.internal:3334/`
- o proxy local nao deve ser tratado como arquitetura de producao

### E-mail

- envio sincrono com `Mail::raw`
- envio: token, aprovacao e reprovacao
- comportamento: `best effort`

### Push Firebase

- provider: `App\Services\Push\FirebasePushService`
- autenticacao: service account com OAuth 2.0 e FCM HTTP v1
- origem do token: `auth.usuario.fcm_token`
- envio: aprovacao e reprovacao
- comportamento: `best effort`
- o padrão de `data` para navegação no app mobile está documentado em [push-notification-payload-mobile.md](/home/ubuntu/laravel-work/api-laravel/docs/push-notification-payload-mobile.md)

### Inbox local

- provider: `App\Services\Push\FirebaseNotificationService`
- persistencia: `auth.firebase_notifications`
- payload salvo: `titulo`, `mensagem`, `data`, `status_leitura`
- uso: listagem e leitura de notificacoes no app

Politica atual:

- falha de notificacao nao desfaz cadastro, reenvio ou analise
- o erro e registrado em log
- nao ha fila dedicada nem retry automatico no baseline atual
