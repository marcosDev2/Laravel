<?php

namespace App\Actions\Auth\MobileRegisterInit;

use App\Models\User;
use App\Repositories\Auth\MobileRegisterRepository;
use App\Services\MobileRegisterInit\MobileRegisterDocumentStorageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class UploadAdminMobileRegisterDocumentsAction
{
    public function __construct(
        private readonly MobileRegisterRepository $repository,
        private readonly MobileRegisterDocumentStorageService $storageService,
    ) {
    }

    public function execute(string $profileUuid, array $data, array $files, User $actor): array
    {
        $profile = $this->repository->findProfileByUuidOrFail($profileUuid);
        $requirements = $this->repository->listActiveRequirements($profile->tipo_pessoa)->keyBy('chave');
        $preparedUploads = $this->prepareUploads($files, $data['extras_meta'] ?? [], $requirements->all());
        $storedFiles = [];
        $created = [];

        try {
            foreach ($preparedUploads as $upload) {
                $stored = $this->storageService->store(
                    $profile->tipo_pessoa,
                    (string) $profile->user?->cpf,
                    $upload['storage_key'],
                    $upload['file']
                );
                $storedFiles[] = $stored;
                $requirement = $requirements->get($upload['requirement_key']);

                $document = $this->repository->createDocument([
                    'profile_uuid' => $profile->uuid,
                    'requirement_uuid' => $requirement?->uuid,
                    'chave' => $upload['document_key'],
                    'nome' => $upload['display_name'],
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
     * @param  array<int, array{nome:string, chave?:string|null}>  $extrasMeta
     * @param  array<string, mixed>  $requirements
     * @return array<int, array{
     *   file: UploadedFile,
     *   storage_key: string,
     *   document_key: string,
     *   requirement_key: ?string,
     *   display_name: string
     * }>
     */
    private function prepareUploads(array $files, array $extrasMeta, array $requirements): array
    {
        $prepared = [];
        $usedKeys = [];
        $requirementKeys = array_keys($requirements);

        foreach ($files as $key => $file) {
            if ($key === 'extras') {
                continue;
            }

            if ($file instanceof UploadedFile) {
                $prepared[] = [
                    'file' => $file,
                    'storage_key' => (string) $key,
                    'document_key' => (string) $key,
                    'requirement_key' => (string) $key,
                    'display_name' => (string) ($requirements[$key]->nome ?? $key),
                ];
                $usedKeys[] = (string) $key;
            }
        }

        $extras = $this->normalizeExtraFiles($files['extras'] ?? null);

        foreach ($extras as $index => $file) {
            $meta = $extrasMeta[$index] ?? null;

            if (! is_array($meta) || trim((string) ($meta['nome'] ?? '')) === '') {
                throw ValidationException::withMessages([
                    "extras_meta.{$index}.nome" => ['Informe o nome do anexo extra.'],
                ]);
            }

            $requestedKey = isset($meta['chave']) ? trim((string) $meta['chave']) : '';

            if ($requestedKey !== '' && in_array($requestedKey, $requirementKeys, true)) {
                throw ValidationException::withMessages([
                    "extras_meta.{$index}.chave" => ['A chave do anexo extra nao pode reutilizar uma chave de documento padrao.'],
                ]);
            }

            $resolvedKey = $this->resolveExtraKey(
                $requestedKey,
                trim((string) $meta['nome']),
                $usedKeys,
                $requirementKeys
            );

            $prepared[] = [
                'file' => $file,
                'storage_key' => $resolvedKey,
                'document_key' => $resolvedKey,
                'requirement_key' => null,
                'display_name' => trim((string) $meta['nome']),
            ];
            $usedKeys[] = $resolvedKey;
        }

        return $prepared;
    }

    /**
     * @return array<int, UploadedFile>
     */
    private function normalizeExtraFiles(mixed $extras): array
    {
        if (! is_array($extras)) {
            return [];
        }

        return array_values(array_filter(
            $extras,
            static fn ($file): bool => $file instanceof UploadedFile
        ));
    }

    /**
     * @param  array<int, string>  $usedKeys
     * @param  array<int, string>  $requirementKeys
     */
    private function resolveExtraKey(string $requestedKey, string $displayName, array $usedKeys, array $requirementKeys): string
    {
        $base = $requestedKey !== ''
            ? $requestedKey
            : 'extra_' . (Str::slug($displayName, '_') ?: 'documento');

        $candidate = $base;
        $suffix = 2;

        while (in_array($candidate, $usedKeys, true) || in_array($candidate, $requirementKeys, true)) {
            $candidate = $base . '_' . $suffix;
            $suffix++;
        }

        return $candidate;
    }
}
