# Guia Frontend: Mobile Register Init

Guia prático para integração do frontend com o fluxo de onboarding mobile.

Base URL esperada:

- `{{url_api}}`

Exemplo:

- `{{url_api}}/mobile-register-init/pessoa-fisica/token`

## Regras gerais

- rotas não paginadas retornam no formato `{ "data": ... }`
- rotas paginadas retornam `data`, `meta` e `links`
- rotas autenticadas usam `Authorization: Bearer {token}`
- cadastro e reenvio usam `multipart/form-data`
- no `multipart/form-data`, os dados textuais vão no campo `json` como string JSON
- `fcm_token` é opcional e pode ser enviado no `json`
- o backend também aceita `push_token` como alias legado de `fcm_token`

## 1. Enviar token PF

`POST {{url_api}}/mobile-register-init/pessoa-fisica/token`

Body JSON:

```json
{
  "cpf": "11144477735",
  "celular": "65999991111",
  "email": "pf@example.com"
}
```

Resposta de exemplo:

```json
{
  "data": {
    "success": true,
    "tipo_pessoa": "PF",
    "documento": "11144477735",
    "enviado": {
      "whatsapp": true,
      "email": true
    },
    "token": "123456"
  }
}
```

Observação:

- `token` só volta quando o ambiente estiver com `MOBILE_REGISTER_RETURN_TOKEN_IN_RESPONSE=true`

## 2. Enviar token PJ

`POST {{url_api}}/mobile-register-init/pessoa-juridica/token`

Body JSON:

```json
{
  "cpf": "52998224725",
  "celular": "65988881111",
  "email": "pj@example.com"
}
```

Resposta de exemplo:

```json
{
  "data": {
    "success": true,
    "tipo_pessoa": "PJ",
    "documento": "52998224725",
    "enviado": {
      "whatsapp": true,
      "email": true
    },
    "token": "123456"
  }
}
```

## 3. Validar token

`POST {{url_api}}/mobile-register-init/validar-token`

Body JSON:

```json
{
  "cpf": "11144477735",
  "token": "123456"
}
```

Resposta de exemplo:

```json
{
  "data": {
    "valid": true
  }
}
```

## 4. Verificar se já existe cadastro

`POST {{url_api}}/mobile-register-init/verificar-cadastro`

Body JSON:

```json
{
  "documento": "12345678901"
}
```

Resposta de exemplo sem cadastro:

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

Resposta de exemplo com cadastro:

```json
{
  "data": {
    "documento": "12345678000199",
    "tem_cadastro": true,
    "tipo_pessoa": "PJ",
    "status": "P",
    "profile_uuid": "f85c85f5-3b98-4a04-b644-891ea3f44a27",
    "user_uuid": "8da4ced7-b38f-475c-b20c-d1a84a81e02d"
  }
}
```

Observação:

- a busca aceita CPF ou CNPJ
- o backend normaliza pontuação antes de consultar

## 5. Listar documentos requeridos

`GET {{url_api}}/mobile-register-init/documentos-requeridos?tipo_pessoa=PF`

ou

`GET {{url_api}}/mobile-register-init/documentos-requeridos?tipo_pessoa=PJ`

Resposta de exemplo:

```json
{
  "data": [
    {
      "uuid": "5f28f25c-1b0c-4f5d-9cf4-34ea96105398",
      "chave": "selfie",
      "nome": "Selfie",
      "descricao": "Foto frontal",
      "tipo_pessoa": "PF",
      "obrigatorio": true,
      "ativo": true,
      "ordem": 1
    }
  ]
}
```

## 6. Cadastro PF

`POST {{url_api}}/mobile-register-init/pessoa-fisica/cadastro`

Content-Type:

- `multipart/form-data`

Campo `json`:

```json
{
  "cpf": "11144477735",
  "nome_completo": "Usuario PF",
  "email": "usuario.pf@example.com",
  "celular": "65999991111",
  "senha": "Senha@123",
  "aceitou_termos": true,
  "fcm_token": "device-token-pf"
}
```

Arquivos:

- usar a `chave` retornada em `documentos-requeridos`
- exemplo: `selfie`

Resposta de exemplo:

