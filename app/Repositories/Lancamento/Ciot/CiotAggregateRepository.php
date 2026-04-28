<?php

namespace App\Repositories\Lancamento\Ciot;

use App\DTOs\Lancamento\Ciot\CiotAuthContext;
use App\DTOs\Lancamento\Ciot\CiotRequestData;
use App\Enums\LancamentoBeneficiarioStatus;
use App\Enums\LancamentoStatus;
use App\Repositories\Faturamento\ConferenciaLogRepository;
use App\Repositories\Lancamento\LancamentoItemRepository;
use App\Repositories\Lancamento\LancamentoRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;

class CiotAggregateRepository
{
    public function __construct(
        private readonly LancamentoRepository $lancamentoRepository,
        private readonly LancamentoItemRepository $lancamentoItemRepository,
        private readonly ConferenciaLogRepository $conferenciaLogRepository,
        private readonly CiotRepository $ciotRepository,
    ) {
    }

    /**
     * @param  array{numero:string,inteiro_base:string,protocolo_antt:?string,tipo_operacao:string,payload_resposta:array<string,mixed>}  $integrationResponse
     * @return array{lancamento_uuid:string,lancamento_item_uuids:array<int,string>}
     */
    public function persist(CiotRequestData $data, CiotAuthContext $context, array $integrationResponse): array
    {
        return DB::transaction(function () use ($data, $context, $integrationResponse) {
            $produtoUuid = $this->ciotRepository->findProdutoUuidByCodigo($data->tipoProduto);

            if ($produtoUuid === null) {
                throw new HttpException(422, 'Produto de CIOT nao encontrado.');
            }

            $lancamentoUuid = $this->lancamentoRepository->createLancamento([
                'numero_doc' => $data->documentoNumero,
                'produto_uuid' => $produtoUuid,
            ]);

            $resolvedParcelas = $this->ciotRepository->resolveParcelaTipos($data->parcelas);
            $itemUuids = [];

            foreach ($resolvedParcelas as $resolvedParcela) {
                $parcela = $resolvedParcela['parcela'];

                $item = $this->lancamentoItemRepository->createItem([
                    'valor' => $parcela->valor,
                    'data' => $parcela->dataLiberacao ?? $data->dataFim,
                    'peso_chegada' => null,
                    'lancamento_beneficiario_status' => LancamentoBeneficiarioStatus::DISPONIVEL->value,
                    'lancamento_status' => LancamentoStatus::LANCADO->value,
                    'saldo_residual' => 0,
                    'conferido' => false,
                    'valor_taxa_posto_transp' => 0,
                    'valor_taxa_transportadora' => 0,
                    'cnpj_cpf_beneficiario' => $data->cpfCnpjEmitente,
                    'token' => (string) Str::uuid(),
                    'tipo_documento_uuid' => $resolvedParcela['tipo_documento_uuid'],
                    'empresa_uuid' => $context->emitenteEmpresaUuid,
                    'transportadora_uuid' => $context->contratanteTransportadoraUuid,
                    'faturado_transportadora' => false,
                    'fatura_transportadora_uuid' => null,
                    'lancamento_uuid' => $lancamentoUuid,
                ]);

                $itemUuids[] = $item->uuid;

                if ($context->userUuid !== null) {
                    $this->conferenciaLogRepository->create([
                        'lancamento_item_uuid' => $item->uuid,
                        'usuario_uuid' => $context->userUuid,
                        'acao' => 'CADASTRAR',
                        'mudancas' => [
                            'origem' => 'CIOT',
                            'tipo_documento' => $parcela->tipo,
                            'valor' => $parcela->valor,
                            'lancamento_uuid' => $lancamentoUuid,
                        ],
                    ]);
                }
            }

            $this->persistInformacoesSaldo($lancamentoUuid, $data);
            $this->persistRota($lancamentoUuid, $data);
            $this->persistPessoaTable('lancamento.lancamento_detalhado_consignatario_expedidor', $lancamentoUuid, $data->remetente);
            $this->persistPessoaTable('lancamento.lancamento_detalhado_consignatario_recebedor', $lancamentoUuid, $data->tomador);
            $this->persistProdutos($lancamentoUuid, $data);
            $this->persistPeriodoViagem($lancamentoUuid, $data);
            $this->persistPessoaTable('lancamento.lancamento_detalhado_remetente', $lancamentoUuid, $data->remetente);
            $this->persistPessoaTable('lancamento.lancamento_detalhado_destinatario', $lancamentoUuid, $data->destinatario);
            $this->persistBeneficiario($lancamentoUuid, $data);
            $this->persistMotorista($lancamentoUuid, $data);
            $this->persistProprietario($lancamentoUuid, $data);
            $this->persistReferenciasDocumentais($lancamentoUuid, $data);
            $this->persistVeiculos($lancamentoUuid, $data);
            $this->persistCiot($lancamentoUuid, $data, $context, $integrationResponse);

            return [
                'lancamento_uuid' => $lancamentoUuid,
                'lancamento_item_uuids' => $itemUuids,
            ];
        });
    }

