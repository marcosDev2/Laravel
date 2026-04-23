<?php

namespace App\Actions\Auth\MobileRegisterInit;

use App\Repositories\Auth\MobileRegisterRepository;

class CheckMobileRegisterEmailAction
{
    public function __construct(
        private readonly MobileRegisterRepository $repository,
    ) {
    }

    public function execute(string $email): array
    {
        $profile = $this->repository->findProfileByEmail($email);

        return [
            'email' => $email,
            'tem_cadastro' => $profile !== null,
            'tipo_pessoa' => $profile?->tipo_pessoa,
            'status' => $profile?->status,
            'profile_uuid' => $profile?->uuid,
            'user_uuid' => $profile?->user_uuid,
        ];
    }
}
