# PRD - Renderizador Dinamico de JSON para PDF

## 1. Overview

Este documento define os requisitos de produto e arquitetura para a feature **Dynamic JSON to PDF Renderer** no backend Laravel existente.

O objetivo e permitir que o frontend envie um payload JSON arbitrario para a API, que o backend processe esse conteudo dinamicamente e gere um PDF legivel, estruturado e consistente, sem depender de um template fixo por tipo de documento.

O fluxo esperado e:

```text
JSON recebido via API -> normalizacao recursiva -> modelo intermediario de layout ->
renderizacao HTML via Blade -> geracao de PDF via Chromium/Browsershot
```

A feature deve ser:

- reutilizavel por multiplos modulos
- segura para ambiente de producao
- escalavel para payloads grandes
- previsivel no layout, mesmo com dados heterogeneos

## 2. Problem Statement

Hoje, a geracao de PDF no sistema segue o padrao de relatorios especificos, com views Blade e regras por tipo de relatorio. Esse modelo funciona bem para documentos conhecidos, mas nao atende cenarios em que o frontend precisa enviar estruturas dinamicas, sem schema rigido e com variacao de profundidade.

Os principais problemas do modelo atual para esse caso sao:

- necessidade de criar uma Blade por tipo de payload
- baixa reutilizacao quando o JSON muda com frequencia
- alto custo de manutencao para documentos variaveis
- dificuldade de suportar objetos aninhados, listas e tabelas heterogeneas de forma generica

Sem uma camada dinamica de processamento, o time tende a criar excecoes e templates ad hoc, aumentando acoplamento e fragilidade.

## 3. Goals & Objectives

### Objetivo principal

Permitir a geracao de PDFs estruturados e legiveis a partir de JSON arbitrario enviado pelo frontend, com baixa necessidade de customizacao por documento.

### Objetivos especificos

- aceitar payloads JSON complexos e aninhados
- transformar a estrutura em um modelo de apresentacao consistente
- identificar automaticamente:
  - objetos como secoes
  - arrays de objetos como tabelas
  - arrays simples como listas
  - valores primitivos como campos formatados
- gerar PDF com layout padrao corporativo e legibilidade adequada
- suportar execucao sincrona para documentos pequenos e assincrona para documentos grandes
- reduzir a necessidade de criar templates manuais para cada novo documento
- isolar a complexidade de parsing em uma camada reutilizavel de dominio

## 4. Non-Goals (Out of Scope)

Esta primeira versao nao deve incluir:

- editor visual de templates no frontend
- drag and drop de componentes de PDF
- engine de template customizado por usuario final
- suporte a CSS arbitrario enviado pelo cliente
- execucao de JavaScript customizado vindo do payload
- merge de PDFs existentes
- OCR, assinatura digital ou certificacao ICP-Brasil
- armazenamento permanente obrigatorio de todos os PDFs gerados
- internacionalizacao completa de layout por idioma

## 5. User Personas

### 1. Desenvolvedor Frontend

Precisa enviar JSON para a API e receber um PDF pronto, sem depender de uma view Blade nova para cada caso.

### 2. Desenvolvedor Backend

Precisa de uma arquitetura clara, extensivel e segura para manter a feature sem proliferar excecoes.

### 3. Analista de Negocio / Operacao

Precisa visualizar documentos em PDF com estrutura legivel, mesmo quando os dados variam entre fluxos.

### 4. Time de Integracoes

Precisa gerar documentos a partir de payloads compostos por diferentes sistemas, sem schema fixo e com possibilidade de campos opcionais.

## 6. Use Cases

### Caso 1. Relatorio operacional generico

O frontend envia um JSON contendo cabecalho, metricas, lista de itens e observacoes. O backend converte esses blocos em secoes, tabela e listas, retornando um PDF.

### Caso 2. Documento de auditoria

Um payload com objetos profundamente aninhados representa entidades, subentidades e historico de eventos. O backend renderiza cada nivel como secoes colapsadas no modelo de leitura do PDF.

### Caso 3. Resumo consolidado multi-origem

