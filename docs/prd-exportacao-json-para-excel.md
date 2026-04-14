# PRD - Exportacao de JSON para Excel (.xlsx)

## 1. Visao Geral

### Descricao da feature

Implementar uma capacidade transversal no modulo `reports` para receber um payload JSON arbitrario e gerar um arquivo Excel `.xlsx` estruturado, legivel e reutilizavel por diferentes dominios do sistema.

A feature deve estender o padrao ja existente em `reports/dynamic-json`, hoje usado para PDF, reaproveitando os conceitos de:

- `FormRequest` para validacao e sanitizacao
- `Controller` fino
- `Service` para orquestracao
- `Job` para execucao assincrona
- armazenamento temporario e consulta de status para artefatos gerados

### Problema que resolve

Hoje o backend possui um fluxo generico para renderizacao de JSON em PDF, mas nao possui um fluxo equivalente para exportacao tabular em Excel. Isso gera tres lacunas operacionais:

- times de operacao e analise recebem dados JSON ricos, mas sem caminho nativo para consumir em planilhas
- integracoes precisam criar exportadores ad hoc por payload ou fazer transformacao no cliente
- estruturas aninhadas perdem valor pratico quando o consumidor final precisa filtrar, agrupar ou auditar dados em Excel

### Valor para o negocio

- reduz tempo de entrega para novos cenarios de exportacao
- elimina a necessidade de construir uma exportacao dedicada para cada tipo de relatorio
- melhora a experiencia de analistas, financeiro, operacao e integracoes externas
- cria uma base reutilizavel para futuras exportacoes tabulares, inclusive CSV e data extracts

## 2. Objetivos

### Objetivos principais

- permitir exportacao de JSON simples, complexo e profundamente aninhado para `.xlsx`
- oferecer estrategias previsiveis de tabularizacao sem acoplar a feature a um schema fixo
- suportar execucao sincrona para cargas pequenas e assincrona para cargas grandes
- manter aderencia ao padrao arquitetural ja adotado pelo modulo de `reports`
- garantir extensibilidade para novos modos de exportacao sem reescrever a camada HTTP

### Metricas de sucesso

- taxa de geracao bem-sucedida maior ou igual a 99 por cento para payloads validos
- p95 do fluxo sincrono menor ou igual a 5 segundos para payloads de ate 2 MB e ate 25 mil celulas exportadas
- p95 do fluxo assincrono menor ou igual a 2 minutos para arquivos de ate 200 mil linhas por aba
- menos de 5 por cento de reprocessamento manual por falha de modelagem da planilha
- cobertura automatizada para os cenarios criticos de normalizacao, flatten, explode, multiplas abas, status e download

## 3. Escopo

### Incluido

- endpoint autenticado para exportacao de JSON para Excel
- suporte a `payload` como objeto JSON, array JSON ou string JSON valida
- estrategias de exportacao:
  - `flatten`
  - `explode`
  - `multi_sheet`
  - `auto`
- geracao de arquivo `.xlsx`
- definicao de nome de arquivo, titulo logico e parametros de exportacao
- modo `sync`, `async` e `auto`
- fila para cargas pesadas
- armazenamento temporario do arquivo gerado para fluxo assincrono
- endpoints de status e download do job
- tratamento de arrays de objetos, arrays de primitivos, arrays mistos e objetos aninhados
- limites configuraveis de profundidade, colunas, linhas por aba e tamanho de payload

### Nao incluido

- suporte inicial a `.csv`, `.ods` ou Google Sheets
- editor visual de mapeamento de colunas
- formulas dinamicas arbitrarias enviadas pelo cliente
- macros, pivot tables, comentarios ou validacoes avancadas de Excel
- historico permanente de exportacoes por usuario
- compartilhamento externo por link publico
- exportacao baseada em query direta de banco sem payload JSON
- customizacao visual avancada por tenant ou usuario final

## 4. Casos de Uso

### Caso 1. Relatorio operacional com objetos aninhados

O frontend envia:

```json
{
  "empresa": {
    "nome": "Empresa XPTO",
    "endereco": {
      "cidade": "Cuiaba",
      "estado": "MT"
    }
  },
  "pedidos": [
    {
      "numero": "PED-001",
      "valor": 1000,
      "status": "faturado"
    }
  ]
}
```

Resultado esperado:

- aba principal com colunas flatten de `empresa.*`
- tabela com `pedidos` em linhas

### Caso 2. Auditoria com arrays dentro de arrays

O payload contem `clientes[].contratos[].parcelas[]`.

Resultado esperado:

- modo `explode` em um caminho principal, por exemplo `clientes`
- caminhos mais profundos tratados como JSON serializado ou nova aba, conforme estrategia

### Caso 3. Integracao externa com estrutura heterogenea

Uma integracao envia arrays de objetos com schema levemente variavel entre itens.

Resultado esperado:

- uniao deterministica de colunas
- preenchimento de campos ausentes com celula vazia
- metadados de inconsistencias para log e observabilidade

### Caso 4. Exportacao analitica de grande volume

O payload contem dezenas de milhares de registros.

Resultado esperado:

- resposta `202 Accepted`
- criacao de job
- consulta posterior de status
- download do `.xlsx` quando concluido

### Tipos de JSON esperados

- objeto simples
- objeto com objetos filhos
- array de objetos consistente
- array de objetos inconsistente
- array de primitivos
- array misto com objetos e primitivos
- arrays aninhados em multiplos niveis

## 5. Requisitos Funcionais

### Entrada e validacao

1. O sistema deve aceitar `POST` com `Content-Type: application/json`.
2. O campo `payload` deve ser obrigatorio.
3. O sistema deve aceitar `payload` como:
   - array
   - objeto
   - string contendo JSON valido
4. O sistema deve validar e sanitizar `document.filename`.
5. O sistema deve validar `document.mode` com os valores `sync`, `async` ou `auto`.
6. O sistema deve validar `export.strategy` com os valores `auto`, `flatten`, `explode` ou `multi_sheet`.
7. O sistema deve permitir configurar `export.explode_paths`, com suporte inicial de apenas um caminho principal por aba para evitar explosao cartesiana.
8. O sistema deve validar limites de profundidade, quantidade de abas, linhas por aba, colunas e tamanho do payload.

### Normalizacao e modelagem

9. O sistema deve converter o `payload` em uma estrutura normalizada de nos antes de exportar.
10. O sistema deve identificar automaticamente:
    - objetos associativos
    - arrays de objetos consistentes
    - arrays de objetos inconsistentes
    - arrays de primitivos
    - arrays mistos
11. O sistema deve preservar contexto de caminho para cada valor exportado, por exemplo `empresa.endereco.cidade`.
12. O sistema deve permitir escolher entre achatamento em coluna, explosao de linha ou criacao de abas derivadas.

### Geracao da planilha

13. O sistema deve gerar arquivo `.xlsx` compativel com Microsoft Excel, LibreOffice e Google Sheets import.
14. O sistema deve gerar cabecalhos deterministas e estaveis para a mesma estrutura de entrada.
15. O sistema deve preservar a ordem natural dos campos conforme o payload, salvo configuracao futura em contrario.
16. O sistema deve preencher valores ausentes com celulas vazias.
17. O sistema deve escapar valores iniciados por `=`, `+`, `-` ou `@` para evitar formula injection.
18. O sistema deve aplicar uma aba principal mesmo quando houver multiplas abas derivadas.
19. O sistema deve permitir serializar estruturas residuais como string JSON quando nao for seguro expandi-las tabularmente.

### Fluxo sincrono e assincrono

20. O sistema deve responder com binario `.xlsx` no modo sincrono.
21. O sistema deve permitir modo assincrono explicito.
22. O sistema deve permitir modo `auto`, promovendo para job quando o custo estimado for alto.
23. O sistema deve expor status de job com `queued`, `processing`, `completed` e `failed`.
24. O sistema deve permitir download do arquivo gerado enquanto estiver dentro da janela de retencao.

### Erros e observabilidade

