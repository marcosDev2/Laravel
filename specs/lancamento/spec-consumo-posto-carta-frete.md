# Spec do consumo do posto na Carta Frete

## Objetivo

Este documento descreve o que hoje o sistema considera como **consumo do posto** na Carta Frete.

No fluxo atual, esse consumo acontece no momento do **lancamento do documento**. Ou seja, o "anexo de documento" nao eh uma etapa isolada: ele faz parte da efetivacao do consumo.

## Conceito de consumo no fluxo atual

Para Carta Frete (`DocFrete`), o consumo do posto acontece quando o posto efetiva um lancamento para um documento ja existente.

Na implementacao atual, isso ocorre pela rota:

- `POST /docFrete/utilizacaoDocumento/cadastraArquivoDoDoc`

Apesar do nome, essa rota nao faz apenas upload. Ela representa a **efetivacao do lancamento pelo posto**, com reflexo em status, log, anexos e contabil.

## O que caracteriza o consumo

No fluxo atual, o consumo do posto eh identificado pelos seguintes efeitos:

1. o lancamento de frete eh atualizado;
2. o status do documento passa para `L`;
3. o valor do pagamento (`valor_pag`) eh definido;
4. o tipo de documento eh definido ou ajustado;
5. o peso de chegada pode ser informado quando aplicavel;
6. o posto anexa os comprovantes/documentos;
7. o sistema grava log da acao;
8. o sistema gera o lancamento contabil correspondente.

Em outras palavras: **consumir no posto = lancar o documento**.

## Onde isso acontece no codigo

- Entrada HTTP: [LancamentoNovo.php](/C:/Apache24/htdocs/nix/app/DocFrete/Controller/LancamentoNovo.php:33)
- Regra principal: [CadastraArquivoDoDoc.php](/C:/Apache24/htdocs/nix/app/DocFrete/Controller/CadastraArquivoDoDoc.php:15)
- Registro da rota: [DocFreteRouter.php](/C:/Apache24/htdocs/nix/app/DocFrete/subRoutes/DocFreteRouter.php:116)

## Passo a passo do consumo

### 1. Recebe os dados do lancamento e os arquivos

A rota espera `multipart/form-data` com:

- `json`: dados do lancamento
- arquivos em `$_FILES`

Campos principais usados no lancamento:

- `codigo`
- `numero_doc`
- `id_tipo_documento`
- `valor_pag`
- `peso_chegada`
- `tipo_empresa`
- `id_transportadora`
- `id_posto`

### 2. Valida se o lancamento base existe

O sistema busca o registro em `tb_lancamento_doc_frete` usando `codigo`.

Se nao existir, a operacao falha.

### 3. Valida se o documento pode ser consumido

O fluxo bloqueia:

- ausencia de arquivo valido;
- ausencia de `id_tipo_documento`;
- ausencia de `valor_pag`;
- peso de chegada ausente para documento saldo;
- peso de chegada informado para tipo que nao aceita saldo;
- `peso_chegada` acima do limite;
- `valor_pag` acima dos limites da regra;
- documento ja aprovado (`status_lancamento = 'A'`);
- duplicidade de documento ativo do mesmo numero/tipo em status `L` ou `A`.

### 4. Atualiza o lancamento do documento

Ao efetivar o consumo, o sistema atualiza `tb_lancamento_doc_frete` com:

- `status_lancamento = 'L'`
- `data_lancamento = now()`
- `conferido = false`
- `numero_doc`
- `valor_pag`
- `peso_chegada`
- `id_tipo_documento`
- `valor_taxa_posto`
- `valor_taxa_transp`

Esse eh o ponto central do consumo: o posto transforma o registro em um **lancamento efetivo**.

### 5. Recalcula as taxas do posto e da transportadora

O sistema consulta configuracoes de produto para:

- posto
- transportadora/matriz/filial

Depois calcula:

- `valor_taxa_posto`
- `valor_taxa_transp`

Esses valores passam a compor o lancamento consumido.

### 6. Grava log operacional

Insere em `tb_log_doc_frete` um log com:

- `id_usuario`
- `id_lancamento_doc_frete`
- `data_log`
- `acao = 'L'`
- `id_produto = 2`

Isso registra que o documento foi lancado/consumido no fluxo de Carta Frete.

### 7. Salva os anexos do consumo

Os arquivos sao gravados no storage em:

```text
docFrete/YYYY-MM/{cnpj_cpf_da_transportadora}
```

Formato base do nome:

```text
{sequencia}_{cnpj}_{codigo}_{timestamp}
```

Ou seja, o anexo eh evidencia do consumo, mas nao o consumo em si.

### 8. Gera reflexo contabil

Depois do lancamento, o sistema cria um movimento contabil com historico:

- `POSTO REALIZA LANÇAMENTO DE PARCELA - FRETE`

Movimentos:

- credito em conta `1513`
- debito em conta `1462`

Ao final, o `id_lancamento_contabil` eh salvo no proprio lancamento de frete.

## Entendimento funcional

No modelo atual, o consumo do posto nao aparece como uma entidade separada chamada "consumo".

Ele eh materializado pelo proprio **lancamento do documento**.

Por isso, para refatoracao:

- se o objetivo for manter o comportamento atual, o caso de uso deve ser tratado como **efetivar consumo/lancamento da Carta Frete**;
- o upload de arquivo deve ser visto como parte acessoria da operacao.

## Recomendacao para a refatoracao

Se a nova implementacao em Laravel quiser ficar mais clara, o ideal eh nomear esse caso de uso como algo proximo de:

- `EfetivarLancamentoCartaFrete`
- `ConsumirCartaFreteNoPosto`
- `RegistrarConsumoCartaFrete`

## Recomendacao de API

Se continuar tudo junto na mesma operacao:

- manter `POST` faz mais sentido, porque existe mudanca de estado + upload + efeitos de negocio

Se quiser separar responsabilidades:

- `POST /carta-frete/{id}/consumos`
- `POST /carta-frete/{id}/anexos`
- `PATCH /carta-frete/lancamentos/{id}`

## Conclusao

Hoje, no sistema legado, o **consumo do posto da Carta Frete acontece no lancamento**.

Mais especificamente:

- o posto informa os dados do documento;
- anexa arquivos;
- o sistema muda o status para `L`;
- grava log;
- recalcula taxas;
- gera contabilizacao.

Entao o spec correto eh tratar essa operacao como **consumo/efetivacao do documento no posto**, e nao apenas como anexo.
