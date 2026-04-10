# PRD: Sistema Interno de Envio de E-mails em Massa

## 1. Resumo Executivo

Será construído um módulo interno de campanhas e notificações por e-mail dentro da aplicação Laravel existente, usando SMTP próprio, Redis e filas assíncronas.

Esse módulo é necessário para substituir envios manuais ou pouco controlados, reduzir custo com ferramentas externas e dar previsibilidade operacional sobre volume, status, falhas, descadastro e supressão.

Impacto esperado:

- padronizar o envio de campanhas para listas de contatos
- melhorar entregabilidade com throttling e boas práticas técnicas
- dar rastreabilidade ponta a ponta por campanha, contato e tentativa
- preparar a base para crescer além de 800 e-mails por campanha sem reescrever a solução
- permitir reutilização do mesmo núcleo de envio por outros módulos da aplicação
- isolar tráfego transacional de campanhas para proteger fluxos críticos da operação

## 2. Problema

Dores atuais:

- envio manual ou semi-manual
- falta de controle de quem recebeu e quem falhou
- dificuldade para repetir campanhas com segurança
- ausência de fila e de limitação de taxa
- risco de reenvio duplicado para o mesmo contato

Riscos atuais:

- SMTP bloqueado por excesso de volume em curto período
- queda de reputação do domínio
- entradas em spam por falta de aquecimento e controle
- falta de descadastro confiável
- ausência de histórico para auditoria e suporte
- impacto de campanhas sobre e-mails transacionais se houver fila compartilhada
- burst de múltiplos workers causando comportamento de thundering herd

## 3. Objetivos e Métricas de Sucesso

Objetivos:

- enviar campanhas e notificações em massa com confiabilidade
- controlar ritmo de envio por lote e por janela de tempo
- registrar status por destinatário
- impedir duplicidade de envio na mesma campanha
- respeitar descadastro e lista de supressão
- disponibilizar um módulo reutilizável para outros fluxos internos que precisem disparar e-mails em lote

Métricas de sucesso:

- taxa de aceite SMTP por campanha maior ou igual a 97%
- taxa de falha imediata menor que 3%
- tempo de envio de 800 e-mails em até 20 minutos no modo padrão
- zero duplicidade para o mesmo `campaign_id + recipient_email`
- 100% dos descadastros respeitados em campanhas futuras
- 100% das tentativas de envio registradas em log
- reprocessamento seguro após falha de worker ou reinício
- zero impacto perceptível de campanhas sobre filas transacionais
- visibilidade de métricas por domínio de destino

## 4. Usuários

### Admin

- configura remetentes, limites, templates e parâmetros do módulo
- consulta logs operacionais e falhas

### Marketing

- cria campanhas
- importa contatos
- seleciona template
- agenda ou dispara envio
- acompanha status agregado

### Operações

- monitora filas, falhas, bounce e supressões
- reprocessa campanha pausada ou parcialmente falha
- exporta resultados

## 5. Funcionalidades Principais

### Criação de campanhas

- criar campanha com nome interno, assunto, remetente, template e conteúdo
- definir tipo: campanha promocional ou notificação operacional
- salvar rascunho, agendar, iniciar, pausar, cancelar e concluir
- exibir contagem prevista de destinatários válidos antes do envio

### Importação de contatos

- importação por CSV
- cadastro manual de contatos
- normalização de e-mail e remoção de duplicados
- validação de formato de e-mail
- marcação de origem da lista e data de importação

### Templates de e-mail

- CRUD de templates
- suporte a assunto e corpo HTML
- suporte a placeholders simples
- pré-visualização antes do envio
- versionamento simples por template ou cópia no momento da campanha

### Envio baseado em fila

- toda campanha deve gerar jobs assíncronos
- um job de orquestração cria jobs de entrega em lotes
- workers consomem fila dedicada de e-mail
- idempotência por destinatário e campanha
- granularidade padrão: `1 e-mail = 1 job`
- campanhas não podem compartilhar fila de execução com e-mails transacionais
- permitir escalabilidade independente por tipo de fila

### Prioridade de filas

- fila `mail-transactional` para e-mails críticos e transacionais
- fila `mail-campaign-send` para entrega de campanhas
- fila `mail-campaign-dispatch` para preparação e despacho de campanhas
- workers devem ser separados por fila e prioridade
- campanhas nunca devem consumir capacidade reservada para tráfego transacional

