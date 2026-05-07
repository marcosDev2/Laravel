<?php

namespace App\Actions\Auth\MobileRegisterInit;

use App\Models\User;
use App\Repositories\Auth\MobileRegisterRepository;
use App\Services\Faturamento\ParametroAppConsumoService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ShowMyConsumptionDailyLimitAction
{
    public function __construct(
        private readonly MobileRegisterRepository $mobileRegisterRepository,
        private readonly ParametroAppConsumoService $parametroAppConsumoService,
    ) {
    }

    public function execute(User $user): array
    {
        $profile = $this->mobileRegisterRepository->findProfileByUserUuidOrFail($user->uuid);

        if (! is_string($profile->pessoa_uuid) || $profile->pessoa_uuid === '') {
            throw ValidationException::withMessages([
                'pessoa_uuid' => ['O usuário autenticado não possui uma pessoa vinculada para consultar limite de consumo.'],
            ]);
        }

        $tipoParceiro = $this->parametroAppConsumoService->inferTipoParceiroFromProfile($profile);

        if ($tipoParceiro === null) {
            throw ValidationException::withMessages([
                'tipo_parceiro' => ['Não foi possível resolver o tipo de parceiro do usuário autenticado para consultar limite de consumo.'],
            ]);
        }

        $limiteDiario = $this->parametroAppConsumoService->resolveDailyLimitForPessoa(
            $profile->pessoa_uuid,
            $tipoParceiro,
        );

        return [
            'max_consumos_dia' => $limiteDiario?->max_consumos_dia !== null ? (int) $limiteDiario->max_consumos_dia : null,
            'qtd_solicitacoes_realizadas_hoje' => $this->countConsumptionsToday($profile->pessoa_uuid),
        ];
    }

    private function countConsumptionsToday(string $pessoaUuid): int
    {
        return DB::table('lancamento.operacoes as op')
            ->where('op.beneficiario_uuid', $pessoaUuid)
            ->whereDate('op.data_utilizacao', today()->toDateString())
            ->count();
    }
}
