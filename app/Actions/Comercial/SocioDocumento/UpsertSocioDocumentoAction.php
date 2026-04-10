<?php

namespace App\Actions\Comercial\SocioDocumento;

use App\Actions\Comercial\Pipeline\Concerns\ResolvesAuthenticatedUser;
use App\Actions\Comercial\SocioDocumento\Concerns\FormatsSocioDocumento;
use App\Models\Comercial\SocioDocumento;
use App\Repositories\Comercial\SocioDocumentoRepository;
use App\Repositories\Crm\SocioRepository;
use App\Services\Arquivos\ArquivoStorageService;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

class UpsertSocioDocumentoAction
{
    use FormatsSocioDocumento;
    use ResolvesAuthenticatedUser;

    public function __construct(
        private readonly SocioRepository $socioRepository,
        private readonly SocioDocumentoRepository $repository,
        private readonly ArquivoStorageService $arquivoStorageService
    ) {
    }

    public function execute(string $socioUuid, array $data): array
    {
        $user = $this->authenticatedUser();
        $socio = $this->socioRepository->findByPessoaUuid($socioUuid);

        if ($socio === null) {
            throw new DomainException('O socio informado nao foi encontrado.');
        }

        $socio->loadMissing('pessoa');

        $documentos = $this->normalizeDocumentos($data['documentos'] ?? []);
        $storedFiles = [];
        $replacedDocumentos = [];

        try {
            $storedFiles = $this->arquivoStorageService->storeMany(
                array_values($documentos),
                [
                    'context' => 'comercial',
                    'ref_type' => 'socio-documento',
                    'ref_id' => $socio->pessoa_uuid,
                ],
                (bool) config('arquivos.default_private', true)
            );

            $replacedDocumentos = DB::transaction(function () use ($documentos, $storedFiles, $socio, $user) {
                $replaced = [];
                $tipos = array_keys($documentos);

                foreach ($tipos as $index => $tipo) {
                    $existente = $this->repository->findActiveBySocioPessoaUuidAndTipo($socio->pessoa_uuid, $tipo);
                    if ($existente !== null) {
                        $replaced[] = $existente;
                        $this->repository->delete($existente);
                    }

                    $meta = $storedFiles[$index];

                    $this->repository->create([
                        'socio_pessoa_uuid' => $socio->pessoa_uuid,
                        'tipo' => $tipo,
                        'usuario_uuid' => $user->uuid,
                        'pasta' => $meta['path'],
                        'nome_original' => $meta['original_name'],
                        'disk' => $meta['disk'],
                    ]);
                }

                return $replaced;
            });
        } catch (Throwable $exception) {
            $this->cleanupStoredFiles($storedFiles);

            throw $exception;
        }

        $this->cleanupReplacedDocumentos($replacedDocumentos);

        return $this->formatSocioDocumentos(
            $socio,
            $this->repository->findActiveBySocioPessoaUuid($socio->pessoa_uuid)
        );
    }

    /**
     * @param array<string, UploadedFile> $documentos
     * @return array<string, UploadedFile>
     */
    private function normalizeDocumentos(array $documentos): array
    {
        return array_filter($documentos, static fn ($arquivo): bool => $arquivo instanceof UploadedFile);
    }

    /**
     * @param array<int, array{disk: string, path: string}> $storedFiles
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
     * @param array<int, SocioDocumento> $documentos
     */
    private function cleanupReplacedDocumentos(array $documentos): void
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
