# Auth - Empresas por Grupo Empresarial

> Documento legado. As rotas com `empresarial` no caminho foram removidas e a area de usuarios ficou concentrada em `/api/usuarios`.

## Objetivo

Retornar apenas as empresas vinculadas a um grupo empresarial selecionado na gestao de usuarios.

## Rota

`GET /api/usuarios/{id}/empresarial/{grupoUuid}/empresas`

`POST /api/usuarios/{id}/empresarial/empresas`

```json
{
  "grupo_uuids": ["grupo-uuid-1", "grupo-uuid-2"]
}
```

## Resposta

```json
{
  "data": [
    {
      "uuid": "empresa-uuid-1",
      "name": "Posto A"
    }
  ]
}
```

Para vários grupos:

```json
{
  "data": [
    {
      "grupo_uuid": "grupo-uuid-1",
      "grupo_nome": "GRUPO A",
      "empresas": [
        { "uuid": "empresa-uuid-1", "name": "Posto A" }
      ]
    }
  ]
}
```

## Regras

- A resposta traz apenas empresas ativas do grupo informado.
- Na rota de múltiplos grupos, cada item vem separado por `grupo_uuid`.
- O formato segue o mesmo padrao simples usado nas listagens de empresa.
- O frontend pode usar essa lista para marcar quais empresas permanecem liberadas e gravar as demais como negadas.