25. O sistema deve retornar `422` para payload invalido ou configuracao inconsistente.
26. O sistema deve retornar `404` para `job_uuid` inexistente.
27. O sistema deve retornar `409` quando o arquivo ainda nao estiver disponivel para download.
28. O sistema deve retornar `410` quando o artefato tiver expirado.
29. O sistema deve emitir logs estruturados com `job_uuid`, estrategia selecionada, quantidade estimada de linhas, quantidade de abas e tempo de geracao.

## 6. Requisitos Nao Funcionais

### Performance

- o fluxo sincrono deve ser reservado para cargas pequenas e medias
- o calculo da estrategia deve ocorrer antes da geracao do arquivo
- a implementacao deve evitar carregar multiplas copias do payload em memoria
- `autosize` de colunas nao deve ser habilitado por padrao, pois aumenta muito o custo para planilhas grandes

### Escalabilidade

- jobs devem ser processados por fila dedicada ou compartilhada com prioridade baixa
- o armazenamento do arquivo gerado deve ser desacoplado do request HTTP
- a estrategia deve suportar multiplas abas sem exigir uma estrutura fixa por dominio

### Seguranca

- o endpoint deve permanecer protegido por `auth:sanctum`, seguindo `routes/api/reports.php`
- o nome do arquivo deve ser sanitizado
- valores de celula devem ser protegidos contra formula injection
- payloads acima do limite configurado devem ser rejeitados antes do processamento pesado
- o download de arquivo deve respeitar escopo temporal e autenticacao

### Limitacoes operacionais

- limite Excel por aba: 1.048.576 linhas
- limite Excel por aba: 16.384 colunas
- nome de aba limitado a 31 caracteres
- para proteger o worker, a feature deve impor limites menores que o limite teorico do Excel

### Limites recomendados para V1

- payload maximo aceito pela API: 25 MB
- promocao automatica para `async`: payload acima de 512 KB ou estimativa acima de 10 mil linhas ou 250 mil celulas
- maximo de 10 abas por arquivo
- maximo de 200 mil linhas por aba
- maximo de 500 colunas por aba

## 7. Arquitetura Proposta

### Fluxo da requisicao

```text
POST /api/reports/dynamic-json/excel/export
  -> DynamicExcelRequest valida e sanitiza
  -> DynamicExcelController delega
  -> JsonToExcelService decide sync/async
  -> JsonTabularProjectionBuilder gera uma ou mais projecoes tabulares
  -> JsonExcelExport usa Laravel Excel para montar o .xlsx
  -> resposta binaria ou fila/job status
```

### Camadas envolvidas

#### Camada HTTP

- `app/Http/Controllers/DynamicExcelController.php`
- `app/Http/Requests/Report/DynamicExcelRequest.php`
- `routes/api/reports.php`

Responsabilidade:

- validar contrato HTTP
- sanitizar entrada
- retornar `binary response` ou `json response`

#### Camada de aplicacao

- `app/Services/Reports/JsonToExcelService.php`
- `app/Services/Reports/DynamicExcelJobStore.php`

Responsabilidade:

- decidir `sync`, `async` ou `auto`
- orquestrar normalizacao, projecao tabular e export
- controlar status, persistencia temporaria e download

#### Camada de dominio

- `app/Services/Reports/JsonDocumentNormalizer.php` reaproveitado e estendido quando necessario
- `app/Services/Reports/JsonTabularProjectionBuilder.php`
- `app/Services/Reports/SheetNameResolver.php`
- `app/Services/Reports/ExcelValueSanitizer.php`
- `app/Services/Reports/ProjectionEstimator.php`

Responsabilidade:

- compreender estrutura do JSON
- decidir forma de representacao tabular
- montar colunas, linhas e abas com regras deterministicas

#### Camada de exportacao

- `app/Exports/Reports/JsonExcelExport.php`
- `app/Exports/Reports/Sheets/ProjectionSheetExport.php`

Responsabilidade:

- integrar com Laravel Excel
- escrever cabecalhos e linhas
- suportar multiplas abas quando necessario

#### Camada assincrona e infraestrutura

- `app/Jobs/GenerateExcelJob.php`
- `app/Repositories/Reports/StoredExcelRepository.php`

Responsabilidade:

- processamento fora da requisicao
- armazenamento temporario do arquivo
- download seguro do artefato

