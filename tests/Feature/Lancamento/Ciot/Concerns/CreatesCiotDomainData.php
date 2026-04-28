<?php

namespace Tests\Feature\Lancamento\Ciot\Concerns;

use App\Models\Lancamento\IntegracaoAcesso;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

trait CreatesCiotDomainData
{
    protected function createUser(string $email = 'ciot@example.com'): User
    {
        return User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => preg_replace('/\D/', '', fake()->unique()->numerify('111444777##')),
            'senha' => Hash::make('Senha@123'),
            'email' => $email,
            'nome' => 'Usuario CIOT',
            'status' => true,
        ]);
    }

    /**
     * @return array{empresa_uuid:string,pessoa_uuid:string,cpf_cnpj:string,nome:string}
     */
    protected function createEmpresa(string $nome, string $cpfCnpj): array
    {
        $pessoaUuid = (string) Str::uuid();
        $empresaUuid = (string) Str::uuid();
        $now = now();

        DB::table('crm.pessoa')->insert([
            'uuid' => $pessoaUuid,
            'cpf_cnpj' => preg_replace('/\D/', '', $cpfCnpj),
            'pf_pj' => 'PJ',
            'nome' => $nome,
            'cliente' => false,
            'fornecedor' => false,
            'frota' => false,
            'motorista' => false,
            'transportadora' => false,
            'posto' => false,
            'prospect' => false,
            'socio' => false,
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('crm.empresa')->insert([
            'uuid' => $empresaUuid,
            'pessoa_uuid' => $pessoaUuid,
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return [
            'empresa_uuid' => $empresaUuid,
            'pessoa_uuid' => $pessoaUuid,
            'cpf_cnpj' => preg_replace('/\D/', '', $cpfCnpj),
            'nome' => $nome,
        ];
    }

    /**
     * @return array{uuid:string,empresa_uuid:string,cpf_cnpj:string,nome:string,rntrc:string}
     */
    protected function createTransportadora(string $nome, string $cpfCnpj, string $rntrc, bool $ativoPessoa = true): array
    {
        $pessoaUuid = (string) Str::uuid();
        $transportadoraUuid = (string) Str::uuid();
        $empresaUuid = (string) Str::uuid();
        $now = now();

        DB::table('crm.pessoa')->insert([
            'uuid' => $pessoaUuid,
            'cpf_cnpj' => preg_replace('/\D/', '', $cpfCnpj),
            'pf_pj' => 'PJ',
            'nome' => $nome,
            'cliente' => false,
            'fornecedor' => false,
            'frota' => false,
            'motorista' => false,
            'transportadora' => true,
            'posto' => false,
            'prospect' => false,
            'socio' => false,
            'ativo' => $ativoPessoa,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('crm.transportadora')->insert([
            'pessoa_uuid' => $pessoaUuid,
            'uuid' => $transportadoraUuid,
            'rntrc' => preg_replace('/\D/', '', $rntrc),
            'separar_fatura' => false,
            'enviar_protocolo' => false,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('crm.empresa')->insert([
            'uuid' => $empresaUuid,
            'pessoa_uuid' => $pessoaUuid,
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return [
            'uuid' => $pessoaUuid,
            'empresa_uuid' => $empresaUuid,
            'cpf_cnpj' => preg_replace('/\D/', '', $cpfCnpj),
            'nome' => $nome,
            'rntrc' => preg_replace('/\D/', '', $rntrc),
        ];
    }

    /**
     * @return array{uuid:string,nome:string}
     */
    protected function createTms(string $nome = 'TMS CIOT'): array
    {
        $uuid = (string) Str::uuid();

        DB::table('crm.tms')->insert([
            'uuid' => $uuid,
            'nome' => $nome,
            'ativo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [
            'uuid' => $uuid,
            'nome' => $nome,
        ];
    }

    /**
     * @return array{uuid:string,cpf:string,nome:string}
     */
    protected function createMotorista(string $nome, string $cpf): array
    {
        $pessoaUuid = (string) Str::uuid();
        $motoristaUuid = (string) Str::uuid();
        $now = now();

        DB::table('crm.pessoa')->insert([
            'uuid' => $pessoaUuid,
            'cpf_cnpj' => preg_replace('/\D/', '', $cpf),
            'pf_pj' => 'PF',
            'nome' => $nome,
            'cliente' => false,
            'fornecedor' => false,
            'frota' => false,
            'motorista' => true,
            'transportadora' => false,
            'posto' => false,
            'prospect' => false,
            'socio' => false,
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('crm.motorista')->insert([
            'pessoa_uuid' => $pessoaUuid,
            'uuid' => $motoristaUuid,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return [
            'uuid' => $pessoaUuid,
            'cpf' => preg_replace('/\D/', '', $cpf),
            'nome' => $nome,
        ];
    }

    protected function createEstadoEIdentificadoresMunicipio(): array
    {
        $estadoId = DB::table('public.estados')->insertGetId([
            'uuid' => (string) Str::uuid(),
            'nome' => 'MATO GROSSO DO SUL',
            'uf' => 'MS',
            'ibge_cod' => 50,
            'ativo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('public.cidades')->insert([
            [
                'uuid' => (string) Str::uuid(),
                'estado_id' => $estadoId,
                'nome' => 'CAMPO GRANDE',
                'ibge_cod' => 5000609,
                'ativo' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'uuid' => (string) Str::uuid(),
                'estado_id' => $estadoId,
                'nome' => 'TRÊS LAGOAS',
                'ibge_cod' => 5008305,
                'ativo' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        return [
            'origem' => '5000609',
            'destino' => '5008305',
        ];
    }

    protected function createProduto(string $codigo, ?string $nome = null): string
    {
        $uuid = (string) Str::uuid();

        DB::table('comercial.produto_servicos')->insert([
            'uuid' => $uuid,
            'nome' => $nome ?? strtoupper($codigo),
            'codigo' => strtoupper($codigo),
            'ativo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $uuid;
    }

    protected function createProdutoCiot(): string
    {
        return $this->createProduto('CIOT', 'CIOT');
    }

    /**
     * @return array<string, string>
     */
    protected function createTiposDocumento(): array
    {
        $rows = [
            'SD' => (string) Str::uuid(),
            'AD' => (string) Str::uuid(),
            'AD1' => (string) Str::uuid(),
        ];

        foreach ($rows as $sigla => $uuid) {
            DB::table('faturamento.tipo_documento')->insert([
                'uuid' => $uuid,
                'nome' => $sigla,
                'sigla' => $sigla,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return $rows;
    }

    protected function createIntegracaoAcesso(
        string $transportadoraUuid,
        string $produtoUuid,
        array $emitentePessoaUuids = [],
        array $parametros = ['contratante_rntrc' => '12345678'],
        bool $ativo = true,
    ): array {
        $acessoUuid = (string) Str::uuid();

        DB::table('lancamento.integracao_acesso')->insert([
            'uuid' => $acessoUuid,
            'pessoa_uuid' => $transportadoraUuid,
            'produto_uuid' => $produtoUuid,
            'ativo' => $ativo,
            'parametros' => json_encode($parametros, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $emitentePessoaUuids = $emitentePessoaUuids === []
            ? [$transportadoraUuid]
            : array_values(array_unique($emitentePessoaUuids));

        foreach ($emitentePessoaUuids as $pessoaUuid) {
            DB::table('lancamento.integracao_acesso_emitente')->insert([
                'uuid' => (string) Str::uuid(),
                'integracao_acesso_uuid' => $acessoUuid,
                'pessoa_uuid' => $pessoaUuid,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return [
            'uuid' => $acessoUuid,
        ];
    }

    protected function issueIntegracaoToken(string $integracaoAcessoUuid, array $abilities = ['lancamento.ciot.store']): string
    {
        /** @var IntegracaoAcesso $acesso */
        $acesso = IntegracaoAcesso::query()->where('uuid', $integracaoAcessoUuid)->firstOrFail();

        return $acesso->createToken('teste-integracao', $abilities)->plainTextToken;
    }

    /**
     * @param  array<int, string>  $produtoUuids
     * @return array{uuid:string,plain_text_token:string}
     */
    protected function issueCentralIntegracaoToken(
        string $transportadoraPessoaUuid,
        string $tmsUuid,
        array $produtoUuids,
        bool $ativo = true,
        ?string $createdBy = null,
        ?string $invalidatedBy = null,
        bool $invalidated = false,
    ): array {
        $plainTextToken = 'it_'.Str::random(80);
        $tokenUuid = (string) Str::uuid();

        DB::table('lancamento.integracao_tokens')->insert([
            'uuid' => $tokenUuid,
            'pessoa_uuid_transportadora' => $transportadoraPessoaUuid,
            'tms_uuid' => $tmsUuid,
            'token_hash' => hash('sha256', $plainTextToken),
            'token_prefix' => substr($plainTextToken, 0, 12),
            'ativo' => $ativo,
            'created_by' => $createdBy,
            'invalidated_by' => $invalidatedBy,
            'invalidated_at' => $invalidated ? now() : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach (array_values(array_unique($produtoUuids)) as $produtoUuid) {
            DB::table('lancamento.integracao_token_produtos')->insert([
                'uuid' => (string) Str::uuid(),
                'integracao_token_uuid' => $tokenUuid,
                'produto_uuid' => $produtoUuid,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return [
            'uuid' => $tokenUuid,
            'plain_text_token' => $plainTextToken,
        ];
    }

    protected function basePayload(array $overrides = []): array
    {
        $payload = [
            'tipo_produto' => 'ciot',
            'tipo_viagem' => 1,
            'data_inicio' => '2026-04-05',
            'data_fim' => '2026-04-05',
            'cpf_cnpj_emitente' => '10280806000134',
            'documento' => [
                'tipo' => 'CTE',
                'numero' => '12345',
                'serie' => '1',
            ],
            'cte' => [
                'numero' => '12345',
                'serie' => '1',
            ],
            'nfe' => [
                'numero' => '12345',
                'serie' => '1',
            ],
            'veiculo' => [
                'placa' => 'LXJ4J09',
                'rntrc' => '055851544',
                'carretas' => [
                    [
                        'placa' => 'AWJ9E50',
                        'rntrc' => '055851544',
                    ],
                ],
            ],
            'contratado' => [
                'cpf_cnpj' => '33759036000102',
                'nome' => 'FROTISTA TESTE',
                'rntrc' => '055851544',
                'categoria' => 'ETC',
                'celular' => '6798400153',
            ],
            'motorista' => [
                'cpf' => '08232942185',
                'nome' => 'VINICIUS WILLIAN RAMIRES',
                'celular' => '67999729033',
            ],
            'remetente' => [
                'cpf_cnpj' => '72156267000183',
                'nome' => 'REMETENTE TESTE',
            ],
            'destinatario' => [
                'cpf_cnpj' => '29316596000468',
                'nome' => 'DESTINATARIO TESTE',
            ],
            'tomador' => [
                'cpf_cnpj' => '59542101000137',
                'nome' => 'TOMADOR TESTE',
                'endereco' => 'Rua Teste',
                'cep' => '79813030',
                'codigo_municipio' => '5000609',
            ],
            'codigo_municipio_origem' => '5000609',
            'codigo_municipio_destino' => '5008305',
            'mercadoria' => [
                'ncm' => '1201',
                'peso_carga' => 90000,
                'valor' => 1000,
            ],
            'obs' => 'COMPROVANTES: TICKET BALANCA;',
            'pagamento' => [
                'aplicar_quebra' => true,
                'recalcular_frete' => true,
                'tolerancia' => 0.22,
                'tipo_quebra' => 'T',
                'ppt_motorista' => 100,
                'frete_empresa' => null,
                'valor_frete' => 8100,
                'valor_acrescimo' => 0,
                'gris' => 0,
                'irrf' => 0,
                'inss' => 0,
                'sest' => 0,
                'taxa' => 0,
                'outros' => 0,
                'icms' => 0,
                'valor_pedagio' => 63.7,
                'valor_estadia' => 0,
                'beneficiado' => 'M',
                'valores' => [
                    [
                        'tipo' => 'SD',
                        'valor' => 1000,
                        'data_liberacao' => '2026-04-05',
                    ],
                    [
                        'tipo' => 'AD',
                        'valor' => 6500,
                        'data_liberacao' => '2026-04-05',
                    ],
                    [
                        'tipo' => 'AD1',
                        'valor' => 600,
                        'data_liberacao' => '2026-04-05',
                    ],
                ],
            ],
        ];

        return array_replace_recursive($payload, $overrides);
    }
}
