<?php

namespace App\Actions\Auth\MobileRegisterInit;

use App\Repositories\Auth\MobileRegisterRepository;

class ValidateMobileRegisterTokenAction
{
    public function __construct(
        private readonly MobileRegisterRepository $repository,
    ) {
    }

    public function execute(array $data): array
    {
        return [
            'valid' => $this->repository->hasValidToken(
                $data['cpf'],
                $data['token'],
                (int) config('mobile_register.token_ttl_minutes', 5)
            ),
        ];
    }
}
