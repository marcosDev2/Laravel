<?php

namespace App\Actions\Comercial\Pipeline;

use App\Actions\Comercial\Pipeline\Concerns\FormatsPipeline;
use App\Actions\Comercial\Pipeline\Concerns\ResolvesAuthenticatedUser;
use App\Models\Comercial\Pipeline\Anotacao;
use App\Repositories\Comercial\PipelineRepository;
use App\Services\Arquivos\ArquivoStorageService;
use App\Services\Comercial\PipelineAuditLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class CreatePipelineAnotacaoAction
{
    use FormatsPipeline;
    use ResolvesAuthenticatedUser;

    public function __construct(
        private readonly PipelineRepository $repository,
        private readonly ArquivoStorageService $arquivoStorageService,
        private readonly PipelineAuditLogger $auditLogger
    ) {
    }

    public function execute(string $pipelineUuid, array $data): array
    {
        $user = $this->authenticatedUser();
        $inlineFiles = $this->normalizeFiles($data['inline'] ?? null);
        $detachedFiles = array_merge(
            $this->normalizeFiles($data['anexos'] ?? null),
            $this->normalizeFiles($data['arquivos'] ?? null)
        );
        $inlineReferences = $this->extractInlineReferences((string) $data['nota']);
        $inlineReferenceMap = $this->buildInlineReferenceMap($inlineFiles, $detachedFiles, $inlineReferences);
        $storedForRollback = [];

        try {
            $anotacao = DB::transaction(function () use (
                $pipelineUuid,
                $data,
                $user,
                $inlineFiles,
                $detachedFiles,
                $inlineReferenceMap,
                &$storedForRollback
            ) {
                $pipeline = $this->repository->findByUuidOrFail($pipelineUuid);

                $anotacao = $this->repository->createAnotacao($pipeline, [
                    'nota' => $data['nota'],
                    'funil' => $pipeline->funil,
                    'usuario_uuid' => $user->uuid,
                ]);

                $this->auditLogger->log(
                    $pipeline->uuid,
                    'create',
                    'anotacoes',
                    $anotacao->uuid,
                    null,
                    $anotacao->toArray()
                );

                foreach ($inlineFiles as $file) {
                    $normalizedName = $this->normalizeFileName($file->getClientOriginalName());
                    $anexo = $this->storeAnotacaoAnexo(
                        $anotacao,
                        $file,
                        'inline',
                        $inlineReferenceMap[$normalizedName] ?? null,
                        $storedForRollback
                    );

                    $this->auditLogger->log(
                        $pipeline->uuid,
                        'create',
                        'anotacoes_anexo',
                        $anexo->uuid,
                        null,
                        $anexo->toArray()
                    );
                }

                foreach ($detachedFiles as $file) {
                    $anexo = $this->storeAnotacaoAnexo(
                        $anotacao,
                        $file,
                        'anexo',
                        null,
                        $storedForRollback
                    );

                    $this->auditLogger->log(
                        $pipeline->uuid,
                        'create',
                        'anotacoes_anexo',
                        $anexo->uuid,
                        null,
                        $anexo->toArray()
                    );
                }

                return $this->repository->findAnotacaoForPipelineOrFail($pipeline->uuid, $anotacao->uuid);
            });
        } catch (Throwable $exception) {
            $this->cleanupStoredFiles($storedForRollback);
            throw $exception;
        }

        return [
            'data' => $this->formatAnotacao($anotacao),
        ];
    }

    /**
     * @param  UploadedFile|array<int, UploadedFile>|null  $files
     * @return array<int, UploadedFile>
     */
    private function normalizeFiles(UploadedFile|array|null $files): array
    {
        if ($files instanceof UploadedFile) {
            return [$files];
        }

        if (!is_array($files)) {
            return [];
        }

        return array_values(array_filter($files, static fn ($file) => $file instanceof UploadedFile));
    }

    /**
     * @return array<int, string>
     */
    private function extractInlineReferences(string $nota): array
    {
        preg_match_all('/\bsrc\s*=\s*(["\'])(arquivo-ref:[^"\']+)\1/i', $nota, $matches);

        $references = [];

        foreach ($matches[2] ?? [] as $reference) {
            if (!in_array($reference, $references, true)) {
                $references[] = $reference;
            }
        }

        return $references;
    }

    /**
     * @param  array<int, UploadedFile>  $inlineFiles
     * @param  array<int, UploadedFile>  $detachedFiles
     * @param  array<int, string>  $inlineReferences
     * @return array<string, string>
     */
    private function buildInlineReferenceMap(array $inlineFiles, array $detachedFiles, array $inlineReferences): array
    {
        $errors = [];
        $inlineFilesByName = [];

        foreach ($inlineFiles as $file) {
            $normalizedName = $this->normalizeFileName($file->getClientOriginalName());

            if (isset($inlineFilesByName[$normalizedName])) {
                $errors['inline'][] = 'Nao e permitido enviar arquivos inline com nomes duplicados.';
                continue;
            }

            $inlineFilesByName[$normalizedName] = $file;
        }

        foreach ($detachedFiles as $file) {
            $normalizedName = $this->normalizeFileName($file->getClientOriginalName());

            if (isset($inlineFilesByName[$normalizedName])) {
                $errors['anexos'][] = 'O mesmo nome de arquivo nao pode ser usado ao mesmo tempo como inline e anexo.';
            }
        }

        $referenceMap = [];

        foreach ($inlineReferences as $reference) {
            $matchingNames = $this->findMatchingInlineNames($reference, $inlineFilesByName);

            if ($matchingNames === []) {
                $errors['inline'][] = sprintf(
                    'A referencia inline "%s" nao possui arquivo correspondente enviado em inline[].',
                    $reference
                );
                continue;
            }

            if (count($matchingNames) > 1) {
                $errors['inline'][] = sprintf(
                    'A referencia inline "%s" corresponde a mais de um arquivo enviado.',
                    $reference
                );
                continue;
            }

            $matchedName = $matchingNames[0];

            if (isset($referenceMap[$matchedName]) && $referenceMap[$matchedName] !== $reference) {
                $errors['inline'][] = sprintf(
                    'O arquivo inline "%s" foi referenciado com mais de um token na nota.',
                    $inlineFilesByName[$matchedName]->getClientOriginalName()
                );
                continue;
            }

            $referenceMap[$matchedName] = $reference;
        }

        foreach ($inlineFilesByName as $normalizedName => $file) {
            if (!isset($referenceMap[$normalizedName])) {
                $errors['inline'][] = sprintf(
                    'O arquivo inline "%s" nao foi referenciado na nota.',
                    $file->getClientOriginalName()
                );
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $referenceMap;
    }

    /**
     * @param  array<string, UploadedFile>  $inlineFilesByName
     * @return array<int, string>
     */
    private function findMatchingInlineNames(string $reference, array $inlineFilesByName): array
    {
        $matches = [];
        $normalizedReference = $this->normalizeComparableValue($reference);

        foreach (array_keys($inlineFilesByName) as $normalizedName) {
            if (str_contains($normalizedReference, $normalizedName)) {
                $matches[] = $normalizedName;
            }
        }

        return $matches;
    }

    /**
     * @param  array<int, array{disk: string, path: string}>  $storedForRollback
     */
    private function storeAnotacaoAnexo(
        Anotacao $anotacao,
        UploadedFile $file,
        string $tipo,
        ?string $referenciaInline,
        array &$storedForRollback
    ) {
        $meta = $this->arquivoStorageService->storeOne(
            $file,
            [
                'context' => 'comercial',
                'ref_type' => 'pipeline-anotacao',
                'ref_id' => $anotacao->uuid,
            ],
            (bool) config('arquivos.default_private', true)
        );

        $storedForRollback[] = [
            'disk' => $meta['disk'],
            'path' => $meta['path'],
        ];

        return $this->repository->createAnotacaoAnexo($anotacao, [
            'tipo' => $tipo,
            'referencia_inline' => $referenciaInline,
            'nome_original' => $meta['original_name'] ?? $file->getClientOriginalName(),
            'disk' => $meta['disk'],
            'pasta' => $meta['path'],
        ]);
    }

    private function normalizeFileName(string $value): string
    {
        return $this->normalizeComparableValue($value);
    }

    private function normalizeComparableValue(string $value): string
    {
        return mb_strtolower(trim(rawurldecode($value)));
    }

    /**
     * @param  array<int, array{disk: string, path: string}>  $storedFiles
     */
    private function cleanupStoredFiles(array $storedFiles): void
    {
        foreach ($storedFiles as $meta) {
            if (!isset($meta['disk'], $meta['path'])) {
                continue;
            }

            try {
                $this->arquivoStorageService->deleteByPath($meta['disk'], $meta['path']);
            } catch (Throwable) {
                // ignora falha de limpeza
            }
        }
    }
}
