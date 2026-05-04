<?php

namespace App\Actions\Auth\MobileRegisterInit;

use App\Models\User;
use App\Repositories\Auth\MobileRegisterRepository;
use Illuminate\Validation\ValidationException;

class ShowRejectedMobileRegisterMeAction
{

    public function __construct(
        private readonly MobileRegisterRepository $repository,
    ) {
    }

    public function execute(User $user): array
    {
        $profile = $this->repository->findProfileByUserUuidOrFail($user->uuid);

        if ($profile->status !== 'R') {
            throw ValidationException::withMessages([
                'status' => ['A consulta de cadastro reprovado só está disponível para usuários com status R.'],
            ]);
        }

        return [
            'usuario' => [
                'uuid' => $user->uuid,
                'nome_completo' => $user->nome,
                'email' => $user->email,
                'cpf' => $user->cpf,
                'celular' => $profile->pessoa?->telefones->firstWhere('principal', true)?->telefone,
            ],
            'tipo_pessoa' => $profile->tipo_pessoa,
            'status' => $profile->status,
            'motivo_reprovacao' => $profile->motivo_reprovacao,
            'observacao_analise' => $profile->observacao_analise,
            'campos_cadastro' => [
                'nome_completo' => $user->nome,
                'email' => $user->email,
                'celular' => $profile->pessoa?->telefones->firstWhere('principal', true)?->telefone,
                'cpf' => $user->cpf,
            ],
            'documentos_requeridos' => $this->repository->listActiveRequirements($profile->tipo_pessoa)
                ->map(fn ($requirement) => [
                    'uuid' => $requirement->uuid,
                    'chave' => $requirement->chave,
                    'nome' => $requirement->nome,
                    'descricao' => $requirement->descricao,
                    'obrigatorio' => (bool) $requirement->obrigatorio,
                ])
                ->all(),
            'documentos_enviados' => $profile->documents
                ->sortByDesc('created_at')
                ->values()
                ->map(fn ($document) => [
                    'uuid' => $document->uuid,
                    'chave' => $document->chave,
                    'nome' => $document->nome,
                    'original_name' => $document->original_name,
                    'created_at' => $document->created_at?->toISOString(),
                ])
                ->all(),
        ];
    }
}
