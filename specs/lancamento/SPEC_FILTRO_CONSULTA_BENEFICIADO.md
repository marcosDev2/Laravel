# Spec da consulta de parcelas do beneficiado

## Objetivo

Documentar a regra de negocio da rota `GET /docFrete/beneficiado/consultaParcelas`, usada para consultar documentos de CIOT e DFD com suas parcelas por filtros informados na tela do beneficiado.

Esta spec serve como referencia funcional para implementar a mesma logica em outro sistema. Os detalhes de classes, nomes de tabelas e SQL abaixo sao apenas referencia do legado, nao obrigacao de implementacao.

## Rota

- Metodo: `GET`
- Caminho: `/docFrete/beneficiado/consultaParcelas`
- Middleware: `jwt-auth`
- Controller da rota: `App\DocFrete\Controller\LancamentoNovo::consultaParcelasBeneficiario`
- Regra executada: `App\DocFrete\Controller\DocFrete::consultaParcelasBeneficiario`

## Query params aceitos

- `cnpj_cpf_beneficiado`
- `cte`
- `cpf_cnpj_transportadora`
- `placa_caminhao`

## Filtro fixo

Toda tentativa de busca aplica tambem o filtro de status:

```sql
x.status_lancamento_posto IN ('D','P','B')
```

## Resultado esperado

A consulta deve retornar documentos encontrados, e cada documento deve conter suas parcelas dentro dele.

Ou seja, o agrupamento principal e por documento. As parcelas nao devem vir soltas em uma lista separada.

Formato conceitual:

```ts
type ConsultaParcelasBeneficiadoResponse = {
  documentos: Documento[]
  lancar_carta: boolean
}

type Documento = {
  dados_do_documento: unknown
  parcelas: Parcela[]
}

type Parcela = {
  dados_da_parcela: unknown
}
```

## Fonte da consulta no legado

A consulta monta uma CTE `base` unificando documentos de:

- DFD: `tb_lancamento_dfd`, `tb_dfd`, `tb_transportadora`, `tb_tipo_documento`
- CIOT: `tb_lancamento_ciot`, `tb_ciot_antt`, `tb_transportadora`, `tb_tipo_documento`

Os dois produtos retornam campos padronizados com alias `x`, usados pelos filtros.

## Campos usados nos filtros no legado

| Query param | Campo SQL |
| --- | --- |
| `cnpj_cpf_beneficiado` | `x.cnpj_cpf_beneficiado = ?` |
| `cte` | `x.num_cte = ?` |
| `cpf_cnpj_transportadora` | `x.cpf_cnpj_transportadora = ?` |
| `placa_caminhao` | `x.placa_caminhao = ?` |

Existe tambem um bloco auxiliar `or2`, criado somente quando `cte` e `cpf_cnpj_transportadora` forem informados:

```sql
(x.num_cte = ? AND x.cpf_cnpj_transportadora = ?)
```

## Ordem de tentativa da busca

A busca nao deve tratar todos os filtros como obrigatorios ao mesmo tempo. Ela deve montar uma lista de tentativas e executar uma por vez ate encontrar resultado.

Ordem atual:

1. `beneficiado + cte + transportadora + placa`
2. `beneficiado + transportadora + placa`
3. `beneficiado + cte + transportadora`
4. `(transportadora + placa) OR (cte + transportadora)`
5. `beneficiado`

Uma tentativa so entra na lista quando todos os filtros exigidos por ela estiverem presentes.

## Casos de busca

| Params informados | Tentativas executadas, em ordem |
| --- | --- |
| `cnpj_cpf_beneficiado`, `cte`, `cpf_cnpj_transportadora`, `placa_caminhao` | 1, 2, 3, 4, 5 |
| `cnpj_cpf_beneficiado`, `cpf_cnpj_transportadora`, `placa_caminhao` | 2, 5 |
| `cnpj_cpf_beneficiado`, `cte`, `cpf_cnpj_transportadora` | 3, 5 |
| `cte`, `cpf_cnpj_transportadora`, `placa_caminhao` | 4 |
| somente `cnpj_cpf_beneficiado` | 5 |
| `cnpj_cpf_beneficiado` com `cte` sem transportadora | 5 |
| `cnpj_cpf_beneficiado` com `placa_caminhao` sem transportadora | 5 |
| `cnpj_cpf_beneficiado` com `cpf_cnpj_transportadora` sem placa e sem cte | 5 |
| somente `cte` | nenhuma tentativa valida |
| somente `cpf_cnpj_transportadora` | nenhuma tentativa valida |
| somente `placa_caminhao` | nenhuma tentativa valida |
| `cte` e `cpf_cnpj_transportadora` sem placa | nenhuma tentativa valida |
| `cpf_cnpj_transportadora` e `placa_caminhao` sem cte | nenhuma tentativa valida |
| nenhum parametro | nenhuma tentativa valida |

