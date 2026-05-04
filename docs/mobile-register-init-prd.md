# PRD: Port do fluxo `MobileRegisterInit` para o app Laravel atual

## Entradas consideradas

- Contexto funcional legado enviado pelo solicitante, com mapeamento das rotas e regras atuais
- Modulo legado de referencia:
  - `MobileRegisterInitRouter.php`
  - `MobileRegisterInitController.php`
  - `MobileRegisteInitPDO.php`
  - `ValidaCadastroUsuarioAproms.php`
  - `EnviarTokenValidacao.php`
  - `VerificaToken.php`
  - `ConsultaUsuariosPendentes.php`
  - `EditaCadastroRecusado.php`
  - `ValidaJWTRecusados.php`
- Dominio principal impactado:
  - onboarding de usuarios do app
  - autenticacao/autorizacao
  - cadastro de pessoa/usuario
  - submissao e analise de documentos
- Estrutura arquitetural alvo do app atual:
  - `Controller -> Action -> Repository -> Model`
  - validacao em `FormRequest`
  - rotas segmentadas em `routes/api/api_*.php`
- Tabelas e estruturas funcionais mencionadas no legado:
  - `tb_token_cadastro_mobile`
  - `tb_usuario`
  - `tb_pessoa`
  - `tb_email_pessoa`
  - `tb_telefone_pessoa`
  - `tb_pessoa_motorista`
  - `tb_pessoa_fisica`
  - `tb_submissao_motorista`
  - `tb_aceite_termo`

## Resumo executivo

O produto a ser portado e evoluido e o fluxo de cadastro de usuario do aplicativo oriundo do modulo legado `MobileRegisterInit`. O desenho alvo passa a contemplar cadastro para:

- pessoa fisica
- pessoa juridica

O fluxo cobre as capacidades principais abaixo:

- envio de token de validacao com base em documento, telefone e e-mail
- validacao de token por janela curta de tempo
- cadastro inicial com rotas separadas para pessoa fisica e juridica
- envio de documentos dinamicos definidos pela APROMS
- acesso restrito ao app enquanto o cadastro estiver pendente
- modulo administrativo de analise, aprovacao, reprovacao e inativacao
- reenvio de cadastro reprovado com nova submissao para analise
- trilha de auditoria de mudancas de status

O objetivo deste PRD e preservar o comportamento legado relevante para compatibilidade operacional, mas ja acomodando as novas regras funcionais do app atual, principalmente separacao PF/PJ, documentos dinamicos e acesso controlado por status.

## Problema

Hoje o fluxo real de cadastro do app existe apenas no legado e possui detalhes de contrato que nao sao obvios pelo nome das rotas ou pelo comportamento esperado em APIs REST modernas. Esses detalhes precisam ser documentados antes do port para evitar regressao funcional, principalmente em:

- uso de `multipart/form-data` com um campo `json` em vez de body JSON puro
- validacao de token desacoplada do cadastro efetivo
- uso de autenticacoes diferentes em etapas distintas
- regras de status que controlam analise e reenvio
- formato de resposta inconsistente em listagem administrativa

Sem essa formalizacao, o risco e portar apenas o nome das rotas e perder regras criticas do legado.

## Objetivo do produto

Construir no app Laravel atual um modulo de onboarding e analise de usuarios do aplicativo, com suporte a pessoa fisica e pessoa juridica, funcionalmente compativel com o legado onde necessario e com contratos explicitos de request/response, regras de negocio preservadas e base segura para evolucoes posteriores.

## Objetivos detalhados

- suportar onboarding de pessoa fisica e pessoa juridica em rotas separadas
- preservar as regras de status e transicoes observadas, com ajustes aprovados para o novo app
- suportar envio de documentos obrigatorios por `multipart/form-data`
- substituir a obrigatoriedade fixa de documentos por uma configuracao dinamica administrada pela APROMS
- manter compatibilidade com o fluxo atual de token, inclusive com suas limitacoes conhecidas, enquanto nao houver decisao de endurecimento
- permitir acesso restrito ao app para usuarios pendentes
- permitir aprovacao, reprovacao, inativacao e reenvio apos reprovacao
- manter trilha de auditoria de analise e mudanca de status
- isolar validacao, regra de negocio, persistencia e integracoes externas segundo o padrao do projeto
- preparar o fluxo para testes automatizados no Laravel
- documentar claramente o que e requisito legado, o que e evolucao aprovada e o que ainda depende de decisao

