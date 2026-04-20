<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            DO $$
            DECLARE fk_name text;
            BEGIN
                SELECT tc.constraint_name
                INTO fk_name
                FROM information_schema.table_constraints tc
                INNER JOIN information_schema.key_column_usage kcu
                    ON tc.constraint_name = kcu.constraint_name
                    AND tc.table_schema = kcu.table_schema
                    AND tc.table_name = kcu.table_name
                WHERE tc.constraint_type = 'FOREIGN KEY'
                    AND tc.table_schema = 'comercial'
                    AND tc.table_name = 'produto_servicos'
                    AND kcu.column_name = 'empresa_uuid'
                LIMIT 1;

                IF fk_name IS NOT NULL THEN
                    EXECUTE format(
                        'ALTER TABLE comercial.produto_servicos DROP CONSTRAINT %I',
                        fk_name
                    );
                END IF;
            END $$;
        SQL);

        DB::statement('DROP INDEX IF EXISTS comercial.comercial_prod_serv_empresa_idx');

        Schema::table('comercial.produto_servicos', function (Blueprint $table) {
            $table->dropColumn('empresa_uuid');
        });
    }

    public function down(): void
    {
        Schema::table('comercial.produto_servicos', function (Blueprint $table) {
            $table->uuid('empresa_uuid')->nullable();

            $table->foreign('empresa_uuid')
                ->references('pessoa_uuid')
                ->on('crm.empresa')
                ->restrictOnDelete();

            $table->index('empresa_uuid', 'comercial_prod_serv_empresa_idx');
        });
    }
};
