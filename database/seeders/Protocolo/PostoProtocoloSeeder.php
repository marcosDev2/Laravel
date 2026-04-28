<?php

namespace Database\Seeders\Protocolo;

use Database\Seeders\Crm\PostoConsultaLancamentoSeeder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PostoProtocoloSeeder extends Seeder
{
    public const POSTO_PESSOA_UUID = '8608f1c4-056d-40d6-9c66-dda7ed241407';

    private const USER_UUID = '7b0d5c5f-7d0f-4c93-95fe-2d3c9d7d1e01';

    private const POSTO_EMPRESA_UUID = 'b5e7b7c4-9a4a-4a7f-8c3a-1b7b3b7a2b9f';

    private const POSTO_CNPJ = '95711768518386';

    private const TRANSPORTADORA_PESSOA_UUID = '9d23f207-0b16-416b-a400-b470f4967add';

    private const TIPO_DOCUMENTO_UUID = '8f4cc9cb-c738-4c02-bc7f-2e5fa1ec969d';

    private const PRODUTO_FRETE_UUID = '44dbc15c-819a-4427-ac7c-c90fb652119e';

    private const LANCAMENTO_UUID_ABERTO = '24aca163-2f25-4eb1-a46d-77526c6081ce';

    private const LANCAMENTO_ITEM_UUID_ABERTO = 'b8d38cf0-b7f4-47e3-8de7-9c7d7f764d10';

    private const LANCAMENTO_UUID_ENVIADO = '8b0bf706-8189-4b7a-87af-8b0a4d6d9f10';

    private const LANCAMENTO_ITEM_UUID_ENVIADO = '1cf0ad1b-6a4b-4b25-9a10-2c2dd4e3a111';

    private const LANCAMENTO_UUID_CHEGOU = '5cb17b8e-2cd4-4d56-a8ad-cf0d14fdc222';

    private const LANCAMENTO_ITEM_UUID_CHEGOU = '6f38cb5e-59d0-4e75-bb2d-bd8d5a9c3333';

    private const LANCAMENTO_UUID_FINALIZADO = 'f1a6c28d-0c59-4f11-9cb7-26f134a0b601';

    private const LANCAMENTO_ITEM_UUID_FINALIZADO = 'bcdf9c21-89bd-4726-a2d6-d45d8142d601';

    public function run(): void
    {
        $this->call(PostoConsultaLancamentoSeeder::class);

        DB::transaction(function (): void {
            $this->seedExtraLaunch();
            $this->seedProtocols();
        });
    }

    private function seedExtraLaunch(): void
    {
        $now = now();

        DB::table('lancamento.lancamento')->upsert([
            [
                'uuid' => self::LANCAMENTO_UUID_FINALIZADO,
                'numero_doc' => '00012350',
                'produto_uuid' => self::PRODUTO_FRETE_UUID,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ], ['uuid'], ['numero_doc', 'produto_uuid', 'updated_at']);

        DB::table('lancamento.lancamento_item')->upsert([
            [
                'uuid' => self::LANCAMENTO_ITEM_UUID_FINALIZADO,
                'valor' => 341.55,
                'data' => $now->toDateString(),
                'lancamento_beneficiario_status' => 'A',
                'lancamento_status' => 'A',
                'saldo_residual' => 0,
                'conferido' => true,
                'valor_taxa_posto_transp' => 0,
                'valor_taxa_transportadora' => 0,
                'cnpj_cpf_beneficiario' => self::POSTO_CNPJ,
                'token' => 'seed-lancamento-posto-finalizado',
                'motivo_reprovacao_uuid' => null,
                'tipo_documento_uuid' => self::TIPO_DOCUMENTO_UUID,
                'complemento_uuid' => null,
                'empresa_uuid' => self::POSTO_EMPRESA_UUID,
                'transportadora_uuid' => self::TRANSPORTADORA_PESSOA_UUID,
                'faturado_transportadora' => false,
                'fatura_transportadora_uuid' => null,
                'lancamento_uuid' => self::LANCAMENTO_UUID_FINALIZADO,
                'data_aprovacao' => $now,
                'peso_chegada' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ], ['uuid'], [
            'valor',
            'data',
            'lancamento_beneficiario_status',
            'lancamento_status',
            'saldo_residual',
            'conferido',
            'valor_taxa_posto_transp',
            'valor_taxa_transportadora',
            'cnpj_cpf_beneficiario',
            'token',
            'motivo_reprovacao_uuid',
            'tipo_documento_uuid',
            'complemento_uuid',
            'empresa_uuid',
            'transportadora_uuid',
            'faturado_transportadora',
            'fatura_transportadora_uuid',
            'lancamento_uuid',
            'data_aprovacao',
            'peso_chegada',
            'updated_at',
        ]);
    }

    private function seedProtocols(): void
    {
        $now = now();
        $loteUuid = self::uuid('posto.protocolo.lote.demo');

        DB::table('protocolo.lote')->upsert([
            [
                'uuid' => $loteUuid,
                'codigo' => 'LOTE-POSTO-PROTOCOLO-01',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ], ['uuid'], ['codigo', 'updated_at']);

        $protocols = [
            $this->protocolPayload(
                seed: 'posto.protocolo.aberto',
                loteUuid: $loteUuid,
                sequence: 200001,
                status: 'ABERTO',
                itemUuid: self::LANCAMENTO_ITEM_UUID_ABERTO,
                lancamentoUuid: self::LANCAMENTO_UUID_ABERTO,
                numeroDoc: '00012347',
                valor: 878.96,
                observacoes: 'Protocolo salvo pelo posto para continuar depois.',
                createdAt: $now->copy()->subMinutes(30),
            ),
            $this->protocolPayload(
                seed: 'posto.protocolo.enviado',
                loteUuid: $loteUuid,
                sequence: 200002,
                status: 'PRE_TRIAGEM',
                itemUuid: self::LANCAMENTO_ITEM_UUID_ENVIADO,
                lancamentoUuid: self::LANCAMENTO_UUID_ENVIADO,
                numeroDoc: '00012348',
                valor: 512.34,
                observacoes: 'Protocolo enviado pelo posto.',
                createdAt: $now->copy()->subMinutes(20),
            ),
            $this->protocolPayload(
                seed: 'posto.protocolo.chegou',
                loteUuid: $loteUuid,
                sequence: 200003,
                status: 'CHEGOU',
                itemUuid: self::LANCAMENTO_ITEM_UUID_CHEGOU,
                lancamentoUuid: self::LANCAMENTO_UUID_CHEGOU,
                numeroDoc: '00012349',
                valor: 213.21,
                observacoes: 'Protocolo recebido na APROMS.',
                createdAt: $now->copy()->subMinutes(10),
                chegadaEm: $now->copy()->subMinutes(8),
            ),
            $this->protocolPayload(
                seed: 'posto.protocolo.finalizado',
                loteUuid: $loteUuid,
                sequence: 200004,
                status: 'FINALIZADO',
                itemUuid: self::LANCAMENTO_ITEM_UUID_FINALIZADO,
                lancamentoUuid: self::LANCAMENTO_UUID_FINALIZADO,
                numeroDoc: '00012350',
                valor: 341.55,
                observacoes: 'Protocolo finalizado pela APROMS.',
                createdAt: $now->copy()->subMinutes(5),
                chegadaEm: $now->copy()->subMinutes(4),
                finalizadoEm: $now->copy()->subMinutes(2),
            ),
        ];

        DB::table('protocolo.protocolo')->upsert(
            array_map(fn (array $protocol): array => $this->withoutLegacyProtocolColumns($protocol), $protocols),
            ['uuid'],
            [
                'lote_uuid',
                'numero_sequencial',
                'codigo',
                'barcode',
                'status',
                'identificado',
                'dados_envio',
                'transportadora_uuid',
                'quantidade_documentos',
                'funcionario_responsavel_uuid',
                'observacoes',
                'enviado_em',
                'triado_em',
                'expedido_em',
                'pessoa_remetente_uuid',
                'pessoa_destinatario_uuid',
                'data_criacao',
                'chegou_em',
                'finalizado_em',
                'updated_at',
            ]
        );

        DB::table('protocolo.protocolo_lancamento')->upsert(
            array_map(fn (array $protocol): array => [
                'uuid' => self::uuid('posto.protocolo_lancamento.' . $protocol['uuid']),
                'protocolo_uuid' => $protocol['uuid'],
                'lancamento_uuid' => data_get(json_decode($protocol['dados_envio'], true), 'posto.documentos.0.lancamento_uuid'),
                'produto_servicos_uuid' => self::PRODUTO_FRETE_UUID,
                'conferido' => $protocol['status'] === 'FINALIZADO',
                'data_conferido' => $protocol['finalizado_em'],
                'status_conferencia' => $protocol['status'] === 'FINALIZADO' ? 'APROVADO' : null,
                'justificativa_rejeicao' => null,
                'usuario_conferente_uuid' => $protocol['status'] === 'FINALIZADO' ? self::USER_UUID : null,
                'observacao' => $protocol['observacoes'],
                'adicionado_manualmente' => false,
                'pre_expedicao' => in_array($protocol['status'], ['ABERTO', 'PRE_TRIAGEM'], true),
                'existe' => true,
                'expedicao_aproms' => in_array($protocol['status'], ['CHEGOU', 'FINALIZADO'], true),
                'ativo' => ! in_array($protocol['status'], ['FINALIZADO', 'CANCELADO'], true),
                'desvinculado_em' => in_array($protocol['status'], ['FINALIZADO', 'CANCELADO'], true) ? ($protocol['finalizado_em'] ?? $protocol['updated_at']) : null,
                'desvinculado_motivo' => in_array($protocol['status'], ['FINALIZADO', 'CANCELADO'], true) ? strtolower($protocol['status']) : null,
                'created_at' => $protocol['created_at'],
                'updated_at' => $now,
            ], $protocols),
            ['uuid'],
            [
                'protocolo_uuid',
                'lancamento_uuid',
                'produto_servicos_uuid',
                'conferido',
                'data_conferido',
                'status_conferencia',
                'justificativa_rejeicao',
                'usuario_conferente_uuid',
                'observacao',
                'adicionado_manualmente',
                'pre_expedicao',
                'existe',
                'expedicao_aproms',
                'ativo',
                'desvinculado_em',
                'desvinculado_motivo',
                'updated_at',
            ]
        );
    }

    private function protocolPayload(
        string $seed,
        string $loteUuid,
        int $sequence,
        string $status,
        string $itemUuid,
        string $lancamentoUuid,
        string $numeroDoc,
        float $valor,
        string $observacoes,
        mixed $createdAt,
        mixed $chegadaEm = null,
        mixed $finalizadoEm = null,
    ): array {
        $uuid = self::uuid($seed);

        return [
            'uuid' => $uuid,
            'lote_uuid' => $loteUuid,
            'numero_sequencial' => $sequence,
            'codigo' => sprintf('PROTO-%06d', $sequence),
            'barcode' => $this->barcodeForSequence($sequence),
            'status' => $status,
            'identificado' => true,
            'dados_envio' => $this->jsonPayload([
                'posto' => [
                    'posto_pessoa_uuid' => self::POSTO_PESSOA_UUID,
                    'posto_nome' => 'Branco e Quintana Ltda.',
                    'remetente' => 'Branco e Quintana Ltda.',
                    'observacoes' => $observacoes,
                    'identificado' => true,
                    'uuids' => [$itemUuid],
                    'documentos' => [[
                        'uuid' => $itemUuid,
                        'lancamento_uuid' => $lancamentoUuid,
                        'numero_doc' => $numeroDoc,
                        'produto_nome' => 'DOCUMENTO DE FRETE',
                        'tipo_documento_descricao' => 'NOTA FISCAL',
                        'data' => $createdAt->toDateTimeString(),
                        'lancamento_status' => 'A',
                        'valor' => $valor,
                        'transportadora_uuid' => self::TRANSPORTADORA_PESSOA_UUID,
                    ]],
                ],
            ]),
            'transportadora_uuid' => self::TRANSPORTADORA_PESSOA_UUID,
            'quantidade_documentos' => 1,
            'funcionario_responsavel_uuid' => self::USER_UUID,
            'observacoes' => $observacoes,
            'enviado_em' => $status === 'PRE_TRIAGEM' ? $createdAt : null,
            'triado_em' => $status === 'TRIAGEM' ? $createdAt : null,
            'expedido_em' => in_array($status, ['CHEGOU', 'FINALIZADO'], true) ? $createdAt : null,
            'pessoa_remetente_uuid' => self::POSTO_PESSOA_UUID,
            'pessoa_destinatario_uuid' => self::TRANSPORTADORA_PESSOA_UUID,
            'data_criacao' => $createdAt,
            'chegou_em' => $chegadaEm,
            'finalizado_em' => $finalizadoEm,
            'created_at' => $createdAt,
            'updated_at' => now(),
        ];
    }

    private function withoutLegacyProtocolColumns(array $protocol): array
    {
        foreach ([
            'recepcao',
            'data_recepcao',
            'pre_triagem',
            'triagem',
            'data_triagem',
            'expedicao',
            'data_expedicao',
            'cancelado',
            'despacho',
            'data_despacho',
            'finalizado',
            'observacao',
            'chegada_em',
            'concluido_em',
        ] as $column) {
            unset($protocol[$column]);
        }

        return $protocol;
    }

    private function barcodeForSequence(int $numeroSequencial): string
    {
        $base = str_pad((string) $numeroSequencial, 12, '0', STR_PAD_LEFT);
        $digits = array_map('intval', str_split($base));

        $sum = 0;
        foreach ($digits as $index => $digit) {
            $sum += ($index % 2 === 0) ? $digit : $digit * 3;
        }

        $checkDigit = (10 - ($sum % 10)) % 10;

        return $base . (string) $checkDigit;
    }

    private function jsonPayload(array $payload): string
    {
        return json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private static function uuid(string $seed): string
    {
        $hash = md5($seed);

        return sprintf(
            '%s-%s-%s-%s-%s',
            substr($hash, 0, 8),
            substr($hash, 8, 4),
            substr($hash, 12, 4),
            substr($hash, 16, 4),
            substr($hash, 20, 12)
        );
    }
}
