# PRD: Visualizacao Administrativa de Documento do MobileRegisterInit

## Objetivo

Definir como o frontend administrativo deve consumir a funcionalidade de visualizacao de documento do `MobileRegisterInit`.

Este PRD cobre apenas a task de:

- expor `visualizar_url` no detalhe do perfil
- consumir a rota administrativa de visualizacao inline

## Fora do escopo

- download de documento
- onboarding PF/PJ
- envio e validacao de token
- reenvio de cadastro reprovado
- visualizacao de documento pelo usuario final
- qualquer fluxo fora do detalhe administrativo do perfil

## Resumo executivo

O backend agora permite que o admin visualize inline um documento anexado ao perfil de `MobileRegisterInit`.

Importante:

- o usuario final do app nao visualiza os proprios documentos
- a visualizacao e exclusiva do detalhe administrativo do perfil
- o frontend deve usar apenas a `visualizar_url` fornecida no payload

## Problema resolvido

Antes dessa task, o admin conseguia listar e abrir o detalhe do cadastro, mas nao tinha contrato explicito para abrir o arquivo anexado em modo de visualizacao.

Agora o backend devolve uma URL pronta no bloco `documentos` do detalhe do perfil, permitindo preview inline quando o arquivo for suportado.

## Publico-alvo

- painel administrativo
- QA do fluxo administrativo

## Fonte de verdade

Rotas implementadas em:

- [api_mobile_register_init.php](/home/ubuntu/laravel-work/api-laravel/routes/api/api_mobile_register_init.php:23)

Controller:

- [MobileRegisterInitController.php](/home/ubuntu/laravel-work/api-laravel/app/Http/Controllers/Auth/MobileRegisterInitController.php:172)

Formato do payload:

- [ShowMobileRegisterUserAction.php](/home/ubuntu/laravel-work/api-laravel/app/Actions/Auth/MobileRegisterInit/ShowMobileRegisterUserAction.php:25)
- [FormatsMobileRegisterDocument.php](/home/ubuntu/laravel-work/api-laravel/app/Actions/Auth/MobileRegisterInit/Concerns/FormatsMobileRegisterDocument.php:9)

## Endpoints envolvidos

### 1. Detalhe do perfil

Endpoint:

- `GET /api/mobile-register-init/usuarios/{id}`

Uso:

- carregar os metadados do perfil
- renderizar a lista de documentos
- obter `visualizar_url` de cada item

Exemplo resumido do bloco `documentos`:

```json
{
  "uuid": "doc-uuid",
  "requirement_uuid": "req-uuid",
  "chave": "selfie",
  "nome": "Selfie",
  "original_name": "selfie-antiga.jpg",
  "disk": "local",
  "path": "mobile-register-init/pf/11144477735/selfie/selfie-antiga.jpg",
  "mime": "image/jpeg",
  "size": 1000,
  "uploaded_by_uuid": "user-uuid",
  "uploaded_by_role": "user",
  "visualizar_url": "https://api.exemplo.com/api/mobile-register-init/usuarios/profile-uuid/documentos/doc-uuid/visualizar",
  "created_at": "2026-04-24T00:00:00Z"
}
```

### 2. Visualizar documento

Endpoint:

- `GET /api/mobile-register-init/usuarios/{id}/documentos/{documento}/visualizar`

Comportamento:

- retorna arquivo em `inline`
- indicado para preview em nova aba, modal document viewer ou webview

Regra de frontend:

- usar essa rota apenas via `visualizar_url`
- nao montar a rota manualmente

## Regras de produto

- apenas o admin acessa essa rota
- o frontend do usuario final nao deve exibir botao de visualizar documento
- o detalhe administrativo e a unica tela que deve consumir essa funcionalidade

## Requisitos funcionais de frontend

### RF-01: Exibir acao de visualizar no detalhe administrativo

Para cada item de `documentos`, o frontend deve exibir:

- nome do documento
- nome original do arquivo
- data de envio
- acao de visualizar

### RF-02: Usar a URL do payload sem montar rota manualmente

O frontend nao deve concatenar caminhos por conta propria.

Deve usar exatamente:

- `visualizar_url`

### RF-03: Tratar preview como opcional por tipo de arquivo

Comportamento recomendado:

- imagens e PDFs: abrir preview inline
- formatos nao suportados: exibir mensagem de formato nao suportado ou fallback definido pelo produto

### RF-04: Preservar o escopo administrativo

Essa funcionalidade deve aparecer somente:

- em area autenticada de admin
- no detalhe de `MobileRegisterInit`

## Estados de erro

### `401`

- sessao expirada ou invalida
- tratar conforme fluxo padrao de autenticacao do admin

### `403`

- usuario autenticado sem permissao para a funcionalidade
- tratar como erro de autorizacao, nao como logout

### `404`

- perfil nao encontrado
- documento nao encontrado para o perfil informado

## UX recomendada

- CTA: `Visualizar`
- mostrar nome original do arquivo ao lado da acao
- se o navegador ou webview nao suportar preview inline, tratar isso como limitacao de client e nao como falha de backend

## Criterios de aceite

- admin consegue abrir o detalhe de um perfil e visualizar `visualizar_url` em cada documento
- admin consegue abrir preview inline para arquivos suportados
- usuario final do app nao recebe nem usa link de visualizacao dos proprios documentos