## Nao objetivos nesta fase

- consumir, invalidar ou marcar token como usado sem alinhamento adicional
- substituir o mecanismo de autenticacao do fluxo de recusados antes da validacao do negocio
- redefinir integracoes de WhatsApp, push ou e-mail alem do necessario para equivalencia funcional
- remover compatibilidades legadas antes da migracao controlada dos clientes

## Atores envolvidos

- Usuario do app
  - solicita token, valida token, realiza cadastro PF ou PJ e pode reenviar cadastro reprovado
- Time APROMS
  - configura documentos exigidos, consulta cadastros e executa aprovacao, reprovacao ou inativacao
- Backend/API
  - valida contratos, persiste entidades, guarda documentos e dispara integracoes externas
- QA/Produto
  - valida compatibilidade do port com o comportamento legado

## Fonte de verdade funcional

O comportamento legado mapeado no contexto enviado continua como base de compatibilidade para token, validacao, submissao, analise e reenvio. Porem, o desenho alvo do app atual inclui as seguintes evolucoes funcionais:

- rotas separadas para onboarding de pessoa fisica e pessoa juridica
- envio de token considerando `telefone`, `email` e `cpf`/documento
- envio do token em mais de um canal sempre que possivel
- documentos de cadastro definidos dinamicamente pela APROMS
- acesso ao app condicionado ao status do cadastro
- modulo administrativo com filtros mais claros, motivo de reprovacao e log de mudancas

## Desenho funcional alvo das rotas

As rotas finais ainda podem ser refinadas na fase tecnica, mas o PRD passa a exigir separacao entre pessoa fisica e pessoa juridica.

Sugestao inicial:

- `POST /mobile-register-init/pessoa-fisica/token`
- `POST /mobile-register-init/pessoa-juridica/token`
- `POST /mobile-register-init/validar-token`
- `POST /mobile-register-init/pessoa-fisica/cadastro`
- `POST /mobile-register-init/pessoa-juridica/cadastro`
- `GET /mobile-register-init/usuarios`
- `GET /mobile-register-init/usuarios/{id}`
- `POST /mobile-register-init/usuarios/{id}/documentos`
- `PATCH /mobile-register-init/usuarios/{id}/analise`
- `POST /mobile-register-init/cadastro-reprovado/documentos`
- `GET /mobile-register-init/documentos-requeridos`
- `POST /mobile-register-init/documentos-requeridos`
- `PATCH /mobile-register-init/documentos-requeridos/{id}`

## Fluxo macro do produto

### 1. Solicitacao de token

O usuario informa `cpf` ou documento equivalente, `celular` e `email`, em rota especifica de pessoa fisica ou juridica. O sistema gera um token numerico de 6 digitos, grava o registro e tenta enviar o token por WhatsApp e por e-mail, sempre que os dois canais estiverem disponiveis.

### 2. Validacao de token

O usuario informa `cpf` ou documento equivalente e `token`. O sistema apenas confirma se existe token valido nos ultimos 5 minutos. Nao ha consumo do token nem vinculo de sessao.

### 3. Cadastro inicial

O usuario envia `multipart/form-data` em rota especifica de pessoa fisica ou juridica, contendo:

- campo `json` com os dados textuais
- arquivos obrigatorios conforme a configuracao dinamica de documentos exigidos para PF, PJ ou ambos
- `fcm_token` opcional dentro do JSON quando o app ja tiver token do dispositivo disponivel

O sistema valida o aceite, verifica duplicidade, persiste pessoa/usuario/submissao/termo e salva os documentos.

### 4. Analise operacional

O time APROMS lista todos os usuarios do app, filtra por nome, documento, status e tipo de pessoa, consulta os dados basicos e os documentos enviados, pode anexar novos documentos ao cadastro e decide aprovar, reprovar ou inativar conforme o estado atual.

### 5. Pos cadastro

Depois do cadastro inicial, o usuario fica com status pendente de avaliacao. Enquanto estiver pendente, consegue acessar o app com restricao de funcionalidades.

### 6. Reenvio apos reprovacao

O usuario reprovado autenticado envia novamente os documentos exigidos. O sistema volta o status para pendente e cria nova submissao para reanalise.

## Tipos de cadastro

