<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('parametros_por_empresas', function (Blueprint $table) {
            $table->decimal('taxa_juros', 12, 4)->default(0)->after('conta_fluxo_uuid');
            $table->decimal('taxa_multa', 12, 4)->default(0)->after('taxa_juros');
            $table->char('tipo_juros', 1)->default('S')->after('taxa_multa');
        });

        DB::statement("ALTER TABLE parametros_por_empresas ADD CONSTRAINT parametros_por_empresas_tipo_juros_check CHECK (tipo_juros IN ('S', 'C'))");

        $parametroGlobal = DB::table('parametros_globais')
            ->orderByDesc('created_at')
            ->first(['taxa_juros', 'taxa_multa', 'tipo_juros']);

        if ($parametroGlobal !== null) {
            DB::table('parametros_por_empresas')->update([
                'taxa_juros' => $parametroGlobal->taxa_juros,
                'taxa_multa' => $parametroGlobal->taxa_multa,
                'tipo_juros' => $parametroGlobal->tipo_juros,
            ]);
        }

        DB::statement('ALTER TABLE parametros_globais DROP CONSTRAINT IF EXISTS parametros_globais_tipo_juros_check');

        Schema::table('parametros_globais', function (Blueprint $table) {
            $table->dropColumn(['taxa_juros', 'taxa_multa', 'tipo_juros']);
        });
    }

    public function down(): void
    {
        Schema::table('parametros_globais', function (Blueprint $table) {
            $table->decimal('taxa_juros', 12, 4)->default(0)->after('uuid');
            $table->decimal('taxa_multa', 12, 4)->default(0)->after('taxa_juros');
            $table->char('tipo_juros', 1)->default('S')->after('taxa_multa');
        });

        DB::statement("ALTER TABLE parametros_globais ADD CONSTRAINT parametros_globais_tipo_juros_check CHECK (tipo_juros IN ('S', 'C'))");

        $parametroEmpresa = DB::table('parametros_por_empresas')
            ->orderByDesc('created_at')
            ->first(['taxa_juros', 'taxa_multa', 'tipo_juros']);

        if ($parametroEmpresa !== null) {
            DB::table('parametros_globais')->update([
                'taxa_juros' => $parametroEmpresa->taxa_juros,
                'taxa_multa' => $parametroEmpresa->taxa_multa,
                'tipo_juros' => $parametroEmpresa->tipo_juros,
            ]);
        }

        DB::statement('ALTER TABLE parametros_por_empresas DROP CONSTRAINT IF EXISTS parametros_por_empresas_tipo_juros_check');

        Schema::table('parametros_por_empresas', function (Blueprint $table) {
            $table->dropColumn(['taxa_juros', 'taxa_multa', 'tipo_juros']);
        });
    }
};