Um documento agrega dados de cliente, operacao, financeiro e anexos em um unico JSON. O backend trata esse payload sem depender de uma classe especifica por dominio.

### Caso 4. Exportacao assincrona

O frontend envia um payload grande. A API aceita a requisicao, agenda um job e disponibiliza um endpoint para consulta de status e download posterior.

## 7. Functional Requirements

### Entrada

- O sistema deve aceitar requisicoes `POST` com `Content-Type: application/json`.
- O payload deve aceitar objetos, arrays, valores primitivos e estruturas mistas.
- O cliente deve poder informar metadados opcionais de documento, como titulo, subtitulo, nome do arquivo e modo de execucao.

### Processamento

- O sistema deve validar o payload antes do processamento.
- O sistema deve normalizar o JSON em uma estrutura interna padronizada.
- O sistema deve percorrer o payload de forma recursiva.
- O sistema deve classificar cada nodo como:
  - `section`
  - `table`
  - `list`
  - `field`
  - `empty`
- O sistema deve aplicar regras padrao de formatacao de labels e valores.
- O sistema deve suportar profundidade configuravel de recursao.

### Renderizacao

- O sistema deve gerar HTML a partir de uma Blade generica.
- O sistema deve aplicar layout consistente entre secoes, tabelas, listas e blocos de chave/valor.
- O sistema deve permitir ocultar nodos vazios conforme configuracao.
- O sistema deve permitir quebra de pagina inteligente para tabelas e secoes longas.

### Saida

- O sistema deve retornar o PDF em resposta inline para modo sincrono.
- O sistema deve permitir persistir o PDF temporariamente para modo assincrono.
- O sistema deve retornar metadados da geracao, como tempo de processamento, tamanho do arquivo e identificador da operacao.

## 8. Non-Functional Requirements

- **Seguranca**: sanitizacao de strings, controle de tamanho do payload, bloqueio de HTML arbitrario e protecao contra abuso.
- **Escalabilidade**: suporte a filas para documentos grandes ou concorrencia elevada.
- **Confiabilidade**: tratamento deterministico de payloads invalidos ou inconsistentes.
- **Manutenibilidade**: separacao clara entre parsing, layout e engine de PDF.
- **Observabilidade**: logs estruturados, metricas e rastreabilidade por request/job.
- **Performance**: tempo aceitavel para documentos pequenos em modo sincrono e degradacao controlada para documentos grandes.
- **Compatibilidade**: suporte a payloads JSON validos independentemente do dominio de origem.

## 9. System Architecture (Laravel-based)

### Principios

- manter controller fino
- concentrar transformacao em servicos dedicados
- separar modelo de documento do renderer HTML
- permitir reutilizacao futura por relatorios, exportacoes e outros modulos

### Componentes sugeridos

#### Camada HTTP

- `DynamicPdfController`
- `DynamicPdfRequest`

#### Camada de aplicacao

- `DynamicPdfService`
- `DynamicPdfJobDispatcher`

#### Camada de dominio

- `JsonDocumentNormalizer`
- `JsonNodeClassifier`
- `DocumentLayoutBuilder`
- `ValueFormatter`
- `DocumentSchemaInspector`

#### Camada de renderizacao

- `BladeDocumentRenderer`
- `resources/views/reports/dynamic-json.blade.php`
- partials Blade para `section`, `table`, `list`, `field`

#### Camada de infraestrutura

- `PdfGenerator` com implementacao baseada em Browsershot
- `StoredPdfRepository` para armazenamento temporario
- jobs de fila para geracao assincrona

### Organizacao recomendada de pastas

```text
app/Http/Controllers/DynamicPdfController.php
app/Http/Requests/Report/DynamicPdfRequest.php
app/Services/Reports/DynamicPdfService.php
app/Services/Reports/JsonDocumentNormalizer.php
app/Services/Reports/DocumentLayoutBuilder.php
app/Services/Reports/BladeDocumentRenderer.php
app/Services/Reports/PdfGenerator.php
app/Jobs/GenerateDynamicPdfJob.php
resources/views/reports/dynamic-json.blade.php
resources/views/reports/partials/*.blade.php
```

