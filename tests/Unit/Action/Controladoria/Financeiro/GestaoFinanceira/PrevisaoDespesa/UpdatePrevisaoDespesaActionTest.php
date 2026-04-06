<?php

namespace Tests\Unit\Actions\Controladoria\Financeiro\GestaoFinanceira\PrevisaoDespesa;

use App\Actions\Controladoria\Financeiro\GestaoFinanceira\PrevisaoDespesa\UpdatePrevisaoDespesaAction;
use App\Enums\PrevisaoDespesaCompetenciaStatus;
use App\Models\Auth\PersonalAccessToken;
use App\Models\Controladoria\Financeiro\GestaoFinaceira\PrevisaoDespesa;
use App\Models\Controladoria\Financeiro\GestaoFinaceira\PrevisaoDespesaCompetencia;
use App\Models\Crm\Empresa;
use App\Repositories\Controladoria\Financeiro\PrevisaoDespesaRepository;
use App\Repositories\Crm\EmpresaRepository;
use Illuminate\Support\Facades\Auth;
use Mockery;
use Tests\TestCase;

class UpdatePrevisaoDespesaActionTest extends TestCase
{
    public function test_sync_pending_competencias_updates_only_pending_and_preserves_effectivated(): void
    {
        $previsao = new PrevisaoDespesa();
        $previsao->forceFill([
            'uuid' => 'f3035fd7-4333-498c-9f57-6707e45e89d9',
        ]);
        $previsao->exists = true;

        $competenciaEfetivada = new PrevisaoDespesaCompetencia();
        $competenciaEfetivada->forceFill([
            'uuid' => '4a31f66b-5f5f-46db-85d5-c31aa6798162',
            'previsao_despesa_uuid' => $previsao->uuid,
            'referencia' => '2026-05',
            'data_vencimento' => '2026-05-10',
            'valor_previsto' => 150,
            'status' => PrevisaoDespesaCompetenciaStatus::EFETIVADA,
        ]);
        $competenciaEfetivada->exists = true;

        $competenciaPendenteMantida = new PrevisaoDespesaCompetencia();
        $competenciaPendenteMantida->forceFill([
            'uuid' => 'df4e2fd8-6b73-423c-b246-f4d0469a68f1',
            'previsao_despesa_uuid' => $previsao->uuid,
            'referencia' => '2026-06',
            'data_vencimento' => '2026-06-10',
            'valor_previsto' => 150,
            'status' => PrevisaoDespesaCompetenciaStatus::PENDENTE,
        ]);
        $competenciaPendenteMantida->exists = true;

        $competenciaPendenteRemovida = new PrevisaoDespesaCompetencia();
        $competenciaPendenteRemovida->forceFill([
            'uuid' => 'f0f6be42-a5e1-4a97-a180-516f4e928f9b',
            'previsao_despesa_uuid' => $previsao->uuid,
            'referencia' => '2026-07',
            'data_vencimento' => '2026-07-10',
            'valor_previsto' => 150,
            'status' => PrevisaoDespesaCompetenciaStatus::PENDENTE,
        ]);
        $competenciaPendenteRemovida->exists = true;

        $competenciasPlanejadas = [
            [
                'referencia' => '2026-05',
                'data_vencimento' => '2026-05-28',
                'valor_previsto' => 300.25,
                'status' => PrevisaoDespesaCompetenciaStatus::PENDENTE->value,
            ],
            [
                'referencia' => '2026-06',
                'data_vencimento' => '2026-06-28',
                'valor_previsto' => 300.25,
                'status' => PrevisaoDespesaCompetenciaStatus::PENDENTE->value,
            ],
            [
                'referencia' => '2026-08',
                'data_vencimento' => '2026-08-28',
                'valor_previsto' => 300.25,
                'status' => PrevisaoDespesaCompetenciaStatus::PENDENTE->value,
            ],
        ];

        $repository = Mockery::mock(PrevisaoDespesaRepository::class);
        $repository->shouldReceive('deleteCompetencia')
            ->once()
            ->with($competenciaPendenteRemovida);
        $repository->shouldReceive('updateCompetencia')
            ->once()
            ->with($competenciaPendenteMantida, Mockery::on(function (array $attributes): bool {
                return $attributes['data_vencimento'] === '2026-06-28'
                    && $attributes['valor_previsto'] === 300.25
                    && $attributes['status'] === PrevisaoDespesaCompetenciaStatus::PENDENTE->value;
            }))
            ->andReturnUsing(function (PrevisaoDespesaCompetencia $model, array $attributes) {
                $model->forceFill($attributes);

                return $model;
            });
        $repository->shouldReceive('createCompetencias')
            ->once()
            ->with($previsao, Mockery::on(function (array $competencias): bool {
                return count($competencias) === 1
                    && $competencias[0]['referencia'] === '2026-08'
                    && $competencias[0]['data_vencimento'] === '2026-08-28'
                    && $competencias[0]['valor_previsto'] === 300.25;
            }));

        $empresaRepository = Mockery::mock(EmpresaRepository::class);

        $action = new class ($repository, $empresaRepository) extends UpdatePrevisaoDespesaAction {
            /**
             * @param  array<int, array<string, mixed>>  $competenciasPlanejadas
             * @param  array<int, PrevisaoDespesaCompetencia>  $competenciasAtuais
             */
            public function syncForTest(
                PrevisaoDespesa $previsao,
                array $competenciasPlanejadas,
                array $competenciasAtuais
            ): void {
                $this->syncPendingCompetencias($previsao, $competenciasPlanejadas, $competenciasAtuais);
            }
        };

        $action->syncForTest($previsao, $competenciasPlanejadas, [
            $competenciaEfetivada,
            $competenciaPendenteMantida,
            $competenciaPendenteRemovida,
        ]);

        $this->assertSame('2026-05-10', $competenciaEfetivada->attributesToArray()['data_vencimento']);
        $this->assertSame(150.0, (float) $competenciaEfetivada->valor_previsto);
        $this->assertSame('2026-06-28', $competenciaPendenteMantida->attributesToArray()['data_vencimento']);
        $this->assertSame(300.25, (float) $competenciaPendenteMantida->valor_previsto);
    }

