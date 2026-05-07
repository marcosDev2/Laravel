<?php

namespace App\Actions\Lancamento\Anexos;

use App\Repositories\Lancamento\LancamentoRepository;
use App\Services\Arquivos\ArquivoStorageService;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class PrefixLancamentoAnexosAsEstornadosAction
{
    public function __construct(
        private readonly LancamentoRepository $repository,
        private readonly ResolveLancamentoAnexoFileAction $resolveAction,
        private readonly FormatLancamentoAnexoPayload $formatPayload,
        private readonly ArquivoStorageService $storageService,
    ) {
    }

    public function execute(string $lancamentoUuid): void
    {
        $numeroDoc = $this->repository->findNumeroDocByUuid($lancamentoUuid);

        if (! is_string($numeroDoc) || $numeroDoc === '') {
            return;
        }

        $itemUuids = $this->repository->findItemUuidsByLancamentoUuid($lancamentoUuid);
        $anexos = $this->repository->findAnexosByNumeroDoc($numeroDoc);

        foreach ($anexos as $anexo) {
            $resolved = $this->resolveAnexoForLancamentoItems($itemUuids, $anexo);

            if ($resolved === null) {
                continue;
            }

            $basename = basename($resolved['path']);

            if (Str::startsWith($basename, 'D_')) {
                continue;
            }

            $targetPath = rtrim(dirname($resolved['path']), '/').'/D_'.$basename;
            $this->storageService->move($resolved['disk'], $resolved['path'], $targetPath);

            $this->repository->updateAnexoPayloadByUuid(
                $resolved['anexo_uuid'],
                $this->formatPayload->execute([
                    'stored_name' => basename($targetPath),
                    'original_name' => $resolved['download_name'],
                    'disk' => $resolved['disk'],
                    'path' => $targetPath,
                    'mime' => $resolved['mime_type'],
                    'size' => $resolved['size'],
                ])
            );
        }
    }

    private function resolveAnexoForLancamentoItems(array $itemUuids, object $anexo): ?array
    {
        foreach ($itemUuids as $itemUuid) {
            try {
                return $this->resolveAction->execute($itemUuid, (string) $anexo->uuid);
            } catch (NotFoundHttpException) {
                continue;
            }
        }

        return null;
    }
}
