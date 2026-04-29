<?php

namespace App\Actions\Shared\MobileUploadSession;

use App\Models\Shared\MobileUploadSession;
use App\Repositories\Shared\MobileUploadSessionRepository;
use App\Services\Arquivos\ArquivoStorageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\GoneHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class UploadMobileUploadSessionFilesAction
{
    private const ALLOWED_MIMES = [
        'image/jpg',
        'image/jpeg',
        'image/png',
        'application/pdf',
    ];

    public function __construct(
        private readonly MobileUploadSessionRepository $repository,
        private readonly ArquivoStorageService $storageService,
    ) {
    }

    /**
     * @param  array<int, UploadedFile|null>  $files
     */
    public function execute(string $sessionId, array $files): array
    {
        $session = $this->repository->findBySessionId($sessionId);

        if (!$session instanceof MobileUploadSession) {
            throw new NotFoundHttpException('Sessao de upload mobile nao encontrada.');
        }

        if ($session->isPendingExpired()) {
            $session = $this->repository->markExpired($session);
        }

        if ($session->status === MobileUploadSession::STATUS_EXPIRED) {
            throw new GoneHttpException('Sessao de upload mobile expirada.');
        }

        if ($session->status === MobileUploadSession::STATUS_COMPLETED) {
            throw new ConflictHttpException('Sessao de upload mobile ja concluida.');
        }

        if ($session->status !== MobileUploadSession::STATUS_PENDING) {
            throw new ConflictHttpException('Sessao de upload mobile nao permite novos arquivos.');
        }

        $files = $this->normalizeFiles($files);
        $this->validateFiles($session, $files);

        $storedFiles = [];

        try {
            DB::transaction(function () use ($session, $files, &$storedFiles): void {
                $storedFiles = $this->storageService->storeMany($files, [
                    'context' => 'mobile-upload-sessions',
                    'ref_type' => $session->session_id,
                    'ref_id' => 'files',
                    'allowed_mimes' => self::ALLOWED_MIMES,
                    'max_size_mb' => $session->max_file_size_mb,
                ], true);

                foreach ($storedFiles as $storedFile) {
                    $this->repository->createFile($session, [
                        'original_name' => $storedFile['original_name'],
                        'mime_type' => $storedFile['mime'],
                        'size' => $storedFile['size'],
                        'path' => $storedFile['path'],
                        'disk' => $storedFile['disk'],
                        'last_modified' => null,
                    ]);
                }

                $this->repository->markCompleted($session);
            });
        } catch (Throwable $exception) {
            $this->cleanupStoredFiles($storedFiles);

            throw $exception;
        }

        return [
            'sessionId' => $session->session_id,
            'status' => MobileUploadSession::STATUS_COMPLETED,
            'filesCount' => count($storedFiles),
        ];
    }

    /**
     * @param  array<int, UploadedFile|null>  $files
     * @return array<int, UploadedFile>
     */
    private function normalizeFiles(array $files): array
    {
        return array_values(array_filter($files, static fn ($file): bool => $file instanceof UploadedFile));
    }

    /**
     * @param  array<int, UploadedFile>  $files
     */
    private function validateFiles(MobileUploadSession $session, array $files): void
    {
        if ($files === []) {
            throw ValidationException::withMessages([
                'files' => ['Envie ao menos um arquivo.'],
            ]);
        }

        if (!$session->multiple && count($files) > 1) {
            throw ValidationException::withMessages([
                'files' => ['Esta sessao aceita apenas um arquivo.'],
            ]);
        }

        $maxBytes = ((int) $session->max_file_size_mb) * 1024 * 1024;

        foreach ($files as $index => $file) {
            $mime = $file->getClientMimeType() ?? $file->getMimeType() ?? 'application/octet-stream';

            if (!in_array($mime, self::ALLOWED_MIMES, true)) {
                throw ValidationException::withMessages([
                    "files.{$index}" => ['Tipo de arquivo nao permitido.'],
                ]);
            }

            if (($file->getSize() ?? 0) > $maxBytes) {
                throw ValidationException::withMessages([
                    "files.{$index}" => ['Arquivo excede o tamanho maximo permitido.'],
                ]);
            }
        }
    }

    /**
     * @param  array<int, array{disk: string, path: string}>  $storedFiles
     */
    private function cleanupStoredFiles(array $storedFiles): void
    {
        foreach ($storedFiles as $storedFile) {
            if (!isset($storedFile['disk'], $storedFile['path'])) {
                continue;
            }

            try {
                $this->storageService->deleteByPath($storedFile['disk'], $storedFile['path']);
            } catch (Throwable) {
                // Ignore cleanup failures and keep the original exception as the response source.
            }
        }
    }
}