### Decisao arquitetural

A feature deve ser tratada como uma **capacidade transversal** de renderizacao, e nao como um relatorio pontual. Isso evita que `ReportService` se transforme em um container de excecoes por payload.

## 10. Data Flow (Frontend -> API -> Processing -> PDF)

```text
Frontend
  -> POST /api/reports/dynamic-json/render
  -> API valida metadados e payload
  -> Normalizador converte JSON em arvore de nodos
  -> Layout builder decide componentes visuais
  -> Blade renderer monta HTML final
  -> Browsershot/Chromium gera PDF
  -> API retorna arquivo ou referencia de job
```

### Fluxo sincrono

1. Cliente envia payload pequeno ou medio
2. Backend processa na mesma requisicao
3. API responde `200` com PDF

### Fluxo assincrono

1. Cliente envia payload grande ou solicita modo `async`
2. Backend valida e cria registro de job
3. API responde `202 Accepted`
4. Job gera HTML, PDF e armazena resultado temporario
5. Cliente consulta status
6. Cliente faz download quando pronto

## 11. JSON Processing Strategy (normalization + recursion)

### Objetivo

Transformar qualquer JSON valido em um modelo intermediario previsivel para renderizacao.

### Estrutura intermediaria sugerida

Cada nodo normalizado deve conter:

```json
{
  "type": "section",
  "key": "cliente",
  "label": "Cliente",
  "path": "cliente",
  "depth": 0,
  "children": [],
  "meta": {
    "source_type": "object",
    "is_empty": false
  }
}
```

### Regras de classificacao

- objeto associativo:
  - vira `section`
  - filhos sao processados recursivamente
- array de objetos com chaves relativamente consistentes:
  - vira `table`
- array simples de strings, numeros ou booleanos:
  - vira `list`
- array misto ou inconsistente:
  - vira `section` contendo itens numerados
- valor primitivo:
  - vira `field`
- `null`, array vazio ou objeto vazio:
  - vira `empty`

### Regras de normalizacao

- labels devem ser humanizadas a partir das chaves
- chaves em `snake_case`, `camelCase` e `kebab-case` devem virar texto legivel
- datas devem ser detectadas e formatadas quando houver padrao claro
- booleanos devem virar `Sim` e `Nao`
- `null` deve ser exibido como `Nao informado` ou ocultado, conforme regra do documento
- profundidade maxima deve ser configuravel para prevenir recursion abuse

### Exemplo de entrada

```json
{
  "titulo": "Resumo do Cliente",
  "cliente": {
    "nome": "Empresa XPTO",
    "documento": "12.345.678/0001-99",
    "ativo": true
  },
  "contatos": [
    {
      "nome": "Maria",
      "email": "maria@xpto.com"
    },
    {
      "nome": "Joao",
      "email": "joao@xpto.com"
    }
  ],
  "tags": ["premium", "vip"],
  "observacao": null
}
```

### Exemplo de interpretacao

- `cliente` -> secao
- `contatos` -> tabela
- `tags` -> lista
- `observacao` -> campo vazio

## 12. Rendering Strategy (Blade + layout rules)

### Decisao

Usar Blade como camada de montagem de HTML, com um template principal e partials reutilizaveis por tipo de nodo.

### Regras de layout

- titulo principal no topo, com metadata de geracao
- secoes com hierarquia visual clara
- campos simples em grade de duas colunas quando houver densidade adequada
- tabelas com header fixo, quebra de linha e repeticao de cabecalho entre paginas
- listas com marcadores ou numeracao
- blocos muito profundos com identacao controlada
- destaque visual para labels e separadores de secao

### Regras de legibilidade

- fonte padrao corporativa e segura para PDF
- largura de conteudo otimizada para A4
- espacamento consistente
- controle de overflow em tabelas e textos longos
- quebra de pagina evitando separar titulo de conteudo subsequente

### Fallback visual

