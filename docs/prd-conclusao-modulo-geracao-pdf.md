# PRD - Conclusao do Modulo de Geracao de PDF Dinamico

## 1. Objetivo

Este documento define o que ainda e necessario para considerar o modulo de geracao dinamica de PDF como **concluido para uso real**, indo alem do fluxo tecnico basico ja implementado.

O foco deste PRD nao e desenhar a feature do zero, e sim fechar a lacuna entre:

- modulo funcional em desenvolvimento
- modulo pronto para operacao, suporte e evolucao controlada

## 2. Contexto

O projeto ja possui uma implementacao funcional para:

- recepcao de JSON via API
- normalizacao recursiva do payload
- classificacao estrutural dos nodos
- transformacao do documento em layout renderizavel
- renderizacao HTML via Blade
- geracao de PDF via Browsershot/Chromium
- execucao sincrona e assincrona
- armazenamento temporario do arquivo gerado
- consulta de status e download no fluxo async

Tambem ja existem testes unitarios e feature tests cobrindo o pipeline principal.

Apesar disso, ainda e necessario fechar aspectos de:

- produto
- operacao
- confiabilidade
- observabilidade
- seguranca
- experiencia de uso
- prontidao para producao

## 3. Definicao de Pronto

O modulo sera considerado concluido quando atender simultaneamente aos seguintes criterios:

1. Gera PDF corretamente nos modos `sync` e `async` em ambiente real.
2. Possui contrato de API estavel e documentado.
3. Tem limites operacionais definidos para payload, tempo e expiracao.
4. Possui rastreabilidade adequada de falhas e metricas basicas.
5. Tem comportamento previsivel para erros, expiracao e indisponibilidade de worker.
6. Possui checklist operacional para deploy e suporte.
7. Tem cobertura minima de testes para cenarios criticos e regressao.

## 4. Estado Atual

### Ja implementado

- Rotas:
  - `POST /api/reports/dynamic-json/render`
  - `GET /api/reports/dynamic-json/jobs/{job_uuid}`
  - `GET /api/reports/dynamic-json/jobs/{job_uuid}/download`
- Controller fino
- Request validation
- Service orchestration
- Job de fila
- Normalizador de documento JSON
- Classificador e inspetor de schema
- Builder de layout
- Renderer Blade recursivo
- Gerador de PDF com Browsershot
- Storage temporario
- Testes unitarios e feature para os principais fluxos

### Ainda pendente para conclusao do modulo

- documentacao formal da API para consumidores
- padronizacao final de respostas de erro
- observabilidade operacional
- politicas claras de expiracao e limpeza
- checklist de deploy e runbook
- testes de integracao de infraestrutura real
- tratamento mais explicito de falhas de worker, Chrome e timeout
- validacao de capacidade e limites para payloads maiores

## 5. Problema a Resolver

Hoje o modulo ja funciona, mas ainda depende de conhecimento tecnico do time para uso seguro e manutencao. Sem um fechamento formal:

- o frontend pode usar o contrato de forma inconsistente
- o time pode ter dificuldade para diagnosticar falhas em producao
- o comportamento em erros operacionais pode ficar ambiguo
- o modulo pode ser considerado "pronto" sem estar operacionalmente maduro

## 6. Metas

### Meta principal

Concluir o modulo de geracao dinamica de PDF com qualidade suficiente para ser tratado como componente reutilizavel de plataforma no backend.

### Metas especificas

- estabilizar o contrato HTTP
- formalizar o comportamento de sucesso e falha
- garantir operacao de fila e download de forma previsivel
- documentar configuracao de ambiente
- melhorar a clareza do comportamento para usuarios do endpoint
- preparar o modulo para troubleshooting e suporte

## 7. Nao Objetivos

Nao fazem parte da conclusao desta etapa:

- editor visual de templates
- customizacao de tema por cliente
- assinatura digital
- merge de multiplos PDFs
- versionamento de layouts por usuario
- armazenamento permanente de documentos
- UI de acompanhamento de jobs no frontend

## 8. Personas

### Desenvolvedor Frontend

Precisa saber exatamente:

- como chamar `sync` e `async`
- quando usar cada modo
- como interpretar status e erros

### Desenvolvedor Backend

Precisa:

