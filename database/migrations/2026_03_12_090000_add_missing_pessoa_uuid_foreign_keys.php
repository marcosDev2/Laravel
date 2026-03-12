<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * @var array<int, array{table: string, constraint: string, on_delete: string}>
     */
    private array $definitions = [
        ['table' => 'crm.fisica', 'constraint' => 'crm_fisica_pessoa_uuid_fk', 'on_delete' => 'cascade'],
        ['table' => 'crm.juridica', 'constraint' => 'crm_juridica_pessoa_uuid_fk', 'on_delete' => 'cascade'],
        ['table' => 'crm.posto', 'constraint' => 'crm_posto_pessoa_uuid_fk', 'on_delete' => 'cascade'],
        ['table' => 'crm.transportadora', 'constraint' => 'crm_transp_pessoa_uuid_fk', 'on_delete' => 'cascade'],
        ['table' => 'crm.motorista', 'constraint' => 'crm_motorista_pessoa_uuid_fk', 'on_delete' => 'cascade'],
        ['table' => 'crm.socio', 'constraint' => 'crm_socio_pessoa_uuid_fk', 'on_delete' => 'cascade'],
        ['table' => 'crm.endereco', 'constraint' => 'crm_endereco_pessoa_uuid_fk', 'on_delete' => 'cascade'],
        ['table' => 'crm.telefone', 'constraint' => 'crm_telefone_pessoa_uuid_fk', 'on_delete' => 'cascade'],
        ['table' => 'crm.email', 'constraint' => 'crm_email_pessoa_uuid_fk', 'on_delete' => 'cascade'],
        ['table' => 'crm.contato', 'constraint' => 'crm_contato_pessoa_uuid_fk', 'on_delete' => 'cascade'],
        ['table' => 'crm.dado_bancario', 'constraint' => 'crm_dado_banc_pessoa_uuid_fk', 'on_delete' => 'cascade'],
        ['table' => 'crm.cliente', 'constraint' => 'crm_cliente_pessoa_uuid_fk', 'on_delete' => 'cascade'],
        ['table' => 'crm.fornecedor', 'constraint' => 'crm_fornec_pessoa_uuid_fk', 'on_delete' => 'cascade'],
        ['table' => 'crm.empresa', 'constraint' => 'crm_empresa_pessoa_uuid_fk', 'on_delete' => 'cascade'],
        ['table' => 'auth.usuario', 'constraint' => 'auth_usuario_pessoa_uuid_fk', 'on_delete' => 'set null'],
        ['table' => 'autorizacao.pessoa_juridica_negada', 'constraint' => 'aut_pj_negada_pessoa_uuid_fk', 'on_delete' => 'cascade'],
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach ($this->definitions as $definition) {
            if (!$this->canHandleTable($definition['table'])) {
                continue;
            }

            if ($this->constraintExists($definition['table'], $definition['constraint'])) {
                continue;
            }

            if ($this->hasPessoaUuidOrphans($definition['table'])) {
                throw new \RuntimeException(
                    "Existem registros órfãos em {$definition['table']} com pessoa_uuid sem correspondência em crm.pessoa."
                );
            }

            Schema::table($definition['table'], function (Blueprint $table) use ($definition) {
                $foreign = $table->foreign('pessoa_uuid', $definition['constraint'])
                    ->references('uuid')
                    ->on('crm.pessoa');

                if ($definition['on_delete'] === 'set null') {
                    $foreign->nullOnDelete();
                    return;
                }

                $foreign->onDelete('cascade');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach ($this->definitions as $definition) {
            if (!$this->canHandleTable($definition['table'])) {
                continue;
            }

            if (!$this->constraintExists($definition['table'], $definition['constraint'])) {
                continue;
            }

            Schema::table($definition['table'], function (Blueprint $table) use ($definition) {
                $table->dropForeign($definition['constraint']);
            });
        }
    }

    private function canHandleTable(string $qualifiedTable): bool
    {
        return Schema::hasTable($qualifiedTable)
            && $this->columnExists($qualifiedTable, 'pessoa_uuid');
    }

    private function constraintExists(string $qualifiedTable, string $constraintName): bool
    {
        [$schema, $table] = explode('.', $qualifiedTable, 2);

        return DB::table('information_schema.table_constraints')
            ->where('table_schema', $schema)
            ->where('table_name', $table)
            ->where('constraint_name', $constraintName)
            ->exists();
    }

    private function hasPessoaUuidOrphans(string $qualifiedTable): bool
    {
        return DB::table("{$qualifiedTable} as t")
            ->leftJoin('crm.pessoa as p', 'p.uuid', '=', 't.pessoa_uuid')
            ->whereNotNull('t.pessoa_uuid')
            ->whereNull('p.uuid')
            ->exists();
    }

    private function columnExists(string $qualifiedTable, string $columnName): bool
    {
        [$schema, $table] = explode('.', $qualifiedTable, 2);

        return DB::table('information_schema.columns')
            ->where('table_schema', $schema)
            ->where('table_name', $table)
            ->where('column_name', $columnName)
            ->exists();
    }
};
