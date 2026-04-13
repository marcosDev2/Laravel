# Postman do CIOT

A collection [postman/lancamento_ciot.postman_collection.json](/home/vinao/api-laravel/postman/lancamento_ciot.postman_collection.json) foi ajustada para o fluxo novo de acesso por produto.

## Pré-requisitos

- `url_api` deve apontar para a API já com o prefixo `/api`.
  Exemplo: `http://localhost/api`
- `sanctum_token` deve ser um token interno válido para operar o CRUD de acessos.
- `transportadora_uuid` deve ser o `pessoa_uuid` da transportadora contratante.
- `emitente_uuid` deve ser o `uuid` da empresa autorizada para o produto.
- O produto `CIOT` precisa existir em `comercial.produto_servicos`.

## Variáveis principais

- `url_api`
- `sanctum_token`
- `transportadora_uuid`
- `emitente_uuid`
- `integracao_acesso_uuid`
- `integracao_access_token`
- `ciot_contratante_rntrc`
- `ciot_emitente_cpf_cnpj`
- `ciot_contratado_cpf_cnpj`
- `ciot_contratado_nome`
- `ciot_contratado_rntrc`
- `ciot_motorista_cpf`
- `ciot_motorista_nome`
- `ciot_motorista_celular`

## Fluxo recomendado

1. Execute `Integracao Acessos (Sanctum) / Criar Acesso`.
2. Confira se a resposta trouxe `data.uuid` e `data.produto_codigo = CIOT`.
3. Execute `Integracao Acessos (Sanctum) / Gerar Token`.
4. A collection salva automaticamente:
   - `integracao_acesso_uuid`
   - `integracao_access_token`
5. Para teste interno, execute `CIOT / Emitir Tipo 1 (Sanctum)`.
6. Para teste externo, execute `CIOT / Emitir Tipo 1 (Token de Integracao)`.

## O que a collection salva automaticamente

- `integracao_acesso_uuid`
- `integracao_access_token`
- `ciot_documento_numero`
- `lancamento_uuid`
- `ciot_numero`
- `inteiro_base`

## Rotas cobertas

- `GET /api/lancamento/integracao-acessos`
- `POST /api/lancamento/integracao-acessos`
- `GET /api/lancamento/integracao-acessos/{uuid}`
- `PATCH /api/lancamento/integracao-acessos/{uuid}`
- `DELETE /api/lancamento/integracao-acessos/{uuid}`
- `POST /api/lancamento/integracao-acessos/{uuid}/gerar-token`
- `POST /api/lancamento/ciot`

## Observações

- O token de integração é retornado apenas no `gerar-token`.
- Ao gerar um novo token, o backend revoga o anterior.
- O `DELETE` do acesso apenas inativa o registro e revoga os tokens; não faz hard delete.
- A emissão do CIOT continua aceitando Sanctum para operação interna.
