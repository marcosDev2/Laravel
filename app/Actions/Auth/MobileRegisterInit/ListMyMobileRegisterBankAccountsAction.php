<?php

namespace App\Actions\Auth\MobileRegisterInit;

use App\Models\User;
use App\Repositories\Auth\MobileRegisterRepository;
use App\Repositories\Crm\DadoBancarioRepository;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ListMyMobileRegisterBankAccountsAction
{
    public function __construct(
        private readonly MobileRegisterRepository $mobileRegisterRepository,
        private readonly DadoBancarioRepository $dadoBancarioRepository,
    ) {
    }

    public function execute(User $user): array
    {
        $profile = $this->mobileRegisterRepository->findProfileByUserUuidOrFail($user->uuid);

        if (! is_string($profile->pessoa_uuid) || $profile->pessoa_uuid === '') {
            throw ValidationException::withMessages([
                'pessoa_uuid' => ['O usuário autenticado não possui uma pessoa vinculada para gerenciar dados bancários.'],
            ]);
        }

        return $this->dadoBancarioRepository
            ->findByPessoaUuid($profile->pessoa_uuid)
            ->map(fn ($account) => [
                'uuid' => $account->uuid,
                'banco_uuid' => $account->banco_uuid,
                'banco' => $account->banco ? [
                    'uuid' => $account->banco->uuid,
                    'codigo' => $account->banco->codigo,
                    'nome' => $account->banco->nome,
                ] : null,
                'agencia' => $account->agencia,
                'conta' => $account->conta,
                'tipo_conta' => Str::lower((string) $account->tipo_conta),
                'ativo' => (bool) $account->ativo,
                'created_at' => $account->created_at?->toISOString(),
                'updated_at' => $account->updated_at?->toISOString(),
            ])
            ->values()
            ->all();
    }
}
