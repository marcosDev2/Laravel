<?php

namespace App\Actions\Shared\MobileUploadSession;

use App\Models\Shared\MobileUploadFile;
use App\Models\Shared\MobileUploadSession;
use App\Repositories\Shared\MobileUploadSessionRepository;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\GoneHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class GetMobileUploadSessionFilesAction
{
    public function __construct(
        private readonly MobileUploadSessionRepository $repository,
    ) {
    }

    public function execute(string $sessionId): array
    {
        $session = $this->repository->findBySessionIdWithFiles($sessionId);

        if (!$session instanceof MobileUploadSession) {
            throw new NotFoundHttpException('Sessao de upload mobile nao encontrada.');
        }

        if ($session->isPendingExpired()) {
            $session = $this->repository->markExpired($session)->load([
                'files' => static fn ($query) => $query
                    ->orderBy('created_at')
                    ->orderBy('id'),
            ]);
        }

        if ($session->status === MobileUploadSession::STATUS_EXPIRED) {
            throw new GoneHttpException('Sessao de upload mobile expirada.');
        }

        if ($session->status !== MobileUploadSession::STATUS_COMPLETED) {
            throw new ConflictHttpException('Sessao de upload mobile ainda nao esta concluida.');
        }

        return [
            'files' => $session->files
                ->map(fn (MobileUploadFile $file): array => $this->buildFilePayload($session, $file))
                ->all(),
        ];
    }

    private function buildFilePayload(MobileUploadSession $session, MobileUploadFile $file): array
    {
        $disk = $file->disk ?: (string) config('filesystems.default');

        try {
            $storage = Storage::disk($disk);

            if (!$storage->exists($file->path)) {
                Log::error('mobile_upload.session.file_missing_in_storage', [
                    'session_id' => $session->session_id,
                    'file_id' => $file->id,
                    'disk' => $disk,
                    'path' => $file->path,
                ]);

                throw new HttpException(
                    500,
                    'Inconsistencia de armazenamento dos arquivos da sessao mobile.'
                );
            }

            $content = $storage->get($file->path);
        } catch (HttpException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            Log::error('mobile_upload.session.file_read_failed', [
                'session_id' => $session->session_id,
                'file_id' => $file->id,
                'disk' => $disk,
                'path' => $file->path,
                'error' => $exception->getMessage(),
            ]);

            throw new HttpException(
                500,
                'Inconsistencia de armazenamento dos arquivos da sessao mobile.',
                $exception
            );
        }

        return [
            'name' => $file->original_name,
            'type' => $file->mime_type,
            'size' => $file->size,
            'lastModified' => (int) (
                $file->last_modified
                ?? $file->created_at?->copy()->utc()->valueOf()
                ?? now()->utc()->valueOf()
            ),
            'contentBase64' => base64_encode($content),
        ];
    }
}
