<?php

namespace App\Actions\Auth\MobileRegisterInit;

use App\Models\User;
use App\Repositories\Auth\MobileRegisterRepository;
use App\Services\MobileRegisterInit\MobileRegisterNotificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReviewMobileRegisterUserAction
{
    public function __construct(
        private readonly MobileRegisterRepository $repository,
        private readonly MobileRegisterNotificationService $notificationService,
        private readonly ShowMobileRegisterUserAction $showAction,
    ) {
    }

    public function execute(string $uuid, array $data, User $actor): array
    {
        $profile = $this->repository->findProfileByUuidOrFail($uuid);

        $status = $data['status'];

        if ($status === 'R' && $profile->status !== 'P') {
            throw ValidationException::withMessages([
                'status' => ['Somente cadastros pendentes podem ser reprovados.'],
            ]);
        }

        if ($status === 'A' && $profile->status !== 'P') {
            throw ValidationException::withMessages([
                'status' => ['Somente cadastros pendentes podem ser aprovados.'],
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
        });

        $profile = $this->repository->findProfileByUuidOrFail($uuid);
        $phone = preg_replace('/\D/', '', (string) ($profile->pessoa?->telefones->firstWhere('principal', true)?->telefone ?? ''));
        $email = (string) ($profile->user?->email ?? '');
        $notifications = in_array($status, ['A', 'R'], true)
            ? $this->notificationService->sendApprovalStatus($profile->user, $status, $phone, $email)
            : ['whatsapp' => false, 'email' => false, 'push' => false];

        return array_merge(
            $this->showAction->formatProfile($profile),
            ['notificacoes' => $notifications]
        );
    }
}