Quando um array nao puder ser promovido a tabela de forma segura, ele deve ser renderizado como lista estruturada de itens, preservando legibilidade ao inves de forcar colunas ruins.

## 13. PDF Engine Decision (Chromium vs alternatives)

### Opcao escolhida

**Chromium via Browsershot (Spatie)**.

### Justificativa

- melhor aderencia a HTML/CSS moderno
- melhor suporte a layout complexo, tabelas e estilos
- comportamento mais previsivel para documentos corporativos
- alinhamento com dependencia ja presente no projeto: `spatie/browsershot`
- menor esforco de manutencao em relacao a engines mais limitadas

### Alternativas avaliadas

#### DOMPDF

Vantagens:

- simples de instalar
- leve para cenarios pequenos

Desvantagens:

- limitacoes relevantes de CSS
- pior comportamento com layouts complexos
- menor previsibilidade em tabelas grandes e componentes modernos

#### wkhtmltopdf

Vantagens:

- historicamente usado para HTML -> PDF

Desvantagens:

- stack mais antiga
- manutencao e compatibilidade menos atraentes
- menor aderencia a recursos web modernos

### Decisao final

Adotar Chromium/Browsershot como engine oficial. DOMPDF pode existir apenas como fallback tecnico futuro, nao como engine principal.

## 14. API Design (endpoints, payload examples, responses)

### Endpoints propostos

#### 1. Geracao sincrona ou despacho assincrono

`POST /api/reports/dynamic-json/render`

#### 2. Consulta de status do job

`GET /api/reports/dynamic-json/jobs/{job_uuid}`

#### 3. Download do PDF gerado

`GET /api/reports/dynamic-json/jobs/{job_uuid}/download`

### Payload sugerido

```json
{
  "document": {
    "title": "Resumo Consolidado",
    "subtitle": "Cliente e Operacoes",
    "filename": "resumo-consolidado.pdf",
    "mode": "auto",
    "locale": "pt-BR",
    "hide_empty": true
  },
  "payload": {
    "cliente": {
      "nome": "Empresa XPTO",
      "cnpj": "12.345.678/0001-99",
      "ativo": true
    },
    "usuarios": [
      {
        "nome": "Maria",
        "perfil": "Admin"
      },
      {
        "nome": "Joao",
        "perfil": "Operador"
      }
    ],
    "observacoes": [
      "Contrato vigente",
      "Sem pendencias"
    ]
  }
}
```

### Regras do campo `mode`

- `sync`: forca processamento sincrono
- `async`: forca job assincrono
- `auto`: backend decide com base em tamanho e complexidade

### Resposta de sucesso sincrona

`200 OK`

Headers:

- `Content-Type: application/pdf`
- `Content-Disposition: inline; filename="resumo-consolidado.pdf"`
- `X-Document-Id: <uuid>`

### Resposta de aceite assincrono

```json
{
  "success": true,
  "mode": "async",
  "job_uuid": "2f3d0f04-2e95-4e6c-b5cb-8a61f8d5aa11",
  "status": "queued",
  "status_url": "/api/reports/dynamic-json/jobs/2f3d0f04-2e95-4e6c-b5cb-8a61f8d5aa11",
  "download_url": null
}
```

### Resposta de status

```json
{
  "success": true,
  "job_uuid": "2f3d0f04-2e95-4e6c-b5cb-8a61f8d5aa11",
  "status": "completed",
  "file": {
    "filename": "resumo-consolidado.pdf",
    "size_bytes": 284221,
    "expires_at": "2026-04-08T18:00:00Z"
  },
  "download_url": "/api/reports/dynamic-json/jobs/2f3d0f04-2e95-4e6c-b5cb-8a61f8d5aa11/download"
}
```

## 15. Validation & Security (payload limits, sanitization, risks)

### Validacoes obrigatorias

- payload JSON deve ser valido
- objeto raiz deve conter `payload`
- `document.title` opcional com limite de tamanho
- `document.filename` deve ser sanitizado
- `document.mode` deve aceitar apenas `sync`, `async`, `auto`
- profundidade maxima de nesting deve ser validada
- quantidade maxima de nodos deve ser controlada
- tamanho maximo do request body deve ser configurado

