<?php

namespace App\Actions\Comercial\Pipeline;

use App\Actions\Comercial\Pipeline\Concerns\FormatsPipeline;
use App\Actions\Comercial\Pipeline\Concerns\ResolvesAuthenticatedUser;
use App\Models\Comercial\Pipeline\Pipeline;
use App\Models\Comercial\Pipeline\PipelineDocumentoTipo;
use App\Repositories\Comercial\PipelineDocumentoTipoRepository;
use App\Repositories\Comercial\PipelineRepository;
use App\Services\Arquivos\ArquivoStorageService;
use App\Services\Comercial\PipelineAuditLogger;
use DomainException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

class CreatePipelineDocumentoAction
{
    use FormatsPipeline;
    use ResolvesAuthenticatedUser;

    public function __construct(
        private readonly PipelineRepository $repository,
        private readonly PipelineDocumentoTipoRepository $documentoTipoRepository,
        private readonly PipelineAuditLogger $auditLogger,
        private readonly ArquivoStorageService $arquivoStorageService
    ) {
    }

    public function execute(string $pipelineUuid, array $data): array
    {
        $user = $this->authenticatedUser();
        $pipeline = $this->repository->findByUuidOrFail($pipelineUuid);
        $pipeline->loadMissing('pessoa');

        $this->assertPipelineAllowsDocumentos($pipeline);

        $documentos = $this->normalizeDocumentos($data['documentos'] ?? []);
        $preparedDocumentos = $this->prepareDocumentos($pipeline, $documentos);
        $storedFiles = [];
        $replacedDocumentos = [];

        try {
            $storedFiles = $this->arquivoStorageService->storeMany(
                array_map(
                    static fn (array $documento): UploadedFile => $documento['arquivo'],
                    $preparedDocumentos
                ),
                [
                    'context' => 'comercial',
                    'ref_type' => 'pipeline-documento',
                    'ref_id' => $pipeline->uuid,
                ],
                (bool) config('arquivos.default_private', true)
            );

            $replacedDocumentos = DB::transaction(function () use ($pipeline, $preparedDocumentos, $storedFiles, $user) {
                $replaced = [];

                foreach ($preparedDocumentos as $index => $preparedDocumento) {
                    $meta = $storedFiles[$index];
                    $tipo = $preparedDocumento['tipo'];
                    $documentoExistente = $preparedDocumento['documento_existente'];

                    if ($documentoExistente !== null) {
                        $replaced[] = $documentoExistente;

                        $this->auditLogger->log(
                            $pipeline->uuid,
                            'delete',
                            'pipeline_documento',
                            $documentoExistente->uuid,
                            $documentoExistente->toArray(),
                            null
                        );

                        $this->repository->deleteDocumento($documentoExistente);
                    }

                    $documento = $this->repository->createDocumento($pipeline, [
                        'pipeline_documento_tipo_uuid' => $tipo->uuid,
                        'usuario_uuid' => $user->uuid,
                        'pasta' => $meta['path'],
                        'nome_original' => $meta['original_name'],
                        'disk' => $meta['disk'],
                    ]);

                    $this->auditLogger->log(
                        $pipeline->uuid,
                        'create',
                        'pipeline_documento',
                        $documento->uuid,
                        null,
                        $documento->toArray()
                    );
                }

                return $replaced;
            });
        } catch (Throwable $exception) {
            $this->cleanupStoredFiles($storedFiles);

            throw $exception;
        }

        $this->cleanupDocumentosSubstituidos($replacedDocumentos);

        $pipeline = $this->repository->findByUuidWithDetailsOrFail($pipeline->uuid);
        $pipeline->setRelation(
            'documentoTiposCatalogo',
            $this->documentoTipoRepository->listApplicableForPipeline($pipeline)
        );

        return [
            'data' => $this->formatPipelineDocumentos($pipeline),
        ];
    }

    /**
     * @param  array<string, UploadedFile>  $documentos
     * @return array<string, UploadedFile>
     */
    private function normalizeDocumentos(array $documentos): array
    {
        return array_filter($documentos, static fn ($arquivo): bool => $arquivo instanceof UploadedFile);
    }

    private function assertPipelineAllowsDocumentos(Pipeline $pipeline): void
    {
        if ((int) $pipeline->funil !== 3) {
            throw new DomainException('Os documentos do funil 3 so podem ser gerenciados quando a pipeline estiver em Documentacao.');
        }
    }

    /**
     * @param  array<string, UploadedFile>  $documentos
     * @return array<int, array{tipo: PipelineDocumentoTipo, arquivo: UploadedFile, documento_existente: ?\App\Models\Comercial\Pipeline\PipelineDocumento}>
     */
    private function prepareDocumentos(Pipeline $pipeline, array $documentos): array
    {
        $preparedDocumentos = [];

        foreach ($documentos as $tipoUuid => $arquivo) {
            $tipo = $this->resolveTipo((string) $tipoUuid);

            if ($tipo->somente_transportadora && !$pipeline->pessoa?->transportadora) {
                throw new DomainException('Este tipo de documento e exclusivo para pipelines de transportadora.');
            }

            $preparedDocumentos[] = [
                'tipo' => $tipo,
                'arquivo' => $this->extractArquivo($arquivo),
                'documento_existente' => $this->repository->findActivePipelineDocumentoByTipo($pipeline->uuid, $tipo->uuid),
            ];
        }

        return $preparedDocumentos;
    }

    private function resolveTipo(string $tipoUuid): PipelineDocumentoTipo
    {
        try {
            return $this->documentoTipoRepository->findActiveByUuidOrFail($tipoUuid);
        } catch (ModelNotFoundException) {
            throw new DomainException('O tipo de documento informado nao foi encontrado ou esta inativo.');
        }
    }

    private function extractArquivo(mixed $arquivo): UploadedFile
    {
        if (!$arquivo instanceof UploadedFile) {
            throw new DomainException('O arquivo e obrigatorio para cada item.');
        }

        return $arquivo;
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
                $this->arquivoStorageService->deleteByPath($storedFile['disk'], $storedFile['path']);
            } catch (Throwable) {
                // ignore cleanup errors
            }
        }
    }

    /**
     * @param array<int, \App\Models\Comercial\Pipeline\PipelineDocumento> $documentos
     */
    private function cleanupDocumentosSubstituidos(array $documentos): void
    {
        foreach ($documentos as $documento) {
            try {
                $this->arquivoStorageService->deleteByPath((string) $documento->disk, (string) $documento->pasta);
            } catch (Throwable) {
                // ignore cleanup errors
            }
        }
    }
}