### Observacao arquitetural

Embora o guia geral do projeto cite `Controller -> Action -> Repository -> Model`, o modulo atual de `reports/dynamic-json` ja utiliza um padrao de `Controller -> Service -> renderer/job store`. A feature de Excel deve seguir esse padrao local do dominio de relatorios para evitar a criacao de um fluxo paralelo desnecessario.

## 8. Modelagem da Solucao

### Estrategia base

A solucao deve separar o problema em duas etapas:

1. normalizacao estrutural do JSON
2. projecao tabular para uma ou mais abas

Isso evita acoplamento direto entre o parser de JSON e a biblioteca de exportacao.

### Estrategia de flatten

No modo `flatten`, cada valor primitivo e mapeado para uma coluna por caminho completo.

Exemplo:

```json
{
  "empresa": {
    "nome": "XPTO",
    "endereco": {
      "cidade": "Cuiaba"
    }
  }
}
```

Vira:

```text
empresa.nome | empresa.endereco.cidade
XPTO         | Cuiaba
```

Regras:

- usar notacao por ponto no nome tecnico da coluna
- opcionalmente exibir label humanizada no heading
- arrays de primitivos, por padrao, viram string delimitada por `; `
- arrays de objetos, por padrao, nao devem ser achatados em colunas infinitas

### Estrategia de explode

No modo `explode`, um caminho de array e escolhido como repetidor principal de linhas.

Exemplo:

```json
{
  "empresa": {
    "nome": "XPTO"
  },
  "contatos": [
    { "nome": "Maria", "cargo": "Financeiro" },
    { "nome": "Joao", "cargo": "Operacoes" }
  ]
}
```

Vira:

```text
empresa.nome | contatos.nome | contatos.cargo
XPTO         | Maria         | Financeiro
XPTO         | Joao          | Operacoes
```

Regras:

- contexto pai deve ser duplicado em cada linha explodida
- V1 deve suportar um `explode_path` principal por projecao
- arrays abaixo do caminho explodido devem virar:
  - string JSON, por padrao
  - nova aba, quando `multi_sheet` estiver ativo

### Tratamento de arrays dentro de arrays

Arrays aninhados em multiplos niveis sao o ponto mais sensivel da feature. Para evitar combinacao cartesiana e perda de previsibilidade:

- V1 nao deve explodir simultaneamente dois caminhos independentes no mesmo sheet
- quando houver `clientes[].contratos[].parcelas[]`, a estrategia deve:
  - explodir apenas o caminho configurado como principal
  - serializar os demais arrays como JSON
  - ou criar abas filhas quando `multi_sheet` estiver ativo

### Estrategia de multiplas abas

No modo `multi_sheet`, a exportacao deve produzir:

- uma aba `Resumo` ou `Root`
- abas derivadas para arrays de objetos considerados tabelaveis
- abas auxiliares para arrays filhos de colecoes principais, quando a configuracao permitir

Regras:

- nome da aba deve ser sanitizado, deduplicado e truncado para 31 caracteres
- cada aba deve ter schema proprio e deterministico
- a aba principal deve conter referencias de contexto quando houver desmembramento em varias abas

### Projecao sugerida para V1

- `flatten` para objetos simples e arrays pequenos
- `explode` para uma colecao principal de negocio
- `multi_sheet` para payloads com mais de uma colecao relevante
- `auto` escolhe a estrategia mais segura com base em heuristicas

## 9. API Design

### Endpoint principal

`POST /api/reports/dynamic-json/excel/export`

### Endpoints do fluxo assincrono

- `GET /api/reports/dynamic-json/excel/jobs/{job_uuid}`
- `GET /api/reports/dynamic-json/excel/jobs/{job_uuid}/download`

### Payload de entrada sugerido

```json
{
  "document": {
    "mode": "auto",
    "filename": "clientes.xlsx",
    "title": "Clientes Exportados"
  },
  "export": {
    "strategy": "multi_sheet",
    "explode_paths": ["empresa.contatos"],
    "max_depth": 10,
    "max_rows_per_sheet": 200000,
    "max_columns": 500,
    "delimiter": "; "
  },
  "payload": {
    "empresa": {
      "nome": "Empresa XPTO",
      "segmento": "Logistica",
      "contatos": [
        { "nome": "Maria", "cargo": "Financeiro" },
        { "nome": "Joao", "cargo": "Operacoes" }
      ]
    }
  }
}
```

