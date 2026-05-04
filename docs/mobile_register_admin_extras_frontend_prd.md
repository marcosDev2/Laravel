# PRD: Frontend de Anexos Extras no MobileRegisterInit

## Objetivo

Definir como o frontend administrativo deve enviar anexos extras no endpoint:

- `POST /api/mobile-register-init/usuarios/{UUID}/documentos`

Este PRD cobre apenas a funcionalidade de anexos extras livres, adicionada ao upload administrativo de documentos.

## Escopo

### Dentro do escopo

- envio de anexos extras pelo admin
- contrato `multipart/form-data` para extras
- metadados obrigatorios dos extras
- comportamento esperado no retorno e no detalhe do perfil

### Fora do escopo

- documentos padrao do catalogo
- visualizacao de documento
- download de documento
- onboarding PF/PJ
- reenvio pelo usuario final

## Resumo executivo

O endpoint administrativo de upload agora aceita dois tipos de arquivo no mesmo request:

- documentos padrao, enviados pela chave do requirement
- anexos extras livres, enviados em `extras[]` com metadados em `extras_meta`

Os extras servem para casos em que o admin precisa anexar documentos complementares sem antes cadastrar um novo item em `documentos-requeridos`.

## Problema resolvido

Antes dessa mudanca, o admin tinha duas opcoes ruins:

- criar um requirement novo so para anexar um arquivo pontual
- subir um arquivo solto com chave arbitraria e deixar o frontend dependente de convencoes pouco claras

Agora existe um contrato explicito para extras livres, com:

- nome amigavel obrigatorio
- chave opcional
- persistencia no mesmo endpoint administrativo

## Publico-alvo

- frontend administrativo
- QA do fluxo de anexos complementares

## Fonte de verdade

Endpoint:

- [api_mobile_register_init.php](/home/ubuntu/laravel-work/api-laravel/routes/api/api_mobile_register_init.php:23)

Controller:

- [MobileRegisterInitController.php](/home/ubuntu/laravel-work/api-laravel/app/Http/Controllers/Auth/MobileRegisterInitController.php:164)

Validacao:

- [UploadUserDocumentsRequest.php](/home/ubuntu/laravel-work/api-laravel/app/Http/Requests/Auth/MobileRegisterInit/UploadUserDocumentsRequest.php:7)

Regra de upload:

- [UploadAdminMobileRegisterDocumentsAction.php](/home/ubuntu/laravel-work/api-laravel/app/Actions/Auth/MobileRegisterInit/UploadAdminMobileRegisterDocumentsAction.php:18)

Formato do detalhe:

- [FormatsMobileRegisterDocument.php](/home/ubuntu/laravel-work/api-laravel/app/Actions/Auth/MobileRegisterInit/Concerns/FormatsMobileRegisterDocument.php:9)

## Contrato de envio

### Endpoint

- `POST /api/mobile-register-init/usuarios/{UUID}/documentos`

### Formato

- `multipart/form-data`

### Campos aceitos

#### 1. Documentos padrao

Arquivos enviados na raiz do form, usando a chave do requirement:

```text
documento_identidade: <arquivo>
comprovante_residencia: <arquivo>
```

#### 2. Anexos extras

Arquivos extras enviados em array:

```text
extras[]: <arquivo 1>
extras[]: <arquivo 2>
```

Metadados correspondentes:

```text
extras_meta[0][nome]: Laudo Complementar
extras_meta[0][chave]: laudo_complementar
extras_meta[1][nome]: Comprovante Adicional
extras_meta[1][chave]: comprovante_adicional
```

## Regras de negocio do contrato

### RF-01: Cada item de `extras[]` deve ter um item correspondente em `extras_meta`

Se houver 2 arquivos em `extras[]`, o frontend deve enviar 2 itens em `extras_meta`.

Erro esperado se faltar metadado:

- `422`
- campo: `extras_meta`

### RF-02: `nome` do extra e obrigatorio

Cada item de `extras_meta` deve ter:

- `nome`: string obrigatoria e amigavel para exibicao

Exemplo:

```text
extras_meta[0][nome]: Laudo Complementar
```

### RF-03: `chave` do extra e opcional

Cada item de `extras_meta` pode ter:

- `chave`: string opcional, tecnica, formato `alpha_dash`

Se o frontend nao enviar `chave`, o backend gera uma automaticamente a partir do nome.

Exemplo:

- nome: `Laudo Complementar`
- chave gerada: `extra_laudo_complementar`