- manter o modulo com seguranca
- diagnosticar falhas com rapidez
- evoluir o renderer sem quebrar consumidores

### Time de DevOps / Infra

Precisa:

- configurar queue worker
- garantir disponibilidade do Chromium
- acompanhar falhas de job e timeout

### Usuario interno / Operacao

Espera que:

- PDFs sejam gerados sem comportamento imprevisivel
- status de processamento seja confiavel
- downloads expirados tenham retorno claro

## 9. Escopo de Conclusao

### 9.1 Contrato de API

Necessario:

- documentar payloads suportados
- documentar metadados aceitos em `document`
- documentar respostas de `200`, `202`, `404`, `409`, `410` e `422`
- documentar diferenca entre `sync`, `async` e `auto`
- documentar cabecalhos relevantes para resposta PDF

Entregas:

- documento tecnico em `docs/`
- exemplos para Postman
- colecao exportavel opcional

### 9.2 Fluxo Sincrono

Necessario:

- validar resposta PDF real em ambiente local e homologacao
- documentar limite recomendado para uso do `sync`
- validar comportamento de timeout e PDF vazio

Critério de aceite:

- `POST render` com `mode=sync` retorna `200` e `application/pdf`
- tempo medio aceitavel para payload pequeno

### 9.3 Fluxo Assincrono

Necessario:

- documentar dependencia de worker ativo
- definir comportamento oficial de status:
  - `queued`
  - `processing`
  - `completed`
  - `failed`
- validar expiracao do download
- validar mensagens claras quando o arquivo nao existe mais

Critério de aceite:

- job muda de `queued` para `completed` com worker ativo
- `download_available` reflete a existencia real do arquivo
- `download` retorna `410` quando o arquivo expirou

### 9.4 Validacao e Seguranca

Necessario:

- revisar limite maximo de payload
- revisar limites de `max_depth` e `max_nodes`
- garantir que strings sigam sanitizacao consistente
- impedir HTML arbitrario no documento final
- validar comportamento com JSON malformado e arrays inconsistentes

Critério de aceite:

- payloads invalidos retornam `422`
- payloads excessivos falham com mensagem clara
- nenhum valor do payload e injetado como HTML executavel

### 9.5 Infraestrutura de PDF

Necessario:

- formalizar uso de `BROWSERSHOT_CHROME_PATH`
- formalizar `BROWSERSHOT_TIMEOUT`
- validar binario do Chrome no ambiente alvo
- validar dependencias do container para Browsershot

Critério de aceite:

- geracao funciona localmente, em homologacao e em container de producao
- erro de engine indisponivel retorna falha rastreavel

### 9.6 Armazenamento e Expiracao

Necessario:

- definir politica oficial de expiracao
- definir limpeza de PDFs expirados
- definir se a limpeza sera:
  - passiva, por verificacao de expiracao no acesso
  - ativa, por comando agendado

Recomendacao:

- manter expiracao de 24 horas na primeira versao
- adicionar limpeza ativa por schedule em etapa de conclusao

Critério de aceite:

- arquivos expirados nao ficam disponiveis para download
- existe rotina conhecida para limpeza de artefatos antigos

### 9.7 Observabilidade

Necessario:

- logar inicio e fim de geracao
- logar job UUID
- logar modo de execucao
- logar duracao da geracao
- logar tamanho do payload e do PDF gerado
- logar falhas com categoria

Metricas minimas recomendadas:

- quantidade de PDFs gerados por modo
- tempo medio de geracao
- taxa de falha por causa
- tamanho medio do PDF
- numero de jobs expirados

Critério de aceite:

- uma falha de geracao pode ser localizada por `job_uuid` ou request

### 9.8 Tratamento de Erros

Necessario padronizar:

- payload invalido
- job nao encontrado
- job ainda nao concluido
- arquivo expirado
- falha de fila
- falha de renderizacao Blade
- falha de Browsershot
- timeout

Recomendacao:

- centralizar mensagens em contrato consistente
- incluir `success`, `message`, `job_uuid`, `status` quando aplicavel

### 9.9 Testes de Conclusao

Necessario manter ou adicionar:

- testes unitarios de normalizacao
- testes unitarios de classificacao
- testes de feature para:
  - JSON simples
  - JSON aninhado
  - JSON invalido
  - fluxo async completo
