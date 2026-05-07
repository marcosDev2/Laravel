# PRD Frontend - Consulta de Parcelas do Beneficiado

## Objetivo

Implementar no frontend a tela de consulta de parcelas do beneficiado usando o endpoint dedicado do backend.

O fluxo existe para localizar documentos `CIOT` e `DFD` ainda consultaveis pelo posto e exibir suas parcelas agrupadas por documento.

## Entradas consideradas

- Spec funcional de referencia:
  - `specs/lancamento/SPEC_FILTRO_CONSULTA_BENEFICIADO.md`
- Rota publicada no backend:
  - `GET /api/posto/documentos-digitais/consulta-parcelas-beneficiado`
- Contexto ativo do usuario:
  - contexto `posto` via Sanctum

## Escopo

Este PRD vale apenas para:

- tela de consulta de parcelas do beneficiado
- busca de documentos `CIOT` e `DFD`
- exibicao agrupada por documento com `parcelas[]`
- aplicacao dos quatro filtros do fluxo legado

Fora de escopo neste corte:

- consumo/finalizacao de documento digital
- token de consumo
- listagem generica de `/api/posto/documentos-digitais`
- fluxos de `FRETE_DIGITAL`

## Objetivo operacional da tela

Permitir que o usuario informe combinacoes de filtros do beneficiado e recupere:

- dados do beneficiado
- documentos encontrados
- parcelas de cada documento
- indicacao de `lancar_carta`

O frontend nao deve tentar reproduzir a logica de busca progressiva no cliente. A ordem de tentativas e responsabilidade do backend.

## Endpoint do frontend

```http
GET /api/posto/documentos-digitais/consulta-parcelas-beneficiado
```

## Query params aceitos

Usar preferencialmente estes nomes no frontend:

- `cnpj_cpf_beneficiado`
- `cte`
- `cpf_cnpj_transportadora`
- `placa_caminhao`

Observacao:

- o backend aceita aliases do contrato atual, mas o frontend deve padronizar os nomes acima para evitar ambiguidade

## Regra de busca

O backend executa tentativas de busca em ordem e para na primeira com resultado.

Ordem aplicada pelo backend:

1. `beneficiado + cte + transportadora + placa`
2. `beneficiado + transportadora + placa`
3. `beneficiado + cte + transportadora`
4. `(transportadora + placa) OR (cte + transportadora)`
5. `beneficiado`

## Regras de habilitacao da busca no frontend

O frontend deve evitar request quando a combinacao informada nao gera tentativa valida.

### Combinacoes validas

- `cnpj_cpf_beneficiado` apenas
- `cnpj_cpf_beneficiado + cpf_cnpj_transportadora + placa_caminhao`
- `cnpj_cpf_beneficiado + cte + cpf_cnpj_transportadora`
- `cnpj_cpf_beneficiado + cte + cpf_cnpj_transportadora + placa_caminhao`
- `cte + cpf_cnpj_transportadora + placa_caminhao`

### Combinacoes invalidas

- nenhum filtro
- apenas `cte`
- apenas `cpf_cnpj_transportadora`
- apenas `placa_caminhao`
- `cte + cpf_cnpj_transportadora` sem placa
- `cpf_cnpj_transportadora + placa_caminhao` sem cte
- `cnpj_cpf_beneficiado + cte` sem transportadora
- `cnpj_cpf_beneficiado + placa_caminhao` sem transportadora
- `cnpj_cpf_beneficiado + cpf_cnpj_transportadora` sem placa e sem cte

### Comportamento recomendado do botao Buscar

- habilitar somente quando houver combinacao valida
- se a tela permitir clicar com combinacao invalida, tratar `422` com a mensagem do backend

## Comportamento esperado da UI

### 1. Contexto

- a tela exige contexto ativo do tipo `posto`
- sem contexto `posto`, o modulo deve ser bloqueado pelo fluxo padrao da aplicacao

### 2. Filtros

Campos da busca:

- `CNPJ/CPF do beneficiado`
- `CTE`
- `CPF/CNPJ da transportadora`
- `Placa do caminhao`

Comportamento:

- permitir busca parcial apenas nas combinacoes validas acima
- manter os filtros preenchidos apos a consulta
- permitir limpar filtros e resultado

### 3. Resultado

Exibir no topo:

- `cnpj_cpf_beneficiado`
- `nome_beneficiado`
- indicador `lancar_carta`

Exibir lista de documentos:

- um card ou bloco por documento retornado
- cada documento deve render suas `parcelas` dentro dele
- nao separar parcelas em uma listagem paralela desconectada do documento

### 4. Estado sem resultado

- quando o backend responder `404` com `Nenhum resultado encontrado`, exibir estado vazio da tela
- nao tratar esse caso como erro tecnico

## Contrato de resposta

Resposta de sucesso:

```json
{
  "data": {
    "cnpj_cpf_beneficiado": "07446758120",
    "nome_beneficiado": "Motorista Lyzi",
    "documentos": [
      {
        "nome_beneficiado": "Motorista Lyzi",
        "cnpj_cpf_beneficiado": "07446758120",
        "telefone_beneficiado": "67999999999",
        "cnpj_transportadora": "12345678000199",
        "obs": "Documento com parcelas disponiveis",
        "cte": "23432",
        "placa_caminhao": "BRA2E19",
        "id_transportadora": 123,
        "razao_social_transportadora": "TRANSPORTADORA EXEMPLO",
        "data_declaracao": "2026-04-08 10:30:40",
        "numero_doc": "23432",
        "nome_produto": "CIOT",
        "parcelas": [
          {
            "descricao": "ADIANTAMENTO",
            "valor": "500.00",
            "situacao": "D",
            "liberacao": "2026-04-08 10:30:40",
            "data_bloqueio": null,
            "sigla_tipo_doc": "AD",
            "id_doc": "lancamento_uuid",
            "id_tipo_documento": "tipo-documento-uuid",
            "id_lancamento": "lancamento_item_uuid"
          }
        ]
      }
    ],
    "lancar_carta": false
  }
}
```

## Observacao sobre o retorno de beneficiado

Quando a tentativa vencedora inclui `beneficiado`, o backend pode retornar tambem estes campos dentro do item de `documentos[]`:

- `nome_beneficiado`
- `cnpj_cpf_beneficiado`

Quando a tentativa vencedora nao inclui `beneficiado`, esses dois campos podem vir apenas no nivel raiz.

Regra para o frontend:

- preferir os campos do documento quando existirem
- usar os campos do nivel raiz como fallback visual

## Campos relevantes para renderizacao

### Nivel raiz

- `cnpj_cpf_beneficiado: string | null`
- `nome_beneficiado: string | null`
- `lancar_carta: boolean`

### Documento

- `nome_beneficiado?: string`
- `cnpj_cpf_beneficiado?: string`
- `telefone_beneficiado: string | null`
- `cnpj_transportadora: string`
- `obs: string | null`
- `cte: string`
- `placa_caminhao: string | null`
- `id_transportadora: string | number`
- `razao_social_transportadora: string`
- `data_declaracao: string | null`
- `numero_doc: string`
- `nome_produto: 'DFD' | 'CIOT'`
- `parcelas: Parcela[]`

### Parcela

- `descricao: string`
- `valor: string | number`
- `situacao: string`
- `liberacao: string | null`
- `data_bloqueio: string | null`
- `sigla_tipo_doc: string`
- `id_doc: string | number`
- `id_tipo_documento: string | number`
- `id_lancamento: string | number`
- `erro?: string`

## Regras de exibicao das parcelas

- se `situacao === 'BT'`, destacar como bloqueada
- se `erro` existir, exibir alerta visual no item da parcela
- `valor` ja vem tratado pelo backend; o frontend nao deve recalcular saldo residual

## Regras de `lancar_carta`

- `lancar_carta` vem pronto do backend
- o frontend nao deve recalcular essa regra
- quando `true`, exibir a acao dependente de carta somente se esse fluxo existir na tela
- quando `false`, ocultar ou desabilitar essa acao

## Erros esperados

### 422

Mensagem esperada:

```txt
Todos os campos obrigatorios
```

Uso na UI:

- exibir mensagem de validacao da busca
- manter os filtros preenchidos
- nao limpar o resultado anterior automaticamente, a menos que a tela decida reiniciar a busca

### 404

Mensagem esperada:

```txt
Nenhum resultado encontrado
```

Uso na UI:

- exibir estado vazio da consulta
- nao tratar como falha tecnica de infraestrutura

### 401 / 403

Uso na UI:

- seguir o tratamento padrao do sistema para autenticacao e contexto invalido

## Ordenacao e pagina

- esta consulta nao e paginada
- o frontend deve assumir que o backend devolve todos os documentos encontrados na tentativa vencedora

## Recomendacoes de implementacao

### Estrutura minima de tela

1. bloco de filtros
2. botao `Buscar`
3. botao `Limpar`
4. cabecalho do beneficiado
5. lista de documentos
6. lista de parcelas dentro de cada documento

### Estados de tela

- inicial sem consulta
- carregando
- sucesso com documentos
- vazio sem resultado
- erro de validacao
- erro tecnico inesperado

### Comportamentos recomendados

- desabilitar o botao `Buscar` durante request em andamento
- usar debounce apenas se houver busca automatica; para busca manual, nao e necessario
- persistir os filtros localmente na tela enquanto o usuario navega no resultado

## Criterios de aceite

1. O frontend consegue consultar usando os quatro filtros publicados.
2. O botao de busca nao envia combinacoes claramente invalidas.
3. O resultado renderiza `documentos[]` com `parcelas[]` aninhadas.
4. A UI trata corretamente `422` e `404`.
5. `lancar_carta` e consumido como valor pronto do backend.
6. O frontend nao usa `/api/posto/documentos-digitais` como substituto desta tela.

## Arquivo relacionado

- `specs/lancamento/SPEC_FILTRO_CONSULTA_BENEFICIADO.md`