### Resposta de sucesso sincrona

Status:

`200 OK`

Headers principais:

- `Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet`
- `Content-Disposition: attachment; filename="clientes.xlsx"`
- `X-Document-Id: <uuid>`

Body:

- binario `.xlsx`

### Resposta de sucesso assincrona

Status:

`202 Accepted`

```json
{
  "success": true,
  "mode": "async",
  "job_uuid": "7cb5a5d8-b6f9-4b63-bf27-2f5326b9a622",
  "status": "queued",
  "status_url": "/api/reports/dynamic-json/excel/jobs/7cb5a5d8-b6f9-4b63-bf27-2f5326b9a622",
  "download_url": null
}
```

### Exemplo de erro de validacao

Status:

`422 Unprocessable Entity`

```json
{
  "message": "The given data was invalid.",
  "errors": {
    "payload": [
      "O campo payload deve ser um JSON valido."
    ],
    "export.explode_paths": [
      "A versao inicial suporta apenas um explode path por exportacao."
    ]
  }
}
```

## 10. Estrategia de Processamento

### Modo sincrono

Indicado para:

- payloads pequenos
- ate uma colecao principal
- baixo numero estimado de linhas e colunas

Comportamento:

- processa dentro da mesma request
- retorna arquivo imediatamente

### Modo assincrono

Indicado para:

- payloads grandes
- multiplas abas
- estimativa de linhas ou celulas acima do limite de request

Comportamento:

- cria `job_uuid`
- persiste status em cache ou store temporario
- executa `GenerateExcelJob`
- armazena arquivo em disco configurado

### Modo auto

O modo `auto` deve promover para `async` quando qualquer criterio abaixo for verdadeiro:

- `payload` acima de 512 KB
- estimativa acima de 10 mil linhas
- estimativa acima de 250 mil celulas
- mais de 3 abas projetadas
- mais de um array aninhado com potencial de explosao

### Uso de Jobs

`GenerateExcelJob` deve:

- ser idempotente por `job_uuid`
- marcar estados `queued`, `processing`, `completed`, `failed`
- salvar metadados do arquivo
- reaproveitar padrao similar ao `GenerateDynamicPdfJob`

## 11. Estrategia de Exportacao

### Biblioteca

Adotar `maatwebsite/excel` em versao compativel com Laravel 12 e PHP 8.2. A versao exata deve ser validada no spike tecnico antes da implementacao.

### Abordagem recomendada

- `JsonExcelExport` como export principal
- `WithMultipleSheets` para quando a projecao gerar mais de uma aba
- cada aba implementada por um export proprio, preferencialmente com geracao iteravel para reduzir pico de memoria
- evitar estilos pesados e autosize em V1

### Estrutura das colunas

As colunas devem ser derivadas da projecao tabular, com regras:

- ordem estavel baseada no percurso do payload
- uniao de chaves quando o array de objetos for inconsistente
- campos ausentes exportados como vazio
- colunas tecnicas opcionais em V1.1:
  - `_path`
  - `_row_index`
  - `_parent_key`

### Possivel uso de multiplas abas

Exemplo:

- `Resumo`
- `Empresa_Contatos`
- `Empresa_Contratos`

Trade-off assumido:

- multiplas abas preservam melhor a estrutura
- em contrapartida, tornam o arquivo menos simples para usuarios que esperam uma unica tabela

## 12. Testes

### Estrategia de testes Feature

Local sugerido:

- `tests/Feature/Reports/DynamicExcelEndpointsTest.php`

Cobertura minima:

- exportacao sincrona com payload simples
- exportacao sincrona com objeto aninhado
- exportacao com `explode`
- exportacao com `multi_sheet`
- retorno `422` para payload invalido
- retorno `202` no modo assincrono
- consulta de status do job
- download do arquivo gerado
- expiracao do artefato