### Controle de taxa

- configuração de limite por minuto
- envio em batches pequenos
- delay incremental entre lotes
- rate limit central usando Redis
- possibilidade de perfis por ambiente ou por remetente
- controle por domínio de destino
- controle por campanha
- controle global por ambiente
- uso de token bucket ou estratégia equivalente
- jitter nos retries e reagendamentos para evitar sincronização de picos

### Retentativas

- retry automático para falhas transitórias
- não repetir envio para erros permanentes de endereço inválido
- backoff exponencial curto
- registro do motivo da falha em cada tentativa
- classificação explícita entre erro temporário e erro permanente
- uso de SMTP status codes, timeout e erros de conexão para decisão de retry
- supressão imediata para falhas permanentes elegíveis

### Logs e rastreamento

- histórico por campanha
- status por destinatário
- registro de tentativas, falhas, retries e entrega aceita pelo SMTP
- painel com totais: pendente, enviado, falhou, bounce, descadastrado, suprimido
- `correlation_id` por campanha
- logs estruturados em JSON
- rastreio por campanha, destinatário e domínio
- histórico completo de tentativas por e-mail

### Descadastro

- link único de unsubscribe por destinatário
- página simples de confirmação
- bloqueio de novos envios promocionais para contatos descadastrados
- notificações transacionais podem ter tratamento separado conforme regra de negócio

### Lista de supressão

- bloquear envios para e-mails com bounce permanente, inválidos ou descadastrados
- motivo de supressão registrado
- consulta antes de enfileirar e antes de enviar
- reativação apenas por ação administrativa controlada
- registrar origem da supressão: SMTP, unsubscribe, importação ou operação manual

### Módulo reutilizável de envio

- o núcleo de envio não deve ficar acoplado à tela de campanhas
- a lógica de orquestração deve ser exposta por service interno reutilizável
- campanhas devem ser apenas um caso de uso consumidor desse módulo
- outros domínios devem poder reutilizar o serviço para notificações em lote no futuro
- o contrato do módulo deve aceitar remetente, assunto, template/conteúdo, lista de destinatários e metadados de rastreio

### Proteção contra envio acidental em massa

- limite máximo configurável por campanha
- confirmação adicional quando a campanha exceder um limiar configurável de destinatários
- modo `dry-run` para validar destinatários, supressões e volume sem enviar e-mails
- preview da quantidade final por domínio antes do disparo real

### Snapshot imutável de template

- assunto e conteúdo devem ser congelados no momento em que a campanha entra em estado pronto para envio
- alterações futuras em templates não podem modificar campanhas já criadas ou agendadas
- o envio deve usar snapshot persistido da campanha, não leitura dinâmica do template original

## 6. Fluxos de Usuário

### Fluxo: criar campanha -> importar contatos -> enviar -> acompanhar status

1. Usuário cria campanha em rascunho.
2. Seleciona template e ajusta assunto/conteúdo.
3. Importa contatos via CSV ou seleção manual.
4. Sistema congela snapshot do template e do conteúdo da campanha.
5. Sistema valida contatos, remove duplicados, detecta domínio, aplica supressão e calcula limites.
6. Usuário revisa contagem final, volume por domínio e eventuais bloqueios.
7. Se o volume exceder limite de segurança, o sistema exige confirmação adicional.
8. Usuário agenda, executa em `dry-run` ou dispara envio real.
9. Sistema cria jobs de dispatch e jobs individuais de envio.
10. Workers enviam respeitando rate limit global, por campanha e por domínio.
11. Usuário acompanha progresso e resultados por campanha.
12. Sistema marca campanha como concluída quando não houver pendências.

### Fluxo: descadastro

1. Destinatário recebe e-mail com link de unsubscribe.
2. Link identifica campanha e e-mail por token assinado.
3. Usuário confirma descadastro.
4. Sistema grava opt-out em supressão.
5. Próximas campanhas promocionais ignoram esse destinatário.

### Fluxo: bounce

1. SMTP aceita o envio ou retorna erro imediato.
2. Erros permanentes imediatos geram falha e supressão.
3. Bounces posteriores são capturados por caixa de retorno dedicada quando disponível.
4. Sistema associa bounce ao destinatário e atualiza supressão.

## 7. Arquitetura Técnica

### Diretriz arquitetural

O sistema deve ser implementado como um módulo reutilizável da aplicação, preferencialmente centrado em services e jobs, e não como lógica espalhada em controllers.

