# legacy-to-current-adaptation

## Objetivo

Padronizar a traducao de tabelas, campos e contratos vindos do legado para a nomenclatura e arquitetura atuais do sistema.

## Quando Usar

- Quando o solicitante enviar PRD, imagem, SQL ou nomes de tabelas do sistema legado.
- Quando a feature precisar manter compatibilidade funcional, mas com nomes novos no app atual.
- Quando houver duvida entre copiar o nome antigo e aplicar a convencao atual do projeto.

## Regra Principal

- O legado serve como referencia de comportamento e relacionamento, nao como obrigacao de nomenclatura.
- Antes de criar migrations, models ou endpoints, mapear o conceito legado para o nome atual do sistema.
- Nao assumir significado de coluna apenas pelo nome visual do legado.

## Diretrizes

- Preferir nomes no padrao atual do projeto: `schema.tabela`, `snake_case`, `uuid` como chave primaria quando isso ja for o padrao do dominio.
- Usar a tabela atual do dominio quando ela ja existir e fizer sentido funcional.
- Manter tabelas legadas apenas como alias de entrada/saida quando houver necessidade real de compatibilidade.
- Quando um campo, relacionamento ou status nao estiver claro, parar e pedir confirmacao ao usuario.
- Registrar explicitamente o mapeamento `legado -> atual` antes de codificar.

## Fluxo Recomendado

1. Ler o PRD ou contexto legado.
2. Identificar entidades, relacoes e campos.
3. Traduzir cada item para a nomenclatura atual.
4. Confirmar campos ambguos com o usuario.
5. Implementar migrations, models e testes com o nome atual.
6. Documentar o mapeamento final.

## Saida Esperada

- Mapa de equivalencia entre legado e sistema atual.
- Lista de nomes aprovados para tabelas, colunas e relacoes.
- Pontos pendentes que exigem confirmacao.
