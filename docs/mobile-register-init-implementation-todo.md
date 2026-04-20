# Checklist de Implementacao: MobileRegisterInit

Checklist operacional para a fase de implementacao do onboarding do app com PF/PJ, documentos dinamicos, analise APROMS e integracoes de token.

## 1. Alinhamento inicial

- [x] Revisar o PRD em `docs/mobile-register-init-prd.md`.
- [ ] Confirmar o dominio do modulo no app atual.
- [ ] Confirmar estrategia de compatibilidade com rotas legadas durante a migracao.
- [ ] Confirmar se `TokenCadastro` ainda precisa retornar o token na resposta no rollout inicial.
- [ ] Confirmar se o JWT legado sera mantido temporariamente ou adaptado para `auth:sanctum` com compatibilidade.

## 2. Modelagem funcional e tecnica

- [x] Definir rotas finais para envio de token PF.
- [x] Definir rotas finais para envio de token PJ.
- [x] Definir rota final para validacao de token.
- [x] Definir rota final para cadastro PF.
- [x] Definir rota final para cadastro PJ.
- [x] Definir rota final para consulta de cadastro reprovado do proprio usuario.
- [x] Definir rota final para reenvio de documentos apos reprovacao.
- [x] Definir rota final para listagem administrativa.
- [x] Definir rota final para detalhe administrativo.
- [x] Definir rota final para analise administrativa.
- [x] Definir rotas finais para gestao de documentos requeridos.
- [x] Mapear entidades e tabelas legadas que serao reutilizadas, adaptadas ou substituidas.
- [x] Definir models, repositories e actions do fluxo.
- [x] Definir responses padrao e pontos que exigem payload compativel com legado.

## 3. Configuracao de documentos dinamicos

- [x] Criar entidade/configuracao para documentos requeridos.
- [x] Permitir escopo por pessoa fisica.
- [x] Permitir escopo por pessoa juridica.
- [x] Permitir escopo para ambos.
- [x] Permitir flag de obrigatoriedade.
- [x] Permitir ordenacao/exibicao.
- [x] Definir regra de ativacao/inativacao.
- [ ] Definir se mudancas de configuracao afetam apenas novas submisses ou tambem cadastros ja iniciados.

## 4. Contratos de request

- [x] Criar `FormRequest` para envio de token PF.
- [x] Criar `FormRequest` para envio de token PJ.
- [x] Criar `FormRequest` para validacao de token.
- [x] Criar `FormRequest` para cadastro PF via `multipart/form-data` com campo `json`.
- [x] Criar `FormRequest` para cadastro PJ via `multipart/form-data` com campo `json`.
- [x] Criar `FormRequest` para reenvio de documentos apos reprovacao.
- [x] Criar `FormRequest` para filtros da listagem administrativa.
- [x] Criar `FormRequest` para analise administrativa com `status`, `observacao` e `motivo_reprovacao`.

## 5. Token de cadastro

- [x] Implementar action de envio de token.
- [x] Persistir token com data de criacao.
- [x] Aplicar bloqueio de reenvio por 60 segundos.
- [x] Implementar envio por WhatsApp via `App\Services\WhatsApp\MetaWebhookService`.
- [x] Implementar envio por e-mail.
- [x] Garantir tentativa de envio pelos dois canais sempre que possivel.
- [x] Implementar action de validacao de token com janela de 5 minutos.
- [x] Manter comportamento sem consumo do token no MVP, salvo decisao contraria.

## 6. Cadastro PF e PJ

- [x] Implementar action de cadastro PF.
- [x] Implementar action de cadastro PJ.
- [x] Preservar contrato `multipart/form-data` com campo `json`.
- [x] Validar `aceitou_termos`.
- [x] Validar duplicidade por documento e e-mail.
- [x] Consultar documentos dinamicos requeridos antes de persistir.
- [x] Persistir pessoa, usuario, aceite e submissao em transacao.
- [ ] Definir tipo/grupo do usuario do app no contexto atual.
- [x] Definir estrategia de storage para documentos.

## 7. Pos-cadastro e acesso restrito

- [x] Expor status do cadastro para o app.
- [x] Implementar regra de acesso para usuario pendente (`P`).
- [ ] Definir claramente quais funcionalidades ficam disponiveis enquanto pendente.
- [x] Garantir acesso pleno apenas para status `A`.
- [x] Definir comportamento do status `I`.
- [x] Direcionar status `R` para fluxo de correcao/reenvio.

## 8. Consulta e reenvio de cadastro reprovado