```json
{
  "data": {
    "user_uuid": "25c3b2df-f2d3-4b8c-bf68-a31fb2b83864",
    "profile_uuid": "5ce0fc34-a905-4bc9-9947-c3f8fcb861f7",
    "status": "P"
  }
}
```

## 7. Cadastro PJ

`POST {{url_api}}/mobile-register-init/pessoa-juridica/cadastro`

Content-Type:

- `multipart/form-data`

Campo `json`:

```json
{
  "cpf": "04369329000185",
  "nome_completo": "Empresa App",
  "email": "empresa@app.com",
  "celular": "65999994444",
  "senha": "Senha@123",
  "aceitou_termos": true,
  "fcm_token": "device-token-pj"
}
```

Observacoes:

- no cadastro PJ, o mesmo campo `cpf` recebe o CNPJ
- se a empresa ja existir no CRM, o backend reaproveita essa `pessoa` em vez de criar duplicata

Arquivos:

- usar a `chave` retornada em `documentos-requeridos`
- exemplo: `contrato_social`

Resposta de exemplo:

```json
{
  "data": {
    "user_uuid": "8da4ced7-b38f-475c-b20c-d1a84a81e02d",
    "profile_uuid": "f85c85f5-3b98-4a04-b644-891ea3f44a27",
    "status": "P"
  }
}
```

## 8. Consultar cadastro reprovado

`GET {{url_api}}/mobile-register-init/cadastro-reprovado/me`

Autenticação:

- `Bearer token`

Resposta de exemplo:

```json
{
  "data": {
    "usuario": {
      "uuid": "c23576fd-72f2-4c85-a965-72c9b6a2d203",
      "nome_completo": "Usuario Reprovado",
      "email": "reprovado@example.com",
      "cpf": "11144477735",
      "celular": "65999991111"
    },
    "tipo_pessoa": "PF",
    "status": "R",
    "motivo_reprovacao": "DOCUMENTACAO",
    "observacao_analise": "REENVIAR SELFIE",
    "campos_cadastro": {
      "nome_completo": "Usuario Reprovado",
      "email": "reprovado@example.com",
      "celular": "65999991111",
      "cpf": "11144477735"
    },
    "documentos_requeridos": [
      {
        "uuid": "5f28f25c-1b0c-4f5d-9cf4-34ea96105398",
        "chave": "selfie",
        "nome": "Selfie",
        "descricao": "Foto frontal",
        "obrigatorio": true
      }
    ],
    "documentos_enviados": [
      {
        "uuid": "153534d2-1ee9-4251-95c8-5c0f122db9ff",
        "chave": "selfie",
        "nome": "Selfie",
        "original_name": "selfie-antiga.jpg",
        "created_at": "2026-04-14T12:00:00Z"
      }
    ]
  }
}
```

## 9. Reenviar documentos após reprovação

`POST {{url_api}}/mobile-register-init/cadastro-reprovado/documentos`

Autenticação:

- `Bearer token`

Content-Type:

- `multipart/form-data`

Campo `json`:

```json
{
  "nome_completo": "Usuario Ajustado",
  "email": "ajustado@example.com",
  "celular": "65998887777",
  "fcm_token": "device-token-reenvio"
}
```

Arquivos:

- reenviar os documentos exigidos para o tipo da pessoa
- exemplo: `selfie`

Resposta de exemplo:

```json
{
  "data": {
    "usuario": {
      "uuid": "c23576fd-72f2-4c85-a965-72c9b6a2d203",
      "nome_completo": "Usuario Ajustado",
      "email": "ajustado@example.com",
      "cpf": "11144477735"
    },
    "status": "P",
    "tipo_pessoa": "PF",
    "mensagem": "Documentos reenviados com sucesso. O cadastro voltou para pendente de avaliacao."
  }
}
```

## 10. Diagnóstico do WhatsApp

`POST {{url_api}}/mobile-register-init/diagnostico/whatsapp`

Autenticação:

- `Bearer token`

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

Resposta de exemplo:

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

Essa rota é útil para validar:

- URL do webhook
- JWT do webhook
- resposta real do provedor
- formatação do número com prefixo `55`

## 11. Listar usuários para análise APROMS

