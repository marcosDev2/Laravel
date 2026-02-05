<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('controladoria.lancamento_detalhado', 'conta_uuid')) {
            return;
        }

        Schema::table('controladoria.lancamento_detalhado', function (Blueprint $table) {
            $table->uuid('conta_uuid')->nullable()->after('conta_credito_uuid');
            $table->unsignedTinyInteger('tipo_lancamento_detalhado')->nullable()->after('conta_uuid');
        });

        DB::transaction(function () {
            $detalhes = DB::table('controladoria.lancamento_detalhado')
                ->select(
                    'uuid',
                    'lancamento_uuid',
                    'historico_uuid',
                    'conta_debito_uuid',
                    'conta_credito_uuid',
                    'valor',
                    'centro_custo_uuid',
                    'conta_fluxo_uuid',
                    'created_at',
                    'updated_at'
                )
                ->orderBy('created_at')
                ->get();

            foreach ($detalhes as $detalhe) {
                $base = [
                    'lancamento_uuid' => $detalhe->lancamento_uuid,
                    'historico_uuid' => $detalhe->historico_uuid,
                    'valor' => $detalhe->valor,
                    'centro_custo_uuid' => $detalhe->centro_custo_uuid,
                    'conta_fluxo_uuid' => $detalhe->conta_fluxo_uuid,
                    'created_at' => $detalhe->created_at,
                    'updated_at' => $detalhe->updated_at,
                ];

                $rowUpdated = false;

                if (! empty($detalhe->conta_debito_uuid)) {
                    DB::table('controladoria.lancamento_detalhado')
                        ->where('uuid', $detalhe->uuid)
                        ->update(array_merge($base, [
                            'conta_uuid' => $detalhe->conta_debito_uuid,
                            'tipo_lancamento_detalhado' => 1,
                        ]));

                    $rowUpdated = true;
                }

                if (! empty($detalhe->conta_credito_uuid)) {
                    if ($rowUpdated) {
                        DB::table('controladoria.lancamento_detalhado')->insert(array_merge($base, [
                            'uuid' => (string) Str::uuid(),
                            'conta_uuid' => $detalhe->conta_credito_uuid,
                            'tipo_lancamento_detalhado' => 2,
                        ]));
                    } else {
                        DB::table('controladoria.lancamento_detalhado')
                            ->where('uuid', $detalhe->uuid)
                            ->update(array_merge($base, [
                                'conta_uuid' => $detalhe->conta_credito_uuid,
                                'tipo_lancamento_detalhado' => 2,
                            ]));

                        $rowUpdated = true;
                    }
                }

                if (! $rowUpdated) {
                    DB::table('controladoria.lancamento_detalhado')
                        ->where('uuid', $detalhe->uuid)
                        ->update(array_merge($base, [
                            'conta_uuid' => null,
                            'tipo_lancamento_detalhado' => null,
                        ]));
                }
            }
        });

        Schema::table('controladoria.lancamento_detalhado', function (Blueprint $table) {
            $table->dropForeign(['conta_debito_uuid']);
            $table->dropForeign(['conta_credito_uuid']);
            $table->dropColumn(['conta_debito_uuid', 'conta_credito_uuid']);
        });

        Schema::table('controladoria.lancamento_detalhado', function (Blueprint $table) {
            $table->foreign('conta_uuid')
                ->references('uuid')
                ->on('controladoria.plano_de_contas')
                ->restrictOnDelete();
        });

        DB::statement('ALTER TABLE controladoria.lancamento_detalhado ALTER COLUMN conta_uuid SET NOT NULL');
        DB::statement('ALTER TABLE controladoria.lancamento_detalhado ALTER COLUMN tipo_lancamento_detalhado SET NOT NULL');
    }

    public function down(): void
    {
        if (! Schema::hasColumn('controladoria.lancamento_detalhado', 'conta_uuid')) {
            return;
        }

        Schema::table('controladoria.lancamento_detalhado', function (Blueprint $table) {
            $table->uuid('conta_debito_uuid')->nullable()->after('historico_uuid');
            $table->uuid('conta_credito_uuid')->nullable()->after('conta_debito_uuid');

            $table->foreign('conta_debito_uuid')
                ->references('uuid')
                ->on('controladoria.plano_de_contas')
                ->restrictOnDelete();

            $table->foreign('conta_credito_uuid')
                ->references('uuid')
                ->on('controladoria.plano_de_contas')
                ->restrictOnDelete();
        });

        DB::transaction(function () {
            $detalhes = DB::table('controladoria.lancamento_detalhado')
                ->select('uuid', 'conta_uuid', 'tipo_lancamento_detalhado')
                ->get();

            foreach ($detalhes as $detalhe) {
                $columns = [
                    'conta_debito_uuid' => null,
                    'conta_credito_uuid' => null,
                ];

                if ((int) $detalhe->tipo_lancamento_detalhado === 1) {
                    $columns['conta_debito_uuid'] = $detalhe->conta_uuid;
                } elseif ((int) $detalhe->tipo_lancamento_detalhado === 2) {
                    $columns['conta_credito_uuid'] = $detalhe->conta_uuid;
                }

                DB::table('controladoria.lancamento_detalhado')
                    ->where('uuid', $detalhe->uuid)
                    ->update($columns);
            }
        });

        Schema::table('controladoria.lancamento_detalhado', function (Blueprint $table) {
            $table->dropForeign(['conta_uuid']);
            $table->dropColumn(['conta_uuid', 'tipo_lancamento_detalhado']);
        });
    }
};
