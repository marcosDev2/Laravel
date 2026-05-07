<?php

namespace App\Actions\Lancamento;

use App\Actions\Lancamento\Anexos\FormatLancamentoAnexoPayload;
use App\Actions\Lancamento\Validators\ValidarEdicaoLancamentoPadraoAction;
use App\Enums\LancamentoStatus;
use App\Repositories\Faturamento\ConferenciaLogRepository;
use App\Repositories\Lancamento\LancamentoItemRepository;
use App\Repositories\Lancamento\LancamentoRepository;
use App\Services\Arquivos\ArquivoStorageService;
use App\Services\Lancamento\LancamentoItemLiberadoService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

class EditarLancamentoAction
{
    public function __construct(
        private readonly LancamentoItemRepository $lancamentoItemRepository,
        private readonly LancamentoRepository $lancamentoRepository,
        private readonly ValidarEdicaoLancamentoPadraoAction $validator,
        private readonly ConferenciaLogRepository $logRepository,
        private readonly ArquivoStorageService $arquivoStorageService,
        private readonly LancamentoItemLiberadoService $lancamentoItemLiberadoService,
        private readonly FormatLancamentoAnexoPayload $formatAnexoPayload,
    ) {
    }

    /**
     * @param  array{numero_doc:string,tipo_documento_uuid:string,valor:numeric-string|int|float,peso_chegada?:numeric-string|int|float|null}  $payload
     * @param  array<int, \Illuminate\Http\UploadedFile|null>  $arquivos
     */
    public function execute(string $lancamentoItemUuid, string $postoPessoaUuid, array $payload, array $arquivos = []): array
    {
        $usuarioUuid = $this->resolveUsuarioUuid();
        $lancamento = $this->lancamentoItemRepository->findForPostoEdicaoByUuid($lancamentoItemUuid, $postoPessoaUuid);

        if (! $lancamento) {
            throw new HttpException(404, 'Lancamento nao foi encontrado!');
        }

        $this->validator->execute($lancamento, $payload, $lancamentoItemUuid);

        $storedFiles = [];
        $pesoChegada = $this->resolvePesoChegada($lancamento, $payload);
        $liberado = $this->lancamentoItemLiberadoService->isLiberado($payload['tipo_documento_uuid']);

        $itemUpdate = [
            'tipo_documento_uuid' => $payload['tipo_documento_uuid'],
            'liberado' => $liberado,
            'peso_chegada' => $pesoChegada,
            'valor' => $payload['valor'],
            'lancamento_status' => LancamentoStatus::LANCADO->value,
            'conferido' => false,
            'data_aprovacao' => null,
            'motivo_reprovacao_uuid' => null,
            'updated_at' => now(),
        ];

        $lancamentoUpdate = [
            'numero_doc' => $payload['numero_doc'],
            'updated_at' => now(),
        ];

        $changes = [
            'numero_doc' => ['before' => $lancamento->numero_doc, 'after' => $payload['numero_doc']],
            'tipo_documento_uuid' => ['before' => $lancamento->tipo_documento_uuid, 'after' => $payload['tipo_documento_uuid']],
            'liberado' => ['before' => (bool) $lancamento->liberado, 'after' => $liberado],
            'peso_chegada' => ['before' => $lancamento->peso_chegada, 'after' => $pesoChegada],
            'valor' => ['before' => $lancamento->valor, 'after' => $payload['valor']],
            'lancamento_status' => ['before' => $lancamento->lancamento_status, 'after' => LancamentoStatus::LANCADO->value],
        ];

        try {
            DB::transaction(function () use (
                $lancamentoItemUuid,
                $lancamento,
                $itemUpdate,
                $lancamentoUpdate,
                $payload,
                $arquivos,
                $usuarioUuid,
                $changes,
                &$storedFiles,
            ): void {
                $updatedItem = $this->lancamentoItemRepository->updateConferenciaByUuidAndStatus(
                    $lancamentoItemUuid,
                    [LancamentoStatus::LANCADO->value],
                    $itemUpdate
                );

                if ($updatedItem === 0) {
                    throw new HttpException(409, 'Lancamento nao foi atualizado.');
                }

                $updatedLancamento = $this->lancamentoRepository->updateByUuid($lancamento->lancamento_uuid, $lancamentoUpdate);

                if ($updatedLancamento === 0) {
                    throw new HttpException(409, 'Lancamento nao foi atualizado.');
                }

                if ($lancamento->numero_doc !== $payload['numero_doc']) {
                    DB::table('lancamento.lancamento_anexos')
                        ->where('parcelamento_serial', $lancamento->numero_doc)
                        ->update([
                            'parcelamento_serial' => $payload['numero_doc'],
                            'updated_at' => now(),
                        ]);
                }

                $storedFiles = $this->arquivoStorageService->storeMany($arquivos, [
                    'context' => 'lancamento',
                    'ref_type' => 'anexo-edicao',
                    'ref_id' => $lancamentoItemUuid,
                ]);

                foreach ($storedFiles as $storedFile) {
                    DB::table('lancamento.lancamento_anexos')->insert([
                        'uuid' => (string) Str::uuid(),
                        'parcelamento_serial' => $payload['numero_doc'],
                        'data_anexo' => now()->toDateString(),
                        'usuario_anexo' => $usuarioUuid,
                        'anexo' => $this->formatAnexoPayload->execute($storedFile),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                $this->logRepository->create([
                    'lancamento_item_uuid' => $lancamentoItemUuid,
                    'usuario_uuid' => $usuarioUuid,
                    'acao' => 'A',
                    'mudancas' => $changes,
                ]);
            });
        } catch (Throwable $exception) {
            $this->cleanupStoredFiles($storedFiles);

            throw $exception;
        }

        return [
            'sucesso' => 'Lancamento alterado com sucesso!',
            'arquivos' => array_map(
                static fn (array $file): array => [
                    'nome_original' => (string) ($file['original_name'] ?? ''),
                    'nome_armazenado' => (string) ($file['stored_name'] ?? ''),
                ],
                $storedFiles
            ),
        ];
    }

    private function resolveUsuarioUuid(): string
    {
        $authUser = Auth::guard('api')->user() ?? Auth::user();
        $usuarioUuid = $authUser?->uuid;

        if (! is_string($usuarioUuid) || $usuarioUuid === '') {
            throw new HttpException(403, 'Usuario nao autenticado.');
        }

        return $usuarioUuid;
    }

    private function resolvePesoChegada(object $lancamento, array $payload): mixed
    {
        $tipoDocumento = DB::table('faturamento.tipo_documento')
            ->select(['nome', 'sigla'])
            ->where('uuid', $payload['tipo_documento_uuid'])
            ->first();

        $isSaldo = $this->isSaldoDocument($tipoDocumento?->nome, $tipoDocumento?->sigla);

        if (! $isSaldo) {
            return null;
        }

        if (array_key_exists('peso_chegada', $payload)) {
            return $payload['peso_chegada'];
        }

        return $lancamento->peso_chegada;
    }

    private function isSaldoDocument(?string $nome, ?string $sigla): bool
    {
        return strtoupper(trim((string) $nome)) === 'SALDO'
            || strtoupper(trim((string) $sigla)) === 'SD';
    }

    /**
     * @param  array<int, array{disk: string, path: string}>  $storedFiles
     */
    private function cleanupStoredFiles(array $storedFiles): void
    {
        foreach ($storedFiles as $stored) {
            if (! isset($stored['disk'], $stored['path'])) {
                continue;
            }

            try {
                $this->arquivoStorageService->deleteByPath($stored['disk'], $stored['path']);
            } catch (Throwable) {
                // ignore cleanup errors
            }
        }
    }
}