`GET {{url_api}}/mobile-register-init/usuarios?status=P&tipo_pessoa=PF&nome=joao&documento=11144477735&per_page=15`

Autenticação:

- `Bearer token`

Todos os filtros são opcionais.

Resposta de exemplo:

```json
{
  "data": [
    {
      "uuid": "5ce0fc34-a905-4bc9-9947-c3f8fcb861f7",
      "user_uuid": "25c3b2df-f2d3-4b8c-bf68-a31fb2b83864",
      "pessoa_uuid": "76c20d6f-7224-4e94-9fd8-695d3d7f3ca6",
      "tipo_pessoa": "PF",
      "status": "P",
      "nome": "Usuario PF",
      "email": "usuario.pf@example.com",
      "documento": "11144477735",
      "celular": "65999991111",
      "motivo_reprovacao": null,
      "observacao_analise": null,
      "updated_at": "2026-04-14T12:00:00Z"
    }
  ],
  "meta": {
    "current_page": 1,
    "from": 1,
    "last_page": 1,
    "per_page": 15,
    "to": 1,
    "total": 1
  },
  "links": {
    "first": "http://localhost/api/mobile-register-init/usuarios?page=1",
    "last": "http://localhost/api/mobile-register-init/usuarios?page=1",
    "prev": null,
    "next": null
  }
}
```

## 12. Detalhar usuário da análise

`GET {{url_api}}/mobile-register-init/usuarios/{profile_uuid}`

Autenticação:

- `Bearer token`

Resposta de exemplo:

```json
{
  "data": {
    "uuid": "5ce0fc34-a905-4bc9-9947-c3f8fcb861f7",
    "tipo_pessoa": "PF",
    "status": "R",
    "motivo_reprovacao": "DOCUMENTO ILEGIVEL",
    "observacao_analise": "REENVIAR DOCUMENTO",
    "usuario": {
      "uuid": "25c3b2df-f2d3-4b8c-bf68-a31fb2b83864",
      "nome_completo": "Usuario PF",
      "email": "usuario.pf@example.com",
      "cpf": "11144477735",
      "celular": "65999991111"
    },
    "documentos": [
      {
        "uuid": "153534d2-1ee9-4251-95c8-5c0f122db9ff",
        "requirement_uuid": "5f28f25c-1b0c-4f5d-9cf4-34ea96105398",
        "chave": "selfie",
        "nome": "Selfie",
        "original_name": "selfie.jpg",
        "disk": "local",
        "path": "mobile-register-init/pf/11144477735/selfie/arquivo.jpg",
        "mime": "image/jpeg",
        "size": 12345,
        "uploaded_by_uuid": "25c3b2df-f2d3-4b8c-bf68-a31fb2b83864",
        "uploaded_by_role": "user",
        "created_at": "2026-04-14T12:00:00Z"
      }
    ],
    "historico": [
      {
        "uuid": "575fdbc7-3140-49f7-ab5e-0452ca363d8c",
        "status_avaliado": "R",
        "motivo_reprovacao": "DOCUMENTO ILEGIVEL",
        "observacao": "REENVIAR DOCUMENTO",
        "actor_user_uuid": "c9d0da98-98fd-425f-8216-7be0a7ced490",
        "actor_nome": "Admin Mobile",
        "created_at": "2026-04-14T12:00:00Z"
      }
    ]
  }
}
```

## 13. Aprovar usuário

`PATCH {{url_api}}/mobile-register-init/usuarios/{profile_uuid}/analise`

Autenticação:

- `Bearer token`

Body JSON:

```json
{
  "status": "A"
}
```

Resposta de exemplo:

```json
{
  "data": {
    "uuid": "5ce0fc34-a905-4bc9-9947-c3f8fcb861f7",
    "tipo_pessoa": "PF",
    "status": "A",
    "motivo_reprovacao": null,
    "observacao_analise": null,
    "usuario": {
      "uuid": "25c3b2df-f2d3-4b8c-bf68-a31fb2b83864",
      "nome_completo": "Usuario PF",
      "email": "usuario.pf@example.com",
      "cpf": "11144477735",
      "celular": "65999991111"
    },
    "documentos": [],
    "historico": [],
    "notificacoes": {
      "whatsapp": true,
      "email": true,
      "push": true,
      "inbox": true,
      "push_status": 200,
      "notification_uuid": "2ddf4a6d-8d9c-45bc-87e7-4553ec9e252f"
    }
  }
}
```

