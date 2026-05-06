# Spec: Refactor Seguro do Estado de Protocolo

## Objetivo

Normalizar o controle de estado do modulo `protocolo` para reduzir ambiguidades entre `status` e flags booleanas, preservar regras de negocio atuais e garantir que o mesmo lancamento nao fique vinculado a mais de um protocolo ativo.

## Entradas consideradas

- Tabela principal: `protocolo.protocolo`
- Tabela de vinculo: `protocolo.protocolo_lancamento`
- Fluxo do posto: `app/Services/Posto/ProtocoloService.php`
- Consulta de itens elegiveis: `app/Repositories/Lancamento/ConsultaLancamentoRepository.php`
- Rotas do posto: `routes/api/api_posto.php`
- Fluxo geral de protocolo: `app/Services/Protocolo/ProtocoloFlowService.php`
- Testes atuais: `tests/Feature/Posto/ProtocoloControllerTest.php`
- Testes do dominio: `tests/Feature/Protocolo/*`

## Problema atual

A tabela `protocolo.protocolo` possui mais de uma fonte para representar estado:

- `status`
- `cancelado`
- `finalizado`
- `recepcao`
- `pre_triagem`
- `triagem`
- `expedicao`
- `despacho`

Isso permite estados inconsistentes, como `status = CHEGOU` com `cancelado = true`, ou `status = FINALIZADO` com `finalizado = false`. Tambem dificulta a regra de negocio de vinculo unico de lancamento em protocolo ativo.

## Regras que nao podem mudar

- O posto so pode operar protocolos do seu contexto ativo.
- Um lancamento so pode estar vinculado a um protocolo ativo por vez.
- Protocolo cancelado libera seus lancamentos para novo protocolo.
- Protocolo finalizado nao e protocolo ativo. Se o negocio decidir que finalizado tambem deve impedir reuso do lancamento, isso deve virar regra separada de bloqueio de reuso e nao deve ser chamado de `ativo`.
- Protocolo do posto so pode ser cancelado nos estados `ABERTO`, `PRE_TRIAGEM` e `TRIAGEM`.
- Protocolo recebido pela APROMS, expedido, finalizado ou ja cancelado nao pode ser cancelado pelo posto.
- Endpoints atuais devem continuar respondendo com os mesmos campos publicos enquanto o frontend depender deles.

## Estado canonico proposto

O campo `status` passa a ser a fonte principal da regra de negocio.

Statuses validos:

- `ABERTO`
- `RECEPCIONADO`
- `PRE_TRIAGEM`
- `TRIAGEM`
- `PRE_EXPEDICAO`
- `EXPEDICAO`
- `CHEGOU`
- `FINALIZADO`
- `CANCELADO`

Alias de apresentacao do fluxo do posto:

- `ABERTO` vira `Em aberto`
- `PRE_TRIAGEM` e `TRIAGEM` viram `Enviado`
- `EXPEDICAO` e `CHEGOU` viram `Chegou na APROMS`
- `FINALIZADO` vira `Finalizado`
- `CANCELADO` vira `Cancelado`

## Modelo final desejado

Tabela `protocolo.protocolo`:

- `uuid`
- `lote_uuid`
- `numero_sequencial`
- `codigo`
- `barcode`
- `status`
- `identificado`
- `dados_envio`
- `transportadora_uuid`
- `quantidade_documentos`
- `pessoa_remetente_uuid`
- `pessoa_destinatario_uuid`
- `funcionario_responsavel_uuid`
- `observacoes`
- `data_criacao`
- `enviado_em`
- `recepcionado_em`
- `triado_em`
- `expedido_em`
- `chegou_em`
- `finalizado_em`
- `cancelado_em`
- `cancelado_por_uuid`
- `motivo_cancelamento`
- `created_at`
- `updated_at`

Tabela `protocolo.protocolo_lancamento`:

- `uuid`
- `protocolo_uuid`
- `lancamento_uuid`
- `produto_servicos_uuid`
- `ativo`
- `desvinculado_em`
- `desvinculado_motivo`
- campos atuais de conferencia enquanto ainda forem usados
- `created_at`
- `updated_at`

## Colunas legadas a aposentar

Colunas candidatas a remocao em etapa final:

- `recepcao`
- `data_recepcao`
- `pre_triagem`
- `triagem`
- `data_triagem`
- `expedicao`
- `data_expedicao`
- `despacho`
- `data_despacho`
- `cancelado`
- `finalizado`
- `concluido_em`
- `chegada_em`, apos migrar para `chegou_em`
- `observacao`, apos consolidar em `observacoes` e `motivo_cancelamento`

## Etapa 1: Centralizar regras em codigo

Objetivo:

- Remover decisoes espalhadas sobre status ativo, cancelavel e finalizado.

Mudancas:

- Criar metodos no model `App\Models\Protocolo\Protocolo` ou em service dedicado.
- `isAtivo()` retorna falso para `FINALIZADO` e `CANCELADO`.
- `isCancelavelPeloPosto()` retorna verdadeiro para `ABERTO`, `PRE_TRIAGEM` e `TRIAGEM`.
- `isFinalizado()` retorna verdadeiro para `FINALIZADO`.
- `isCancelado()` retorna verdadeiro para `CANCELADO`.

Compatibilidade:

- Manter preenchimento dos booleans antigos.
- Nao remover colunas.
- Nao alterar payload publico.

Testes:

- Unit test para os metodos de estado.
- Feature test do posto para cancelamento permitido e negado.
- Feature test de criacao com lancamento duplicado em protocolo ativo.

Criterio de aceite:

- Nenhuma regra nova consulta diretamente `cancelado` ou `finalizado` para decidir estado principal.
- Testes atuais de posto e protocolo continuam passando.

## Etapa 2: Adicionar campos novos sem alterar comportamento

Objetivo:

- Preparar estrutura para auditoria e vinculo ativo sem quebrar integracoes.

Migration:

- Adicionar `cancelado_em timestamp null` em `protocolo.protocolo`.
- Adicionar `cancelado_por_uuid uuid null` em `protocolo.protocolo`.
- Adicionar `motivo_cancelamento text null` em `protocolo.protocolo`.
- Adicionar `enviado_em timestamp null` em `protocolo.protocolo`.
- Adicionar `recepcionado_em timestamp null` em `protocolo.protocolo`.
- Adicionar `triado_em timestamp null` em `protocolo.protocolo`.
- Adicionar `expedido_em timestamp null` em `protocolo.protocolo`.
- Adicionar `chegou_em timestamp null` em `protocolo.protocolo`.
- Adicionar `ativo boolean not null default true` em `protocolo.protocolo_lancamento`.
- Adicionar `desvinculado_em timestamp null` em `protocolo.protocolo_lancamento`.
- Adicionar `desvinculado_motivo varchar(80) null` em `protocolo.protocolo_lancamento`.

Backfill inicial:

- `cancelado_em` fica nulo para historico sem data confiavel.
- `chegou_em` recebe valor de `chegada_em` quando houver.
- `triado_em` recebe valor de `data_triagem` quando houver.
- `expedido_em` recebe valor de `data_expedicao` quando houver.
- `ativo` em `protocolo_lancamento` fica falso quando o protocolo relacionado tiver `status in ('FINALIZADO', 'CANCELADO')`.
- `ativo` fica verdadeiro para os demais vinculos, pois ainda representam protocolo em andamento.

Compatibilidade:

- Escrita continua preenchendo campos antigos e novos.
- Leitura publica continua igual.

Testes:

- Migration test validando colunas novas.
- Seeder test validando que seeders populam sem erro.
- Feature test garantindo que protocolo cancelado libera item por `ativo = false`.

Criterio de aceite:

- Deploy da migration nao exige downtime.
- Aplicacao antiga ainda funciona se rodada contra banco com colunas novas.

## Etapa 3: Garantir unicidade de lancamento ativo no banco

Objetivo:

- Impedir duplicidade mesmo com concorrencia entre duas requisicoes simultaneas.

Pre-condicao:

- Corrigir duplicidades existentes antes de criar o indice unico.
- Gerar relatorio de duplicidades por `lancamento_uuid`.
- Decidir manualmente qual protocolo permanece ativo quando houver conflito real.

Migration:

- Criar indice unico parcial em `protocolo.protocolo_lancamento`.

SQL proposto:

```sql
CREATE UNIQUE INDEX protocolo_lancamento_lancamento_ativo_unique
ON protocolo.protocolo_lancamento (lancamento_uuid)
WHERE ativo = true;
```

Mudancas de aplicacao:

- Ao cancelar protocolo, marcar seus vinculos como `ativo = false`.
- Ao finalizar protocolo, marcar seus vinculos como `ativo = false` se a regra mantiver que finalizado nao e ativo.
- Ao recriar itens de um protocolo em aberto, inativar vinculos removidos e criar ou reativar os selecionados com `ativo = true`.
- Se o negocio exigir que finalizado continue bloqueando reuso, criar outro campo explicito, como `bloqueia_reuso`, em vez de distorcer o significado de `ativo`.

Compatibilidade:

- Historico nao e apagado.
- Varios vinculos antigos podem existir para o mesmo lancamento se apenas um estiver `ativo = true`.

Testes:

- Feature test de duas tentativas de criar protocolo com mesmo lancamento.
- Teste de banco garantindo violacao de unicidade quando tentar inserir dois ativos.
- Teste de cancelamento seguido de novo protocolo com o mesmo lancamento.

Criterio de aceite:

- Duplicidade ativa fica impossivel por service e por constraint de banco.

## Etapa 4: Migrar leituras para status e ativo

Objetivo:

- Parar de depender de booleans legados em queries novas e existentes.

Mudancas:

- Consulta de itens elegiveis usa `protocolo_lancamento.ativo = true` para bloquear item.
- Regra de protocolo ativo usa `status not in ('FINALIZADO', 'CANCELADO')`.
- Listagens de protocolo usam `status` para filtros de fluxo.
- Resumo do posto usa `status` para agregacao.

Compatibilidade:

- Campos `cancelado`, `finalizado`, `recepcao`, `pre_triagem`, `triagem`, `expedicao` e `despacho` continuam sendo retornados onde ja existirem.

Testes:

- Feature tests de listagem por status no modulo `protocolo`.
- Feature tests de resumo do posto.
- Feature tests de `criar-itens` com protocolo ativo, cancelado e finalizado.

Criterio de aceite:

- Nenhuma query de regra de negocio nova depende dos booleans legados.

## Etapa 5: Migrar escritas para status canonico

Objetivo:

- Fazer todos os fluxos alterarem estado via uma unica transicao controlada.

Mudancas:

- Criar service ou action de transicao de status.
- Validar transicoes permitidas.
- Centralizar side effects de datas.
- Preencher booleans antigos somente como espelho temporario.

Transicoes iniciais permitidas:

- `ABERTO` para `PRE_TRIAGEM`
- `ABERTO` para `CANCELADO`
- `PRE_TRIAGEM` para `TRIAGEM`
- `PRE_TRIAGEM` para `CANCELADO`
- `TRIAGEM` para `EXPEDICAO`
- `TRIAGEM` para `CANCELADO`
- `EXPEDICAO` para `CHEGOU`
- `CHEGOU` para `FINALIZADO`

Transicoes bloqueadas:

- Qualquer estado para `CANCELADO` depois de `EXPEDICAO`, `CHEGOU` ou `FINALIZADO`.
- `FINALIZADO` para qualquer outro estado.
- `CANCELADO` para qualquer outro estado, salvo rotina administrativa futura explicitamente aprovada.