- [x] Implementar endpoint `GET /mobile-register-init/cadastro-reprovado/me`.
- [x] Retornar dados basicos do usuario.
- [x] Retornar tipo de pessoa.
- [x] Retornar status atual.
- [x] Retornar motivo da reprovacao.
- [x] Retornar observacao da analise.
- [x] Retornar campos textuais do cadastro.
- [x] Retornar documentos requeridos.
- [x] Retornar documentos enviados, se aplicavel.
- [x] Implementar endpoint de reenvio de documentos para usuario reprovado.
- [x] Permitir reenvio apenas com status `R`.
- [x] Voltar status para `P` ao reenviar.
- [x] Criar nova submissao no historico.
- [x] Definir se documentos serao substituidos ou versionados.

## 9. Modulo administrativo APROMS

- [x] Implementar listagem administrativa de usuarios do app.
- [x] Implementar filtros por nome.
- [x] Implementar filtros por documento.
- [x] Implementar filtros por status.
- [x] Implementar filtros por tipo de pessoa.
- [x] Implementar detalhe administrativo do usuario.
- [x] Exibir dados basicos, documentos e historico de analise.
- [x] Permitir upload administrativo de novos documentos para o usuario.
- [x] Definir regra de auditoria para uploads feitos pela APROMS.
- [x] Implementar analise com status `A`.
- [x] Implementar analise com status `R`.
- [x] Implementar analise com status `I`.
- [x] Exigir motivo de reprovacao em `R`.
- [x] Exigir observacao para `R` e `I`.

## 10. Motivo de reprovacao e auditoria

- [ ] Definir se motivo de reprovacao sera tabela de apoio ou campo livre inicial.
- [x] Persistir motivo de reprovacao no historico da analise.
- [x] Registrar log de mudancas de status.
- [x] Registrar usuario responsavel pela analise.
- [x] Garantir trilha de auditoria para aprovacao.
- [x] Garantir trilha de auditoria para reprovacao.
- [x] Garantir trilha de auditoria para inativacao.
- [x] Garantir trilha de auditoria para reenvio apos reprovacao.
- [x] Garantir trilha de auditoria para upload administrativo de documentos.

## 11. Integracoes externas

- [x] Configurar `URL_WHATS`.
- [x] Configurar `JWT_KEY_WEB_HOOK_META`.
- [x] Validar o uso de `App\Services\WhatsApp\MetaWebhookService` no fluxo.
- [x] Implementar disparo de e-mail no envio de token.
- [x] Implementar disparo de e-mail na aprovacao.
- [x] Implementar disparo de e-mail na reprovacao.
- [x] Implementar disparo de WhatsApp na aprovacao.
- [x] Implementar disparo de WhatsApp na reprovacao.
- [x] Implementar push Firebase na aprovacao.
- [x] Implementar push Firebase na reprovacao.
- [x] Definir politica para falha de integracao.

## 12. Testes

- [ ] Criar testes unitarios para actions principais.
- [ ] Criar testes de integracao para o client do webhook Meta quando aplicavel.
- [x] Criar teste feature para envio de token PF.
- [x] Criar teste feature para envio de token PJ.
- [x] Criar teste feature para validacao de token.
- [x] Criar teste feature para cadastro PF.
- [x] Criar teste feature para cadastro PJ.
- [x] Criar teste feature para consulta de cadastro reprovado.
- [x] Criar teste feature para reenvio apos reprovacao.
- [x] Criar teste feature para listagem administrativa.
- [x] Criar teste feature para detalhe administrativo.
- [x] Criar teste feature para aprovacao.
- [x] Criar teste feature para reprovacao.
- [x] Criar teste feature para inativacao.
- [x] Criar teste feature para restricao de acesso por status.
- [x] Cobrir transicao `P -> A`.
- [x] Cobrir transicao `P -> R`.
- [x] Cobrir transicao `A -> I`.
- [x] Cobrir transicao `R -> P`.

## 13. Documentacao final

- [x] Atualizar o PRD caso alguma decisao funcional mude durante a implementacao.
- [x] Documentar contratos finais de request/response.
- [x] Documentar formato do `multipart/form-data` com campo `json`.
- [x] Documentar configuracao de documentos dinamicos.
- [x] Documentar regras de acesso por status.
- [x] Documentar comportamento das integracoes externas e filas.

## 14. Pendencias para decidir antes de codar tudo

- [ ] Decidir se o token retornara na resposta no primeiro release.
- [ ] Decidir se o cliente atual depende de alias das rotas legadas.
- [ ] Decidir se o motivo de reprovacao sera tabela de apoio.
- [ ] Decidir se o usuario reprovado podera editar apenas documentos ou tambem campos textuais.
- [ ] Decidir se o detalhe administrativo pode substituir documentos ou apenas anexar complementos.
- [ ] Decidir quais funcionalidades ficam acessiveis para status `P`.
- [x] Decidir qual sera a politica de falha para WhatsApp, e-mail e push.