Quando nao existe nenhuma tentativa valida, a rota lanca:

```txt
Todos os campos obrigatorios
```

## Comportamento das tentativas

Para cada tentativa valida:

- monta o `WHERE` usando a combinacao da tentativa;
- aplica o filtro fixo de status;
- executa a consulta na base unificada de DFD e CIOT;
- se a consulta retornar dados, para a busca e formata o retorno;
- se a consulta nao retornar dados, tenta a proxima combinacao.

Se todas as tentativas validas forem executadas e nenhuma retornar dados, a rota lanca:

```txt
Nenhum resultado encontrado
```

## Detalhe do caso 4

O caso 4 so e considerado valido quando estes tres params existem:

- `cte`
- `cpf_cnpj_transportadora`
- `placa_caminhao`

O `WHERE` gerado fica equivalente a:

```sql
WHERE (
    (x.cpf_cnpj_transportadora = ? AND x.placa_caminhao = ?)
    OR
    (x.num_cte = ? AND x.cpf_cnpj_transportadora = ?)
)
AND x.status_lancamento_posto IN ('D','P','B')
```

## Formatacao do retorno no legado

Quando a tentativa encontrada inclui `beneficiado`, o retorno legado e agrupado por transportadora/documento com os dados do beneficiado dentro de cada item de `documentos`.

Quando a tentativa encontrada nao inclui `beneficiado`, o retorno legado usa os dados do beneficiado no nivel raiz, vindos do primeiro registro retornado.

Estrutura geral esperada:

```ts
type ConsultaParcelasBeneficiadoResponse = {
  cnpj_cpf_beneficiado: string | null
  nome_beneficiado: string | null
  documentos: Documento[]
  lancar_carta: boolean
}

type Documento = {
  nome_beneficiado?: string
  cnpj_cpf_beneficiado?: string
  telefone_beneficiado: string | null
  cnpj_transportadora: string
  obs: string | null
  cte: string
  placa_caminhao: string | null
  id_transportadora: string | number
  razao_social_transportadora: string
  data_declaracao: string | null
  numero_doc: string
  nome_produto: 'DFD' | 'CIOT'
  parcelas: Parcela[]
}

type Parcela = {
  descricao: string
  valor: string | number
  situacao: string
  liberacao: string | null
  data_bloqueio: string | null
  sigla_tipo_doc: string
  id_doc: string | number
  id_tipo_documento: string | number
  id_lancamento: string | number
  erro?: string
}
```

## Regras aplicadas nas parcelas

- Se `data_bloqueio` estiver preenchida e for maior que a data atual, `situacao` vira `BT`.
- Caso contrario, `situacao` usa `status_lancamento_posto`.
- Se `saldo_residual` estiver vazio, `valor` vira `'0'`.
- Se `saldo_residual <= 0`, a parcela recebe `erro: "Saldo residual invalido."`.

## Regra de `lancar_carta`

Inicialmente, `lancar_carta` fica `true` apenas quando a tentativa que retornou resultado foi a busca somente por `beneficiado`.

Depois disso, a rota consulta a configuracao da transportadora para produto `2` em `rl_mapper_produto_transportadora` e `rl_produto_transp_cf`.

Se `ativo === false` e `emissao_posto === false`, `lancar_carta` e forçado para `false`.

## Observacoes do comportamento atual

- A lista de tentativas e montada dentro de um `foreach` externo redundante, entao as mesmas combinacoes podem ser adicionadas repetidas vezes.
- Na pratica, isso pode repetir consultas iguais quando as primeiras tentativas nao encontram resultado.
- A consulta de configuracao de carta usa `cpf_cnpj_transportadora`; chamadas sem esse param podem gerar aviso de indice indefinido dependendo da configuracao de erro do PHP.
