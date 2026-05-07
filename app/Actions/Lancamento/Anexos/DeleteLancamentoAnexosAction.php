<?php

namespace App\Actions\Lancamento\Anexos;

use App\Repositories\Lancamento\LancamentoRepository;
use App\Services\Arquivos\ArquivoStorageService;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class DeleteLancamentoAnexosAction
{
    public function __construct(
        private readonly LancamentoRepository $repository,
        private readonly ResolveLancamentoAnexoFileAction $resolveAction,
        private readonly ArquivoStorageService $arquivoStorageService,
    ) {
    }

    public function execute(string $lancamentoItemUuid, string $nomeOriginal): void
    {
        $item = $this->repository->findItemForAnexosOrFail($lancamentoItemUuid);
        $anexo = $this->findAnexoByNomeOriginalOrFail($item, $nomeOriginal);

        if (! $this->resolveAction->belongsToItem($item, $anexo)) {
            throw new NotFoundHttpException('Anexo nao encontrado para este item.');
        }

        try {
            $file = $this->resolveAction->resolveForItem($item, $anexo);
            $this->arquivoStorageService->deleteByPath($file['disk'], $file['path']);
        } catch (NotFoundHttpException) {
            // If the file is already missing, we still remove the DB row.
        } catch (Throwable) {
            // Storage cleanup should not block the attachment record deletion.
        }

        $this->repository->deleteAnexoByUuid((string) $anexo->uuid);
    }

    private function findAnexoByNomeOriginalOrFail(object $item, string $nomeOriginal)
    {
        $anexos = $this->repository->findAnexosByNumeroDoc((string) $item->numero_doc);

        foreach ($anexos as $anexo) {
            if (! $this->resolveAction->belongsToItem($item, $anexo)) {
                continue;
            }

            try {
                $file = $this->resolveAction->resolveForItem($item, $anexo);
            } catch (NotFoundHttpException) {
                continue;
            }

            if ($file['download_name'] === $nomeOriginal) {
                return $anexo;
            }
        }

        throw new NotFoundHttpException('Anexo nao encontrado para este item.');
    }
}
