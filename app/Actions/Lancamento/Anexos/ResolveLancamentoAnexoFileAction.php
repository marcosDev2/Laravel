<?php

namespace App\Actions\Lancamento\Anexos;

use App\Models\Lancamento\LancamentoAnexo;
use App\Repositories\Lancamento\LancamentoRepository;
use App\Services\Arquivos\ArquivoStorageService;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ResolveLancamentoAnexoFileAction
{
    public function __construct(
        private readonly LancamentoRepository $repository,
        private readonly ArquivoStorageService $arquivoStorageService,
    ) {
    }

    /**
     * @return array{lancamento_item_uuid:string,lancamento_uuid:string,anexo_uuid:string,disk:string,path:string,download_name:string,mime_type:?string,size:?int}
     */
    public function execute(string $lancamentoItemUuid, string $anexoUuid): array
    {
        $item = $this->repository->findItemForAnexosOrFail($lancamentoItemUuid);
        $anexo = $this->repository->findAnexoForItemDocumentOrFail($item, $anexoUuid);

        return $this->resolveForItem($item, $anexo);
    }

    /**
     * @return array{lancamento_item_uuid:string,lancamento_uuid:string,anexo_uuid:string,disk:string,path:string,download_name:string,mime_type:?string,size:?int}
     */
    public function resolveForItem(object $item, LancamentoAnexo $anexo): array
    {
        $metadata = $this->decodeMetadata($anexo->anexo);
        $itemUuid = (string) $item->lancamento_item_uuid;
        $disk = $this->resolveMetadataString($metadata, ['disk', 'd']);
        $path = $this->resolveMetadataString($metadata, ['path', 'p']);

        if ($disk !== null && $path !== null) {
            if (! $this->pathBelongsToItem($path, $itemUuid)) {
                throw new NotFoundHttpException('Anexo nao encontrado para este item.');
            }

            if (! $this->arquivoStorageService->exists($disk, $path)) {
                throw new NotFoundHttpException('Arquivo do anexo nao encontrado.');
            }

            return [
                'lancamento_item_uuid' => $itemUuid,
                'lancamento_uuid' => (string) $item->lancamento_uuid,
                'anexo_uuid' => (string) $anexo->uuid,
                'disk' => $disk,
                'path' => $path,
                'download_name' => $this->resolveDownloadName($anexo, $path, $metadata),
                'mime_type' => $this->resolveMimeType($metadata),
                'size' => $this->resolveSize($metadata),
            ];
        }

        if (! is_string($anexo->anexo) || trim($anexo->anexo) === '') {
            throw new NotFoundHttpException('Arquivo do anexo nao encontrado.');
        }

        $disk = (string) config('filesystems.default');
        $path = $this->resolveLegacyPath($itemUuid, $anexo->anexo, $disk);

        return [
            'lancamento_item_uuid' => $itemUuid,
            'lancamento_uuid' => (string) $item->lancamento_uuid,
            'anexo_uuid' => (string) $anexo->uuid,
            'disk' => $disk,
            'path' => $path,
            'download_name' => basename($anexo->anexo),
            'mime_type' => null,
            'size' => null,
        ];
    }

    public function belongsToItem(object $item, LancamentoAnexo $anexo): bool
    {
        $metadata = $this->decodeMetadata($anexo->anexo);
        $itemUuid = (string) $item->lancamento_item_uuid;
        $path = $this->resolveMetadataString($metadata, ['path', 'p']);

        if ($path !== null) {
            return $this->pathBelongsToItem($path, $itemUuid);
        }

        if (! is_string($anexo->anexo) || trim($anexo->anexo) === '') {
            return false;
        }

        foreach ($this->candidateDirectories($itemUuid) as $directory) {
            if ($this->arquivoStorageService->exists((string) config('filesystems.default'), "{$directory}/{$anexo->anexo}")) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeMetadata(?string $payload): array
    {
        if ($payload === null || trim($payload) === '') {
            return [];
        }

        $decoded = json_decode($payload, true);

        return json_last_error() === JSON_ERROR_NONE && is_array($decoded)
            ? $decoded
            : [];
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    private function resolveDownloadName(LancamentoAnexo $anexo, string $path, array $metadata): string
    {
        foreach (['nome_original', 'original_name', 'nome', 'n'] as $key) {
            if (isset($metadata[$key]) && is_string($metadata[$key]) && $metadata[$key] !== '') {
                return $this->sanitizeDownloadName($metadata[$key]);
            }
        }

        return $this->sanitizeDownloadName(basename($path) ?: ((string) $anexo->uuid));
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    private function resolveMimeType(array $metadata): ?string
    {
        foreach (['mime', 'mime_type', 'm'] as $key) {
            if (isset($metadata[$key]) && is_string($metadata[$key]) && $metadata[$key] !== '') {
                return $metadata[$key];
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    private function resolveSize(array $metadata): ?int
    {
        foreach (['size', 'tamanho', 's'] as $key) {
            if (isset($metadata[$key]) && is_numeric($metadata[$key])) {
                return (int) $metadata[$key];
            }
        }

        return null;
    }

    private function resolveLegacyPath(string $itemUuid, string $storedName, string $disk): string
    {
        foreach ($this->candidateDirectories($itemUuid) as $directory) {
            $path = "{$directory}/{$storedName}";

            if ($this->arquivoStorageService->exists($disk, $path)) {
                return $path;
            }
        }

        throw new NotFoundHttpException('Arquivo do anexo nao encontrado.');
    }

    /**
     * @return array<int, string>
     */
    private function candidateDirectories(string $itemUuid): array
    {
        return [
            "doc-frete/lancamento-item/{$itemUuid}",
            "lancamento/anexo-consumo/{$itemUuid}",
            "lancamento/anexo-edicao/{$itemUuid}",
        ];
    }

    private function pathBelongsToItem(string $path, string $itemUuid): bool
    {
        foreach ($this->candidateDirectories($itemUuid) as $directory) {
            if (str_starts_with($path, "{$directory}/")) {
                return true;
            }
        }

        return false;
    }

    private function sanitizeDownloadName(string $name): string
    {
        $name = str_replace(['/', '\\'], '-', $name);

        return $name !== '' ? $name : 'anexo';
    }

    /**
     * @param  array<string, mixed>  $metadata
     * @param  array<int, string>  $keys
     */
    private function resolveMetadataString(array $metadata, array $keys): ?string
    {
        foreach ($keys as $key) {
            if (isset($metadata[$key]) && is_string($metadata[$key]) && $metadata[$key] !== '') {
                return $metadata[$key];
            }
        }

        return null;
    }
}
