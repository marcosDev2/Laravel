<?php

namespace App\Actions\Lancamento\Core;

use App\Actions\Lancamento\Anexos\FormatLancamentoAnexoPayload;
use App\Actions\Lancamento\DTOs\ConsumoLancamentoData;
use App\Services\Arquivos\ArquivoStorageService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class ConsumirLancamentoPadraoAction
{
    public function __construct(
        private readonly ArquivoStorageService $arquivoStorageService,
        private readonly FormatLancamentoAnexoPayload $formatAnexoPayload,
    ) {}

    /**
     * @param  object{uuid:string, numero_doc:string, valor:mixed, transportadora_uuid:string, cpf_cnpj:string}  $item
     */
    public function execute(object $item, ConsumoLancamentoData $data): array
    {
        $storedFiles = [];

        try {
            DB::transaction(function () use ($item, $data, &$storedFiles): void {
                DB::table('lancamento.lancamento_item')
                    ->where('uuid', $item->uuid)
                    ->update([
                        'peso_chegada' => $data->pesoChegada,
                        'lancamento_status' => 'L',
                        'conferido' => false,
                        'updated_at' => now(),
                    ]);

                $storedFiles = $this->arquivoStorageService->storeMany($data->arquivos, [
                    'context' => 'lancamento',
                    'ref_type' => 'anexo-consumo',
                    'ref_id' => $item->uuid,
                ]);

                foreach ($storedFiles as $storedFile) {
                    DB::table('lancamento.lancamento_anexos')->insert([
                        'uuid' => (string) Str::uuid(),
                        'parcelamento_serial' => $item->numero_doc,
                        'data_anexo' => now()->toDateString(),
                        'usuario_anexo' => $data->usuarioUuid,
                        'anexo' => $this->formatAnexoPayload->execute($storedFile),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                $existingOperacaoUuid = DB::table('lancamento.operacoes')
                    ->where('lancamento_item_uuid', $item->uuid)
                    ->value('uuid');

                $operacaoUuid = is_string($existingOperacaoUuid) && $existingOperacaoUuid !== ''
                    ? $existingOperacaoUuid
                    : (string) Str::uuid();

                DB::table('lancamento.operacoes')->updateOrInsert(
                    ['lancamento_item_uuid' => $item->uuid],
                    [
                        'uuid' => $operacaoUuid,
                        'valor_utilizado' => $item->valor,
                        'valor_taxa_beneficiario' => 0,
                        'data_utilizacao' => now()->toDateString(),
                        'faturado' => false,
                        'beneficiario_uuid' => $item->transportadora_uuid,
                        'fatura_uuid' => null,
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );
            });
        } catch (Throwable $exception) {
            $this->cleanupStoredFiles($storedFiles);

            throw $exception;
        }

        return [
            'sucesso' => 'Cadastro realizado com sucesso!',
        ];
    }

    /**
     * @param  array<int, array{disk: string, path: string}>  $storedFiles
     */
    private function cleanupStoredFiles(array $storedFiles): void
    {
        foreach ($storedFiles as $stored) {
            try {
                $this->arquivoStorageService->deleteByPath($stored['disk'], $stored['path']);
            } catch (Throwable) {
                // ignore cleanup issues
            }
        }
    }
}
