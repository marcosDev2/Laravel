# Auth - Empresas por Grupo Empresarial

## Objetivo

Retornar apenas as empresas vinculadas a um grupo empresarial selecionado na gestao de usuarios.

## Rota

`GET /api/usuarios/{id}/empresarial/{grupoUuid}/empresas`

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

## Regras

- A resposta traz apenas empresas ativas do grupo informado.
- O formato segue o mesmo padrao simples usado nas listagens de empresa.
- O frontend pode usar essa lista para marcar quais empresas permanecem liberadas e gravar as demais como negadas.
