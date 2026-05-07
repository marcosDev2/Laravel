<?php

namespace App\Actions\Lancamento\Core;

use App\Actions\Lancamento\Anexos\FormatLancamentoAnexoPayload;
use App\Actions\Lancamento\DTOs\ConsumoLancamentoData;
use App\Enums\LancamentoBeneficiarioStatus;
use App\Repositories\Lancamento\OperacaoPagamentoRepository;
use App\Services\Arquivos\ArquivoStorageService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class ConsumirLancamentoPadraoAction
{
    public function __construct(
        private readonly ArquivoStorageService $arquivoStorageService,
        private readonly OperacaoPagamentoRepository $operacaoPagamentoRepository,
    ) {}

    /**
     * @param  object{uuid:string, numero_doc:string, valor:mixed, transportadora_uuid:string, cpf_cnpj:string}  $item
     */
    public function execute(object $item, ConsumoLancamentoData $data): array
    {
        $storedFiles = [];
        $valorItem = round((float) ($item->valor ?? 0), 2);
        $valorUtilizado = round((float) ($data->valorUtilizado ?? $valorItem), 2);
        $saldoResidual = max(round($valorItem - $valorUtilizado, 2), 0);
        $pesoChegada = $data->pesoChegada
            ?? $item->peso_chegada_atual
            ?? $item->peso_chegada
            ?? null;
        $beneficiarioStatus = $saldoResidual > 0
            ? LancamentoBeneficiarioStatus::PARCIALMENTE_UTILIZADO->value
            : LancamentoBeneficiarioStatus::UTILIZADO->value;

        try {
            DB::transaction(function () use ($item, $data, $valorUtilizado, $saldoResidual, $pesoChegada, $beneficiarioStatus, &$storedFiles): void {
                DB::table('lancamento.lancamento_item')
                    ->where('uuid', $item->uuid)
                    ->update([
                        'peso_chegada' => $pesoChegada,
                        'saldo_residual' => $saldoResidual,
                        'lancamento_beneficiario_status' => $beneficiarioStatus,
                        'lancamento_status' => 'L',
                        'conferido' => false,
                        'updated_at' => now(),
                    ]);

                if ($data->arquivos !== []) {
                    $storedFiles = $this->arquivoStorageService->storeMany($data->arquivos, [
                        'context' => 'lancamento',
                        'ref_type' => 'anexo-consumo',
                        'ref_id' => $item->uuid,
                    ]);
                }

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
                        'valor_utilizado' => $valorUtilizado,
                        'valor_taxa_beneficiario' => $data->valorTaxaBeneficiario ?? 0,
                        'taxa_percentual_snapshot' => $data->taxaPercentualSnapshot,
                        'parametro_app_consumo_pessoa_uuid' => $data->parametroAppConsumoPessoaUuid,
                        'data_utilizacao' => now()->toDateString(),
                        'faturado' => false,
                        'beneficiario_uuid' => $data->beneficiarioUuid ?? $item->transportadora_uuid,
                        'fatura_uuid' => null,
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );

                $pagamentoPayload = $this->buildPagamentoPayload($data);

                if ($pagamentoPayload !== null) {
                    $this->operacaoPagamentoRepository->upsertByOperacaoUuid($operacaoUuid, $pagamentoPayload);
                }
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

    private function buildPagamentoPayload(ConsumoLancamentoData $data): ?array
    {
        if ($data->tipoPagamento === null) {
            return null;
        }

        return [
            'tipo_pagamento' => $data->tipoPagamento->value,
            'pessoa_pix_uuid' => $data->pixUuid,
            'dado_bancario_uuid' => $data->dadoBancarioUuid,
            'pix_tipo_chave' => $data->pixTipoChave,
            'pix_chave' => $data->pixChave,
            'banco_uuid' => $data->bancoUuid,
            'agencia' => $data->agencia,
            'conta' => $data->conta,
            'tipo_conta' => $data->tipoConta,
            'favorecido_nome' => $data->favorecidoNome,
            'favorecido_documento' => $data->favorecidoDocumento,
        ];
    }
}