### Pessoa fisica

Campos basicos:

- nome completo
- email
- celular
- senha
- documentos dinamicos

### Pessoa juridica

Campos basicos:

- nome completo
- email
- celular
- senha
- documentos dinamicos

## Requisitos funcionais

### RF-01: Enviar token de cadastro por tipo de pessoa

Endpoints alvo:

- `POST /mobile-register-init/pessoa-fisica/token`
- `POST /mobile-register-init/pessoa-juridica/token`

Entradas minimas:

- `cpf` ou documento informado pelo fluxo
- `celular`
- `email`

Regras:

- gerar token numerico de 6 digitos
- gravar token em `tb_token_cadastro_mobile`
- persistir `data_criacao`
- bloquear reenvio por 60 segundos para o mesmo contexto validado pelo legado
- disparar envio de WhatsApp via webhook Meta quando houver telefone valido
- disparar envio de e-mail com o token de cadastro quando houver e-mail valido
- enviar pelos dois canais sempre que possivel
- retornar o token na propria resposta apenas se a compatibilidade legada ainda for exigida no rollout

Resultado esperado:

- token registrado para consulta posterior
- feedback de sucesso para o cliente

Observacao de compatibilidade:

- embora retornar o token na resposta reduza seguranca operacional, esse comportamento faz parte do legado e nao deve ser alterado silenciosamente na primeira versao do port

### RF-02: Validar token de cadastro

Endpoint alvo:

- `POST /mobile-register-init/validar-token`

Entradas minimas:

- `cpf` ou documento informado pelo fluxo
- `token`

Regras:

- considerar valido apenas token existente em `tb_token_cadastro_mobile`
- o token precisa ter sido criado nos ultimos 5 minutos
- o endpoint retorna apenas `true` quando encontra correspondencia valida
- o token nao e consumido
- o token nao e marcado como usado
- o endpoint nao cria sessao nem autenticacao

Observacao de compatibilidade:

- o cadastro efetivo nao depende dessa validacao no backend legado; a existencia desse endpoint nao implica obrigatoriedade de prova de validacao no passo seguinte

### RF-03: Cadastrar usuario pessoa fisica

Endpoint alvo:

- `POST /mobile-register-init/pessoa-fisica/cadastro`

Contrato de entrada:

- obrigatoriamente `multipart/form-data`
- os dados textuais chegam em `$_POST['json']`
- os arquivos chegam em `$_FILES`

Campos minimos no JSON:

- `cpf`
- `nome_completo`
- `email`
- `celular`
- `senha`
- `aceitou_termos = 'true'`

Campo opcional recomendado:

- `fcm_token`

Regras de negocio:

- tratar o cadastro como pessoa fisica
- validar que houve aceite de termos
- validar documentos obrigatorios dinamicos aplicaveis a pessoa fisica
- salvar documentos no storage definido para onboarding do app
- validar duplicidade em `tb_usuario` por documento e e-mail
- criar ou atualizar registros correlatos de pessoa
- criar usuario com:
  - `status_usuario = 'P'`
  - tipo/grupo conforme regra de usuario do app
- inserir submissao em `tb_submissao_motorista` com `status_avaliado = 'P'`
- gravar aceite em `tb_aceite_termo`
- executar a persistencia principal em transacao

Saida esperada:

- usuario do app criado como pendente
- submissao registrada para analise
- documentos armazenados

Observacoes de compatibilidade:

- o backend legado nao exige prova de token validado nesse endpoint
- o port deve preservar o contrato `multipart + json` para evitar quebra de cliente
### RF-04: Cadastrar usuario pessoa juridica

Endpoint alvo:

- `POST /mobile-register-init/pessoa-juridica/cadastro`

Contrato de entrada:

- obrigatoriamente `multipart/form-data`
- os dados textuais chegam em `$_POST['json']`
- os arquivos chegam em `$_FILES`

Campos minimos no JSON:

- `cpf` ou documento principal do fluxo
- `nome_completo`
- `email`
- `celular`
- `senha`
- `aceitou_termos = 'true'`

Campo opcional recomendado:

- `fcm_token`

Regras de negocio:

- tratar o cadastro como pessoa juridica
- validar que houve aceite de termos
- validar documentos obrigatorios dinamicos aplicaveis a pessoa juridica
- salvar documentos no storage definido para onboarding do app
- validar duplicidade em `tb_usuario` por documento e e-mail
- criar ou atualizar registros correlatos de pessoa
- criar usuario com:
  - `status_usuario = 'P'`
  - tipo/grupo conforme regra de usuario do app
