<?php

namespace App\Actions\Auth\MobileRegisterInit;

use App\Models\User;
use App\Repositories\Auth\MobileRegisterRepository;
use App\Services\MobileRegisterInit\MobileRegisterDocumentStorageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class ResubmitRejectedMobileRegisterAction
{
    public function __construct(
        private readonly MobileRegisterRepository $repository,
        private readonly MobileRegisterDocumentStorageService $storageService,
    ) {
    }

    public function execute(User $user, array $data, array $files): array
    {
        $profile = $this->repository->findProfileByUserUuidOrFail($user->uuid);

        if ($profile->status !== 'R') {
            throw ValidationException::withMessages([
                'status' => ['Somente usuários reprovados podem reenviar documentos.'],
            ]);
        }

        $requirements = $this->repository->listActiveRequirements($profile->tipo_pessoa);
        $requiredKeys = $requirements->where('obrigatorio', true)->pluck('chave')->all();
        $normalizedFiles = $this->normalizeFiles($files);

        foreach ($requiredKeys as $key) {
            if (! array_key_exists($key, $normalizedFiles)) {
                throw ValidationException::withMessages([
                    "documentos.{$key}" => ["O documento {$key} é obrigatório para reenvio."],
                ]);
            }
        }

        $storedFiles = [];
        $oldDocuments = $this->repository->listDocumentsByKeys($profile->uuid, array_keys($normalizedFiles));

        if (! empty($data['email'])) {
            $existing = $this->repository->findUserByCpfOrEmail($user->cpf, (string) $data['email']);

            if ($existing && $existing->uuid !== $user->uuid) {
                throw ValidationException::withMessages([
                    'email' => ['Já existe outro usuário cadastrado com este e-mail.'],
                ]);
            }
        }

        try {
            DB::transaction(function () use ($user, $profile, $data, $normalizedFiles, $requirements, &$storedFiles): void {
                $updates = [];

                if (! empty($data['nome_completo'])) {
                    $updates['nome'] = trim((string) $data['nome_completo']);
                }

                if (! empty($data['email'])) {
                    $updates['email'] = mb_strtolower(trim((string) $data['email']));
                }

                if ($updates !== []) {
                    $this->repository->updateUser($user, $updates);
                }

                if (! empty($data['fcm_token'])) {
                    $this->repository->updateUser($user, [
                        'fcm_token' => trim((string) $data['fcm_token']),
                    ]);
                }

                if (! empty($data['celular'])) {
                    $telefone = $profile->pessoa?->telefones->firstWhere('principal', true);

                    if ($telefone) {
                        $telefone->fill([
                            'telefone' => preg_replace('/\D/', '', (string) $data['celular']),
                        ])->save();
                    }
                }

                $requirementsByKey = $requirements->keyBy('chave');
                $this->repository->replaceDocumentsForKeys($profile->uuid, array_keys($normalizedFiles));

                foreach ($normalizedFiles as $key => $file) {
                    $stored = $this->storageService->store($profile->tipo_pessoa, $user->cpf, $key, $file);
                    $storedFiles[] = $stored;
                    $requirement = $requirementsByKey->get($key);

                    $this->repository->createDocument([
                        'profile_uuid' => $profile->uuid,
                        'requirement_uuid' => $requirement?->uuid,
                        'chave' => $key,
                        'nome' => $requirement?->nome ?? $key,
                        'original_name' => $stored['original_name'],
                        'stored_name' => $stored['stored_name'],
                        'disk' => $stored['disk'],
                        'path' => $stored['path'],
                        'mime' => $stored['mime'],
                        'size' => $stored['size'],
                        'uploaded_by_uuid' => $user->uuid,
                        'uploaded_by_role' => 'user',
                    ]);
                }

                $this->repository->updateProfile($profile, [
                    'status' => 'P',
                    'motivo_reprovacao' => null,
                    'observacao_analise' => null,
                    'push_token' => ! empty($data['fcm_token']) ? $data['fcm_token'] : $profile->push_token,
                    'push_token_updated_at' => ! empty($data['fcm_token']) ? now() : $profile->push_token_updated_at,
                ]);

                $this->repository->createSubmission([
                    'profile_uuid' => $profile->uuid,
                    'status_avaliado' => 'P',
                    'actor_user_uuid' => $user->uuid,
                ]);
            });
        } catch (Throwable $exception) {
            foreach ($storedFiles as $stored) {
                if (isset($stored['disk'], $stored['path'])) {
                    Storage::disk($stored['disk'])->delete($stored['path']);
                }
            }

            throw $exception;
        }

        foreach ($oldDocuments as $document) {
            Storage::disk($document->disk)->delete($document->path);
        }

        $profile = $this->repository->findProfileByUserUuidOrFail($user->uuid);
        $user = $user->fresh();

        return [
            'usuario' => [
                'uuid' => $user->uuid,
                'nome_completo' => $user?->nome,
                'email' => $user?->email,
                'cpf' => $user?->cpf,
            ],
            'status' => $profile->status,
            'tipo_pessoa' => $profile->tipo_pessoa,
            'mensagem' => 'Documentos reenviados com sucesso. O cadastro voltou para pendente de avaliacao.',
        ];
    }

    /**
     * @param  array<string, mixed>  $files
     * @return array<string, UploadedFile>
     */
    private function normalizeFiles(array $files): array
    {
        $normalized = [];

        foreach ($files as $key => $file) {
            if ($file instanceof UploadedFile) {
                $normalized[$key] = $file;
                continue;
            }

            if (is_array($file)) {
                foreach ($file as $nestedKey => $nestedFile) {
                    if ($nestedFile instanceof UploadedFile) {
                        $normalized[(string) $nestedKey] = $nestedFile;
                    }
                }
            }
        }

        return $normalized;
    }
}