### Estrategia de testes Unit

Locais sugeridos:

- `tests/Unit/Service/Reports/JsonTabularProjectionBuilderTest.php`
- `tests/Unit/Service/Reports/ProjectionEstimatorTest.php`
- `tests/Unit/Service/Reports/SheetNameResolverTest.php`
- `tests/Unit/Service/Reports/ExcelValueSanitizerTest.php`

Casos criticos:

- flatten de objetos com mais de um nivel
- explode de array principal com contexto pai
- array de primitivos com delimitador
- array de objetos inconsistente com uniao de colunas
- array dentro de array sem explosao cartesiana
- truncamento e deduplicacao de nome de aba
- escape de formula injection
- promocao correta de `sync` para `async`

### Ferramentas de apoio

- `Storage::fake()` para validar persistencia temporaria
- `Bus::fake()` ou `Queue::fake()` para validar despacho
- mocks do servico de exportacao quando o teste nao precisar inspecionar o binario real
- quando o ambiente usar Sail, validacao via `./vendor/bin/sail test`

## 13. Riscos e Trade-offs

### Limitacoes do Excel

- Excel tem limite real de linhas e colunas
- nomes de abas sao curtos
- arquivos muito grandes degradam abertura no cliente final, mesmo que a API consiga gerar

### Complexidade do JSON

- JSON profundamente aninhado nao tem representacao tabular perfeita
- escolher `flatten` demais perde semantica
- escolher `multi_sheet` demais aumenta complexidade de leitura
- permitir explodir varios arrays simultaneamente causaria explosao cartesiana e memoria excessiva

### Performance

- gerar `.xlsx` e mais custoso do que responder JSON bruto
- estilos, autosize e merge de celulas tornam a exportacao significativamente mais lenta
- uniao de colunas em arrays inconsistentes aumenta custo de varredura do payload

### Dependencia externa

- o projeto ainda nao possui `maatwebsite/excel` no `composer.json`
- sera necessario validar compatibilidade, footprint de memoria e comportamento em fila

### Trade-off principal da V1

A V1 deve priorizar previsibilidade e seguranca operacional, nao fidelidade total da hierarquia original. Quando a estrutura nao puder ser traduzida com seguranca para tabela, o sistema deve serializar o sub-bloco em JSON ou separa-lo em outra aba.

## 14. Roadmap Futuro

- templates salvos de exportacao por dominio
- mapeamento declarativo de colunas por payload
- selecao de campos e ordenacao customizada pelo cliente
- suporte a `.csv` para cargas muito grandes
- suporte a links temporarios assinados para download em storage externo
- enriquecimento com metadados de lineage entre abas pai e filhas
- suporte a exportacao a partir de query direta ou cursor de banco, sem carregar todo o dataset em memoria
- observabilidade com metricas por estrategia, tempo de geracao e volume exportado
- preview do schema antes da geracao do arquivo

## Estrutura Sugerida de Arquivos

```text
app/Http/Controllers/DynamicExcelController.php
app/Http/Requests/Report/DynamicExcelRequest.php
app/Services/Reports/JsonToExcelService.php
app/Services/Reports/JsonTabularProjectionBuilder.php
app/Services/Reports/ProjectionEstimator.php
app/Services/Reports/SheetNameResolver.php
app/Services/Reports/ExcelValueSanitizer.php
app/Services/Reports/DynamicExcelJobStore.php
app/Exports/Reports/JsonExcelExport.php
app/Exports/Reports/Sheets/ProjectionSheetExport.php
app/Repositories/Reports/StoredExcelRepository.php
app/Jobs/GenerateExcelJob.php
tests/Feature/Reports/DynamicExcelEndpointsTest.php
tests/Unit/Service/Reports/JsonTabularProjectionBuilderTest.php
```

## Pendencias de Implementacao

- adicionar dependencia `maatwebsite/excel`
- definir disco padrao e politica de expiracao para arquivos `.xlsx`
- confirmar fila e workers disponiveis em producao
- alinhar naming final da rota com o time de API
- decidir se o reuse do `JsonDocumentNormalizer` atual sera integral ou se havera uma especializacao para projecoes tabulares
