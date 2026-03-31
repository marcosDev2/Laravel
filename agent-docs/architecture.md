# architecture

## Objetivo

Definir e preservar padrões arquiteturais do backend Laravel para manter consistência entre domínios.

## Visão Atual (Resumo)

- API segmentada por domínio em `routes/api/api_*.php`.
- Camadas principais: `Controller -> Action -> Repository -> Model`.
- Validação de entrada em `FormRequest`.
- Respostas padronizadas com `DataResponse` e `PaginatedResponse` quando aplicável.
- Banco PostgreSQL com schemas por domínio (ex.: `crm`, `controladoria`, `auth`, `autorizacao`, `faturamento`).

## Regras Arquiteturais

- Evitar lógica de negócio pesada em `Controller`.
- Centralizar regra de domínio em `Actions`/`Services`.
- Repositórios devem encapsular consulta e persistência.
- Reutilizar traits e respostas padrão já existentes no projeto.
- Manter nomenclatura e organização coerentes com o domínio.
- Rotas de API de domínio (ex.: `crm`, `controladoria`, `faturamento`, `shared`, `logs`, `autorizacao`, `usuarios`) devem ser agrupadas com `Route::middleware('auth:sanctum')`.
- Exceções públicas devem ser explícitas e restritas ao fluxo de autenticação/saúde (ex.: `auth/login`, `auth/refresh`, recuperação de senha, `health`).
- Toda rota protegida de negócio deve exigir contexto ativo; exceções explícitas devem ficar restritas a autenticação, renovação de token, logout, consulta do próprio usuário e troca/seleção de contexto.

## Fluxo Padrao de Lancamento

- O fluxo de lancamento deve ser dividido em duas camadas:
  - action do produto: valida e aplica regras especificas do dominio do produto.
  - core comum: persiste lancamento, item, anexos e log.
- O controller nao deve conhecer regra de negocio do produto.
- O `FormRequest` deve validar somente o contrato de entrada e validacoes basicas de existencia.
- A action do produto deve delegar para `GerarLancamentoPadraoAction` apos a validacao especifica.
- Novos produtos devem seguir o mesmo padrao para evitar duplicacao de persistencia e manter o comportamento uniforme.

## Decisões Antes de Implementar

1. Qual domínio/schema da funcionalidade?
2. Quais entidades e relacionamentos impactados?
3. Qual contrato HTTP de entrada/saída?
4. Qual nível de autorização/permissão é necessário?
5. Quais testes mínimos cobrem regressões?

## Checklist

- Estrutura de pastas segue padrão do projeto.
- Rotas e controllers estão no domínio correto.
- Regras de validação foram explicitadas em `FormRequest`.
- Mudanças sensíveis possuem cobertura de teste.
- Não foi criado padrão paralelo desnecessário.
