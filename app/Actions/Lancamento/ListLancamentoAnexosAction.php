<?php

namespace App\Actions\Lancamento;

use App\Actions\Lancamento\Anexos\ResolveLancamentoAnexoFileAction;
use App\Models\Lancamento\LancamentoAnexo;
use App\Repositories\Lancamento\LancamentoRepository;
use Illuminate\Support\Collection;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ListLancamentoAnexosAction
{
    public function __construct(
        private readonly LancamentoRepository $repository,
        private readonly ResolveLancamentoAnexoFileAction $resolveFileAction,
    ) {
    }

    public function execute(string $lancamentoItemUuid): array
    {
        $item = $this->repository->findItemForAnexosOrFail($lancamentoItemUuid);
        $anexos = $this->repository->findAnexosByNumeroDoc((string) $item->numero_doc);

        return $this->formatAnexos($item, $anexos);
    }

    /**
     * @param  Collection<int, LancamentoAnexo>  $anexos
     */
    private function formatAnexos(object $item, Collection $anexos): array
    {
        return $anexos
            ->map(fn (LancamentoAnexo $anexo): ?array => $this->formatAnexo($item, $anexo))
            ->filter()
            ->values()
            ->all();
    }

    private function formatAnexo(object $item, LancamentoAnexo $anexo): ?array
    {
        try {
            $file = $this->resolveFileAction->resolveForItem($item, $anexo);
        } catch (NotFoundHttpException) {
            return null;
        }

        return [
            'uuid' => $file['anexo_uuid'],
            'nome_original' => $file['download_name'],
            'mime_type' => $file['mime_type'],
            'tamanho' => $file['size'],
            'preview_url' => route('lancamento.anexos.preview', ['uuid' => $file['lancamento_item_uuid'], 'anexoUuid' => $file['anexo_uuid']], false),
            'download_url' => route('lancamento.anexos.download', ['uuid' => $file['lancamento_item_uuid'], 'anexoUuid' => $file['anexo_uuid']], false),
        ];
    }
}