## 14. Reprovar usuário

`PATCH {{url_api}}/mobile-register-init/usuarios/{profile_uuid}/analise`

Body JSON:

```json
{
  "status": "R",
  "observacao": "REENVIAR DOCUMENTO",
  "motivo_reprovacao": "DOCUMENTO ILEGIVEL"
}
```

Resposta de exemplo:

```json
{
  "data": {
    "uuid": "5ce0fc34-a905-4bc9-9947-c3f8fcb861f7",
    "tipo_pessoa": "PF",
    "status": "R",
    "motivo_reprovacao": "DOCUMENTO ILEGIVEL",
    "observacao_analise": "REENVIAR DOCUMENTO",
    "usuario": {
      "uuid": "25c3b2df-f2d3-4b8c-bf68-a31fb2b83864",
      "nome_completo": "Usuario PF",
      "email": "usuario.pf@example.com",
      "cpf": "11144477735",
      "celular": "65999991111"
    },
    "documentos": [],
    "historico": [],
    "notificacoes": {
      "whatsapp": true,
      "email": true,
      "push": true,
      "inbox": true,
      "push_status": 200,
      "notification_uuid": "d4bcd054-c547-43da-9df9-28f96e15dfc8"
    }
  }
}
```

## 15. Inativar usuário

`PATCH {{url_api}}/mobile-register-init/usuarios/{profile_uuid}/analise`

Body JSON:

```json
{
  "status": "I",
  "observacao": "INATIVADO PELA APROMS"
}
```

Resposta de exemplo:

```json
{
  "data": {
    "uuid": "5ce0fc34-a905-4bc9-9947-c3f8fcb861f7",
    "tipo_pessoa": "PF",
    "status": "I",
    "motivo_reprovacao": null,
    "observacao_analise": "INATIVADO PELA APROMS",
    "usuario": {
      "uuid": "25c3b2df-f2d3-4b8c-bf68-a31fb2b83864",
      "nome_completo": "Usuario PF",
      "email": "usuario.pf@example.com",
      "cpf": "11144477735",
      "celular": "65999991111"
    },
    "documentos": [],
    "historico": [],
    "notificacoes": {
      "whatsapp": false,
      "email": false,
      "push": false
    }
  }
}
```

## 16. Upload administrativo de documentos

`POST {{url_api}}/mobile-register-init/usuarios/{profile_uuid}/documentos`

Autenticação:

- `Bearer token`

Content-Type:

- `multipart/form-data`

Arquivos:

- usar a chave lógica do documento, por exemplo `selfie`

Resposta:

- retorna os dados atualizados do perfil com a lista de documentos

## 17. Listar documentos requeridos no admin

`GET {{url_api}}/mobile-register-init/documentos-requeridos-admin?tipo_pessoa=PF&ativo=true&per_page=15`

Autenticação:

- `Bearer token`

Resposta de exemplo:

```json
{
  "data": [
    {
      "uuid": "5f28f25c-1b0c-4f5d-9cf4-34ea96105398",
      "chave": "selfie",
      "nome": "Selfie",
      "descricao": "Foto frontal",
      "tipo_pessoa": "PF",
      "obrigatorio": true,
      "ativo": true,
      "ordem": 1
    }
  ],
  "meta": {
    "current_page": 1,
    "from": 1,
    "last_page": 1,
    "per_page": 15,
    "to": 1,
    "total": 1
  },
  "links": {
    "first": "http://localhost/api/mobile-register-init/documentos-requeridos-admin?page=1",
    "last": "http://localhost/api/mobile-register-init/documentos-requeridos-admin?page=1",
    "prev": null,
    "next": null
  }
}
```

## 18. Criar documento requerido

`POST {{url_api}}/mobile-register-init/documentos-requeridos`

Body JSON:

```json
{
  "chave": "selfie",
  "nome": "Selfie",
  "descricao": "Foto frontal",
  "tipo_pessoa": "PF",
  "obrigatorio": true,
  "ativo": true,
  "ordem": 1
}
```