### RF-04: `chave` do extra nao pode colidir com documento padrao

O frontend nao deve reutilizar:

- chaves de requirements existentes
- chaves ja usadas no mesmo request

Se houver colisao, o backend rejeita o envio com `422`.

### RF-05: Extras e documentos padrao podem coexistir no mesmo request

Exemplo valido:

```text
documento_identidade: <arquivo>
extras[]: <arquivo>
extras_meta[0][nome]: Laudo Complementar
extras_meta[0][chave]: laudo_complementar
```

## Exemplo de request

```text
POST /api/mobile-register-init/usuarios/{UUID}/documentos
Content-Type: multipart/form-data

documento_identidade: <rg.pdf>
extras[]: <laudo.pdf>
extras_meta[0][nome]: Laudo Complementar
extras_meta[0][chave]: laudo_complementar
```

## Exemplo de resposta de sucesso

```json
{
  "data": [
    {
      "uuid": "doc-padrao-uuid",
      "profile_uuid": "profile-uuid",
      "requirement_uuid": "requirement-uuid",
      "chave": "documento_identidade",
      "nome": "Documento de Identidade",
      "original_name": "rg.pdf",
      "stored_name": "arquivo.pdf",
      "disk": "local",
      "path": "mobile-register-init/pf/11144477735/documento_identidade/arquivo.pdf",
      "mime": "application/pdf",
      "size": 12345,
      "uploaded_by_uuid": "admin-uuid",
      "uploaded_by_role": "admin"
    },
    {
      "uuid": "doc-extra-uuid",
      "profile_uuid": "profile-uuid",
      "requirement_uuid": null,
      "chave": "laudo_complementar",
      "nome": "Laudo Complementar",
      "original_name": "laudo.pdf",
      "stored_name": "arquivo-extra.pdf",
      "disk": "local",
      "path": "mobile-register-init/pf/11144477735/laudo_complementar/arquivo-extra.pdf",
      "mime": "application/pdf",
      "size": 54321,
      "uploaded_by_uuid": "admin-uuid",
      "uploaded_by_role": "admin"
    }
  ]
}
```

## Reflexo no detalhe do perfil

No detalhe de:

- `GET /api/mobile-register-init/usuarios/{UUID}`

cada documento agora informa:

- `eh_extra`

Regra:

- `eh_extra = false` quando veio de requirement
- `eh_extra = true` quando foi anexo livre

Exemplo resumido:

```json
{
  "uuid": "doc-extra-uuid",
  "requirement_uuid": null,
  "eh_extra": true,
  "chave": "laudo_complementar",
  "nome": "Laudo Complementar"
}
```

## Requisitos funcionais de frontend

### RF-06: O frontend deve permitir adicionar extras dinamicamente

Sugestao de UX:

- botao `Adicionar anexo extra`
- lista dinamica de cards ou linhas
- cada linha com:
  - seletor de arquivo
  - campo `nome`
  - campo opcional `chave`

### RF-07: O frontend deve tratar `nome` como obrigatorio

Antes do submit:

- bloquear envio se algum extra nao tiver `nome`
- bloquear envio se algum extra nao tiver arquivo

### RF-08: O frontend deve tratar `chave` como campo avancado

Comportamento recomendado:

- esconder por padrao
- preencher automaticamente apenas se houver necessidade
- deixar o backend gerar quando o admin nao informar

### RF-09: O frontend deve diferenciar visualmente extras no detalhe

Ao renderizar o detalhe do perfil:

- se `eh_extra = true`, marcar como `Anexo extra`
- se `eh_extra = false`, tratar como documento padrao

## Estados de erro

### `401`

- sessao invalida ou expirada

### `403`

- usuario autenticado sem permissao

### `404`

- perfil nao encontrado

### `422`

Casos principais:

- faltou `extras_meta`
- faltou `extras_meta[nome]`
- `extras_meta[chave]` invalida
- colisao de chave com documento padrao

## UX recomendada

- separar visualmente `Documentos padrao` e `Anexos extras`
- extras devem usar nome amigavel como titulo principal
- mostrar badge `Extra` no detalhe do perfil
- permitir enviar documentos padrao e extras no mesmo submit

## Criterios de aceite

- admin consegue anexar um extra sem cadastrar novo requirement
- admin consegue enviar documento padrao e extra no mesmo request
- extra aparece no detalhe do perfil com `eh_extra = true`
- nome amigavel do extra aparece corretamente no retorno e no detalhe
- frontend trata erros de validacao de `extras_meta` corretamente