### Limites recomendados iniciais

- payload bruto maximo: `2 MB` em modo sincrono
- payload bruto maximo: `10 MB` em modo assincrono
- profundidade maxima: `10`
- numero maximo de nodos processados: `10.000`
- numero maximo de linhas por tabela renderizada: configuravel, com truncamento controlado ou quebra em blocos

### Sanitizacao

- escapar HTML de todos os valores por padrao
- nao interpretar tags HTML vindas do cliente
- remover caracteres de controle problematicos quando necessario
- sanitizar nome do arquivo para evitar path injection

### Riscos de seguranca

- denial of service por payload excessivo
- recursion abuse por nesting profundo
- consumo exagerado de memoria em arrays gigantes
- uso indevido do endpoint para gerar documentos em massa

### Mitigacoes

- rate limiting
- autenticacao via `auth:sanctum` em ambiente protegido
- quotas por usuario ou tenant, se aplicavel
- processamento assincrono acima de thresholds definidos
- timeout explicito na geracao
- logs com flags de payload suspeito

## 16. Performance Considerations (queues, async generation, large files)

### Estrategia

O sistema deve operar em dois modos:

- **sincrono** para payloads pequenos e resposta imediata
- **assincrono** para payloads grandes, alto custo de renderizacao ou pico de concorrencia

### Heuristicas sugeridas para `auto`

Migrar para `async` quando um ou mais criterios forem atendidos:

- payload acima de determinado tamanho em bytes
- numero de nodos acima do limite sincrono
- profundidade acima do recomendado
- arrays grandes com muitas colunas
- estimativa de HTML acima de limiar seguro

### Otimizacoes tecnicas

- gerar modelo intermediario uma unica vez
- evitar recomputar classificacao de nodos
- usar partials Blade leves e previsiveis
- armazenar PDF em disco ou S3 temporario para download posterior
- usar workers dedicados para PDFs em ambientes com alto volume

## 17. Error Handling

### Categorias de erro

#### 1. Erro de validacao

Exemplo:

- JSON invalido
- `mode` invalido
- profundidade acima do permitido

Resposta:

`422 Unprocessable Entity`

```json
{
  "success": false,
  "code": "VALIDATION_ERROR",
  "message": "Payload invalido para geracao de PDF.",
  "errors": {
    "payload": [
      "A profundidade maxima permitida e 10."
    ]
  }
}
```

#### 2. Erro de processamento

Exemplo:

- falha ao normalizar estrutura inesperada
- falha ao montar HTML

Resposta:

`400` ou `500`, conforme origem

#### 3. Erro de infraestrutura

Exemplo:

- Chromium indisponivel
- timeout do job
- falha de escrita no storage

Resposta:

`500 Internal Server Error`

### Diretrizes

- retornar erros estruturados e rastreaveis
- incluir `request_id` e `job_uuid` quando houver
- nao expor stack trace ao cliente
- manter detalhes tecnicos completos apenas em logs internos

## 18. UX Considerations (PDF readability, structure, fallback cases)

Mesmo sendo uma feature backend, a experiencia do usuario final com o PDF e central.

### Regras de UX do documento

- o titulo deve deixar claro o contexto do documento
- a ordem visual deve seguir a ordem do payload, salvo regras explicitas
- tabelas devem ser preferidas apenas quando melhorarem leitura
- campos vazios devem ser ocultados quando `hide_empty = true`
- blocos grandes devem ser divididos em secoes com subtitulo
- textos extensos devem quebrar corretamente
- listas e tabelas devem preservar clareza em A4

### Casos de fallback

- arrays inconsistentes devem virar lista estruturada
- chaves tecnicas pouco amigaveis devem ser humanizadas
- quando nao houver conteudo renderizavel util, o PDF deve exibir um estado claro de "Nenhum dado relevante encontrado"

## 19. Edge Cases (deep nesting, inconsistent arrays, null values)

O sistema deve lidar explicitamente com:

