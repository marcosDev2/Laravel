<?php

namespace App\Actions\Lancamento;

use App\Models\Lancamento\LancamentoAnexo;
use App\Repositories\Lancamento\LancamentoRepository;
use Illuminate\Support\Collection;

class ListLancamentoAnexosAction
{
    public function __construct(private readonly LancamentoRepository $repository)
    {
    }

    public function execute(string $uuid): array
    {
        $lancamento = $this->repository->findByUuidOrItemUuidOrFail($uuid, ['anexos']);

        return $this->formatAnexos((string) $lancamento->uuid, $lancamento->anexos);
    }

    /**
     * @param  Collection<int, LancamentoAnexo>  $anexos
     */
    private function formatAnexos(string $lancamentoUuid, Collection $anexos): array
    {
        return $anexos
            ->map(fn (LancamentoAnexo $anexo): array => $this->formatAnexo($lancamentoUuid, $anexo))
            ->values()
            ->all();
    }

    private function formatAnexo(string $lancamentoUuid, LancamentoAnexo $anexo): array
    {
        $metadata = $this->decodeMetadata($anexo->anexo);
        $anexoUuid = (string) $anexo->uuid;

        return [
            'uuid' => $anexoUuid,
            'nome_original' => $this->resolveNomeOriginal($anexo, $metadata),
            'mime_type' => $metadata['mime'] ?? $metadata['mime_type'] ?? null,
            'tamanho' => $metadata['size'] ?? $metadata['tamanho'] ?? null,
            'preview_url' => route('lancamento.anexos.preview', ['uuid' => $lancamentoUuid, 'anexoUuid' => $anexoUuid], false),
            'download_url' => route('lancamento.anexos.download', ['uuid' => $lancamentoUuid, 'anexoUuid' => $anexoUuid], false),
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
    private function resolveNomeOriginal(LancamentoAnexo $anexo, array $metadata): ?string
    {
        foreach (['nome_original', 'original_name', 'nome'] as $key) {
            if (isset($metadata[$key]) && is_string($metadata[$key]) && $metadata[$key] !== '') {
                return $metadata[$key];
            }
        }

        if (is_string($anexo->anexo) && $anexo->anexo !== '') {
            return basename($anexo->anexo);
        }

        return null;
    }
}
