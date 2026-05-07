<?php

namespace App\Actions\Lancamento\Core;

use App\Actions\Lancamento\Anexos\FormatLancamentoAnexoPayload;
use App\Actions\Lancamento\DTOs\LancamentoData;
use App\Enums\LancamentoBeneficiarioStatus;
use App\Enums\LancamentoStatus;
use App\Repositories\Faturamento\ConferenciaLogRepository;
use App\Repositories\Lancamento\LancamentoItemRepository;
use App\Repositories\Lancamento\LancamentoRepository;
use App\Services\Arquivos\ArquivoStorageService;
use App\Services\Lancamento\LancamentoItemLiberadoService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GerarLancamentoPadraoAction
{
    public function __construct(
        private readonly LancamentoRepository $lancamentoRepository,
        private readonly LancamentoItemRepository $lancamentoItemRepository,
        private readonly ConferenciaLogRepository $logRepository,
        private readonly ArquivoStorageService $arquivoStorageService,
        private readonly LancamentoItemLiberadoService $lancamentoItemLiberadoService,
        private readonly FormatLancamentoAnexoPayload $formatAnexoPayload,
    ) {}

    public function execute(LancamentoData $data): array
    {
        $temArquivos = $data->arquivos !== [];
        $status = $temArquivos ? LancamentoStatus::LANCADO->value : LancamentoStatus::DIGITALIZACAO->value;
        $token = Str::uuid()->toString();
        $now = now();

        return DB::transaction(function () use ($data, $temArquivos, $status, $token, $now) {
            $lancamentoUuid = $this->lancamentoRepository->createLancamento([
                'numero_doc' => $data->numeroDoc,
                'produto_uuid' => $data->produtoUuid,
            ]);

            $item = $this->lancamentoItemRepository->createItem([
                'valor' => $data->valor ?? 0,
                'data' => $now,
                'peso_chegada' => $data->pesoChegada,
                'lancamento_beneficiario_status' => LancamentoBeneficiarioStatus::DISPONIVEL->value,
                'lancamento_status' => $status,
                'conferido' => false,
                'cnpj_cpf_beneficiario' => $data->empresaCpfCnpj,
                'token' => $token,
                'tipo_documento_uuid' => $data->tipoDocumentoUuid,
                'liberado' => $this->lancamentoItemLiberadoService->isLiberado($data->tipoDocumentoUuid),
                'empresa_uuid' => $data->empresaUuid,
                'transportadora_uuid' => $data->transportadoraUuid,
                'lancamento_uuid' => $lancamentoUuid,
            ]);

            if ($temArquivos) {
                $arquivos = $this->arquivoStorageService->storeMany($data->arquivos, [
                    'context' => 'doc-frete',
                    'ref_type' => 'lancamento-item',
                    'ref_id' => $item->uuid,
                ]);

                foreach ($arquivos as $arquivo) {
                    DB::table('lancamento.lancamento_anexos')->insert([
                        'uuid' => Str::uuid()->toString(),
                        'parcelamento_serial' => $data->numeroDoc,
                        'data_anexo' => $now->toDateString(),
                        'usuario_anexo' => $data->usuarioUuid,
                        'anexo' => $this->formatAnexoPayload->execute($arquivo),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }

                DB::table('lancamento.operacoes')->insert([
                    'uuid' => Str::uuid()->toString(),
                    'valor_utilizado' => $data->valor ?? 0,
                    'valor_taxa_beneficiario' => 0,
                    'data_utilizacao' => $now->toDateString(),
                    'faturado' => false,
                    'beneficiario_uuid' => $data->transportadoraUuid,
                    'fatura_uuid' => null,
                    'lancamento_item_uuid' => $item->uuid,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $this->logRepository->create([
                'lancamento_item_uuid' => $item->uuid,
                'usuario_uuid' => $data->usuarioUuid,
                'acao' => 'CADASTRAR',
                'mudancas' => [
                    'numero_doc' => $data->numeroDoc,
                    'produto_uuid' => $data->produtoUuid,
                    'empresa_uuid' => $data->empresaUuid,
                    'transportadora_uuid' => $data->transportadoraUuid,
                    'tipo_documento_uuid' => $data->tipoDocumentoUuid,
                    'liberado' => $item->liberado,
                    'valor' => $data->valor ?? 0,
                    'peso_chegada' => $data->pesoChegada,
                    'lancamento_status' => $status,
                    'lancamento_beneficiario_status' => LancamentoBeneficiarioStatus::DISPONIVEL->value,
                ],
            ]);

            return [
                'sucesso' => 'Documento lancado com sucesso!',
                'lancamento_uuid' => $item->uuid,
            ];
        });
    }
}