Estratégia recomendada:

- camada de produto: campanhas, telas, importações e acompanhamento
- camada de domínio reutilizável: serviço de envio, validação, supressão, throttling e rastreio
- camada de infraestrutura: SMTP, Redis, queue, Supervisor e persistência

O módulo deve poder ser consumido por:

- campanhas de marketing
- notificações operacionais em lote
- futuras rotinas automatizadas

Princípios adicionais:

- `BulkEmailService` deve ser totalmente desacoplado do domínio de campanhas
- campanhas são apenas um consumidor do serviço
- o serviço deve ser reutilizável sem dependência de UI, controller ou fluxo específico
- regras de throttling, supressão, retry e tracking devem viver no módulo reutilizável

Componentes Laravel:

- `CampaignController` para gestão de campanhas
- `TemplateController` para templates
- `RecipientImportController` para importação
- `UnsubscribeController` para descadastro público
- `CampaignService` para regras de produto e orquestração da campanha
- `RecipientImportService` para parsing e validação
- `BulkEmailService` como fachada principal reutilizável do módulo
- `SuppressionService` para bloqueios por bounce, inválido e unsubscribe
- `EmailThrottleService` para rate limit centralizado
- `DeliveryTrackingService` para atualização de status e tentativas
- `DispatchCampaignJob` para orquestração
- `SendCampaignBatchJob` para criar jobs individuais da campanha
- `SendEmailJob` para entrega individual
- `Mailables` para composição da mensagem
- `Commands` agendados para reconciliar bounce e limpar filas antigas
- `CampaignConcurrencyService` para controle de concorrência por campanha via Redis
- `DomainRateLimitService` para políticas por domínio
- `DeliveryErrorClassifierService` para classificar erros temporários e permanentes

Responsabilidades esperadas do `BulkEmailService`:

- receber um payload padronizado de envio
- validar elegibilidade dos destinatários
- aplicar supressão antes de enfileirar
- persistir destinatários e status iniciais
- disparar jobs de envio
- expor resultado operacional para campanhas e outros módulos
- desacoplar regra de negócio de campanha da lógica de transporte e fila

Contrato esperado do serviço:

- dados do remetente
- assunto
- template ou corpo renderizado
- lista de destinatários
- tipo do envio
- metadados opcionais
- referência do contexto de origem, como campanha ou rotina

Uso de Redis:

- driver de queue
- rate limiting distribuído
- lock para evitar disparo concorrente da mesma campanha
- controle de janelas de envio por minuto
- token bucket ou estrutura equivalente para throughput
- tokens de concorrência por campanha
- contadores e métricas operacionais por domínio

Estrutura de filas:

- fila `mail-transactional`
- fila `mail-campaign-dispatch`
- fila `mail-campaign-send`
- fila `mail-campaign-retry`
- fila `mail-bounce-process`

Regras de prioridade:

- `mail-transactional` é de alta prioridade
- `mail-campaign-send` é de baixa prioridade
- `mail-campaign-dispatch` prepara envios, mas não deve competir com transacionais
- campanhas não podem impactar envios transacionais
- escalabilidade de workers deve ser independente por fila

Workers:

- executados via Supervisor
- quantidade inicial sugerida: 1 worker de dispatch, 2 a 4 workers de send e 1 ou mais workers dedicados para transacional
- configuração ajustável por ambiente
- reinício controlado em deploy
- workers dedicados para `mail-transactional`
- workers dedicados para `mail-campaign-send`
- possibilidade de aumentar apenas o pool da fila necessária
- limites por worker para evitar saturação do SMTP

Integração SMTP:

- uso do mailer padrão do Laravel com credenciais SMTP do servidor
- remetente dedicado para campanhas
- `Return-Path` e caixa de bounce dedicados quando possível
- DKIM, SPF e DMARC como pré-requisito operacional

Estratégia de rate limiting:

- limite configurável, ex.: 60 e-mails por minuto no início
- jobs consultam Redis antes de enviar
- se limite for atingido, job é reagendado com delay curto
- permitir configuração por campanha ou por remetente no futuro
- aplicar controle simultâneo por:
  - minuto global
  - campanha
  - domínio
  - worker
- utilizar token bucket ou estratégia equivalente para previsibilidade de throughput
- aplicar jitter no retry e no reagendamento para evitar rajadas sincronizadas
- manter perfis por domínio, como Gmail e Outlook, com limites distintos quando necessário

