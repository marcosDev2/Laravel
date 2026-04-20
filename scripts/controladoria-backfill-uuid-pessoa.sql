ALTER TABLE controladoria.empresa_historico
    ADD COLUMN IF NOT EXISTS uuid_pessoa uuid;

ALTER TABLE controladoria.empresa_centro_de_custo
    ADD COLUMN IF NOT EXISTS uuid_pessoa uuid;

ALTER TABLE controladoria.empresa_plano_de_contas
    ADD COLUMN IF NOT EXISTS uuid_pessoa uuid;

ALTER TABLE controladoria.saldo_inicial_conta
    ADD COLUMN IF NOT EXISTS uuid_pessoa uuid;

ALTER TABLE controladoria.operacao_padrao_empresa
    ADD COLUMN IF NOT EXISTS uuid_pessoa uuid;

ALTER TABLE parametros_por_empresas
    ADD COLUMN IF NOT EXISTS uuid_pessoa uuid;

ALTER TABLE controladoria.lancamento
    ADD COLUMN IF NOT EXISTS uuid_pessoa uuid;

ALTER TABLE controladoria.financeiro_fatura
    ADD COLUMN IF NOT EXISTS uuid_pessoa uuid;

ALTER TABLE controladoria.previsao_despesa
    ADD COLUMN IF NOT EXISTS uuid_pessoa uuid;

UPDATE controladoria.empresa_historico AS target
SET uuid_pessoa = emp.pessoa_uuid
FROM crm.empresa AS emp
WHERE emp.uuid = target.empresa_uuid
  AND target.uuid_pessoa IS DISTINCT FROM emp.pessoa_uuid;

UPDATE controladoria.empresa_centro_de_custo AS target
SET uuid_pessoa = emp.pessoa_uuid
FROM crm.empresa AS emp
WHERE emp.uuid = target.empresa_uuid
  AND target.uuid_pessoa IS DISTINCT FROM emp.pessoa_uuid;

UPDATE controladoria.empresa_plano_de_contas AS target
SET uuid_pessoa = emp.pessoa_uuid
FROM crm.empresa AS emp
WHERE emp.uuid = target.empresa_uuid
  AND target.uuid_pessoa IS DISTINCT FROM emp.pessoa_uuid;

UPDATE controladoria.saldo_inicial_conta AS target
SET uuid_pessoa = emp.pessoa_uuid
FROM crm.empresa AS emp
WHERE emp.uuid = target.empresa_uuid
  AND target.uuid_pessoa IS DISTINCT FROM emp.pessoa_uuid;

UPDATE controladoria.operacao_padrao_empresa AS target
SET uuid_pessoa = emp.pessoa_uuid
FROM crm.empresa AS emp
WHERE emp.uuid = target.empresa_uuid
  AND target.uuid_pessoa IS DISTINCT FROM emp.pessoa_uuid;

UPDATE parametros_por_empresas AS target
SET uuid_pessoa = emp.pessoa_uuid
FROM crm.empresa AS emp
WHERE emp.uuid = target.empresa_uuid
  AND target.uuid_pessoa IS DISTINCT FROM emp.pessoa_uuid;

UPDATE controladoria.lancamento AS target
SET uuid_pessoa = emp.pessoa_uuid
FROM crm.empresa AS emp
WHERE emp.uuid = target.empresa_uuid
  AND target.uuid_pessoa IS DISTINCT FROM emp.pessoa_uuid;

UPDATE controladoria.financeiro_fatura AS target
SET uuid_pessoa = emp.pessoa_uuid
FROM crm.empresa AS emp
WHERE emp.uuid = target.empresa_uuid
  AND target.uuid_pessoa IS DISTINCT FROM emp.pessoa_uuid;

UPDATE controladoria.previsao_despesa AS target
SET uuid_pessoa = emp.pessoa_uuid
FROM crm.empresa AS emp
WHERE emp.uuid = target.empresa_uuid
  AND target.uuid_pessoa IS DISTINCT FROM emp.pessoa_uuid;

CREATE UNIQUE INDEX IF NOT EXISTS empresa_historico_uuid_pessoa_historico_unique
    ON controladoria.empresa_historico (uuid_pessoa, historico_uuid);

CREATE UNIQUE INDEX IF NOT EXISTS empresa_centro_de_custo_uuid_pessoa_centro_unique
    ON controladoria.empresa_centro_de_custo (uuid_pessoa, centro_de_custo_uuid);

CREATE UNIQUE INDEX IF NOT EXISTS empresa_plano_de_contas_uuid_pessoa_plano_unique
    ON controladoria.empresa_plano_de_contas (uuid_pessoa, plano_de_contas_uuid);

CREATE UNIQUE INDEX IF NOT EXISTS operacao_padrao_empresa_uuid_pessoa_unique
    ON controladoria.operacao_padrao_empresa (operacao_padrao_uuid, uuid_pessoa);

CREATE INDEX IF NOT EXISTS saldo_inicial_conta_uuid_pessoa_idx
    ON controladoria.saldo_inicial_conta (uuid_pessoa);

CREATE INDEX IF NOT EXISTS parametros_por_empresas_uuid_pessoa_idx
    ON parametros_por_empresas (uuid_pessoa);

CREATE INDEX IF NOT EXISTS lancamento_uuid_pessoa_idx
    ON controladoria.lancamento (uuid_pessoa);

CREATE INDEX IF NOT EXISTS financeiro_fatura_uuid_pessoa_idx
    ON controladoria.financeiro_fatura (uuid_pessoa);

CREATE INDEX IF NOT EXISTS previsao_despesa_uuid_pessoa_idx
    ON controladoria.previsao_despesa (uuid_pessoa);