Resposta de exemplo:

```json
{
  "data": {
    "uuid": "5f28f25c-1b0c-4f5d-9cf4-34ea96105398",
    "chave": "selfie",
    "nome": "Selfie",
    "descricao": "Foto frontal",
    "tipo_pessoa": "PF",
    "obrigatorio": true,
    "ativo": true,
    "ordem": 1
  }
}
```

## 19. Atualizar documento requerido

`PATCH {{url_api}}/mobile-register-init/documentos-requeridos/{requirement_uuid}`

Body JSON:

```json
{
  "ativo": false,
  "ordem": 2
}
```

Resposta de exemplo:

```json
{
  "data": {
    "uuid": "5f28f25c-1b0c-4f5d-9cf4-34ea96105398",
    "chave": "selfie",
    "nome": "Selfie",
    "descricao": "Foto frontal",
    "tipo_pessoa": "PF",
    "obrigatorio": true,
    "ativo": false,
    "ordem": 2
  }
}
```

## 20. Atualizar FCM token

`PATCH {{url_api}}/notificacaoFirebase/onChange`

Autenticação:

- `Bearer token`

Body JSON:

```json
{
  "fcm_token": "device-token"
}
```

Resposta de exemplo:

```json
{
  "data": {
    "success": true,
    "user_uuid": "25c3b2df-f2d3-4b8c-bf68-a31fb2b83864",
    "fcm_token": "device-token"
  }
}
```

## 21. Listar inbox de notificações

`GET {{url_api}}/notificacaoFirebase/mensagem?per_page=15`

Autenticação:

- `Bearer token`

Resposta de exemplo:

```json
{
  "data": [
    {
      "uuid": "2ddf4a6d-8d9c-45bc-87e7-4553ec9e252f",
      "titulo": "Usuario Aprovado",
      "mensagem": "Seu cadastro foi APROVADO, novas permissoes foram disponibilizadas, acesse o aplicativo e confira!",
      "data": [],
      "status_leitura": false,
      "read_at": null,
      "created_at": "2026-04-14T12:00:00Z"
    }
  ],
  "meta": {
    "current_page": 1,
    "from": 1,
    "last_page": 1,
    "per_page": 15,
    "to": 1,
    "total": 1
  },
  "links": {
    "first": "http://localhost/api/notificacaoFirebase/mensagem?page=1",
    "last": "http://localhost/api/notificacaoFirebase/mensagem?page=1",
    "prev": null,
    "next": null
  }
}
```

## 22. Detalhar notificação

`GET {{url_api}}/notificacaoFirebase/mensagem/{notification_uuid}`

Autenticação:

- `Bearer token`

Resposta de exemplo:

```json
{
  "data": {
    "uuid": "2ddf4a6d-8d9c-45bc-87e7-4553ec9e252f",
    "titulo": "Usuario Aprovado",
    "mensagem": "Seu cadastro foi APROVADO, novas permissoes foram disponibilizadas, acesse o aplicativo e confira!",
    "data": [],
    "status_leitura": true,
    "read_at": "2026-04-14T12:30:00Z",
    "created_at": "2026-04-14T12:00:00Z"
  }
}
```

## 23. Marcar todas as notificações como lidas

`PATCH {{url_api}}/notificacaoFirebase/updateTotalLeitura`

Autenticação:

- `Bearer token`

Resposta de exemplo:

```json
{
  "data": {
    "success": true,
    "updated": 3
  }
}
```

## Observações importantes para o frontend

- o cadastro não depende de o backend ter validado token antes
- `validar-token` não consome o token
- para cadastro e reenvio, sempre consulte antes `documentos-requeridos`
- as chaves dos arquivos no form-data devem bater com `chave`
- usuário com status `R` deve ser redirecionado para correção/reenvio
- usuário com status `P` pode autenticar, mas terá restrição de rotas
- a inbox local do app fica nas rotas `notificacaoFirebase`
- o padrão de `data` das notificações push para navegação está em [push-notification-payload-mobile.md](/home/ubuntu/laravel-work/api-laravel/docs/push-notification-payload-mobile.md)
