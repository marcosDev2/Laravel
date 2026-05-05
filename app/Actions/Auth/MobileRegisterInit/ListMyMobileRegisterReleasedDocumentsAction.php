<?php

namespace App\Actions\Auth\MobileRegisterInit;

use App\Models\User;
use App\Repositories\Auth\MobileRegisterRepository;
use App\Repositories\Lancamento\MotoristaDocumentoLiberadoRepository;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class ListMyMobileRegisterReleasedDocumentsAction
{
    public function __construct(
        private readonly MobileRegisterRepository $mobileRegisterRepository,
        private readonly MotoristaDocumentoLiberadoRepository $motoristaDocumentoLiberadoRepository,
    ) {
    }

    public function execute(User $user): array
    {
        $profile = $this->mobileRegisterRepository->findProfileByUserUuidOrFail($user->uuid);

        if (!is_string($profile->pessoa_uuid) || $profile->pessoa_uuid === '') {
            throw ValidationException::withMessages([
                'pessoa_uuid' => ['O usuário autenticado não possui uma pessoa vinculada para consultar documentos liberados.'],
            ]);
        }

        $cpf = $this->onlyDigits((string) ($profile->pessoa?->cpf_cnpj ?? $user->cpf ?? ''));

        Log::info('mobile_register.documentos_liberados.usuario_logado', [
            'user_uuid' => $user->uuid,
            'profile_uuid' => $profile->uuid,
            'pessoa_uuid' => $profile->pessoa_uuid,
            'cpf_logado' => $cpf,
        ]);

        return $this->motoristaDocumentoLiberadoRepository
            ->listDisponiveis($profile->pessoa_uuid, $cpf !== '' ? $cpf : null)
            ->map(static fn($row): array => [
                'lancamento_uuid' => (string) $row->lancamento_uuid,
                'lancamento_item_uuid' => (string) $row->lancamento_item_uuid,
                'tipo_documento_nome' => (string) $row->tipo_documento_nome,
                'tipo_documento_sigla' => (string) $row->tipo_documento_sigla,
                'cte' => (string) $row->cte,
                'valor' => number_format((float) $row->valor, 2, '.', ''),
            ])
            ->values()
            ->all();
    }

    private function onlyDigits(string $value): string
    {
        return preg_replace('/\D+/', '', $value) ?: '';
    }
}