Estratégia de envio:

- campanha gera destinatários elegíveis
- destinatários são persistidos antes do envio
- cada destinatário recebe estado próprio
- ação de envio deve ser idempotente
- antes de enviar, sistema revalida supressão e status da campanha
- o fluxo de campanha deve delegar o envio ao `BulkEmailService`, sem concentrar a lógica de entrega no módulo de campanha
- a unidade padrão de processamento é `1 e-mail = 1 job`
- jobs devem carregar contexto mínimo e snapshot imutável do conteúdo
- antes do envio, o job deve validar:
  - status atual da campanha
  - elegibilidade do destinatário
  - supressão
  - token de concorrência da campanha
  - token de domínio
- envios devem ser segmentados logicamente por domínio de destino para proteção de throughput

Controle de concorrência por campanha:

- cada campanha deve possuir limite de concorrência configurável
- Redis deve controlar tokens de concorrência ativos por `campaign_id`
- um worker só pode iniciar envio quando adquirir token da campanha
- ao finalizar, o token deve ser liberado
- a estratégia deve evitar múltiplos workers drenando a mesma campanha em burst

Segmentação por domínio:

- o sistema deve classificar o destinatário pelo domínio do e-mail
- o envio deve suportar limites específicos por domínio
- campanhas com múltiplos domínios não devem tratar todos os provedores com a mesma cadência
- métricas agregadas devem ser registradas por domínio

Bounce tracking:

- MVP: tratar falhas imediatas do SMTP e registrar bounce quando o servidor devolver erro permanente
- Fase 2 opcional: ler caixa IMAP de retorno para parse de DSN e atualização de supressão
- Fase 3 opcional: consumir webhooks se o transporte migrar para SES, SendGrid ou provedor equivalente

Timeout e resiliência:

- cada envio SMTP deve possuir timeout explícito
- retries devem respeitar limite máximo configurável
- falhas temporárias após timeout devem voltar para retry posterior
- falhas permanentes devem encerrar o ciclo e alimentar supressão quando aplicável

Classificação de erro:

- erros temporários:
  - timeout
  - falha de conexão transitória
  - códigos SMTP 4xx
- erros permanentes:
  - endereço inválido
  - destinatário inexistente
  - rejeição permanente por política
  - códigos SMTP 5xx elegíveis
- a classificação deve orientar retry, supressão e observabilidade

## 8. Modelo de Dados

### `campaigns`

- `id`
- `uuid`
- `correlation_id`
- `name`
- `type`
- `status`
- `subject`
- `from_name`
- `from_email`
- `reply_to_email`
- `template_id`
- `html_body_snapshot`
- `text_body_snapshot`
- `max_recipients_limit`
- `requires_confirmation`
- `is_dry_run`
- `max_concurrency`
- `scheduled_at`
- `started_at`
- `finished_at`
- `created_by`
- `created_at`
- `updated_at`

### `templates`

- `id`
- `uuid`
- `name`
- `slug`
- `subject`
- `html_body`
- `text_body`
- `is_active`
- `created_by`
- `created_at`
- `updated_at`

### `recipients`

- `id`
- `uuid`
- `email`
- `name`
- `source`
- `contact_origin`
- `metadata_json`
- `is_unsubscribed`
- `unsubscribed_at`
- `created_at`
- `updated_at`

### `campaign_recipients`

- `id`
- `campaign_id`
- `recipient_id`
- `normalized_email`
- `domain`
- `status`
- `suppression_reason`
- `send_after`
- `last_attempt_at`
- `sent_at`
- `failed_at`
- `bounced_at`
- `message_id`
- `attempt_count`
- `smtp_code`
- `error_code`
- `error_message`
- `created_at`
- `updated_at`

### `deliveries`

- `id`
- `campaign_id`
- `recipient_id`
- `campaign_recipient_id`
- `provider`
- `transport`
- `domain`
- `status`
- `smtp_response`
- `message_id`
- `attempt_number`
- `correlation_id`
- `error_type`
- `error_message`
- `occurred_at`
- `created_at`

### `suppressions`

- `id`
- `email`
- `normalized_email`
- `reason`
- `source`
- `campaign_id`
- `recipient_id`
- `contact_origin`
- `notes`
- `expires_at`
- `created_at`
- `updated_at`

Relações:

- `campaigns` pertence a `templates`
- `campaigns` possui muitos `campaign_recipients`
- `recipients` possui muitos `campaign_recipients`
- `campaign_recipients` possui muitos `deliveries`
- `suppressions` pode referenciar campanha e destinatário quando aplicável

Regras de integridade:

- índice único em `recipients.normalized_email`
- índice único em `campaign_recipients(campaign_id, normalized_email)`
- índices por `status`, `scheduled_at`, `message_id` e `reason`
- `campaign_recipients` deve manter snapshot do e-mail normalizado para idempotência
- índices por `domain` em `campaign_recipients` e `deliveries`
- índice por `correlation_id` em `campaigns` e `deliveries`
- índice por `campaign_id + status`
- o snapshot de template e assunto deve ser imutável após campanha entrar em estado de envio

## 9. Requisitos Não Funcionais

Performance:

- enfileiramento de 800 destinatários em menos de 1 minuto
- UI não deve bloquear durante o disparo
- throughput previsível sem burst descontrolado

Escalabilidade:

- escalar horizontalmente via mais workers
- rate limit centralizado em Redis
- estrutura preparada para milhares de e-mails por campanha
- escalabilidade independente por fila
- escalabilidade independente por domínio de maior volume

Confiabilidade:

- jobs idempotentes
- reprocessamento seguro
- persistência do estado por destinatário
- locks para evitar disparo duplo da mesma campanha
- contrato estável para reaproveitamento por outros módulos
- controle explícito de concorrência por campanha
- histórico completo de tentativas

Segurança:

- validação rigorosa de CSV e e-mails
- proteção contra header injection
- tokens de unsubscribe assinados e expiráveis
- controle de acesso por permissões internas
- validação da origem do contato quando disponível
- bloqueio operacional para listas frias sem revisão explícita

Compliance:

- unsubscribe obrigatório em campanhas promocionais
- registro de consentimento ou origem quando aplicável
- logs auditáveis
- adequação à LGPD para retenção e uso de contatos
- registro da origem do contato para suporte a auditoria
- reforço de uso mínimo necessário de dados pessoais

## 10. Riscos e Mitigações

Problema de spam:

- mitigação: throttling, warming gradual, autenticação SPF/DKIM/DMARC, conteúdo com boas práticas

Limites de SMTP:

- mitigação: limite configurável por minuto, filas, retries e monitoramento de falhas por domínio
- mitigação: limites globais, por campanha, por worker e por domínio

Reputação de domínio:

- mitigação: remetente dedicado, higiene de lista, supressão automática e evitar listas frias

Blacklist:

- mitigação: reduzir volume repentino, remover inválidos rapidamente, monitorar bounces e complaints

Falta de bounce confiável:

- mitigação: no MVP, tratar falhas imediatas; em seguida, adicionar caixa de retorno dedicada com parser

Duplicidade de envio:

- mitigação: índice único por campanha e e-mail, locks em Redis e jobs idempotentes

Thundering herd em campanhas:

- mitigação: tokens de concorrência por campanha e jitter em retries

Impacto em e-mails transacionais:

- mitigação: filas prioritárias separadas e workers dedicados

## 11. Melhorias Futuras

- integração opcional com SES, SendGrid ou Mailgun
- dashboard analítico com taxa por domínio
- A/B testing de assunto e template
- webhooks para bounce e complaint
- segmentação avançada de listas
- agendamento recorrente
- tracking de abertura e clique, se aprovado por compliance
- score de reputação por remetente/domínio
- leitura via IMAP para processamento de bounce
- parsing de DSN para classificação automática mais precisa

## Escopo de MVP

Incluído no MVP:

- campanhas
- templates
- importação CSV
- fila com Redis
- throttling
- retry
- logs por destinatário
- unsubscribe
- supressão por erro permanente e descadastro
- filas separadas por prioridade
- `1 e-mail = 1 job`
- controle de concorrência por campanha
- limites global, por campanha e por domínio
- `dry-run`
- confirmação adicional para campanhas acima de limiar configurável
- tracking por domínio e `correlation_id`
- snapshot imutável do template e conteúdo

Fora do MVP:

- A/B testing
- métricas avançadas de abertura
- editor visual de template
- integração com provedores externos
- parser completo de bounce por múltiplos formatos de DSN
- leitura via IMAP para bounces
- webhooks de bounce/complaint dependentes de provedor externo