Testes:

- Unit test da matriz de transicao.
- Feature test para cada endpoint que muda status.
- Teste de regressao do posto para cancelar somente aberto/enviado.

Criterio de aceite:

- Nenhum controller altera status diretamente.
- Toda transicao passa pelo mesmo componente.

## Etapa 6: Atualizar documentacao e contrato publico

Objetivo:

- Alinhar frontend, QA e backend ao novo modelo sem surpresa.

Mudancas:

- Atualizar `docs/posto-protocolo-frontend-prd.md`.
- Atualizar `docs/protocolo-frontend-prd.md`.
- Documentar endpoint `PATCH /api/posto/protocolos/{uuid}/cancelar`.
- Documentar status e regras de cancelamento.
- Documentar que `status` e a fonte oficial.

Testes:

- Nao aplicavel como automacao, mas checklist de contrato deve bater com respostas reais dos testes feature.

Criterio de aceite:

- Documentacao nao menciona booleans como fonte principal de regra.

## Etapa 7: Remover dependencias internas dos booleans legados

Objetivo:

- Preparar remocao fisica das colunas ruins.

Mudancas:

- Procurar usos de `recepcao`, `pre_triagem`, `triagem`, `expedicao`, `despacho`, `cancelado` e `finalizado` em codigo.
- Substituir filtros por `status`.
- Substituir writes por transicao de status.
- Manter apenas serializacao de compatibilidade quando necessaria.

Testes:

- Rodar suites de `tests/Feature/Protocolo`.
- Rodar suites de `tests/Feature/Posto`.
- Rodar testes de seeders relacionados.

Criterio de aceite:

- `grep` nao encontra uso dos booleans legados em regra de negocio, exceto backfill, compatibilidade ou remocao planejada.

## Etapa 8: Remover colunas legadas

Objetivo:

- Finalizar a normalizacao da tabela.

Pre-condicao:

- Frontend nao depende mais dos booleans no contrato.
- Relatorios internos nao dependem das colunas antigas.
- Jobs, seeders e testes usam apenas status canonico.
- Backups e rollback foram planejados.

Migration:

- Remover colunas legadas listadas na secao de aposentadoria.
- Remover codigo de espelhamento.
- Atualizar model `$fillable` e `$casts`.

Testes:

- Migration test validando ausencia das colunas removidas.
- Feature tests completos de protocolo e posto.
- Teste manual ou automatizado E2E do fluxo principal.

Criterio de aceite:

- Sistema roda sem referencias as colunas antigas.
- Contrato publico atualizado e validado.

## Fluxo E2E obrigatorio antes de concluir

O fluxo abaixo deve passar no ambiente de teste antes de finalizar o refactor:

1. Criar lancamento elegivel para posto.
2. Ver lancamento em `GET /api/posto/protocolos/criar-itens`.
3. Criar protocolo aberto com `POST /api/posto/protocolos`.
4. Confirmar que o mesmo lancamento some de `criar-itens` fora do protocolo atual.
5. Confirmar que o mesmo lancamento aparece marcado como selecionado ao editar o protocolo atual.
6. Tentar criar outro protocolo com o mesmo lancamento e receber `409`.
7. Cancelar protocolo aberto por `PATCH /api/posto/protocolos/{uuid}/cancelar`.
8. Confirmar status `Cancelado` no detalhe e na listagem.
9. Confirmar que o lancamento volta para `criar-itens`.
10. Criar novo protocolo com o mesmo lancamento.
11. Finalizar protocolo para `PRE_TRIAGEM`.
12. Tentar cancelar protocolo `PRE_TRIAGEM` e permitir.
13. Simular protocolo `CHEGOU`.
14. Tentar cancelar protocolo `CHEGOU` e receber `409`.
15. Finalizar protocolo como `FINALIZADO`.
16. Confirmar que protocolo finalizado nao pode ser cancelado.
17. Confirmar que protocolo finalizado nao bloqueia lancamento como protocolo ativo, salvo se houver decisao explicita de regra separada para bloqueio de reuso.

