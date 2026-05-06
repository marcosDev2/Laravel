<?php

namespace App\Actions\Auth\MobileRegisterInit;

use App\Models\User;
use App\Models\Auth\MobileRegisterProfile;
use App\Repositories\Auth\MobileRegisterRepository;
use App\Services\Faturamento\ParametroAppConsumoService;
use App\Services\MobileRegisterInit\MobileRegisterNotificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReviewMobileRegisterUserAction
{
    public function __construct(
        private readonly MobileRegisterRepository $repository,
        private readonly ParametroAppConsumoService $parametroAppConsumoService,
        private readonly MobileRegisterNotificationService $notificationService,
        private readonly ShowMobileRegisterUserAction $showAction,
    ) {
    }

    public function execute(string $uuid, array $data, User $actor): array
    {
        $profile = $this->repository->findProfileByUuidOrFail($uuid);

        $status = $data['status'];

        if ($status === 'R' && ! in_array($profile->status, ['P', 'A'], true)) {
            throw ValidationException::withMessages([
                'status' => ['Somente cadastros pendentes ou aprovados podem ser reprovados.'],
            ]);
        }

        if ($status === 'A' && ! in_array($profile->status, ['P', 'R', 'I'], true)) {
            throw ValidationException::withMessages([
                'status' => ['Somente cadastros pendentes, reprovados ou inativos podem ser aprovados.'],
            ]);
        }

        if ($status === 'I' && $profile->status !== 'A') {
            throw ValidationException::withMessages([
                'status' => ['Somente cadastros aprovados podem ser inativados.'],
            ]);
        }

        DB::transaction(function () use ($profile, $data, $status, $actor): void {
            $this->repository->updateProfile($profile, [
                'status' => $status,
                'motivo_reprovacao' => $status === 'R' ? $data['motivo_reprovacao'] : null,
                'observacao_analise' => $data['observacao'] ?? null,
            ]);

            $this->repository->createSubmission([
                'profile_uuid' => $profile->uuid,
                'status_avaliado' => $status,
                'motivo_reprovacao' => $status === 'R' ? $data['motivo_reprovacao'] : null,
                'observacao' => $data['observacao'] ?? null,
                'actor_user_uuid' => $actor->uuid,
            ]);

            if ($status === 'A' && is_string($profile->pessoa_uuid) && $profile->pessoa_uuid !== '') {
                $tipoParceiro = $this->parametroAppConsumoService->inferTipoParceiroFromProfile($profile);

                if ($tipoParceiro !== null) {
                    $this->parametroAppConsumoService->ensureDefaultsForPessoa($profile->pessoa_uuid, $tipoParceiro);
                    $this->parametroAppConsumoService->ensureDailyLimitForPessoa($profile->pessoa_uuid, $tipoParceiro);
                }
            }
        });

        $profile = $this->repository->findProfileByUuidOrFail($uuid);
        $phone = $this->resolveNotificationPhone($profile);
        $email = $this->resolveNotificationEmail($profile);
        $pushToken = $this->resolveNotificationPushToken($profile);
        $notifications = in_array($status, ['A', 'R'], true)
            ? $this->notificationService->sendApprovalStatus($profile->user, $status, $phone, $email, $pushToken)
            : ['whatsapp' => false, 'email' => false, 'push' => false];

        return array_merge(
            $this->showAction->formatProfile($profile),
            ['notificacoes' => $notifications]
        );
    }

    private function resolveNotificationPhone(MobileRegisterProfile $profile): string
    {
        $telefones = $profile->pessoa?->telefones;

        if ($telefones === null) {
            return '';
        }

        $telefone = $telefones->firstWhere('principal', true)
            ?? $telefones->firstWhere('ativo', true)
            ?? $telefones->first();

        return preg_replace('/\D/', '', (string) ($telefone?->telefone ?? ''));
    }

    private function resolveNotificationEmail(MobileRegisterProfile $profile): string
    {
        $userEmail = trim((string) ($profile->user?->email ?? ''));

        if ($userEmail !== '') {
            return $userEmail;
        }

        $emails = $profile->pessoa?->emails;

        if ($emails === null) {
            return '';
        }

        $email = $emails->firstWhere('principal', true)
            ?? $emails->firstWhere('ativo', true)
            ?? $emails->first();

        return trim((string) ($email?->email ?? ''));
    }

    private function resolveNotificationPushToken(MobileRegisterProfile $profile): ?string
    {
        $userToken = trim((string) ($profile->user?->fcm_token ?? ''));

        if ($userToken !== '') {
            return $userToken;
        }

        $profileToken = trim((string) ($profile->push_token ?? ''));

        return $profileToken !== '' ? $profileToken : null;
    }
}