    private function persistInformacoesSaldo(string $lancamentoUuid, CiotRequestData $data): void
    {
        $valorAdiantamentos = array_key_exists('valor_adiantamentos', $data->pagamento)
            ? $data->pagamentoNumero('valor_adiantamentos')
            : $data->somaAdiantamentos();

        $this->upsertByLancamentoUuid(
            'lancamento.lancamento_detalhado_informacoes_saldo',
            $lancamentoUuid,
            [
                'recalcular_frete' => (bool) ($data->pagamento['recalcular_frete'] ?? false),
                'aplicar_quebra' => (bool) ($data->pagamento['aplicar_quebra'] ?? false),
                'tipo_quebra' => filled($data->pagamento['tipo_quebra'] ?? null) ? (string) $data->pagamento['tipo_quebra'] : null,
                'valor_estadia' => $data->pagamentoNumero('valor_estadia'),
                'tolerancia' => $data->pagamentoNumero('tolerancia'),
                'outros' => $data->pagamentoNumero('outros'),
                'valor_total_frete' => $data->pagamentoNumero('valor_frete'),
                'peso_inicio' => $data->mercadoriaNumero('peso_carga'),
                'peso_final' => null,
                'valor_pedagio' => $data->pagamentoNumero('valor_pedagio'),
                'valor_acrescimo' => $data->pagamentoNumero('valor_acrescimo'),
                'valor_adiantamentos' => $valorAdiantamentos,
                'valor_total' => $data->somaParcelas(),
                'valor_mercadoria' => $data->mercadoriaNumero('valor') ?? 0,
                'ppt_motorista' => $data->pagamentoNumero('ppt_motorista'),
                'ppt_empresa' => array_key_exists('frete_empresa', $data->pagamento) && $data->pagamento['frete_empresa'] !== null
                    ? (float) $data->pagamento['frete_empresa']
                    : null,
                'icms' => $data->pagamentoNumero('icms'),
                'gris' => $data->pagamentoNumero('gris'),
                'irrf' => $data->pagamentoNumero('irrf'),
                'sest' => $data->pagamentoNumero('sest'),
                'inss' => $data->pagamentoNumero('inss'),
                'calculado_integracao' => true,
            ]
        );
    }

    private function persistRota(string $lancamentoUuid, CiotRequestData $data): void
    {
        $origemUuid = $data->codigoMunicipioOrigem !== null
            ? $this->ciotRepository->findCidadeByIbgeCodigo($data->codigoMunicipioOrigem)?->uuid
            : null;
        $destinoUuid = $data->codigoMunicipioDestino !== null
            ? $this->ciotRepository->findCidadeByIbgeCodigo($data->codigoMunicipioDestino)?->uuid
            : null;

        $this->upsertByLancamentoUuid(
            'lancamento.lancamento_detalhado_rota',
            $lancamentoUuid,
            [
                'cidade_origem_uuid' => $origemUuid,
                'cidade_destino_uuid' => $destinoUuid,
                'distancia_km' => filled($data->payload['distancia_km'] ?? null) ? (float) $data->payload['distancia_km'] : null,
            ]
        );
    }

