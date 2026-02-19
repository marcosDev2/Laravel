<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parametros_por_empresas', function (Blueprint $table) {
            $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->uuid('empresa_uuid');
            $table->uuid('conta_fluxo_uuid')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('empresa_uuid')
                ->references('uuid')
                ->on('crm.empresa')
                ->cascadeOnDelete();

            $table->foreign('conta_fluxo_uuid')
                ->references('uuid')
                ->on('plano_de_contas')
                ->nullOnDelete();

            $table->index('empresa_uuid', 'parametros_por_empresas_empresa_uuid_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('parametros_por_empresas');
    }
};