- inserir submissao em `tb_submissao_motorista` com `status_avaliado = 'P'`
- gravar aceite em `tb_aceite_termo`
- executar a persistencia principal em transacao

Saida esperada:

- usuario do app criado como pendente
- submissao registrada para analise
- documentos armazenados

### RF-05: Configurar documentos dinamicos de cadastro

Objetivo:

- permitir que a APROMS defina quais documentos devem ser exigidos no onboarding do app

Capacidades minimas:

- cadastrar documento requerido
- editar documento requerido
- ativar ou desativar documento requerido
- definir escopo do documento:
  - apenas pessoa fisica
  - apenas pessoa juridica
  - ambos
- definir se o documento e obrigatorio
- definir ordem de exibicao quando necessario

Regras:

- o cadastro do app deve consultar essa configuracao para validar os uploads
- a alteracao da configuracao afeta apenas novas submisses ou reenvios, salvo decisao contraria do produto
- o modulo deve permitir expansao futura para regras adicionais, como quantidade maxima de arquivos ou tipos aceitos

### RF-06: Listar usuarios do app para analise

Endpoint alvo:

- `GET /mobile-register-init/usuarios`

Comportamento esperado:

- listar todos os usuarios do app vinculados a esse onboarding
- nao limitar a listagem apenas aos pendentes

Filtros aceitos:

- `nome`
- `documento`
- `status`
- `tipo_pessoa`
- `page`
- `per_page`

Diretriz para o port:

- se a compatibilidade externa do legado for obrigatoria, manter alias para a rota historica
- para o app atual, preferir resposta paginada padrao e sem nome enganoso

### RF-07: Consultar detalhe do usuario em analise

Endpoint alvo:

- `GET /mobile-register-init/usuarios/{id}`

Retorno minimo:

- dados basicos do usuario
- tipo de pessoa
- status atual
- documentos enviados
- historico de analises e mudancas de status
- motivo de reprovacao mais recente, quando houver

Capacidade adicional:

- na visao detalhada, o modulo administrativo deve permitir upload de novos documentos para o usuario quando a operacao exigir complemento manual

### RF-08: Aprovar, reprovar ou inativar usuario do app

Endpoint alvo:

- `PATCH /mobile-register-init/usuarios/{id}/analise`

Autenticacao:

- exige bearer token JWT no header `Authorization`
- o claim `user` do JWT e usado como `id_usuario_analise`

Entradas de body:

- `status = A|R|I`
- `observacao` obrigatoria para `R` e `I`
- `motivo_reprovacao` obrigatorio para `R`

Regras de negocio:

- `A`:
  - aprova usuario
  - atualiza `tb_usuario.status_usuario = 'A'`
  - registra submissao com status `A`
  - so pode aprovar se o status atual for `P`, `R` ou `I`
- `R`:
  - so pode reprovar se o status atual for `P` ou `A`
  - atualiza status para `R`
  - registra submissao com status `R`
  - motivo de reprovacao obrigatorio
  - observacao obrigatoria
- `I`:
  - so pode inativar se o status atual for `A`
  - atualiza status para `I`
  - registra submissao com status `I`
  - observacao obrigatoria

Integracoes disparadas:

- para `A` e `R`, enviar e-mail
- para `A` e `R`, enviar push Firebase
- para `A` e `R`, enviar WhatsApp

Resultado esperado:

- historico da analise preservado em `tb_submissao_motorista`
- trilha de auditoria com identificacao do analista

### RF-09: Reenviar documentos apos reprovacao

Endpoint alvo:

- `POST /mobile-register-init/cadastro-reprovado/documentos`

Autenticacao:

- exige bearer JWT do proprio usuario reprovado
- o sistema extrai o login do token e usa esse valor como documento base da operacao

Contrato de entrada:

- `multipart/form-data`
- campo `json` com dados textuais
- arquivos obrigatorios conforme a configuracao dinamica aplicavel ao tipo de pessoa
- `fcm_token` opcional no campo `json` para atualizar o token do dispositivo quando necessario

Regras de negocio:

