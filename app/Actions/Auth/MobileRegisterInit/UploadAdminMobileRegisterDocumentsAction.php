<?php

namespace App\Actions\Auth\MobileRegisterInit;

use App\Models\User;
use App\Repositories\Auth\MobileRegisterRepository;
use App\Services\MobileRegisterInit\MobileRegisterDocumentStorageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Throwable;

class UploadAdminMobileRegisterDocumentsAction
{
    public function __construct(
        private readonly MobileRegisterRepository $repository,
        private readonly MobileRegisterDocumentStorageService $storageService,
    ) {
    }

    public function execute(string $profileUuid, array $files, User $actor): array
    {
        $profile = $this->repository->findProfileByUuidOrFail($profileUuid);
        $normalizedFiles = $this->normalizeFiles($files);
        $requirements = $this->repository->listActiveRequirements($profile->tipo_pessoa)->keyBy('chave');
        $storedFiles = [];
        $created = [];

        try {
            foreach ($normalizedFiles as $key => $file) {
                $stored = $this->storageService->store($profile->tipo_pessoa, (string) $profile->user?->cpf, $key, $file);
                $storedFiles[] = $stored;
                $requirement = $requirements->get($key);

                $document = $this->repository->createDocument([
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
                    'uploaded_by_uuid' => $actor->uuid,
                    'uploaded_by_role' => 'admin',
                ]);

                $created[] = $document->toArray();
            }
        } catch (Throwable $exception) {
            foreach ($storedFiles as $stored) {
                if (isset($stored['disk'], $stored['path'])) {
                    Storage::disk($stored['disk'])->delete($stored['path']);
                }
            }

            throw $exception;
        }

        return $created;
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
            }
        }

        return $normalized;
    }
}
