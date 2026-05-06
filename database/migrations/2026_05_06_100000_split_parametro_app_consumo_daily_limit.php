<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('faturamento.parametro_app_consumo_limite_diario_default', function (Blueprint $table) {
            $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->string('tipo_parceiro', 20);
            $table->unsignedInteger('max_consumos_dia')->nullable();
            $table->boolean('ativo')->default(true);
            $table->timestamps();

            $table->index(['tipo_parceiro', 'ativo'], 'fat_param_app_consumo_limite_diario_default_lookup_idx');
        });

        Schema::create('faturamento.parametro_app_consumo_limite_diario_pessoa', function (Blueprint $table) {
            $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->uuid('pessoa_uuid');
            $table->string('tipo_parceiro', 20);
            $table->unsignedInteger('max_consumos_dia')->nullable();
            $table->string('origem', 20)->default('default');
            $table->uuid('parametro_app_consumo_limite_diario_default_uuid')->nullable();
            $table->boolean('ativo')->default(true);
            $table->timestamps();

            $table->foreign('pessoa_uuid', 'fat_param_app_consumo_limite_diario_pessoa_pessoa_fk')
                ->references('uuid')
                ->on('crm.pessoa')
                ->restrictOnDelete();
            $table->foreign('parametro_app_consumo_limite_diario_default_uuid', 'fat_param_app_consumo_limite_diario_pessoa_default_fk')
                ->references('uuid')
                ->on('faturamento.parametro_app_consumo_limite_diario_default')
                ->nullOnDelete();
            $table->index(['pessoa_uuid', 'ativo'], 'fat_param_app_consumo_limite_diario_pessoa_lookup_idx');
        });

        $defaultRows = DB::table('faturamento.parametro_app_consumo_default')
            ->select(['tipo_parceiro', 'max_consumos_dia', 'created_at', 'updated_at'])
            ->where('ativo', true)
            ->whereNotNull('max_consumos_dia')
            ->get()
            ->groupBy('tipo_parceiro');

        $defaultMap = [];

        foreach ($defaultRows as $tipoParceiro => $rows) {
            $uuid = (string) Str::uuid();

            DB::table('faturamento.parametro_app_consumo_limite_diario_default')->insert([
                'uuid' => $uuid,
                'tipo_parceiro' => $tipoParceiro,
                'max_consumos_dia' => $rows->min(fn ($row) => (int) $row->max_consumos_dia),
                'ativo' => true,
                'created_at' => $rows->min('created_at') ?? now(),
                'updated_at' => $rows->max('updated_at') ?? now(),
            ]);

            $defaultMap[$tipoParceiro] = $uuid;
        }

        $pessoaRows = DB::table('faturamento.parametro_app_consumo_pessoa')
            ->select(['pessoa_uuid', 'tipo_parceiro', 'max_consumos_dia', 'origem', 'created_at', 'updated_at'])
            ->where('ativo', true)
            ->whereNotNull('max_consumos_dia')
            ->get()
            ->groupBy(fn ($row) => $row->pessoa_uuid.'|'.$row->tipo_parceiro);

        foreach ($pessoaRows as $rows) {
            $first = $rows->first();

            DB::table('faturamento.parametro_app_consumo_limite_diario_pessoa')->insert([
                'uuid' => (string) Str::uuid(),
                'pessoa_uuid' => $first->pessoa_uuid,
                'tipo_parceiro' => $first->tipo_parceiro,
                'max_consumos_dia' => $rows->min(fn ($row) => (int) $row->max_consumos_dia),
                'origem' => $rows->contains(fn ($row) => $row->origem === 'manual') ? 'manual' : 'default',
                'parametro_app_consumo_limite_diario_default_uuid' => $defaultMap[$first->tipo_parceiro] ?? null,
                'ativo' => true,
                'created_at' => $rows->min('created_at') ?? now(),
                'updated_at' => $rows->max('updated_at') ?? now(),
            ]);
        }

        Schema::table('faturamento.parametro_app_consumo_default', function (Blueprint $table) {
            $table->dropColumn('max_consumos_dia');
        });

        Schema::table('faturamento.parametro_app_consumo_pessoa', function (Blueprint $table) {
            $table->dropColumn('max_consumos_dia');
        });
    }

    public function down(): void
    {
        Schema::table('faturamento.parametro_app_consumo_default', function (Blueprint $table) {
            $table->unsignedInteger('max_consumos_dia')->nullable()->after('max_consumos_total');
        });

        Schema::table('faturamento.parametro_app_consumo_pessoa', function (Blueprint $table) {
            $table->unsignedInteger('max_consumos_dia')->nullable()->after('max_consumos_total');
        });

        $defaultRows = DB::table('faturamento.parametro_app_consumo_limite_diario_default')
            ->select(['tipo_parceiro', 'max_consumos_dia'])
            ->where('ativo', true)
            ->get()
            ->keyBy('tipo_parceiro');

        DB::table('faturamento.parametro_app_consumo_default')
            ->where('ativo', true)
            ->orderBy('uuid')
            ->get(['uuid', 'tipo_parceiro'])
            ->each(function ($row) use ($defaultRows): void {
                DB::table('faturamento.parametro_app_consumo_default')
                    ->where('uuid', $row->uuid)
                    ->update([
                        'max_consumos_dia' => $defaultRows[$row->tipo_parceiro]->max_consumos_dia ?? null,
                    ]);
            });

        $pessoaRows = DB::table('faturamento.parametro_app_consumo_limite_diario_pessoa')
            ->select(['pessoa_uuid', 'tipo_parceiro', 'max_consumos_dia'])
            ->where('ativo', true)
            ->get()
            ->keyBy(fn ($row) => $row->pessoa_uuid.'|'.$row->tipo_parceiro);

        DB::table('faturamento.parametro_app_consumo_pessoa')
            ->where('ativo', true)
            ->orderBy('uuid')
            ->get(['uuid', 'pessoa_uuid', 'tipo_parceiro'])
            ->each(function ($row) use ($pessoaRows): void {
                DB::table('faturamento.parametro_app_consumo_pessoa')
                    ->where('uuid', $row->uuid)
                    ->update([
                        'max_consumos_dia' => $pessoaRows[$row->pessoa_uuid.'|'.$row->tipo_parceiro]->max_consumos_dia ?? null,
                    ]);
            });

        Schema::dropIfExists('faturamento.parametro_app_consumo_limite_diario_pessoa');
        Schema::dropIfExists('faturamento.parametro_app_consumo_limite_diario_default');
    }
};