- so permitir reenvio se `tb_usuario.status_usuario = 'R'`
- a principio, exigir reenvio principalmente dos documentos
- permitir atualizar dados textuais e `fcm_token` quando esses dados precisarem ser corrigidos no app
- voltar `status_usuario` para `P`
- substituir ou versionar documentos conforme estrategia definida na implementacao
- criar nova linha em `tb_submissao_motorista` com `status_avaliado = 'P'`

Resultado esperado:

- cadastro reprovado retorna para fila de analise
- documentos anteriores sao substituidos
- nova submissao fica registrada no historico

Consulta complementar obrigatoria para esse fluxo:

- `GET /mobile-register-init/cadastro-reprovado/me`

Retorno minimo esperado:

- identificacao basica do usuario autenticado
- tipo de pessoa
- status atual do cadastro
- motivo da reprovacao vigente
- observacao da analise, quando houver
- campos textuais do cadastro necessarios para preencher a tela de ajuste
- lista de documentos requeridos para o tipo de pessoa
- lista de documentos atualmente enviados, quando essa exibicao fizer sentido para o app

Regras:

- so deve responder para usuario autenticado cujo status atual seja `R`
- deve servir como fonte de dados para a tela de correcao/reenvio no app
- deve permitir ao frontend saber o que precisa ser reenviado e quais dados precisam ser reapresentados
- nao deve depender de consulta administrativa da APROMS para montar a experiencia do usuario final

### RF-10: Aplicar acesso ao app conforme status de cadastro

Regras:

- usuario com status `P` pode autenticar no app, mas com restricao de funcionalidades
- usuario com status `A` pode acessar livremente as funcionalidades permitidas ao seu perfil
- usuario com status `R` deve ser direcionado ao fluxo de ajuste/reenvio de documentos
- usuario com status `I` deve permanecer sem acesso operacional pleno, conforme policy do produto

Observacao:

- o backend precisa expor o status do cadastro de forma clara para o app aplicar a experiencia correta

## Regras de status

### `tb_usuario.status_usuario`

Estados minimos identificados:

- `P` = pendente
- `A` = aprovado/ativo
- `R` = recusado
- `I` = inativo

### `tb_submissao_motorista.status_avaliado`

O historico de analise usa os mesmos codigos:

- `P`
- `A`
- `R`
- `I`

## Regras de transicao

Leitura atualizada para o app:

- `cadastro PF/PJ` cria usuario em `P`
- `analise` com `A` permite `P -> A`, `R -> A` e `I -> A`
- `analise` com `R` permite `P -> R` e `A -> R`
- `analise` com `I` permite `A -> I`
- `reenvio de documentos` permite `R -> P`

Nao deve haver port silencioso de transicoes adicionais sem alinhamento de produto.

## Requisitos de integracao

### WhatsApp

- envio no fluxo de token via webhook Meta
- envio no fluxo de analise para `A` e `R`

### E-mail

- envio no fluxo de token com o codigo de cadastro
- envio no fluxo de analise para `A` e `R`

### Push Firebase

- envio no fluxo de analise para `A` e `R`
- o backend deve usar `tb_usuario.fcm_token` como origem principal do token do dispositivo
- o cadastro e o reenvio podem receber `fcm_token` no `json` para alimentar esse campo desde o onboarding
- a ausencia de `fcm_token` nao deve bloquear aprovacao ou reprovacao

Diretriz:

- no port inicial, as integracoes devem ser tratadas como dependencias do dominio e isoladas em servicos/adapters
- o fracasso de integracoes deve ter comportamento explicitado na implementacao e nos testes, pois o legado atual apenas indica o disparo, nao a politica de retry/rollback
- no baseline implementado, falhas de WhatsApp, e-mail e push sao tratadas como `best effort`: registrar erro e seguir sem rollback da transacao principal

## Requisitos de armazenamento de arquivos

- o fluxo depende de upload multipart
- os arquivos obrigatorios passam a variar pela configuracao dinamica de documentos e pelo tipo de pessoa
- o caminho legado pode ser preservado apenas se isso nao conflitar com o novo desenho do onboarding
- a substituicao ou versao de arquivos no reenvio deve manter a identidade logica do cadastro e a rastreabilidade administrativa

## Contratos e compatibilidade

### Compatibilidades obrigatorias no MVP

