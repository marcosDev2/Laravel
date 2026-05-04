<?php

namespace App\Actions\Auth\MobileRegisterInit;

use App\Models\User;
use App\Repositories\Auth\MobileRegisterRepository;
use App\Repositories\Crm\PessoaPixRepository;
use Illuminate\Validation\ValidationException;

class ListMyMobileRegisterPixKeysAction
{
    public function __construct(
        private readonly MobileRegisterRepository $mobileRegisterRepository,
        private readonly PessoaPixRepository $pessoaPixRepository,
    ) {
    }

    public function execute(User $user): array
    {
        $profile = $this->mobileRegisterRepository->findProfileByUserUuidOrFail($user->uuid);

        if (! is_string($profile->pessoa_uuid) || $profile->pessoa_uuid === '') {
            throw ValidationException::withMessages([
                'pessoa_uuid' => ['O usuário autenticado não possui uma pessoa vinculada para gerenciar PIX.'],
            ]);
        }

        return $this->pessoaPixRepository
            ->listByPessoaUuid($profile->pessoa_uuid)
            ->map(fn ($pix) => [
                'uuid' => $pix->uuid,
                'tipo_chave' => $pix->tipo_chave,
                'chave' => $pix->chave,
                'ativo' => (bool) $pix->ativo,
                'observacao' => $pix->observacao,
                'created_at' => $pix->created_at?->toISOString(),
                'updated_at' => $pix->updated_at?->toISOString(),
            ])
            ->values()
            ->all();
    }
}
