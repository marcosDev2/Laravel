<?php

namespace App\Actions\Lancamento;

use App\Models\Lancamento\Lancamento;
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
     * @return array{lancamento_uuid:string,anexo_uuid:string,disk:string,path:string,download_name:string,mime_type:?string}
     */
    public function execute(string $uuid, string $anexoUuid): array
    {
        $lancamento = $this->repository->findByUuidOrItemUuidOrFail($uuid);
        $anexo = $this->repository->findAnexoForLancamentoOrFail($lancamento, $anexoUuid);
        $metadata = $this->decodeMetadata($anexo->anexo);

        if (isset($metadata['disk'], $metadata['path']) && is_string($metadata['disk']) && is_string($metadata['path'])) {
            return [
                'lancamento_uuid' => (string) $lancamento->uuid,
                'anexo_uuid' => (string) $anexo->uuid,
                'disk' => $metadata['disk'],
                'path' => $metadata['path'],
                'download_name' => $this->resolveDownloadName($anexo, $metadata['path'], $metadata),
                'mime_type' => $this->resolveMimeType($metadata),
            ];
        }

        if (! is_string($anexo->anexo) || trim($anexo->anexo) === '') {
            throw new NotFoundHttpException('Arquivo do anexo nao encontrado.');
        }

        $disk = (string) config('filesystems.default');
        $path = $this->resolveLegacyPath((string) $lancamento->uuid, $anexo->anexo, $disk);

        return [
            'lancamento_uuid' => (string) $lancamento->uuid,
            'anexo_uuid' => (string) $anexo->uuid,
            'disk' => $disk,
            'path' => $path,
            'download_name' => basename($anexo->anexo),
            'mime_type' => null,
        ];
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
        foreach (['nome_original', 'original_name', 'nome'] as $key) {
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
        foreach (['mime', 'mime_type'] as $key) {
            if (isset($metadata[$key]) && is_string($metadata[$key]) && $metadata[$key] !== '') {
                return $metadata[$key];
            }
        }

        return null;
    }

    private function resolveLegacyPath(string $lancamentoUuid, string $storedName, string $disk): string
    {
        $itemUuids = $this->repository->findItemUuidsByLancamentoUuid($lancamentoUuid);

        foreach ($itemUuids as $itemUuid) {
            foreach ($this->candidateDirectories($itemUuid) as $directory) {
                $path = "{$directory}/{$storedName}";

                if ($this->arquivoStorageService->exists($disk, $path)) {
                    return $path;
                }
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

    private function sanitizeDownloadName(string $name): string
    {
        $name = str_replace(['/', '\\'], '-', $name);

        return $name !== '' ? $name : 'anexo';
    }
}