## Plano de limpeza de dados antes do indice unico

Consulta para diagnosticar conflitos ativos:

```sql
SELECT
    pl.lancamento_uuid,
    count(*) AS total_vinculos,
    array_agg(p.codigo ORDER BY p.created_at DESC) AS protocolos
FROM protocolo.protocolo_lancamento pl
JOIN protocolo.protocolo p ON p.uuid = pl.protocolo_uuid
WHERE pl.ativo = true
GROUP BY pl.lancamento_uuid
HAVING count(*) > 1;
```

Regra de saneamento:

- Manter ativo o protocolo mais recente somente se o negocio confirmar que ele substitui os anteriores.
- Inativar os demais com `desvinculado_motivo = 'deduplicacao_migracao'`.
- Nao apagar historico.
- Registrar resultado da limpeza no PR ou documento de deploy.

## Riscos e mitigacoes

Risco: quebrar frontend que ainda le booleans.

Mitigacao: manter campos antigos ate a etapa 8.

Risco: duplicidade por concorrencia antes do indice unico.

Mitigacao: manter validacao no service e criar indice parcial na etapa 3.

Risco: status historico inconsistente.

Mitigacao: criar backfill auditavel e relatorio antes de alterar regra de leitura.

Risco: confundir protocolo ativo com bloqueio permanente de reuso.

Mitigacao: usar `ativo` apenas para protocolo em andamento e criar campo separado se finalizado tambem precisar bloquear reuso.

Risco: cancelamento indevido apos recebimento APROMS.

Mitigacao: matriz de transicao bloqueia cancelamento fora de `ABERTO`, `PRE_TRIAGEM` e `TRIAGEM`.

## Ordem recomendada de PRs

PR 1:

- Centralizacao de regras em codigo.
- Testes unitarios e feature sem migration estrutural.

PR 2:

- Migration aditiva de campos novos.
- Backfill inicial.
- Escrita dupla para compatibilidade.

PR 3:

- `ativo` em `protocolo_lancamento` como fonte de bloqueio.
- Limpeza de duplicidades.
- Indice unico parcial.

PR 4:

- Service de transicao de status.
- Substituicao das queries internas.
- Testes E2E do fluxo.

PR 5:

- Atualizacao de documentacao e alinhamento com frontend.
- Deprecation notice dos campos antigos.

PR 6:

- Remocao fisica dos booleans legados.
- Ajustes finais no model, requests, seeders e testes.

## Definicao de pronto

- Todos os testes de `tests/Feature/Posto` passam.
- Todos os testes de `tests/Feature/Protocolo` passam.
- Testes de seeders impactados passam.
- Migration de ida e volta foi revisada.
- Duplicidades ativas foram saneadas antes do indice unico.
- Documentacao de contrato foi atualizada.
- Nenhuma regra de negocio depende dos booleans legados apos a etapa 7.

## Status de implementacao

- Etapas 1 a 8 foram implementadas de forma aditiva seguida de remocao das colunas legadas.
- O schema novo remove `recepcao`, `data_recepcao`, `pre_triagem`, `triagem`, `data_triagem`, `expedicao`, `data_expedicao`, `despacho`, `data_despacho`, `cancelado`, `finalizado`, `concluido_em`, `chegada_em` e `observacao` de `protocolo.protocolo`.
- `protocolo_lancamento.ativo` passa a ser a fonte de bloqueio de lancamento em protocolo vigente.
- O indice parcial `protocolo_lancamento_lancamento_ativo_unique` garante unicidade de `lancamento_uuid` ativo no banco.
- O service `App\Services\Protocolo\ProtocoloStatusTransitionService` centraliza atributos de transicao e regra de cancelamento pelo posto.
