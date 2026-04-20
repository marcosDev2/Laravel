<?php

namespace App\Actions\Auth\MobileRegisterInit;

use App\Models\Auth\MobileRegisterProfile;
use App\Repositories\Auth\MobileRegisterRepository;

class ShowMobileRegisterUserAction
{
    public function __construct(
        private readonly MobileRegisterRepository $repository,
    ) {
    }

    public function execute(string $uuid): array
    {
        $profile = $this->repository->findProfileByUuidOrFail($uuid);

        return $this->formatProfile($profile);
    }

    public function formatProfile(MobileRegisterProfile $profile): array
    {
        return [
            'uuid' => $profile->uuid,
            'tipo_pessoa' => $profile->tipo_pessoa,
            'status' => $profile->status,
            'motivo_reprovacao' => $profile->motivo_reprovacao,
            'observacao_analise' => $profile->observacao_analise,
            'usuario' => [
                'uuid' => $profile->user?->uuid,
                'nome_completo' => $profile->user?->nome,
                'email' => $profile->user?->email,
                'cpf' => $profile->user?->cpf,
                'celular' => $profile->pessoa?->telefones->firstWhere('principal', true)?->telefone,
            ],
            'documentos' => $profile->documents
                ->sortByDesc('created_at')
                ->values()
                ->map(fn ($document) => [
                    'uuid' => $document->uuid,
                    'requirement_uuid' => $document->requirement_uuid,
                    'chave' => $document->chave,
                    'nome' => $document->nome,
                    'original_name' => $document->original_name,
                    'disk' => $document->disk,
                    'path' => $document->path,
                    'mime' => $document->mime,
                    'size' => $document->size,
                    'uploaded_by_uuid' => $document->uploaded_by_uuid,
                    'uploaded_by_role' => $document->uploaded_by_role,
                    'created_at' => $document->created_at?->toISOString(),
                ])
                ->all(),
            'historico' => $profile->submissions
                ->sortByDesc('created_at')
                ->values()
                ->map(fn ($submission) => [
                    'uuid' => $submission->uuid,
                    'status_avaliado' => $submission->status_avaliado,
                    'motivo_reprovacao' => $submission->motivo_reprovacao,
                    'observacao' => $submission->observacao,
                    'actor_user_uuid' => $submission->actor_user_uuid,
                    'actor_nome' => $submission->actor?->nome,
                    'created_at' => $submission->created_at?->toISOString(),
                ])
                ->all(),
        ];
    }
}