    private function persistPessoaTable(string $table, string $lancamentoUuid, ?array $payload): void
    {
        if ($payload === null) {
            return;
        }

        $this->upsertByLancamentoUuid(
            $table,
            $lancamentoUuid,
            [
                'cpf_cnpj' => filled($payload['cpf_cnpj'] ?? null) ? preg_replace('/\D/', '', (string) $payload['cpf_cnpj']) : null,
                'nome' => filled($payload['nome'] ?? null) ? (string) $payload['nome'] : null,
            ]
        );
    }

    private function persistProdutos(string $lancamentoUuid, CiotRequestData $data): void
    {
        DB::table('lancamento.lancamento_detalhado_produtos')
            ->where('lancamento_uuid', $lancamentoUuid)
            ->delete();

        $ncm = filled($data->mercadoria['ncm'] ?? null) ? strtoupper(trim((string) $data->mercadoria['ncm'])) : null;

        if ($ncm === null) {
            return;
        }

        DB::table('lancamento.lancamento_detalhado_produtos')->insert([
            'uuid' => (string) Str::uuid(),
            'lancamento_uuid' => $lancamentoUuid,
            'ncm' => $ncm,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function persistPeriodoViagem(string $lancamentoUuid, CiotRequestData $data): void
    {
        $this->upsertByLancamentoUuid(
            'lancamento.lancamento_detalhado_periodo_viagem',
            $lancamentoUuid,
            [
                'inicio' => $data->dataInicio,
                'fim_previsto' => $data->dataFim,
                'fim_efetivo' => null,
                'cancelamento' => null,
            ]
        );
    }

    private function persistBeneficiario(string $lancamentoUuid, CiotRequestData $data): void
    {
        $this->upsertByLancamentoUuid(
            'lancamento.lancamento_detalhado_beneficiario',
            $lancamentoUuid,
            [
                'tipo_beneficiario' => (string) $data->pagamento['beneficiado'],
            ]
        );
    }

    private function persistMotorista(string $lancamentoUuid, CiotRequestData $data): void
    {
        $cpf = preg_replace('/\D/', '', (string) ($data->motorista['cpf'] ?? ''));

        $this->upsertByLancamentoUuid(
            'lancamento.lancamento_detalhado_motorista',
            $lancamentoUuid,
            [
                'motorista_pessoa_uuid' => null,
                'cpf' => $cpf !== '' ? $cpf : null,
                'nome' => filled($data->motorista['nome'] ?? null) ? (string) $data->motorista['nome'] : null,
                'celular' => filled($data->motorista['celular'] ?? null) ? preg_replace('/\D/', '', (string) $data->motorista['celular']) : null,
            ]
        );
    }

    private function persistProprietario(string $lancamentoUuid, CiotRequestData $data): void
    {
        $contratado = $data->contratado;

        $this->upsertByLancamentoUuid(
            'lancamento.lancamento_detalhado_proprietario',
            $lancamentoUuid,
            [
                'proprietario_pessoa_uuid' => null,
                'cpf_cnpj' => filled($contratado['cpf_cnpj'] ?? null) ? preg_replace('/\D/', '', (string) $contratado['cpf_cnpj']) : null,
                'nome' => filled($contratado['nome'] ?? null) ? (string) $contratado['nome'] : null,
            ]
        );
    }

    private function persistReferenciasDocumentais(string $lancamentoUuid, CiotRequestData $data): void
    {
        DB::table('lancamento.lancamento_detalhado_referencia_documental')
            ->where('lancamento_uuid', $lancamentoUuid)
            ->delete();

        $rows = [
            [
                'uuid' => (string) Str::uuid(),
                'lancamento_uuid' => $lancamentoUuid,
                'tipo_referencia' => 'DOCUMENTO',
                'tipo' => $data->documentoTipo,
                'numero' => $data->documentoNumero,
                'serie' => $data->documentoSerie,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];

        if ($data->cte !== null && filled($data->cte['numero'] ?? null)) {
            $rows[] = [
                'uuid' => (string) Str::uuid(),
                'lancamento_uuid' => $lancamentoUuid,
                'tipo_referencia' => 'CTE',
                'tipo' => 'CTE',
                'numero' => (string) $data->cte['numero'],
                'serie' => filled($data->cte['serie'] ?? null) ? (string) $data->cte['serie'] : null,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        if ($data->nfe !== null && filled($data->nfe['numero'] ?? null)) {
            $rows[] = [
                'uuid' => (string) Str::uuid(),
                'lancamento_uuid' => $lancamentoUuid,
                'tipo_referencia' => 'NFE',
                'tipo' => 'NFE',
                'numero' => (string) $data->nfe['numero'],
                'serie' => filled($data->nfe['serie'] ?? null) ? (string) $data->nfe['serie'] : null,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        DB::table('lancamento.lancamento_detalhado_referencia_documental')->insert($rows);
    }

    private function persistVeiculos(string $lancamentoUuid, CiotRequestData $data): void
    {
        DB::table('lancamento.lancamento_detalhado_veiculo')
            ->where('lancamento_uuid', $lancamentoUuid)
            ->delete();

        $veiculos = [[
            'placa' => strtoupper((string) ($data->veiculo['placa'] ?? '')),
            'rntrc' => preg_replace('/\D/', '', (string) ($data->veiculo['rntrc'] ?? '')),
            'tipo' => 'CAVALO',
        ]];

        foreach ($data->carretas as $index => $carreta) {
            $veiculos[] = [
                'placa' => strtoupper((string) ($carreta['placa'] ?? '')),
                'rntrc' => preg_replace('/\D/', '', (string) ($carreta['rntrc'] ?? '')),
                'tipo' => 'CARRETA_'.($index + 1),
            ];
        }

        foreach ($veiculos as $veiculo) {
            $veiculoUuid = $this->findOrCreateVeiculo($veiculo['placa'], $veiculo['rntrc'], $veiculo['tipo']);

            DB::table('lancamento.lancamento_detalhado_veiculo')->insert([
                'uuid' => (string) Str::uuid(),
                'lancamento_uuid' => $lancamentoUuid,
                'veiculo_uuid' => $veiculoUuid,
                'veiculo_tipo' => $veiculo['tipo'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * @param  array{numero:string,inteiro_base:string,protocolo_antt:?string,tipo_operacao:string,payload_resposta:array<string,mixed>}  $integrationResponse
     */
    private function persistCiot(string $lancamentoUuid, CiotRequestData $data, CiotAuthContext $context, array $integrationResponse): void
    {
        $this->upsertByLancamentoUuid(
            'lancamento.lancamento_integracao',
            $lancamentoUuid,
            [
                'integracao_acesso_uuid' => $context->integracaoAcessoUuid,
                'integracao_token_uuid' => $context->integracaoTokenUuid,
                'contratante_transportadora_uuid' => $context->contratanteTransportadoraUuid,
                'contratante_rntrc' => $context->contratanteRntrc,
                'numero_integracao' => $integrationResponse['numero'],
                'numero_base_integracao' => $integrationResponse['inteiro_base'],
                'protocolo_integracao' => $integrationResponse['protocolo_antt'],
                'tipo_operacao_integracao' => $integrationResponse['tipo_operacao'],
                'payload_entrada_json' => json_encode($data->payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'payload_resposta_json' => json_encode($integrationResponse['payload_resposta'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ]
        );
    }

    private function findOrCreateVeiculo(string $placa, string $rntrc, string $tipo): string
    {
        $existingUuid = DB::table('lancamento.veiculo')
            ->where('placa', $placa)
            ->where('rntrc', $rntrc)
            ->where('tipo', $tipo)
            ->value('uuid');

        if ($existingUuid !== null) {
            return (string) $existingUuid;
        }

        $uuid = (string) Str::uuid();

        DB::table('lancamento.veiculo')->insert([
            'uuid' => $uuid,
            'placa' => $placa,
            'rntrc' => $rntrc,
            'tipo' => $tipo,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $uuid;
    }

    private function upsertByLancamentoUuid(string $table, string $lancamentoUuid, array $values): void
    {
        $query = DB::table($table)->where('lancamento_uuid', $lancamentoUuid);
        $timestamp = now();
        $payload = array_merge($values, ['updated_at' => $timestamp]);

        if ($query->exists()) {
            $query->update($payload);

            return;
        }

        DB::table($table)->insert(array_merge(
            ['lancamento_uuid' => $lancamentoUuid],
            $payload,
            ['created_at' => $timestamp]
        ));
    }
}
