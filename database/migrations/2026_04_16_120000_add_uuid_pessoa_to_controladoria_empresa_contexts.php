<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->addUuidPessoaColumn('controladoria.empresa_historico');
        $this->addUuidPessoaColumn('controladoria.empresa_centro_de_custo');
        $this->addUuidPessoaColumn('controladoria.empresa_plano_de_contas');
        $this->addUuidPessoaColumn('controladoria.saldo_inicial_conta');
        $this->addUuidPessoaColumn('controladoria.operacao_padrao_empresa');
        $this->addUuidPessoaColumn('parametros_por_empresas');
        $this->addUuidPessoaColumn('controladoria.lancamento');
        $this->addUuidPessoaColumn('controladoria.financeiro_fatura');
        $this->addUuidPessoaColumn('controladoria.previsao_despesa');

        DB::statement('
            UPDATE controladoria.empresa_historico AS target
            SET uuid_pessoa = emp.pessoa_uuid
            FROM crm.empresa AS emp
            WHERE emp.uuid = target.empresa_uuid
              AND target.uuid_pessoa IS NULL
        ');

        DB::statement('
            UPDATE controladoria.empresa_centro_de_custo AS target
            SET uuid_pessoa = emp.pessoa_uuid
            FROM crm.empresa AS emp
            WHERE emp.uuid = target.empresa_uuid
              AND target.uuid_pessoa IS NULL
        ');

        DB::statement('
            UPDATE controladoria.empresa_plano_de_contas AS target
            SET uuid_pessoa = emp.pessoa_uuid
            FROM crm.empresa AS emp
            WHERE emp.uuid = target.empresa_uuid
              AND target.uuid_pessoa IS NULL
        ');

        DB::statement('
            UPDATE controladoria.saldo_inicial_conta AS target
            SET uuid_pessoa = emp.pessoa_uuid
            FROM crm.empresa AS emp
            WHERE emp.uuid = target.empresa_uuid
              AND target.uuid_pessoa IS NULL
        ');

        DB::statement('
            UPDATE controladoria.operacao_padrao_empresa AS target
            SET uuid_pessoa = emp.pessoa_uuid
            FROM crm.empresa AS emp
            WHERE emp.uuid = target.empresa_uuid
              AND target.uuid_pessoa IS NULL
        ');

        DB::statement('
            UPDATE parametros_por_empresas AS target
            SET uuid_pessoa = emp.pessoa_uuid
            FROM crm.empresa AS emp
            WHERE emp.uuid = target.empresa_uuid
              AND target.uuid_pessoa IS NULL
        ');

        DB::statement('
            UPDATE controladoria.lancamento AS target
            SET uuid_pessoa = emp.pessoa_uuid
            FROM crm.empresa AS emp
            WHERE emp.uuid = target.empresa_uuid
              AND target.uuid_pessoa IS NULL
        ');

        DB::statement('
            UPDATE controladoria.financeiro_fatura AS target
            SET uuid_pessoa = emp.pessoa_uuid
            FROM crm.empresa AS emp
            WHERE emp.uuid = target.empresa_uuid
              AND target.uuid_pessoa IS NULL
        ');

        DB::statement('
            UPDATE controladoria.previsao_despesa AS target
            SET uuid_pessoa = emp.pessoa_uuid
            FROM crm.empresa AS emp
            WHERE emp.uuid = target.empresa_uuid
              AND target.uuid_pessoa IS NULL
        ');

        DB::statement('ALTER TABLE controladoria.empresa_historico ALTER COLUMN uuid_pessoa SET NOT NULL');
        DB::statement('ALTER TABLE controladoria.empresa_centro_de_custo ALTER COLUMN uuid_pessoa SET NOT NULL');
        DB::statement('ALTER TABLE controladoria.empresa_plano_de_contas ALTER COLUMN uuid_pessoa SET NOT NULL');
        DB::statement('ALTER TABLE controladoria.saldo_inicial_conta ALTER COLUMN uuid_pessoa SET NOT NULL');
        DB::statement('ALTER TABLE controladoria.operacao_padrao_empresa ALTER COLUMN uuid_pessoa SET NOT NULL');
        DB::statement('ALTER TABLE parametros_por_empresas ALTER COLUMN uuid_pessoa SET NOT NULL');
        DB::statement('ALTER TABLE controladoria.lancamento ALTER COLUMN uuid_pessoa SET NOT NULL');
        DB::statement('ALTER TABLE controladoria.financeiro_fatura ALTER COLUMN uuid_pessoa SET NOT NULL');
        DB::statement('ALTER TABLE controladoria.previsao_despesa ALTER COLUMN uuid_pessoa SET NOT NULL');

        DB::statement('
            CREATE UNIQUE INDEX IF NOT EXISTS empresa_historico_uuid_pessoa_historico_unique
            ON controladoria.empresa_historico (uuid_pessoa, historico_uuid)
        ');
        DB::statement('
            CREATE UNIQUE INDEX IF NOT EXISTS empresa_centro_de_custo_uuid_pessoa_centro_unique
            ON controladoria.empresa_centro_de_custo (uuid_pessoa, centro_de_custo_uuid)
        ');
        DB::statement('
            CREATE UNIQUE INDEX IF NOT EXISTS empresa_plano_de_contas_uuid_pessoa_plano_unique
            ON controladoria.empresa_plano_de_contas (uuid_pessoa, plano_de_contas_uuid)
        ');
        DB::statement('
            CREATE UNIQUE INDEX IF NOT EXISTS operacao_padrao_empresa_uuid_pessoa_unique
            ON controladoria.operacao_padrao_empresa (operacao_padrao_uuid, uuid_pessoa)
        ');
        DB::statement('
            CREATE INDEX IF NOT EXISTS saldo_inicial_conta_uuid_pessoa_idx
            ON controladoria.saldo_inicial_conta (uuid_pessoa)
        ');
        DB::statement('
            CREATE INDEX IF NOT EXISTS parametros_por_empresas_uuid_pessoa_idx
            ON parametros_por_empresas (uuid_pessoa)
        ');
        DB::statement('
            CREATE INDEX IF NOT EXISTS lancamento_uuid_pessoa_idx
            ON controladoria.lancamento (uuid_pessoa)
        ');
        DB::statement('
            CREATE INDEX IF NOT EXISTS financeiro_fatura_uuid_pessoa_idx
            ON controladoria.financeiro_fatura (uuid_pessoa)
        ');
        DB::statement('
            CREATE INDEX IF NOT EXISTS previsao_despesa_uuid_pessoa_idx
            ON controladoria.previsao_despesa (uuid_pessoa)
        ');

        DB::statement('
            ALTER TABLE controladoria.empresa_historico
            ADD CONSTRAINT empresa_historico_uuid_pessoa_foreign
            FOREIGN KEY (uuid_pessoa) REFERENCES crm.pessoa(uuid)
            ON DELETE CASCADE
        ');
        DB::statement('
            ALTER TABLE controladoria.empresa_centro_de_custo
            ADD CONSTRAINT empresa_centro_de_custo_uuid_pessoa_foreign
            FOREIGN KEY (uuid_pessoa) REFERENCES crm.pessoa(uuid)
            ON DELETE CASCADE
        ');
        DB::statement('
            ALTER TABLE controladoria.empresa_plano_de_contas
            ADD CONSTRAINT empresa_plano_de_contas_uuid_pessoa_foreign
            FOREIGN KEY (uuid_pessoa) REFERENCES crm.pessoa(uuid)
            ON DELETE CASCADE
        ');
        DB::statement('
            ALTER TABLE controladoria.saldo_inicial_conta
            ADD CONSTRAINT saldo_inicial_conta_uuid_pessoa_foreign
            FOREIGN KEY (uuid_pessoa) REFERENCES crm.pessoa(uuid)
            ON DELETE CASCADE
        ');
        DB::statement('
            ALTER TABLE controladoria.operacao_padrao_empresa
            ADD CONSTRAINT operacao_padrao_empresa_uuid_pessoa_foreign
            FOREIGN KEY (uuid_pessoa) REFERENCES crm.pessoa(uuid)
            ON DELETE CASCADE
        ');
        DB::statement('
            ALTER TABLE parametros_por_empresas
            ADD CONSTRAINT parametros_por_empresas_uuid_pessoa_foreign
            FOREIGN KEY (uuid_pessoa) REFERENCES crm.pessoa(uuid)
            ON DELETE CASCADE
        ');
        DB::statement('
            ALTER TABLE controladoria.lancamento
            ADD CONSTRAINT lancamento_uuid_pessoa_foreign
            FOREIGN KEY (uuid_pessoa) REFERENCES crm.pessoa(uuid)
            ON DELETE RESTRICT
        ');
        DB::statement('
            ALTER TABLE controladoria.financeiro_fatura
            ADD CONSTRAINT financeiro_fatura_uuid_pessoa_foreign
            FOREIGN KEY (uuid_pessoa) REFERENCES crm.pessoa(uuid)
            ON DELETE RESTRICT
        ');
        DB::statement('
            ALTER TABLE controladoria.previsao_despesa
            ADD CONSTRAINT previsao_despesa_uuid_pessoa_foreign
            FOREIGN KEY (uuid_pessoa) REFERENCES crm.pessoa(uuid)
            ON DELETE RESTRICT
        ');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE controladoria.previsao_despesa DROP CONSTRAINT IF EXISTS previsao_despesa_uuid_pessoa_foreign');
        DB::statement('ALTER TABLE controladoria.financeiro_fatura DROP CONSTRAINT IF EXISTS financeiro_fatura_uuid_pessoa_foreign');
        DB::statement('ALTER TABLE controladoria.lancamento DROP CONSTRAINT IF EXISTS lancamento_uuid_pessoa_foreign');
        DB::statement('ALTER TABLE parametros_por_empresas DROP CONSTRAINT IF EXISTS parametros_por_empresas_uuid_pessoa_foreign');
        DB::statement('ALTER TABLE controladoria.operacao_padrao_empresa DROP CONSTRAINT IF EXISTS operacao_padrao_empresa_uuid_pessoa_foreign');
        DB::statement('ALTER TABLE controladoria.saldo_inicial_conta DROP CONSTRAINT IF EXISTS saldo_inicial_conta_uuid_pessoa_foreign');
        DB::statement('ALTER TABLE controladoria.empresa_plano_de_contas DROP CONSTRAINT IF EXISTS empresa_plano_de_contas_uuid_pessoa_foreign');
        DB::statement('ALTER TABLE controladoria.empresa_centro_de_custo DROP CONSTRAINT IF EXISTS empresa_centro_de_custo_uuid_pessoa_foreign');
        DB::statement('ALTER TABLE controladoria.empresa_historico DROP CONSTRAINT IF EXISTS empresa_historico_uuid_pessoa_foreign');

        DB::statement('DROP INDEX IF EXISTS previsao_despesa_uuid_pessoa_idx');
        DB::statement('DROP INDEX IF EXISTS financeiro_fatura_uuid_pessoa_idx');
        DB::statement('DROP INDEX IF EXISTS lancamento_uuid_pessoa_idx');
        DB::statement('DROP INDEX IF EXISTS parametros_por_empresas_uuid_pessoa_idx');
        DB::statement('DROP INDEX IF EXISTS saldo_inicial_conta_uuid_pessoa_idx');
        DB::statement('DROP INDEX IF EXISTS operacao_padrao_empresa_uuid_pessoa_unique');
        DB::statement('DROP INDEX IF EXISTS empresa_plano_de_contas_uuid_pessoa_plano_unique');
        DB::statement('DROP INDEX IF EXISTS empresa_centro_de_custo_uuid_pessoa_centro_unique');
        DB::statement('DROP INDEX IF EXISTS empresa_historico_uuid_pessoa_historico_unique');

        $this->dropUuidPessoaColumn('controladoria.previsao_despesa');
        $this->dropUuidPessoaColumn('controladoria.financeiro_fatura');
        $this->dropUuidPessoaColumn('controladoria.lancamento');
        $this->dropUuidPessoaColumn('parametros_por_empresas');
        $this->dropUuidPessoaColumn('controladoria.operacao_padrao_empresa');
        $this->dropUuidPessoaColumn('controladoria.saldo_inicial_conta');
        $this->dropUuidPessoaColumn('controladoria.empresa_plano_de_contas');
        $this->dropUuidPessoaColumn('controladoria.empresa_centro_de_custo');
        $this->dropUuidPessoaColumn('controladoria.empresa_historico');
    }

    private function addUuidPessoaColumn(string $table): void
    {
        if (Schema::hasColumn($table, 'uuid_pessoa')) {
            return;
        }

        Schema::table($table, function (Blueprint $table) {
            $table->uuid('uuid_pessoa')->nullable()->after('empresa_uuid');
        });
    }

    private function dropUuidPessoaColumn(string $table): void
    {
        if (! Schema::hasColumn($table, 'uuid_pessoa')) {
            return;
        }

        Schema::table($table, function (Blueprint $table) {
            $table->dropColumn('uuid_pessoa');
        });
    }
};
