<?php

namespace App\Actions\Posto;

use App\Actions\Lancamento\Anexos\FormatLancamentoAnexoPayload;
use App\Repositories\Posto\DocumentoDigitalConsumoTokenRepository;
use App\Repositories\Posto\DocumentoDigitalRepository;
use App\Services\Arquivos\ArquivoStorageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

class FinalizeDocumentoDigitalConsumptionAction
{
    public function __construct(
        private readonly DocumentoDigitalRepository $documentoDigitalRepository,
        private readonly ValidateDocumentoDigitalTokenAction $validateTokenAction,
        private readonly DocumentoDigitalConsumoTokenRepository $tokenRepository,
        private readonly ArquivoStorageService $arquivoStorageService,
        private readonly FormatLancamentoAnexoPayload $formatAnexoPayload,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, UploadedFile>  $arquivos
     */
    public function execute(array $data, string $postoPessoaUuid, ?string $usuarioUuid, array $arquivos = []): array
    {
        $documento = $this->documentoDigitalRepository->findCiotForConsumptionOrFail($data['documento_uuid']);

        if (strtoupper((string) $documento->produto_codigo) !== 'CIOT') {
            throw new HttpException(422, 'Finalizacao de consumo disponivel apenas para documentos CIOT.');
        }

        $tokenRecord = $this->validateTokenAction->ensureValidForConsumption((string) $documento->lancamento_uuid, $postoPessoaUuid, (string) $data['token']);
        $parcelas = collect($this->documentoDigitalRepository->parcelasCiotForConsumption((string) $documento->lancamento_uuid))
            ->keyBy(fn (object $row) => (string) $row->lancamento_item_uuid);

        $selecionadas = $this->resolveParcelasSelecionadas($data, $parcelas);
        $storedFiles = [];

        try {
            DB::transaction(function () use ($data, $postoPessoaUuid, $usuarioUuid, $tokenRecord, $selecionadas, $arquivos, &$storedFiles): void {
                foreach ($selecionadas as $parcela) {
                    $payload = $parcela['payload'];
                    $row = $parcela['row'];
                    $isSaldo = $this->isSaldoDocument((string) $row->tipo_documento, (string) $row->tipo_documento_sigla);
                    $valorUtilizado = $this->resolveValorUtilizado($isSaldo, $row, $payload, $data);

                    if ($isSaldo) {
                        $pesoChegada = $this->resolvePesoChegada($payload, $data);

                        DB::table('lancamento.lancamento_item')
                            ->where('uuid', $row->lancamento_item_uuid)
                            ->update([
                                'peso_chegada' => $pesoChegada,
                                'updated_at' => now(),
                            ]);
                    }

                    DB::table('lancamento.operacoes')->insert([
                        'uuid' => (string) Str::uuid(),
                        'valor_utilizado' => $valorUtilizado,
                        'valor_taxa_beneficiario' => 0,
                        'data_utilizacao' => now()->toDateString(),
                        'faturado' => false,
                        'beneficiario_uuid' => $postoPessoaUuid,
                        'fatura_uuid' => null,
                        'lancamento_item_uuid' => $row->lancamento_item_uuid,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                if ($arquivos !== []) {
                    $firstRow = $selecionadas->first()['row'];
                    $storedFiles = $this->arquivoStorageService->storeMany($arquivos, [
                        'context' => 'lancamento',
                        'ref_type' => 'anexo-consumo-digital',
                        'ref_id' => $firstRow->lancamento_item_uuid,
                    ]);

                    foreach ($storedFiles as $storedFile) {
                        DB::table('lancamento.lancamento_anexos')->insert([
                            'uuid' => (string) Str::uuid(),
                            'parcelamento_serial' => $firstRow->numero_documento,
                            'data_anexo' => now()->toDateString(),
                            'usuario_anexo' => $usuarioUuid,
                            'anexo' => $this->formatAnexoPayload->execute($storedFile),
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }

                $this->tokenRepository->markConsumed($tokenRecord, $usuarioUuid);
            });
        } catch (Throwable $throwable) {
            foreach ($storedFiles as $stored) {
                try {
                    $this->arquivoStorageService->deleteByPath($stored['disk'], $stored['path']);
                } catch (Throwable) {
                }
            }

            throw $throwable;
        }

        return [
            'message' => 'Lancamento digital finalizado com sucesso.',
            'data' => [
                'uuid' => (string) $documento->lancamento_uuid,
            ],
        ];
    }

    /**
     * @param  Collection<string, object>  $parcelas
     * @return Collection<int, array{row:object,payload:array<string,mixed>}>
     */
    private function resolveParcelasSelecionadas(array $data, Collection $parcelas): Collection
    {
        $payloads = collect($data['parcelas_consumo'] ?? [])
            ->filter(fn ($item) => is_array($item) && filled($item['documento_uuid'] ?? null))
            ->keyBy(fn (array $item) => (string) $item['documento_uuid']);

        return collect($data['documentos_uuid'])
            ->map(function (string $uuid) use ($parcelas, $payloads) {
                $row = $parcelas->get($uuid);

                if ($row === null) {
                    throw new HttpException(422, 'Parcela informada nao pertence ao documento digital.');
                }

                return [
                    'row' => $row,
                    'payload' => (array) ($payloads->get($uuid) ?? []),
                ];
            });
    }

    private function resolveValorUtilizado(bool $isSaldo, object $row, array $payload, array $data): float
    {
        $disponivel = round((float) $row->valor_disponivel, 2);

        if ($disponivel <= 0) {
            throw new HttpException(422, 'A parcela informada nao possui valor disponivel para consumo.');
        }

        if ($isSaldo) {
            return $disponivel;
        }

        $valor = $payload['valor'] ?? ((count($data['documentos_uuid']) === 1) ? ($data['valor'] ?? null) : null);

        if (! is_numeric($valor) || (float) $valor <= 0) {
            throw new HttpException(422, 'Informe o valor de consumo para a parcela selecionada.');
        }

        $valor = round((float) $valor, 2);

        if ($valor > $disponivel) {
            throw new HttpException(422, 'O valor informado excede o valor disponivel da parcela.');
        }

        return $valor;
    }

    private function isSaldoDocument(string $nome, string $sigla): bool
    {
        return strtoupper(trim($nome)) === 'SALDO'
            || strtoupper(trim($sigla)) === 'SD';
    }

    private function resolvePesoChegada(array $payload, array $data): float
    {
        $peso = $payload['peso_chegada'] ?? $data['peso_chegada'] ?? null;

        if (! is_numeric($peso) || (float) $peso <= 0) {
            throw new HttpException(422, 'Informe o peso de chegada para a parcela saldo.');
        }

        return (float) $peso;
    }
}