- testes de erro para:
  - download expirado
  - job inexistente
  - falha do gerador de PDF
  - `mode=auto` com threshold

## 10. Requisitos Funcionais Finais

O modulo concluido deve:

- aceitar JSON arbitrario valido
- classificar estrutura automaticamente
- renderizar PDF legivel e consistente
- retornar PDF inline em `sync`
- permitir acompanhamento e download em `async`
- informar status preciso do job
- sinalizar indisponibilidade de download com clareza
- funcionar com configuracao documentada de worker e Chromium

## 11. Requisitos Nao Funcionais Finais

- Seguranca: sanitizacao e limites de entrada
- Performance: resposta razoavel em `sync` e escalabilidade em `async`
- Confiabilidade: idempotencia basica no job
- Operabilidade: setup de fila e Chrome documentado
- Observabilidade: logs e identificadores rastreaveis
- Manutenibilidade: sem logica duplicada entre controller, service e job

## 12. Dependencias

### Tecnicas

- Laravel queue funcional
- tabela `jobs` migrada
- worker ativo para `async`
- Chrome/Chromium acessivel ao Browsershot
- filesystem configurado para armazenamento temporario

### Operacionais

- documentacao de uso
- runbook para suporte
- ambiente de homologacao com fila ativa

## 13. Riscos e Mitigacoes

### Risco 1. Worker nao iniciado

Impacto:

- jobs ficam presos em `queued`

Mitigacao:

- documentar obrigatoriedade do `queue:work`
- criar healthcheck operacional simples

### Risco 2. Chromium indisponivel

Impacto:

- job falha na geracao do PDF

Mitigacao:

- validar `BROWSERSHOT_CHROME_PATH`
- logar falha da engine com clareza

### Risco 3. Payload muito grande ou profundo

Impacto:

- timeout ou estouro de memoria

Mitigacao:

- manter limites de tamanho, profundidade e quantidade de nodos
- redirecionar automaticamente para `async` quando apropriado

### Risco 4. Acumulo de arquivos temporarios

Impacto:

- crescimento desnecessario de storage

Mitigacao:

- expiracao definida
- limpeza ativa agendada

## 14. Plano de Entrega

### Fase 1. Fechamento de contrato

- revisar e documentar endpoints
- documentar payloads
- documentar respostas

### Fase 2. Fechamento operacional

- validar `.env`
- validar worker
- validar Chrome/Browsershot
- criar runbook

### Fase 3. Fechamento de robustez

- completar testes de erro
- adicionar logs estruturados
- validar expiracao e limpeza

### Fase 4. Go-live interno

- homologacao com payload real
- checklist de smoke test
- aceite tecnico final

## 15. Criterios de Aceite Final

O modulo sera considerado concluido quando:

1. `sync` funcionar com PDF real em homologacao.
2. `async` funcionar com worker real e download posterior.
3. As variaveis de ambiente obrigatorias estiverem documentadas.
4. O contrato HTTP estiver documentado para frontend.
5. Os principais estados e erros estiverem cobertos por teste.
6. Houver procedimento claro para operar, diagnosticar e limpar artefatos.

## 16. Checklist Objetivo de Conclusao

### Produto

- [ ] Documentar contrato final dos endpoints
- [ ] Documentar exemplos de uso no Postman

### Backend

- [ ] Padronizar respostas de erro finais
- [ ] Validar `mode=auto` com threshold real
- [ ] Cobrir expiracao de download com teste
- [ ] Cobrir job inexistente com teste
- [ ] Cobrir falha da engine PDF com teste

### Infra

- [ ] Validar worker em ambiente de homologacao
- [ ] Validar Chromium no ambiente alvo
- [ ] Validar path e timeout no `.env`

### Operacao

- [ ] Criar runbook de uso e troubleshooting
- [ ] Definir limpeza de artefatos expirados
- [ ] Definir monitoramento minimo

## 17. Proxima Acao Recomendada

O proximo passo mais valioso para concluir o modulo e abrir uma etapa final com tres entregas objetivas:

1. documentacao oficial da API e do setup operacional
2. testes faltantes de erro e expiracao
3. rotina de limpeza e logs estruturados para jobs PDF

Com isso, o modulo deixa de ser apenas funcional e passa a ser tratavel como componente pronto para uso recorrente no sistema.