    public function test_resolve_empresa_uuid_uses_active_context_when_payload_does_not_inform_company(): void
    {
        $empresa = new Empresa();
        $empresa->uuid = '53177d67-74f7-40b1-908c-39059312dbcc';
        $empresa->pessoa_uuid = 'c9635d27-5cab-4e64-8fe0-bccb90cdb4d4';

        $token = new PersonalAccessToken();
        $token->forceFill([
            'contexto_pessoa_uuid' => $empresa->pessoa_uuid,
        ]);

        $user = new class ($token)
        {
            public function __construct(
                private readonly PersonalAccessToken $token,
            ) {
            }

            public function currentAccessToken(): PersonalAccessToken
            {
                return $this->token;
            }
        };

        Auth::shouldReceive('user')
            ->once()
            ->andReturn($user);

        $repository = Mockery::mock(PrevisaoDespesaRepository::class);
        $empresaRepository = Mockery::mock(EmpresaRepository::class);
        $empresaRepository->shouldReceive('findByPessoaUuid')
            ->once()
            ->with($empresa->pessoa_uuid)
            ->andReturn($empresa);

        $action = new class ($repository, $empresaRepository) extends UpdatePrevisaoDespesaAction
        {
            public function resolveEmpresaUuidForTest(array $data): string
            {
                return $this->resolveEmpresaUuid($data);
            }
        };

        $empresaUuid = $action->resolveEmpresaUuidForTest([
            'pessoa_uuid' => '4ee4e1d0-1338-445a-a824-df56d4ff7c91',
        ]);

        $this->assertSame($empresa->uuid, $empresaUuid);
    }
}
