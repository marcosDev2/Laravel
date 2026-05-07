<?php

namespace Database\Seeders\Crm;

use App\Models\Autorizacao\Permissao;
use App\Models\Autorizacao\PermissaoGrupo;
use App\Models\User;
use Database\Seeders\Faturamento\ConferenciaSeedHelper;
use Database\Seeders\Faturamento\CiotSeeder;
use Database\Seeders\Faturamento\CiotSeedHelper;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class PostoConsultaLancamentoSeeder extends Seeder
{
    private const USER_UUID = '7b0d5c5f-7d0f-4c93-95fe-2d3c9d7d1e01';

    private const USER_CPF = '52998224725';

    private const USER_EMAIL = 'posto.seed@example.com';

    private const USER_PASSWORD = 'Senha@123';

    private const POSTO_PESSOA_UUID = '8608f1c4-056d-40d6-9c66-dda7ed241407';

    private const POSTO_EMPRESA_UUID = 'b5e7b7c4-9a4a-4a7f-8c3a-1b7b3b7a2b9f';

    private const TRANSPORTADORA_EMPRESA_UUID = '3a7d6c41-d571-49d3-8db5-8e1045f3d1e7';

    private const POSTO_CNPJ = '95711768518386';

    private const TRANSPORTADORA_PESSOA_UUID = '9d23f207-0b16-416b-a400-b470f4967add';

    private const TRANSPORTADORA_UUID = '4fda50f4-3efc-48f0-9a7d-2ac4a0f7a111';

    private const TRANSPORTADORA_CNPJ = '12345678000199';

    private const GRUPO_UUID = 'cfb53fb1-faaa-402e-a061-e29f1c7b7a09';

    private const TIPO_DOCUMENTO_UUID = '8f4cc9cb-c738-4c02-bc7f-2e5fa1ec969d';

    private const PRODUTO_FRETE_UUID = '44dbc15c-819a-4427-ac7c-c90fb652119e';

    private const LANCAMENTO_UUID = '24aca163-2f25-4eb1-a46d-77526c6081ce';

    private const LANCAMENTO_ITEM_UUID = 'b8d38cf0-b7f4-47e3-8de7-9c7d7f764d10';

    private const LANCAMENTO_UUID_LANCADO = '8b0bf706-8189-4b7a-87af-8b0a4d6d9f10';

    private const LANCAMENTO_ITEM_UUID_LANCADO = '1cf0ad1b-6a4b-4b25-9a10-2c2dd4e3a111';

    private const LANCAMENTO_UUID_CANCELADO = '5cb17b8e-2cd4-4d56-a8ad-cf0d14fdc222';

    private const LANCAMENTO_ITEM_UUID_CANCELADO = '6f38cb5e-59d0-4e75-bb2d-bd8d5a9c3333';

    private const CIOT_NUMERO_DOCUMENTO_CONSUMIDO = 'NF-998877';

    private const CIOT_NUMERO_DOCUMENTO_PARCIAL = 'NF-998878';

    private const CIOT_NUMERO_DOCUMENTO_ABERTO = 'NF-998879';

    private const CIOT_MOTORISTA_CPF_CONSUMIDO = '07446758120';

    private const CIOT_MOTORISTA_CPF_PARCIAL = '07446758121';

    private const CIOT_MOTORISTA_CPF_ABERTO = '07446758122';

    private const CIOT_PLACA_CONSUMIDO = 'BRA2E19';

    private const CIOT_PLACA_PARCIAL = 'BRA2E20';

    private const CIOT_PLACA_ABERTO = 'BRA2E21';

    private const GRUPO_PERMISSAO_NOME = 'POSTO SEED';

    private const PERMISSOES = [
        ['base' => 'POSTO/CONSULTA-LANCAMENTO', 'metodo' => 'GET'],
        ['base' => 'POSTO/CONSULTA-LANCAMENTO/RESUMO', 'metodo' => 'GET'],
        ['base' => 'POSTO/CONSULTA-LANCAMENTO/LOGS', 'metodo' => 'GET'],
        ['base' => 'POSTO/DOCUMENTOS-DIGITAIS/CONSULTA-PARCELAS-BENEFICIADO', 'metodo' => 'GET'],
        ['base' => 'POSTO/TRANSPORTADORAS', 'metodo' => 'GET'],
        ['base' => 'POSTO/PROTOCOLOS', 'metodo' => 'GET'],
        ['base' => 'POSTO/PROTOCOLOS/RESUMO', 'metodo' => 'GET'],
        ['base' => 'POSTO/PROTOCOLOS/CRIAR-ITENS', 'metodo' => 'GET'],
        ['base' => 'POSTO/PROTOCOLOS/FINALIZAR', 'metodo' => 'POST'],
        ['base' => 'POSTO/PROTOCOLOS/SEM-IDENTIFICACAO', 'metodo' => 'POST'],
        ['base' => 'POSTO/PROTOCOLOS/CANCELAR', 'metodo' => 'PATCH'],
        ['base' => 'LANCAMENTO/HEALTH', 'metodo' => 'GET'],
        ['base' => 'LANCAMENTO', 'metodo' => 'POST'],
        ['base' => 'LANCAMENTO/EDITAR', 'metodo' => 'PATCH'],
        ['base' => 'LANCAMENTO/ANEXOS', 'metodo' => 'POST'],
        ['base' => 'LANCAMENTO/CANCELAR', 'metodo' => 'PATCH'],
    ];

    public function run(): void
    {
        DB::transaction(function (): void {
            $this->seedUser();
            $this->seedPeopleAndBusiness();
            $this->seedAuthContext();
            $this->seedPermissionAccess();
            $this->seedReferenceData();
            $this->seedLaunch();
            $this->seedCiotLaunchForPosto();
        });
    }

    private function seedUser(): void
    {
        User::query()->updateOrCreate(
            ['cpf' => self::USER_CPF],
            [
                'uuid' => self::USER_UUID,
                'email' => self::USER_EMAIL,
                'nome' => 'Usuario Seed Posto',
                'senha' => Hash::make(self::USER_PASSWORD),
                'status' => true,
                'pessoa_uuid' => null,
            ]
        );
    }

    private function seedPeopleAndBusiness(): void
    {
        $now = now();

        DB::table('crm.pessoa')->upsert([
            [
                'uuid' => self::POSTO_PESSOA_UUID,
                'internacional' => false,
                'ruc' => null,
                'cpf_cnpj' => self::POSTO_CNPJ,
                'pf_pj' => 'PJ',
                'nome' => 'Branco e Quintana Ltda.',
                'cliente' => false,
                'fornecedor' => false,
                'frota' => false,
                'motorista' => false,
                'transportadora' => false,
                'posto' => true,
                'prospect' => false,
                'socio' => false,
                'grupo_empresarial_uuid' => null,
                'classificacao_uuid' => null,
                'regiao_uuid' => null,
                'ativo' => true,
                'created_at' => $now,
                'updated_at' => $now,
                'deleted_at' => null,
            ],
            [
                'uuid' => self::TRANSPORTADORA_PESSOA_UUID,
                'internacional' => false,
                'ruc' => null,
                'cpf_cnpj' => self::TRANSPORTADORA_CNPJ,
                'pf_pj' => 'PJ',
                'nome' => 'Transportadora Seed',
                'cliente' => false,
                'fornecedor' => false,
                'frota' => false,
                'motorista' => false,
                'transportadora' => true,
                'posto' => false,
                'prospect' => false,
                'socio' => false,
                'grupo_empresarial_uuid' => null,
                'classificacao_uuid' => null,
                'regiao_uuid' => null,
                'ativo' => true,
                'created_at' => $now,
                'updated_at' => $now,
                'deleted_at' => null,
            ],
        ], ['uuid'], ['nome', 'cpf_cnpj', 'pf_pj', 'posto', 'transportadora', 'ativo', 'updated_at']);

        DB::table('crm.empresa')->upsert([
            [
                'uuid' => self::POSTO_EMPRESA_UUID,
                'pessoa_uuid' => self::POSTO_PESSOA_UUID,
                'ativo' => true,
                'created_at' => $now,
                'updated_at' => $now,
                'deleted_at' => null,
            ],
            [
                'uuid' => self::TRANSPORTADORA_EMPRESA_UUID,
                'pessoa_uuid' => self::TRANSPORTADORA_PESSOA_UUID,
                'ativo' => true,
                'created_at' => $now,
                'updated_at' => $now,
                'deleted_at' => null,
            ],
        ], ['uuid'], ['pessoa_uuid', 'ativo', 'updated_at', 'deleted_at']);

        DB::table('crm.posto')->upsert([
            [
                'pessoa_uuid' => self::POSTO_PESSOA_UUID,
                'uuid' => self::uuid('posto-seed'),
                'rede_uuid' => null,
                'bandeira_uuid' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ], ['pessoa_uuid'], ['uuid', 'rede_uuid', 'bandeira_uuid', 'updated_at']);

        DB::table('crm.transportadora')->upsert([
            [
                'pessoa_uuid' => self::TRANSPORTADORA_PESSOA_UUID,
                'uuid' => self::TRANSPORTADORA_UUID,
                'tms_uuid' => null,
                'rntrc' => '12345678',
                'separar_fatura' => false,
                'enviar_protocolo' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ], ['pessoa_uuid'], ['uuid', 'rntrc', 'updated_at']);
    }

    private function seedAuthContext(): void
    {
        $now = now();
        $tipoPostoUuid = $this->ensureTipoPessoaPosto();

        DB::table('autorizacao.grupo_empresarial_grupo')->upsert([
            [
                'uuid' => self::GRUPO_UUID,
                'nome' => 'Grupo Seed Posto',
                'tipo_pessoa_permitido_uuid' => $tipoPostoUuid,
                'created_at' => $now,
                'updated_at' => $now,
                'deleted_at' => null,
            ],
        ], ['uuid'], ['nome', 'tipo_pessoa_permitido_uuid', 'updated_at', 'deleted_at']);

        DB::table('autorizacao.grupo_empresarial')->upsert([
            [
                'uuid' => self::uuid('grupo-posto-seed'),
                'grupo_empresarial_uuid' => self::GRUPO_UUID,
                'pessoa_uuid' => self::POSTO_PESSOA_UUID,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ], ['grupo_empresarial_uuid', 'pessoa_uuid'], ['updated_at']);

        DB::table('autorizacao.usuario_empresarial_grupo')->upsert([
            [
                'uuid' => self::uuid('usuario-grupo-seed'),
                'usuario_uuid' => self::USER_UUID,
                'grupo_empresarial_uuid' => self::GRUPO_UUID,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ], ['usuario_uuid', 'grupo_empresarial_uuid'], ['updated_at']);
    }

    private function seedPermissionAccess(): void
    {
        $tipoPostoUuid = $this->ensureTipoPessoaPosto();
        $grupo = $this->ensurePermissionGroup($tipoPostoUuid);

        $permissionUuids = [];

        foreach (self::PERMISSOES as $payload) {
            $permissionUuids[] = $this->ensurePermission($payload['base'], $payload['metodo'])->uuid;
        }

        $grupo->permissoes()->sync($permissionUuids);

        $user = User::query()->where('uuid', self::USER_UUID)->first();
        if ($user) {
            $user->gruposPermissao()->syncWithoutDetaching([$grupo->uuid]);
        }
    }

    private function ensurePermissionGroup(string $tipoPostoUuid): PermissaoGrupo
    {
        $grupo = PermissaoGrupo::withTrashed()
            ->whereRaw('upper(grupo_nome) = ?', [mb_strtoupper(self::GRUPO_PERMISSAO_NOME)])
            ->first();

        $attributes = [
            'grupo_nome' => self::GRUPO_PERMISSAO_NOME,
            'nivel_acesso' => 1,
            'tipo_pessoa_permitido_uuid' => $tipoPostoUuid,
        ];

        if ($grupo) {
            if ($grupo->trashed()) {
                $grupo->restore();
            }

            $grupo->update($attributes);

            return $grupo;
        }

        return PermissaoGrupo::create(array_merge($attributes, [
            'uuid' => self::uuid('grupo-permissao-posto-seed'),
        ]));
    }

    private function ensurePermission(string $base, string $metodo): Permissao
    {
        $permission = Permissao::query()
            ->where('base', $base)
            ->where('metodo', $metodo)
            ->first();

        if ($permission) {
            return $permission;
        }

        return Permissao::create([
            'uuid' => self::uuid('permissao:' . $base . ':' . $metodo),
            'base' => $base,
            'metodo' => $metodo,
            'campo' => null,
        ]);
    }

    private function seedReferenceData(): void
    {
        $now = now();

        DB::table('faturamento.tipo_documento')->upsert([
            [
                'uuid' => self::TIPO_DOCUMENTO_UUID,
                'nome' => 'NOTA FISCAL',
                'sigla' => 'NF',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ], ['uuid'], ['nome', 'sigla', 'updated_at']);

        DB::table('comercial.produto_servicos')->upsert([
            [
                'uuid' => self::PRODUTO_FRETE_UUID,
                'nome' => 'DOCUMENTO DE FRETE',
                'codigo' => 'FRETE',
                'ativo' => true,
                'created_at' => $now,
                'updated_at' => $now,
                'deleted_at' => null,
            ],
        ], ['uuid'], ['nome', 'codigo', 'ativo', 'updated_at', 'deleted_at']);
    }

    private function seedLaunch(): void
    {
        $now = now();

        DB::table('lancamento.lancamento')->upsert([
            [
                'uuid' => self::LANCAMENTO_UUID,
                'numero_doc' => '00012347',
                'produto_uuid' => self::PRODUTO_FRETE_UUID,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => self::LANCAMENTO_UUID_LANCADO,
                'numero_doc' => '00012348',
                'produto_uuid' => self::PRODUTO_FRETE_UUID,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => self::LANCAMENTO_UUID_CANCELADO,
                'numero_doc' => '00012349',
                'produto_uuid' => self::PRODUTO_FRETE_UUID,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ], ['uuid'], ['numero_doc', 'produto_uuid', 'updated_at']);

        DB::table('lancamento.lancamento_item')->upsert([
            [
                'uuid' => self::LANCAMENTO_ITEM_UUID,
                'valor' => 1000,
                'data' => $now->toDateString(),
                'lancamento_beneficiario_status' => 'A',
                'lancamento_status' => 'A',
                'saldo_residual' => 0,
                'conferido' => false,
                'valor_taxa_posto_transp' => 0,
                'valor_taxa_transportadora' => 0,
                'cnpj_cpf_beneficiario' => self::POSTO_CNPJ,
                'token' => 'seed-lancamento-posto',
                'motivo_reprovacao_uuid' => null,
                'tipo_documento_uuid' => self::TIPO_DOCUMENTO_UUID,
                'complemento_uuid' => null,
                'empresa_uuid' => self::POSTO_EMPRESA_UUID,
                'transportadora_uuid' => self::TRANSPORTADORA_PESSOA_UUID,
                'faturado_transportadora' => false,
                'fatura_transportadora_uuid' => null,
                'lancamento_uuid' => self::LANCAMENTO_UUID,
                'data_aprovacao' => $now,
                'peso_chegada' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => self::LANCAMENTO_ITEM_UUID_LANCADO,
                'valor' => 1500,
                'data' => $now->toDateString(),
                'lancamento_beneficiario_status' => 'L',
                'lancamento_status' => 'L',
                'saldo_residual' => 0,
                'conferido' => false,
                'valor_taxa_posto_transp' => 0,
                'valor_taxa_transportadora' => 0,
                'cnpj_cpf_beneficiario' => self::POSTO_CNPJ,
                'token' => 'seed-lancamento-posto-l',
                'motivo_reprovacao_uuid' => null,
                'tipo_documento_uuid' => self::TIPO_DOCUMENTO_UUID,
                'complemento_uuid' => null,
                'empresa_uuid' => self::POSTO_EMPRESA_UUID,
                'transportadora_uuid' => self::TRANSPORTADORA_PESSOA_UUID,
                'faturado_transportadora' => false,
                'fatura_transportadora_uuid' => null,
                'lancamento_uuid' => self::LANCAMENTO_UUID_LANCADO,
                'data_aprovacao' => null,
                'peso_chegada' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => self::LANCAMENTO_ITEM_UUID_CANCELADO,
                'valor' => 2000,
                'data' => $now->toDateString(),
                'lancamento_beneficiario_status' => 'C',
                'lancamento_status' => 'C',
                'saldo_residual' => 0,
                'conferido' => false,
                'valor_taxa_posto_transp' => 0,
                'valor_taxa_transportadora' => 0,
                'cnpj_cpf_beneficiario' => self::POSTO_CNPJ,
                'token' => 'seed-lancamento-posto-c',
                'motivo_reprovacao_uuid' => null,
                'tipo_documento_uuid' => self::TIPO_DOCUMENTO_UUID,
                'complemento_uuid' => null,
                'empresa_uuid' => self::POSTO_EMPRESA_UUID,
                'transportadora_uuid' => self::TRANSPORTADORA_PESSOA_UUID,
                'faturado_transportadora' => false,
                'fatura_transportadora_uuid' => null,
                'lancamento_uuid' => self::LANCAMENTO_UUID_CANCELADO,
                'data_aprovacao' => null,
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

    private function seedCiotLaunchForPosto(): void
    {
        $this->call(CiotSeeder::class);

        DB::table('lancamento.lancamento')
            ->where('uuid', CiotSeedHelper::LANCAMENTO_UUID)
            ->update([
                'numero_doc' => self::CIOT_NUMERO_DOCUMENTO_CONSUMIDO,
                'updated_at' => now(),
            ]);

        DB::table('lancamento.lancamento_item')
            ->where('lancamento_uuid', CiotSeedHelper::LANCAMENTO_UUID)
            ->update([
                'empresa_uuid' => self::TRANSPORTADORA_EMPRESA_UUID,
                'transportadora_uuid' => self::TRANSPORTADORA_PESSOA_UUID,
                'updated_at' => now(),
            ]);

        DB::table('lancamento.lancamento_detalhado_motorista')
            ->where('lancamento_uuid', CiotSeedHelper::LANCAMENTO_UUID)
            ->update([
                'cpf' => self::CIOT_MOTORISTA_CPF_CONSUMIDO,
                'updated_at' => now(),
            ]);

        DB::table('lancamento.veiculo')
            ->whereIn('uuid', DB::table('lancamento.lancamento_detalhado_veiculo')
                ->where('lancamento_uuid', CiotSeedHelper::LANCAMENTO_UUID)
                ->where('veiculo_tipo', 'CAVALO')
                ->select('veiculo_uuid'))
            ->update([
                'placa' => self::CIOT_PLACA_CONSUMIDO,
                'updated_at' => now(),
            ]);

        foreach ([
            CiotSeedHelper::ITEM_SD_UUID => 5600,
            CiotSeedHelper::ITEM_AD_UUID => 2000,
            CiotSeedHelper::ITEM_AD1_UUID => 563.7,
        ] as $itemUuid => $valorUtilizado) {
            DB::table('lancamento.operacoes')->updateOrInsert(
                ['lancamento_item_uuid' => $itemUuid],
                [
                    'uuid' => CiotSeedHelper::uuid('posto-consumo-'.$itemUuid),
                    'valor_utilizado' => $valorUtilizado,
                    'valor_taxa_beneficiario' => 0,
                    'data_utilizacao' => now()->toDateString(),
                    'faturado' => false,
                    'beneficiario_uuid' => self::POSTO_PESSOA_UUID,
                    'fatura_uuid' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }

        $this->seedCustomCiotLaunchForPosto(
            seedPrefix: 'posto.ciot.parcial',
            numeroUnico: 998878,
            numeroDocumento: self::CIOT_NUMERO_DOCUMENTO_PARCIAL,
            motoristaCpf: self::CIOT_MOTORISTA_CPF_PARCIAL,
            placa: self::CIOT_PLACA_PARCIAL,
            consumos: ['AD' => 1000],
        );

        $this->seedCustomCiotLaunchForPosto(
            seedPrefix: 'posto.ciot.aberto',
            numeroUnico: 998879,
            numeroDocumento: self::CIOT_NUMERO_DOCUMENTO_ABERTO,
            motoristaCpf: self::CIOT_MOTORISTA_CPF_ABERTO,
            placa: self::CIOT_PLACA_ABERTO,
            consumos: [],
        );
    }

    private function seedCustomCiotLaunchForPosto(
        string $seedPrefix,
        int $numeroUnico,
        string $numeroDocumento,
        string $motoristaCpf,
        string $placa,
        array $consumos,
    ): void {
        $now = now();
        $lancamentoUuid = self::uuid($seedPrefix . '.lancamento');
        $itemUuids = [
            'SD' => self::uuid($seedPrefix . '.item.sd'),
            'AD' => self::uuid($seedPrefix . '.item.ad'),
            'AD1' => self::uuid($seedPrefix . '.item.ad1'),
        ];
        $veiculoUuid = self::uuid($seedPrefix . '.veiculo.cavalo');
        $detalheVeiculoUuid = self::uuid($seedPrefix . '.detalhe-veiculo.cavalo');
        $integracaoUuid = self::uuid($seedPrefix . '.integracao');
        $payloadEntrada = CiotSeedHelper::payloadEntrada();
        $payloadResposta = CiotSeedHelper::payloadResposta();

        $payloadEntrada['obs'] = 'Documento seed posto ' . $numeroDocumento;
        $payloadEntrada['documento']['numero'] = $numeroDocumento;
        $payloadEntrada['cte']['numero'] = $numeroDocumento;
        $payloadEntrada['nfe']['numero'] = $numeroDocumento;
        $payloadEntrada['motorista']['cpf'] = $motoristaCpf;
        $payloadEntrada['motorista']['nome'] = 'Motorista Seed ' . $numeroDocumento;
        $payloadEntrada['veiculo']['placa'] = $placa;
        $payloadResposta['NumeroCIOT'] = '441' . str_pad((string) $numeroUnico, 9, '0', STR_PAD_LEFT);
        $payloadResposta['Protocolo'] = 'PROTOCOLO-CIOT-SEED-' . $numeroUnico;

        DB::table('lancamento.lancamento')->upsert([
            [
                'uuid' => $lancamentoUuid,
                'numero_unico' => $numeroUnico,
                'numero_doc' => $numeroDocumento,
                'produto_uuid' => ConferenciaSeedHelper::PRODUTO_CIOT,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ], ['uuid'], ['numero_unico', 'numero_doc', 'produto_uuid', 'updated_at']);

        DB::table('lancamento.lancamento_item')->upsert([
            $this->ciotItemPayload($itemUuids['SD'], $lancamentoUuid, ConferenciaSeedHelper::TIPO_SD, 5600, $now, 'seed-' . $seedPrefix . '-sd'),
            $this->ciotItemPayload($itemUuids['AD'], $lancamentoUuid, ConferenciaSeedHelper::TIPO_AD, 2000, $now, 'seed-' . $seedPrefix . '-ad'),
            $this->ciotItemPayload($itemUuids['AD1'], $lancamentoUuid, ConferenciaSeedHelper::TIPO_AD1, 563.7, $now, 'seed-' . $seedPrefix . '-ad1'),
        ], ['uuid'], [
            'valor', 'data', 'lancamento_beneficiario_status', 'lancamento_status', 'saldo_residual', 'conferido',
            'valor_taxa_posto_transp', 'valor_taxa_transportadora', 'cnpj_cpf_beneficiario', 'token',
            'motivo_reprovacao_uuid', 'tipo_documento_uuid', 'complemento_uuid', 'empresa_uuid',
            'transportadora_uuid', 'faturado_transportadora', 'fatura_transportadora_uuid', 'lancamento_uuid',
            'data_aprovacao', 'peso_chegada', 'updated_at',
        ]);

        DB::table('lancamento.lancamento_detalhado_beneficiario')->upsert([
            [
                'lancamento_uuid' => $lancamentoUuid,
                'tipo_beneficiario' => 'M',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ], ['lancamento_uuid'], ['tipo_beneficiario', 'updated_at']);

        DB::table('lancamento.lancamento_detalhado_motorista')->upsert([
            [
                'lancamento_uuid' => $lancamentoUuid,
                'motorista_pessoa_uuid' => null,
                'cpf' => $motoristaCpf,
                'nome' => 'Motorista Seed ' . $numeroDocumento,
                'celular' => CiotSeedHelper::MOTORISTA_CELULAR,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ], ['lancamento_uuid'], ['cpf', 'nome', 'celular', 'updated_at']);

        DB::table('lancamento.lancamento_detalhado_proprietario')->upsert([
            [
                'lancamento_uuid' => $lancamentoUuid,
                'proprietario_pessoa_uuid' => null,
                'cpf_cnpj' => self::TRANSPORTADORA_CNPJ,
                'nome' => 'Transportadora Seed',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ], ['lancamento_uuid'], ['cpf_cnpj', 'nome', 'updated_at']);

        DB::table('lancamento.veiculo')->upsert([
            [
                'uuid' => $veiculoUuid,
                'rntrc' => '12345678',
                'placa' => $placa,
                'tipo' => 'CAVALO',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ], ['uuid'], ['rntrc', 'placa', 'tipo', 'updated_at']);

        DB::table('lancamento.lancamento_detalhado_veiculo')->upsert([
            [
                'uuid' => $detalheVeiculoUuid,
                'lancamento_uuid' => $lancamentoUuid,
                'veiculo_uuid' => $veiculoUuid,
                'veiculo_tipo' => 'CAVALO',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ], ['lancamento_uuid', 'veiculo_tipo'], ['uuid', 'veiculo_uuid', 'updated_at']);

        DB::table('lancamento.lancamento_integracao')->upsert([
            [
                'uuid' => $integracaoUuid,
                'lancamento_uuid' => $lancamentoUuid,
                'integracao_token_uuid' => null,
                'protocolo_integracao' => $payloadResposta['Protocolo'],
                'tipo_operacao_integracao' => CiotSeedHelper::TIPO_OPERACAO,
                'payload_entrada_json' => json_encode($payloadEntrada, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'payload_resposta_json' => json_encode($payloadResposta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'status_operacional' => 'EMITIDO',
                'motivo_cancelamento' => null,
                'protocolo_antt_cancelamento' => null,
                'resposta_antt_cancelamento' => null,
                'cancelado_em' => null,
                'protocolo_antt_encerramento' => null,
                'dados_encerramento' => null,
                'resposta_antt_encerramento' => null,
                'encerrado_em' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ], ['lancamento_uuid'], ['uuid', 'protocolo_integracao', 'tipo_operacao_integracao', 'payload_entrada_json', 'payload_resposta_json', 'status_operacional', 'updated_at']);

        DB::table('lancamento.operacoes')
            ->whereIn('lancamento_item_uuid', array_values($itemUuids))
            ->delete();

        foreach ($consumos as $tipo => $valorUtilizado) {
            $itemUuid = $itemUuids[$tipo] ?? null;

            if ($itemUuid === null) {
                continue;
            }

            DB::table('lancamento.operacoes')->updateOrInsert(
                ['lancamento_item_uuid' => $itemUuid],
                [
                    'uuid' => self::uuid($seedPrefix . '.operacao.' . strtolower($tipo)),
                    'valor_utilizado' => $valorUtilizado,
                    'valor_taxa_beneficiario' => 0,
                    'data_utilizacao' => $now->toDateString(),
                    'faturado' => false,
                    'beneficiario_uuid' => self::POSTO_PESSOA_UUID,
                    'fatura_uuid' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }
    }

    private function ciotItemPayload(string $uuid, string $lancamentoUuid, string $tipoDocumentoUuid, float $valor, mixed $timestamp, string $token): array
    {
        return [
            'uuid' => $uuid,
            'valor' => $valor,
            'data' => $timestamp->toDateString(),
            'lancamento_beneficiario_status' => 'D',
            'lancamento_status' => 'L',
            'data_aprovacao' => null,
            'saldo_residual' => 0,
            'conferido' => false,
            'valor_taxa_posto_transp' => 0,
            'valor_taxa_transportadora' => 0,
            'cnpj_cpf_beneficiario' => self::POSTO_CNPJ,
            'token' => $token,
            'motivo_reprovacao_uuid' => null,
            'tipo_documento_uuid' => $tipoDocumentoUuid,
            'complemento_uuid' => null,
            'empresa_uuid' => self::TRANSPORTADORA_EMPRESA_UUID,
            'transportadora_uuid' => self::TRANSPORTADORA_PESSOA_UUID,
            'faturado_transportadora' => false,
            'fatura_transportadora_uuid' => null,
            'lancamento_uuid' => $lancamentoUuid,
            'peso_chegada' => null,
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ];
    }

    private function ensureTipoPessoaPosto(): string
    {
        $row = DB::table('autorizacao.grupo_empresarial_tipo_pessoa_permitido')
            ->where('tipo', 'posto')
            ->first();

        if ($row) {
            return (string) $row->uuid;
        }

        $now = now();
        $uuid = self::uuid('tipo-pessoa-posto');

        DB::table('autorizacao.grupo_empresarial_tipo_pessoa_permitido')->insert([
            'uuid' => $uuid,
            'tipo' => 'posto',
            'descricao' => 'Permite vincular pessoas do tipo posto',
            'coluna_validacao' => 'posto',
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $uuid;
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