- nesting profundo acima do esperado
- arrays vazios
- objetos vazios
- arrays com objetos de chaves diferentes
- arrays com mistura de objeto, string, numero e booleano
- valores `null`
- strings muito longas sem espaco
- valores binarios, blobs ou base64 excessivo
- chaves duplicadas por normalizacao visual semelhante
- dados com caracteres especiais ou encoding irregular

### Regras recomendadas

- arrays inconsistentes nao devem quebrar o processo
- base64 grande nao deve ser expandido no PDF por padrao
- strings gigantes podem ser truncadas visualmente com indicacao
- nesting acima do limite deve falhar com erro de validacao claro

## 20. Observability (logs, metrics)

### Logs estruturados

Registrar ao menos:

- `request_id`
- `job_uuid`
- modo de execucao
- tamanho do payload
- total de nodos
- profundidade maxima encontrada
- tempo de normalizacao
- tempo de render HTML
- tempo de geracao do PDF
- status final
- motivo da falha, quando houver

### Metricas sugeridas

- quantidade de PDFs gerados por periodo
- tempo medio de geracao sincrona
- tempo medio de fila e processamento assincrono
- taxa de erro por causa
- distribuicao de tamanho de payload
- taxa de fallback de tabela para lista

## 21. Success Metrics (KPIs)

- `p95` de geracao sincrona abaixo de `4s` para payloads dentro do perfil suportado
- taxa de sucesso de geracao acima de `99%` para payloads validos
- menos de `2%` de falhas por limite de layout em payloads homologados
- reducao no numero de templates especificos criados manualmente para novos documentos
- tempo de entrega de novos documentos dinamicos significativamente menor do que o fluxo de template dedicado

## 22. Risks & Mitigations

### Risco 1. Layout ruim para estruturas heterogeneas

Mitigacao:

- modelo intermediario forte
- fallback automatico de tabela para lista
- regras visuais padronizadas e previsiveis

### Risco 2. Sobrecarga de CPU e memoria

Mitigacao:

- thresholds de `sync` vs `async`
- rate limiting
- limites de payload e nodos
- workers dedicados

### Risco 3. Acoplamento com uma unica engine

Mitigacao:

- encapsular geracao em `PdfGenerator`
- manter interface desacoplada da implementacao concreta

### Risco 4. Crescimento desordenado da feature

Mitigacao:

- separar feature em servicos especificos
- evitar logica de parsing em controller ou Blade
- documentar regras de classificacao e layout

### Risco 5. Baixa previsibilidade com dados malformados

Mitigacao:

- validacao preventiva
- logging detalhado
- respostas de erro consistentes

## 23. Future Improvements

- suporte a temas visuais por contexto de negocio
- suporte a configuracoes declarativas de layout por payload
- cache de PDFs para payloads repetidos
- suporte a cabecalho e rodape customizaveis por modulo
- exportacao em outros formatos, como HTML ou DOCX
- assinatura digital posterior ao PDF
- preview HTML antes da geracao final
- definicao de regras por schema conhecido, mantendo fallback generico

## Recomendacao de Implementacao

Para a primeira entrega de producao, recomenda-se:

1. entregar o pipeline generico com layout unico e modo `sync` + `async`
2. limitar escopo a JSON textual e estrutural, sem HTML customizado
3. isolar a normalizacao em servico proprio com cobertura de testes unitarios
4. adicionar testes feature para payload simples, complexo, invalido e grande
5. instrumentar logs e metricas desde a primeira versao

## Resumo Executivo

Esta feature cria uma capacidade central do sistema para transformar JSON arbitrario em PDF de forma segura, legivel e escalavel. A decisao por Laravel + Blade + Chromium/Browsershot entrega um caminho pragmatico, alinhado ao stack atual, com baixa friccao de implementacao e boa qualidade visual.

A principal decisao de produto e tratar a entrada como uma **arvore de dados generica**, convertida para um **modelo intermediario de layout**, em vez de tentar renderizar o JSON bruto diretamente. Isso aumenta previsibilidade, testabilidade e capacidade de evolucao do recurso em ambiente real de producao.