- manter as rotas legadas ou prover alias equivalentes durante a migracao, quando houver cliente dependente
- aceitar `multipart/form-data` com campo `json`
- nao exigir token validado no cadastro efetivo
- nao consumir token em `ValidarToken`
- manter a logica de status e o papel do JWT no fluxo APROMS e no reenvio do recusado

### Melhorias permitidas apenas com alinhamento previo

- trocar o retorno de `usuariosPendentes` por payload paginado padrao
- impedir que `TokenCadastro` retorne o token em resposta
- atrelar `ValidarToken` ao cadastro PF/PJ
- introduzir marcacao de token usado
- migrar autenticacoes legadas para um unico padrao do app

## Desenho alvo no Laravel

O port deve seguir a arquitetura ja adotada no projeto:

- rotas em arquivo de dominio dedicado dentro de `routes/api/`
- `Controller` enxuto, sem regra pesada
- `FormRequest` para validacoes de contrato
- `Action` para regra de negocio
- `Repository` para persistencia e consulta
- respostas padronizadas sempre que isso nao quebrar a compatibilidade externa necessaria

Sugestao de decomposicao funcional:

- acao de envio de token
- acao de validacao de token
- acao de cadastro pessoa fisica
- acao de cadastro pessoa juridica
- acao de consulta de documentos requeridos
- acao de administracao de documentos requeridos
- acao de listagem administrativa
- acao de consulta detalhada do usuario
- acao de analise APROMS
- acao de reenvio de cadastro reprovado
- acao/policy de restricao de acesso por status

## Riscos e pontos de atencao

- o nome `usuariosPendentes` mascara um comportamento mais amplo do que o nome sugere
- o token de cadastro tem valor limitado de seguranca porque retorna na resposta e nao e consumido
- o fluxo de cadastro e o fluxo de reenvio usam autenticacoes diferentes e independentes
- `multipart/form-data` com JSON em string costuma gerar erro em clientes e testes se nao estiver muito bem documentado
- o comportamento transacional das integracoes externas ainda precisa ser decidido no Laravel
- pode haver diferenca entre nomes de tabelas legadas e modelos/esquemas atuais do app, exigindo mapeamento cuidadoso
- a introducao de documentos dinamicos exige cuidado para nao quebrar validacao de cadastros ja iniciados
- o acesso restrito enquanto pendente depende de definicao clara das funcionalidades bloqueadas no app e no backend
- a tela administrativa de detalhe com upload manual de documentos precisa de regra clara de auditoria e autoria

## Perguntas em aberto antes da implementacao

- o port deve manter exatamente os paths legados de armazenamento ou apenas a semantica funcional?
- a resposta de `usuariosPendentes` precisa ser 100% compativel com clientes atuais ou pode coexistir com um formato novo?
- o JWT do fluxo APROMS e do recusado sera mantido como legado ou adaptado para `auth:sanctum` com camada de compatibilidade?
- falhas de e-mail, push e WhatsApp devem abortar a operacao principal ou apenas registrar erro e seguir?
- o onboarding do app vivera em qual dominio do app atual: `auth`, `crm`, `shared` ou modulo dedicado?
- quais funcionalidades devem permanecer acessiveis quando o usuario estiver em `P`?
- o detalhe administrativo podera sobrescrever documentos do usuario ou apenas anexar complementos?
- o motivo de reprovacao vira tabela de apoio obrigatoria ou campo livre inicialmente?

## Criterios de aceite do PRD

- o documento descreve o fluxo alvo de token, cadastro PF/PJ, documentos dinamicos, analise e reenvio
- o documento explicita as diferencas entre legado e desenho novo quando houver
- o contrato `multipart/form-data` com campo `json` esta documentado
- as regras de status e transicoes estao explicitadas
- os filtros e capacidades do modulo administrativo estao descritos
- o modulo de documentos dinamicos esta descrito
- as dependencias externas e os riscos de port estao identificados
- o time de backend consegue usar este material como base para desenhar `routes`, `FormRequest`, `Action`, `Repository` e testes

## Entregaveis esperados na proxima etapa

Com este PRD aprovado, a proxima fase pode detalhar:

- desenho de rotas Laravel
- contratos de request/response
- mapeamento de tabelas/modelos
- estrategia de autenticacao por endpoint
- estrategia de storage dos documentos
- desenho do modulo de documentos dinamicos
- desenho das regras de acesso restrito por status
- cenarios de teste de feature e regras de transicao
