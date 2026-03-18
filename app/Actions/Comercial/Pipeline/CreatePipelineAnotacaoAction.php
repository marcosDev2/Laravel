<?php

namespace App\Actions\Comercial\Pipeline;

use App\Actions\Comercial\Pipeline\Concerns\FormatsPipeline;
use App\Actions\Comercial\Pipeline\Concerns\ResolvesAuthenticatedUser;
use App\Repositories\Comercial\PipelineRepository;
use App\Services\Arquivos\ArquivoStorageService;
use App\Services\Comercial\PipelineAuditLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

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

        $anotacao = DB::transaction(function () use ($pipelineUuid, $data, $user) {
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

            foreach ($this->normalizeFiles($data['arquivos'] ?? []) as $file) {
                $meta = $this->arquivoStorageService->storeOne(
                    $file,
                    [
                        'context' => 'comercial',
                        'ref_type' => 'pipeline-anotacao',
                        'ref_id' => $anotacao->uuid,
                    ],
                    (bool) config('arquivos.default_private', true)
                );

                $anexo = $this->repository->createAnotacaoAnexo($anotacao, $meta['path']);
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

        return [
            'data' => $this->formatAnotacao($anotacao),
        ];
    }

    /**
     * @param  array<int, UploadedFile>|UploadedFile|null  $files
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
}
