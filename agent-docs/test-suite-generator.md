# test-suite-generator

## Objetivo

Gerar e evoluir testes automatizados (`Feature` e `Unit`) para reduzir regressão e aumentar cobertura dos módulos.

## Quando Usar

- Após criação de novos endpoints.
- Após alterações em `Actions`, `Services` ou regras de domínio.
- Quando há falhas recorrentes por falta de cobertura.
- Antes de merge de mudanças sensíveis.

## Quando Não Usar

- Para testes de carga/performance (fora do escopo).
- Para testes E2E de frontend.

## Entradas Esperadas

- Módulo/domínio alvo (ex.: CRM, Controladoria, Faturamento).
- Endpoints ou classes alteradas.
- Regras críticas a cobrir.
- Tipo de teste esperado:
  - `Feature`
  - `Unit`
  - ambos

## Padrão de Cobertura Mínima

### Feature (HTTP)

- Caminho feliz (`200`/`201`/`204`).
- Erro de validação (`422`).
- Não encontrado (`404`), quando aplicável.
- Permissão/autorização (`403`/`401`), quando aplicável.
- Estrutura de resposta esperada (`data`, `meta`, `links`) quando paginado.

### Unit (Domínio)

- Regras principais de `Action`/`Service`.
- Cenários de erro com exceções esperadas (`DomainException`, etc.).
- Casos de borda relevantes para o módulo.

## Fluxo de Execução

1. Mapear mudanças e arquivos afetados.
2. Identificar lacunas de teste existentes.
3. Gerar esqueleto no padrão do projeto (`tests/Feature` e `tests/Unit`).
4. Implementar cenários mínimos obrigatórios.
5. Rodar suíte alvo e ajustar falhas.
6. Relatar cobertura adicionada e pendências.

## Convenções do Projeto

- Usar `RefreshDatabase` em testes de integração HTTP quando necessário.
- Priorizar factories/seeders existentes.
- Evitar asserts frágeis; focar em comportamento observável.
- Nomear testes de forma descritiva por cenário.

## Saída Esperada

- Novos testes ou atualização de testes existentes.
- Lista de cenários cobertos.
- Lista de riscos residuais (o que não foi coberto e por quê).

## Checklist

- Cobriu caminho feliz?
- Cobriu validação e erro esperado?
- Cobriu autorização/permissão quando necessário?
- Assertions verificam comportamento e não implementação interna?
- Testes executaram localmente sem falhas?
