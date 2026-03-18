# laravel-crud-module-generator

## Objetivo

Gerar um módulo CRUD padrão com estrutura compatível com o projeto (`Model`, `Repository`, `Actions`, `Controller`, `FormRequests`, `Feature Test`) e, opcionalmente, `migration` e injeção de rotas.

## Quando Usar

- Criação de nova entidade com CRUD simples.
- Criação rápida de base para módulos em `crm`, `controladoria`, `faturamento` ou outros schemas.
- Padronização de novos endpoints seguindo convenções existentes.

## Quando Não Usar

- Fluxos com regra de negócio complexa logo no bootstrap.
- Entidades sem campo `nome`/`ativo` (ou com estrutura muito diferente do template).
- Casos que exigem múltiplas tabelas já no primeiro passo.

## Entradas Esperadas

- `NomeModulo` em `StudlyCase` (ex.: `CategoriaFinanceira`).
- `rota-plural` em `kebab-case` (ex.: `categorias-financeiras`).
- Opcional:
  - `--schema`
  - `--domain`
  - `--route-prefix`
  - `--route-file`
  - `--with-migration`
  - `--inject-routes`
  - `--dry-run`
  - `--force`

## Fluxo de Execução

1. Validar entradas e decidir `schema`, `domain`, `route-prefix` e `route-file`.
2. Executar primeiro em `--dry-run`.
3. Gerar arquivos base com `scripts/generate_crm_module.sh`.
4. Se necessário, gerar `migration` com `--with-migration`.
5. Se necessário, injetar rotas automaticamente com `--inject-routes`.
6. Revisar manualmente o código gerado e ajustar domínio específico.
7. Rodar validações locais (sintaxe/testes).

### Padrão obrigatório de middleware nas rotas

- Ao criar ou injetar novas rotas de domínio em `routes/api/api_*.php`, envolver o grupo com `Route::middleware('auth:sanctum')->prefix('<dominio>')->group(...)`.
- Não criar grupo de domínio apenas com `Route::prefix(...)` sem autenticação.
- Manter públicas somente rotas de autenticação/saúde explicitamente necessárias.

## Comandos de Referência

```bash
# CRM padrão (compatível com uso legado)
bash scripts/generate_crm_module.sh Bandeira bandeiras --dry-run

# Domínio customizado com migration e injeção de rotas
bash scripts/generate_crm_module.sh TipoDocumento tipos-documento \
  --schema=faturamento \
  --domain=Faturamento \
  --route-prefix=faturamento \
  --route-file=routes/api/api_faturamento.php \
  --with-migration \
  --inject-routes
```

## Saída Esperada

- Arquivos de CRUD criados em:
  - `app/Models/<Domain>/`
  - `app/Repositories/<Domain>/`
  - `app/Services/<Domain>/<Module>/`
  - `app/Actions/<Domain>/<Module>/`
  - `app/Http/Controllers/<Domain>/`
  - `app/Http/Requests/<Domain>/<Module>/`
  - `tests/Feature/`
- Opcional: migration em `database/migrations/`.
- Opcional: rotas injetadas no `route-file`.

## Checklist

- O namespace do domínio está correto?
- A tabela usa `schema.tabela` correto?
- As rotas batem com o prefixo esperado (`/api/<prefixo>/...`)?
- O grupo de rotas está protegido com `auth:sanctum`?
- Os `FormRequests` e mensagens estão adequados ao contexto?
- O teste de feature gerado reflete o endpoint final?
